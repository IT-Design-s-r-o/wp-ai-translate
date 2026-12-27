<?php
/** MyMemory pacing. All requests still pass through the atomic dispatch budget. */
defined('ABSPATH') || exit;

final class AITMT_Pace {
    const OPTION = 'aitmt_mm_speed';
    const RATES = array('settings'=>0, 'gentle'=>5, 'balanced'=>15, 'fast'=>30);

    public static function profile() {
        $id = get_option(self::OPTION, 'settings');
        return is_string($id) && isset(self::RATES[$id]) ? $id : 'settings';
    }

    public static function rpm($provider, $options) {
        $rate = 'mymemory' === $provider ? self::RATES[self::profile()] : 0;
        return $rate ?: absint($options['quota_requests_per_minute'] ?? 5);
    }

    public static function labels() {
        return array(
            'settings'=>__('From settings', 'ait-multilingual-translate'),
            'gentle'=>__('Gentle', 'ait-multilingual-translate'),
            'balanced'=>__('Balanced', 'ait-multilingual-translate'),
            'fast'=>__('Fast', 'ait-multilingual-translate'),
        );
    }

    public static function save() {
        if (!current_user_can('manage_options')) { wp_die('', '', array('response'=>403)); }
        check_admin_referer('aitmt_pace','_aitmt_pace_nonce');
        $id = isset($_POST['speed']) && is_string($_POST['speed']) ? wp_unslash($_POST['speed']) : '';
        if (!isset(self::RATES[$id]) || 'mymemory' !== aitmt_fallback_active_provider()) {
            wp_die(esc_html__('Review the current provider and try again.', 'ait-multilingual-translate'));
        }
        update_option(self::OPTION,$id,false);
        $page = isset($_POST['scanner']) ? 'scanner' : '';
        wp_safe_redirect(AITMT_Workspace::url($page,array(),'aitmt-live'));
        exit;
    }

    // The form stays outside the poll target so a refresh cannot reset a choice.
    public static function picker() {
        if ('mymemory' !== aitmt_fallback_active_provider()) { return; }
        $o = aitmt_fallback_options();
        $selected = self::profile();
        $scanner = isset($_GET['page']) && AITMT_PUBLIC_SLUG.'-scanner' === $_GET['page'];
        ?>
        <form id="aitmt-pace" class="ap-picker" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <?php wp_nonce_field('aitmt_pace','_aitmt_pace_nonce',false); ?>
            <input type="hidden" name="action" value="aitmt_pace">
            <?php if ($scanner) : ?><input type="hidden" name="scanner" value="1"><?php endif; ?>
            <fieldset>
                <legend><?php esc_html_e('MyMemory speed', 'ait-multilingual-translate'); ?></legend>
                <div class="ap-choices">
                    <?php foreach (self::labels() as $id=>$label) :
                        $rate = self::RATES[$id] ?: absint($o['quota_requests_per_minute']); ?>
                        <label><input type="radio" name="speed" value="<?php echo esc_attr($id); ?>" <?php checked($id,$selected); ?>>
                            <span><b><?php echo esc_html($label); ?></b>
                                <small><?php echo esc_html($rate ? sprintf(/* translators: %d: maximum requests per minute. */ __('Up to %d requests/min', 'ait-multilingual-translate'),$rate) : __('No local minute limit', 'ait-multilingual-translate')); ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="ap-bottom">
                <p><?php esc_html_e('A profile replaces the minute limit only for MyMemory. Daily and monthly limits stay in effect. Applying a profile does not start translation.', 'ait-multilingual-translate'); ?></p>
                <button class="button button-primary" type="submit"><?php esc_html_e('Apply speed', 'ait-multilingual-translate'); ?></button>
            </div>
        </form>
        <?php
    }

    // Keep a short history of completed queue work, including time between cron events.
    public static function sample(&$worker, $handled, $now, $rate) {
        $previous = $worker['mm_samples'] ?? array();
        $last = $previous ? end($previous) : null;
        if (($worker['mm_rate'] ?? -1) !== $rate || !$last || $last[0] < $now-300 || $last[0] > $now) {
            $previous = array();
        }
        $total = $handled + ($previous ? $last[1] : 0);
        $previous[] = array($now,$total);
        while (count($previous)>2 && ($previous[1][0] < $now-300 || count($previous)>100)) {
            array_shift($previous);
        }
        $worker['mm_samples'] = $previous;
        $worker['mm_rate'] = $rate;
    }

    public static function forecast($w,$jobs,$chars,$o,$used,$now,$wait) {
        $rate = self::rpm('mymemory',$o);
        $state = $w['status'];
        $result = array('seconds'=>null,'observed'=>0,'reason'=>'','reset'=>0,'rate'=>$rate);
        if (!$jobs || !in_array($state,array('running','waiting_for_rate_limit','waiting_for_daily_quota','waiting_for_monthly_quota','waiting_for_lock','waiting_for_provider'),true)) {
            $result['reason']='inactive';
            return $result;
        }
        if ('waiting_for_provider' === $state || 'waiting_for_lock' === $state) {
            $result['reason']='waiting';
            return $result;
        }
        $request_cap = absint($o['quota_requests_per_day']);
        $day = absint($o['quota_daily_chars']);
        $month = absint($o['quota_monthly_chars']);
        if ('waiting_for_monthly_quota' === $state || ($month && $chars+$used['month'] > $month)) {
            $result['reason']='month';
            $result['reset']=gmmktime(0,0,0,(int)gmdate('n',$now)+1,1,(int)gmdate('Y',$now));
            return $result;
        }
        if ('waiting_for_daily_quota' === $state || ($request_cap && $jobs+$used['requests'] > $request_cap) || ($day && $chars+$used['day'] > $day)) {
            $result['reason']='day';
            $result['reset']=(intdiv($now,86400)+1)*86400;
            return $result;
        }
        $history = ($w['mm_rate'] ?? -1) === $rate ? ($w['mm_samples'] ?? array()) : array();
        $last = $history ? end($history) : null;
        $due = (int)($w['retry_at'] ?? 0);
        $wait = max(0,$wait,$due-$now);
        if ($last && $now-max($last[0],$due)>180) {
            $result['reason']='stalled';
            return $result;
        }
        if (count($history)>1 && $last[0]-$history[0][0]>=60 && $last[1]>$history[0][1]) {
            $observed = 60*($last[1]-$history[0][1])/($last[0]-$history[0][0]);
            $result['observed']=$observed;
            $rate = $rate ? min($observed,$rate) : $observed;
        }
        if (!$rate) {
            $result['reason']='learning';
            return $result;
        }
        // Include time until the next available slot without counting that slot twice.
        $result['seconds'] = max(1, (int)ceil($wait + max(0,$jobs-($wait ? 1 : 0))*60/$rate));
        return $result;
    }

    public static function render($w,$chars,$o,$requests) {
        $now=time();
        $jobs=(int)$w['remaining'];
        if (!$jobs || !in_array($w['status'],array('running','waiting_for_rate_limit','waiting_for_daily_quota','waiting_for_monthly_quota','waiting_for_lock','waiting_for_provider'),true)) { return; }
        $used = array('requests'=>$requests,'day'=>aitmt_fallback_provider_chars_used('mymemory',gmdate('Ymd')),
            'month'=>aitmt_fallback_provider_chars_used('mymemory',gmdate('Ym')));
        $wait = AITMT_Dispatch_Budget::minute_wait('mymemory', self::rpm('mymemory',$o));
        $eta=self::forecast($w,$jobs,$chars,$o,$used,$now,$wait);
        $next=wp_next_scheduled('aitmt_fallback_worker_event');
        if ('running' === $w['status'] && $next && $now-$next>180) { $eta['reason']='stalled'; }
        $heading = __('Estimated time left', 'ait-multilingual-translate');
        $sub = '';
        if ('day' === $eta['reason'] || 'month' === $eta['reason']) {
            $heading = 'day' === $eta['reason'] ? __('The queue may exceed the daily limit', 'ait-multilingual-translate') : __('The queue may exceed the monthly limit', 'ait-multilingual-translate');
            $main = sprintf(/* translators: %s: local date and time of the quota reset. */ __('Local limit resets on %s', 'ait-multilingual-translate'),wp_date('d.m.Y H:i T',$eta['reset']));
            $sub = __('The estimate assumes one request per pending string. Cached or skipped strings can reduce usage.', 'ait-multilingual-translate');
        } elseif ('waiting' === $eta['reason']) {
            $main = __('Waiting to resume', 'ait-multilingual-translate');
        } elseif ('stalled' === $eta['reason']) {
            $main = __('No recent progress. Check WP-Cron.', 'ait-multilingual-translate');
        } elseif (null === $eta['seconds']) {
            $main = __('Measuring speed…', 'ait-multilingual-translate');
        } else {
            $minutes = (int)ceil($eta['seconds']/60);
            $main = $minutes>=60 ? sprintf(/* translators: 1: hours, 2: remaining minutes. */ __('%1$d h %2$d min', 'ait-multilingual-translate'),intdiv($minutes,60),$minutes%60) : sprintf(/* translators: %d: minutes remaining. */ __('%d min', 'ait-multilingual-translate'),$minutes);
            $main .= ' · '.sprintf(/* translators: %s: estimated finish time in the site time zone. */ __('around %s', 'ait-multilingual-translate'),wp_date('d.m H:i T',$now+$eta['seconds']));
            $sub = $eta['observed'] ? sprintf(/* translators: %s: recent jobs per minute. */ __('Recent pace · %s jobs/min', 'ait-multilingual-translate'),number_format_i18n($eta['observed'],1)) : __('Based on the selected rate until enough jobs finish.', 'ait-multilingual-translate');
            $sub .= ' '.__('WP-Cron and service delays can change this estimate.', 'ait-multilingual-translate');
        }
        echo '<div class="ap-eta"><div><small>'.esc_html($heading).'</small><strong>'.esc_html($main).'</strong></div><span>'.esc_html($sub).'</span></div>';
    }
}

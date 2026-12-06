<?php
defined('ABSPATH') || exit;

/**
 * A gettext domain alone does not prove a label is static. Only recognize direct calls
 * with two literal arguments in local source. Unknown/ambiguous sites keep native gettext.
 */
final class AITMT_Woo_Literals {
    private static $files = array();
    private static $bytes = 0;
    private const CALLS = array('__','_e','esc_html__','esc_html_e','esc_attr__','esc_attr_e','_x','_ex','esc_html_x','esc_attr_x');

    private static function index($file) {
        if (isset(self::$files[$file])) { return; }
        self::$files[$file] = array();
        $path = realpath($file);
        if (!$path || substr($path,-4) !== '.php' || (strpos(wp_normalize_path($path), trailingslashit(wp_normalize_path(realpath(WP_CONTENT_DIR)))) !== 0
            && strpos(wp_normalize_path($path), trailingslashit(wp_normalize_path(ABSPATH . WPINC))) !== 0)) { return; }
        $size = filesize($path);
        if (!$size || $size > 131072 || self::$bytes + $size > 1048576) { return; }
        self::$bytes += $size;
        $tokens = token_get_all((string)file_get_contents($path));
        $code = array(); $deny = array(); $line = 1;
        foreach ($tokens as $token) {
            $id = is_array($token) ? $token[0] : 0;
            $text = is_array($token) ? $token[1] : $token;
            if ($id === T_VARIABLE || ($id === T_STRING && in_array(strtolower($text),array('call_user_func','call_user_func_array','forward_static_call'),true))) { $deny[$line]=true; }
            if ($id !== T_WHITESPACE) { $code[] = array($id,$text,$line); }
            $line += substr_count($text,"\n");
        }
        $count=count($code);
        for ($i=0;$i+1<$count;$i++) {
            list($id,$name,$line)=$code[$i];
            if ($id!==T_STRING || !in_array($name,self::CALLS,true) || $code[$i+1][1]!=='(') { continue; }
            $args=array(); $j=$i+2;
            while ($j<$count && $code[$j][0]===T_CONSTANT_ENCAPSED_STRING && count($args)<3) {
                $args[]=substr($code[$j][1],1,-1); $j++;
                if (($code[$j][1]??'')!==',') { break; }
                $j++;
            }
            $with_context=in_array($name,array('_x','_ex','esc_html_x','esc_attr_x'),true);
            $min=$with_context?2:1;
            if (($code[$j][1]??'')!==')' || $code[$j][2]!==$line || count($args)<$min || count($args)>$min+1) { $deny[$line]=true; continue; }
            $source=$args[0]; $context=$with_context?$args[1]:''; $domain=$args[$min]??'default';
            if ($source!=='' && strlen($source)<=512 && strpbrk($source,"\\%<>{}[]")===false) { self::$files[$file][$line][$name][$domain][$context][$source]=true; }
        }
        foreach ($deny as $line=>$_) { unset(self::$files[$file][$line]); }
    }

    public static function verified($original, $domain='woocommerce', $context='') {
        if (!function_exists('token_get_all')) { return false; }
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12) as $frame) {
            $name=$frame['function']??'';
            if (isset($frame['class']) || !in_array($name,self::CALLS,true) || empty($frame['file'])) { continue; }
            self::index($frame['file']);
            return isset(self::$files[$frame['file']][$frame['line']][$name][$domain][$context][$original]);
        }
        return false;
    }
}

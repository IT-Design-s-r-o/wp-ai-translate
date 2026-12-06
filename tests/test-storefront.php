<?php
require_once dirname(__DIR__) . '/includes/class-aitmt-storefront.php';

function aitmt_test_registered_storefront_labels() {
    $id = 'fixture/help-link';
    aitmt_test_assert_same(true, AITMT_System_Labels::declare_label($id, 'Footer', 'Help center', 'en'), 'Register static slot');
    aitmt_test_assert_same(true, AITMT_System_Labels::declare_label($id, 'Footer', 'Help center', 'en'), 'Identical registration is idempotent');
    aitmt_test_assert_same(false, AITMT_System_Labels::declare_label($id, 'Checkout', 'Help center', 'en'), 'Same id cannot change context');
    aitmt_test_assert_same(false, AITMT_System_Labels::declare_label('bare', 'Footer', 'Help center', 'en'), 'Require a namespaced source id');
    aitmt_test_assert_same(false, AITMT_System_Labels::declare_label('fixture/unsafe', 'Footer', '<b>Help</b>', 'en'), 'No arbitrary HTML');
    aitmt_test_assert_same('', AITMT_System_Labels::label('Help center'), 'Text is not a registration id');
    aitmt_test_assert_same(false, AITMT_System_Labels::queue_row_approved(array('field_key'=>'unknown')), 'No queue approval by text alone');
}

function aitmt_test_storefront_routes() {
    foreach (array('get_refreshed_fragments','update_order_review') as $action) {
        aitmt_test_assert_same('async', AITMT_Storefront::transport('/',array('wc-ajax'=>$action),'POST'), 'Cart presentation action');
    }
    foreach (array('checkout','complete_order','update_order_review_typo') as $action) {
        aitmt_test_assert_same('', AITMT_Storefront::transport('/',array('wc-ajax'=>$action),'POST'), 'No locale override on unknown/transactional actions');
    }
    aitmt_test_assert_same('async', AITMT_Storefront::transport('/',array('rest_route'=>'/wc/store/v1/cart/update-item'),'POST'), 'Plain permalinks');
    aitmt_test_assert_same('async', AITMT_Storefront::transport('/wp-json/wc/store/v1/cart',array(),'GET'), 'Pretty permalinks');
    foreach (array('/wp-json/wc/v3/orders','/wp-json/wc/store/v1/checkout','/wp-admin/options.php','/wp-login.php','/wc-api/gateway') as $path) {
        aitmt_test_assert_same('',AITMT_Storefront::transport($path,array(),'GET'),'Unrelated routes must not inherit storefront locale');
    }
    aitmt_test_assert_same('',AITMT_Storefront::transport('/',array('wc-api'=>'gateway','wc-ajax'=>'get_refreshed_fragments'),'POST'),'Gateway wins over cart action');
    aitmt_test_assert_same('',AITMT_Storefront::transport('/',array('rest_route'=>array('bad')),'GET'),'Malformed route');
}

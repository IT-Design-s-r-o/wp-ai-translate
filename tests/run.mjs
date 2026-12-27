import fs from 'node:fs';
import {loadNodeRuntime} from '@php-wasm/node';
import {bootWordPressAndRequestHandler} from '@wp-playground/wordpress';
const v=process.argv[2]||'8.3',src='node_modules/@wp-playground/wordpress-builds/src/', zip=s=>new File([fs.readFileSync(src+s+'.zip')],'wp.zip');
try {
const h=await bootWordPressAndRequestHandler({createPhpRuntime:()=>loadNodeRuntime(v,{emscriptenOptions:{processId:19}}),phpVersion:v,siteUrl:'https://test.local/',wordPressZip:zip('wordpress/wp-6.5'),sqliteIntegrationPluginZip:zip('sqlite-database-integration/sqlite-database-integration'),constants:{DISABLE_WP_CRON:true,WP_HTTP_BLOCK_EXTERNAL:true},phpIniEntries:{memory_limit:'512M'}});
const php=await h.getPrimaryPhp();
const run=async code=>{let r=await php.run({code:"<?php define('WP_ADMIN',true); $_SERVER['HTTP_HOST']='test.local'; $_SERVER['REQUEST_URI']='/wp-admin/admin.php?page=ait-multilingual-translate';require '/wordpress/wp-load.php';require_once ABSPATH.'wp-admin/includes/admin.php';wp_set_current_user(1);"+code});console.log(r.text);
if (r.errors || r.exitCode || /FAIL |ERROR |Fatal error|Warning:/.test(r.text) || !/OK |0\.4\.30/.test(r.text)) throw Error(r.errors||'Test assertions failed');};
let slug='ait-multilingual-translate';
const op=process.argv[3]||'home_dialogs';
if(!['home_dialogs','dialogs','gaps','scenario','keep-original'].includes(op))throw Error('Invalid test');
for (const name of fs.readFileSync('../runtime-files.txt','utf8').trim().split('\n')){
 const file='/wordpress/wp-content/plugins/'+slug+'/'+name;
 php.mkdirTree(file.substring(0,file.lastIndexOf('/')));
 php.writeFile(file,fs.readFileSync('../'+name));
}
await run("global $wp_version;echo $wp_version; $e=activate_plugin('"+slug+"/"+slug+".php'); if(is_wp_error($e))throw new Exception($e->get_error_message());echo AITMT_VERSION;");
const test=['scenario','keep-original'].includes(op)?op:'check';
await run("define('TEST_OP','"+op+"');"+fs.readFileSync(test+'.inc','utf8'));
process.exit(0);
}catch(e){console.error(String(e),e?.response?.text?.slice(-700));process.exit(1)}

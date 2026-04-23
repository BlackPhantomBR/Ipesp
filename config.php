<?php
	//ini_set("include_path",".;/var/www/smarty"); 	
	ini_set("allow_url_fopen", 1);
	ini_set("allow_url_include", 1);
	//error_reporting(E_ALL);
	//ini_set('display_errors', 1);

	$smarty_class = '/home/ipesp/www/htdocs/smarty/Smarty.class.php';
	require_once($smarty_class);

	$smarty = new Smarty();
	$smarty->template_dir   = '/home/ipesp/www/htdocs/classe/smarty/templates';
	$smarty->config_dir     = '/home/ipesp/www/htdocs/classe/smarty/config';
	$smarty->cache_dir      = '/home/ipesp/www/htdocs/classe/smarty/cache';
	$smarty->compile_dir    = '/home/ipesp/www/htdocs/classe/smarty/templates_c';
	$smarty->caching        = false;
	$smarty->clear_all_cache();

	Config::$rootDir   = '/home/ipesp/www/htdocs/';
 
	function __autoload($class_name) {
	    if($class_name != 'Mail_mime' && $class_name != 'mime'){
	    	require_once ('classe/'.$class_name.'.class.php');
	    }
	}
?>


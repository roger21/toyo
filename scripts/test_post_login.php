#!/usr/bin/php
<?php


require_once("local.php");

require_once("include.php");


ini_set("date.timezone", "Europe/Paris");
$date=date("Y-m-d H:i:s T");


$cookies_test_login=get_cookies($user_test, $passs_test);


//trigger_error("cookies : $cookies_test_login", E_USER_NOTICE);


$result=post_message("test token login $date",
                     $cookies_test_login,
                     $cat_test, $topic_test, $post_test);


trigger_error("result : $result", E_USER_NOTICE);



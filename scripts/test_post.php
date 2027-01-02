#!/usr/bin/php
<?php


require_once("local.php");

require_once("include.php");


ini_set("date.timezone", "Europe/Paris");
$date=date("Y-m-d H:i:s T");


$result=post_message("test token $date ",
                     $cookies_test_token,
                     $cat_test, $topic_test, $post_test);


trigger_error("result : $result", E_USER_NOTICE);



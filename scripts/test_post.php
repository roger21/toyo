#!/usr/bin/php
<?php


require_once("local.php");

require_once("include.php");


//$result=post_message("test 6", $cookies_test, $cat_test, $topic_test, $post_test);

$result=post_message("test 12 token", $cookies_test_token, $cat_test, $topic_test, $post_test);

trigger_error("result : $result", E_USER_NOTICE);



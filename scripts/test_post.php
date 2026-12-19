#!/usr/bin/php
<?php


require_once("local.php");

require_once("include.php");


$cookies_test_login=get_cookies($user_test, $passs_test);

//trigger_error("cookies : $cookies_test_login", E_USER_NOTICE);


// $result=post_message("test 6",
//                      $cookies_test,
//                      $cat_test, $topic_test, $post_test);

// $result=post_message("test 12 token",
//                      $cookies_test_token,
//                      $cat_test, $topic_test, $post_test);

$result=post_message("test 14 token login",
                     $cookies_test_login,
                     $cat_test, $topic_test, $post_test);


trigger_error("result : $result", E_USER_NOTICE);



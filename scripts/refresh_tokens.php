#!/usr/bin/php
<?php


$NO_START_END_LOG=true;


require_once("local.php");

require_once("include.php");


$page_url="https://forum.hardware.fr/hfr/profil-1053323.htm";

$end_line='<a href="/" class="s2Ext">Retour à la page d\'accueil du forum</a>';

$regexp_pseudal='%<h4 class="Ext">Informations sur :  (.*?)</h4>%';


// robot21

$contexts["robot21"]=stream_context_create(["http" => [
  "method" => "GET",
  "header" => "Cookie: ".$cookies_token."\r\n".
              "X-HFR-Backend: new\r\n".
              "X-HFR-Auth-Strict: 1\r\n",
  "ignore_errors" => "1",],]);


// sisyphus the hamster

$contexts["sisyphus the hamster"]=stream_context_create(["http" => [
  "method" => "GET",
  "header" => "Cookie: ".$cookies_test_token."\r\n".
              "X-HFR-Backend: new\r\n".
              "X-HFR-Auth-Strict: 1\r\n",
  "ignore_errors" => "1",],]);


$date=strtr(date("Y-m-d H:i:s T | l j F Y à H:i:s"), $date_translation);
echo "$date\n";


foreach($contexts as $user => $context){
  $page=file_get_contents($page_url, false, $context);
  $header=$http_response_header;
  //var_dump($header);
  $end=strpos($page ?: "" , $end_line) !== false;
  if(!$page || !isset($header) || !isset($header[0]) ||
     $header[0] !== "HTTP/1.1 200 OK" || !$end){
    trigger_error("test_profil : page or http status or end line error\n".
                  "page : ".($page === false ? "false" : strlen($page))."\n".
                  "header : ".var_export($header, true)."\n".
                  "end line : ".var_export($end, true)."\n".
                  "url : $page_url", E_USER_ERROR);
  }
  preg_match($regexp_pseudal, $page, $matches);
  $user=sprintf("%-20s", $user);
  echo "{$user} : {$matches[1]}\n";
}


echo "\n";



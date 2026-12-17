#!/usr/bin/php
<?php


//require_once("local.php");

require_once("include.php");


$page_url="https://forum.hardware.fr/wikismilies.php?config=hfr.inc&alpha=a&page=1";

$end_line="<center><font color=\"#000000\" size=\"1\" face=\"Arial, Helvetica, sans-serif\"><br />Copyright © 1997-2025 Groupe <a href=\"https://www.ldlc.com\" title=\"Achat de materiel Informatique\">LDLC</a> (<a href=\"https://www.hardware.fr/html/donnees_personnelles/\">Signaler un contenu illicite / Données personnelles</a>)</font></center>";

$regexp_smiley='%<input type="hidden" name="smiley[0-9]+" value="(\[:.+?\])" />%';


// $context=stream_context_create(["http" => [
//   "method" => "GET",
//   "header" => "Cookie: ".$cookies_token."\r\n".
//               "X-HFR-Backend: new\r\n".
//               "X-HFR-Auth-Strict: 1\r\n",
//   "ignore_errors" => "1",],]);


// $context=stream_context_create(["http" => [
//   "method" => "GET",
//   "header" => "Cookie: ".$cookies_test_token."\r\n".
//               "X-HFR-Backend: new\r\n".
//               "X-HFR-Auth-Strict: 1\r\n",
//   "ignore_errors" => "1",],]);


$cpt=0;
$cpt_page=0;
$cpt_line=0;
$cpt_retry=0;
$cpt_cons_retry=0;
$retry_time=0;
$http_ok=false;

while(!$http_ok){
  ++$cpt;
  ++$cpt_page;
  usleep(100000); // 100ms
  $page=file_get_contents($page_url);

  //$page=file_get_contents($page_url, false, $context);

  $header=$http_response_header;
  var_dump($header);
  $line=strpos($page ?: "" , $end_line);
  if($page && isset($header) && isset($header[0]) &&
     $header[0] === "HTTP/1.1 200 OK" && $line !== false){
    $http_ok=true;
    $cpt_cons_retry=0;
  }else{
    if($page && isset($header) && isset($header[0]) &&
       $header[0] === "HTTP/1.1 200 OK"){
      ++$cpt_line;
    }
    ++$cpt_retry;
    ++$cpt_cons_retry;
    if($cpt_line === $cpt_retry && $cpt_line > 4){
      trigger_error("test_wiki : end line error\n".
                    "cpt : $cpt | cpt_line : $cpt_line | cpt_retry : $cpt_retry | ".
                    "cpt_cons_retry : $cpt_cons_retry\n".
                    "url : $page_url\n".
                    c\red("FATAL ERROR"), E_USER_WARNING);
      break;
    }
    if($cpt_cons_retry > 99){
      trigger_error("test_wiki : too many consecutive retries\n".
                    "cpt : $cpt | cpt_line : $cpt_line | cpt_retry : $cpt_retry | ".
                    "cpt_cons_retry : $cpt_cons_retry\n".
                    "url : $page_url\n".
                    c\red("FATAL ERROR"), E_USER_WARNING);
      break;
    }
    $random=random_int(1, 10);
    trigger_error("test_wiki : page or http status or end line error\n".
                  "page : ".($page === false ? "false" : strlen($page))."\n".
                  "header : ".var_export($header, true)."\n".
                  "line : ".var_export($line, true)."\n".
                  "sleep $random second(s)\n".
                  "url : $page_url", E_USER_WARNING);
    $retry_time+=$random;
    sleep($random); // 1-10sec
  }

  //var_dump($page);
  //exit;

}

echo "\n\n";

preg_match_all($regexp_smiley, $page, $matches);
$cpt=0;
foreach($matches[1] as $smiley){
  $smiley=html_entity_decode($smiley, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, "UTF-8");
  echo ++$cpt, " ", $smiley, "\n";
}

echo "\n\n";



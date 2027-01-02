<?php


function exec_command($command){
  $value=exec($command, $output, $result);
  if($value === false || $result !== 0){

    trigger_error("exec_command() : exec value is false or result is non 0\n".
                  "command : $command\n".
                  "value : $value\n".
                  "result : $result\n".
                  "output : ".var_export($output, true), E_USER_ERROR);

  }

  //trigger_error("exec_command() : output\n".
  //              output : ".var_export($output, true), E_USER_NOTICE);

  return $output;
};


function french_date_from_iso($date){
  global $date_translation;
  $date=date_create_from_format(DATE_RFC3339, $date);
  $tz=timezone_open("Europe/Paris");
  date_timezone_set($date, $tz);
  $date=strtr(date_format($date, "l j F Y à H:i:s"), $date_translation);

  //trigger_error("french_date_from_iso() : date : $date, E_USER_NOTICE);

  return $date;
};


function get_cookies($user, $passs){
  $page_url="https://forum.hardware.fr/login_validation.php";
  $end_line="Vérification de votre identification...";
  $bad_line="Votre mot de passe ou nom d'utilisateur n'est pas valide";
  $regexp_user="/^Set-Cookie: md_user=([^;]+); expires=/";
  $regexp_passs="/^Set-Cookie: md_passs=([a-zA-Z0-9_-]+); expires=/";
  $regexp_id="/^Set-Cookie: md_id=([0-9]+); expires=/";
  $data=["pseudo" => "$user", "password" => $passs,];
  $context=stream_context_create(["http" =>
                                  ["method" => "POST",
                                   "header" => "Content-type: ".
                                               "application/x-www-form-urlencoded\r\n".
                                               "X-HFR-Backend: new\r\n".
                                               "X-HFR-Auth-Strict: 1\r\n",
                                   "content" => http_build_query($data),
                                   "ignore_errors" => "1",],]);
  $page=file_get_contents($page_url, false, $context);
  $header=$http_response_header;

  //var_dump($header);

  $end=strpos($page ?: "" , $end_line) !== false;
  $bad=strpos($page ?: "" , $bad_line) !== false;
  if(!$page || !isset($header) || !isset($header[0]) ||
     $header[0] !== "HTTP/1.1 200 OK" || !$end || $bad){

    //var_dump($page);
    //file_put_contents("caca.html", $page);

    trigger_error("get_cookies() : page or http status or end line error\n".
                 "page : ".($page === false ? "false" : strlen($page))."\n".
                 "header : ".var_export($header, true)."\n".
                 "end line : ".var_export($end, true)."\n".
                 "bad line : ".var_export($bad, true)."\n".
                 "url : $page_url", E_USER_WARNING);

    return false;
  }
  $user="";
  $passs="";
  $id="";
  foreach($header as $h){
    if(str_starts_with($h, "Set-Cookie: md_")){
      $result_user=preg_match($regexp_user, $h, $matches_user);
      if($result_user === 1 && $matches_user[1] !== "deleted"){
        $user=$matches_user[1];
      }
      $result_passs=preg_match($regexp_passs, $h, $matches_passs);
      if($result_passs === 1 && $matches_passs[1] !== "deleted"){
        $passs=$matches_passs[1];
      }
      $result_id=preg_match($regexp_id, $h, $matches_id);
      if($result_id === 1 && $matches_id[1] !== "deleted"){
        $id=$matches_id[1];
      }
    }
  }
  if(!$user || !$passs || !$id){

    trigger_error("get_cookies() : user or passs or id error\n".
                 "user : ".var_export($user, true)."\n".
                 "passs : ".var_export($passs, true)."\n".
                 "id : ".var_export($id, true)."\n".
                 "url : $page_url", E_USER_WARNING);

    return false;
  }
  $cookies="md_user=$user; md_passs=$passs; md_id=$id";

  //trigger_error(get_cookies() : cookies : $cookies", E_USER_NOTICE);

  return $cookies;
}


function post_message($message, $cookies, $cat, $topic, $post=null){
  global $copyright_line;
  if(!$message || !$cookies || !$cat || !$topic){

    trigger_error("post_message() : parameters error\n".
                  "message : ".var_export($message, true)."\n".
                  "cookies : ".var_export($cookies, true)."\n".
                  "cat : ".var_export($cat, true)."\n".
                  "topic : ".var_export($topic, true), E_USER_WARNING);

    return "error";
  }
  $page_url="https://forum.hardware.fr/message.php?config=hfr.inc&cat=CAT&post=TOPIC";
  $page_url=str_replace("TOPIC", $topic, str_replace("CAT", $cat, $page_url));
  if($post !== null){
    $page_url.="&numreponse=".$post;
  }
  $end_line=$copyright_line;
  $context=stream_context_create(["http" =>
                                  ["method" => "GET",
                                   "header" => "Cookie: ".$cookies."\r\n".
                                               "X-HFR-Backend: new\r\n".
                                               "X-HFR-Auth-Strict: 1\r\n",
                                   "ignore_errors" => "1",],]);
  $page=file_get_contents($page_url, false, $context);
  $header=$http_response_header;

  //var_dump($header);

  $end=strpos($page ?: "" , $end_line) !== false;
  if(!$page || !isset($header) || !isset($header[0]) ||
     $header[0] !== "HTTP/1.1 200 OK" || !$end){

    //var_dump($page);
    //file_put_contents("caca.html", $page);

    trigger_error("post_message() : get : page or http status or end line error\n".
                 "page : ".($page === false ? "false" : strlen($page))."\n".
                 "header : ".var_export($header, true)."\n".
                 "end line : ".var_export($end, true)."\n".
                 "url : $page_url", E_USER_WARNING);

    return "error";
  }
  $dom=new DOMDocument();
  @$dom->loadHTML($page);
  $xpath=new DOMXPath($dom);
  $form=$xpath->query("//form[@name=\"hop\" and @id=\"hop\"]");
  $form=$form->item(0);
  $data=[];
  $inputs1=$xpath->query(".//input[not(@type=\"checkbox\" or @type=\"radio\") ".
                         "and @name and @value]", $form);
  $inputs2=$xpath->query(".//input[(@type=\"checkbox\" or @type=\"radio\") ".
                         "and @name and @value and @checked=\"checked\"]", $form);
  foreach([$inputs1, $inputs2] as $inputs){
    foreach($inputs as $input){
      $name=$input->attributes->getNamedItem("name")->nodeValue;
      $value=$input->attributes->getNamedItem("value")->nodeValue;
      $data[$name]=$value;
    }
  }
  $selects=$xpath->query(".//select[@name]", $form);
  foreach($selects as $select){
    $name=$select->attributes->getNamedItem("name")->nodeValue;
    $options=$xpath->query(".//option[@value and @selected=\"selected\"]", $select);
    if($options->length > 0){
      $value=$options->item(0)->attributes->getNamedItem("value")->nodeValue;
      $data[$name]=$value;
    }
  }
  $data["content_form"]=$message;
  $data["MsgIcon"]="1";
  $data["signature"]="1";
  $page_url="https://forum.hardware.fr/bddpost.php?config=hfr.inc";
  if($post !== null){
    $page_url="https://forum.hardware.fr/bdd.php?config=hfr.inc";
  }
  $end_line="Votre réponse a été postée avec succès !";
  if($post !== null){
    $end_line="Votre message a été édité avec succès !";
  }
  $context=stream_context_create(["http" =>
                                  ["method" => "POST",
                                   "header" => "Content-type: ".
                                               "application/x-www-form-urlencoded\r\n".
                                               "Cookie: ".$cookies."\r\n".
                                               "X-HFR-Backend: new\r\n".
                                               "X-HFR-Auth-Strict: 1\r\n",
                                   "content" => http_build_query($data),
                                   "ignore_errors" => "1",],]);
  $page=file_get_contents($page_url, false, $context);
  $header=$http_response_header;

  //var_dump($header);

  $end=strpos($page ?: "" , $end_line) !== false;
  if(!$page || !isset($header) || !isset($header[0]) ||
     $header[0] !== "HTTP/1.1 200 OK" || !$end){

    //var_dump($page);
    //file_put_contents("caca.html", $page);

    trigger_error("post_message() : post : page or http status or end line error\n".
                 "page : ".($page === false ? "false" : strlen($page))."\n".
                 "header : ".var_export($header, true)."\n".
                 "end line : ".var_export($end, true)."\n".
                 "url : $page_url", E_USER_WARNING);

    return "error";
  }
  $dom=new DOMDocument();
  @$dom->loadHTML($page);
  $xpath=new DOMXPath($dom);
  $div=$xpath->query("//div[@class=\"hop\"]/text()");
  $result=trim($div->item(0)->nodeValue);

  //trigger_error("post_message() : result : $result", E_USER_NOTICE);

  return $result;
};


function get_all(){
  global $copyright_line;

  trigger_error("get_all() : STARTED", E_USER_NOTICE);

  $wiki_url="https://forum.hardware.fr/wikismilies.php?config=hfr.inc&alpha=ALPHA&page=";
  $lettres=[
    "a",
    "b",
    "c",
    "d",
    "e",
    "f",
    "g",
    "h",
    "i",
    "j",
    "k",
    "l",
    "m",
    "n",
    "o",
    "p",
    "q",
    "r",
    "s",
    "t",
    "u",
    "v",
    "w",
    "x",
    "y",
    "z",
    "|",
  ];
  $end_line=$copyright_line;
  $regexp_smiley='%<input type="hidden" name="smiley[0-9]+" value="\[:(.+?)\]" />%';
  $exists=[];
  $smileys=[[], []];
  $cpt=0;
  $cpt_page=0;
  $cpt_line=0;
  $cpt_retry=0;
  $cpt_cons_retry=0;
  $retry_time=0;
  foreach($lettres as $lettre){

    //trigger_error("get_all() : $lettre", E_USER_NOTICE);

    $cpt_page=0;
    $lettre_url=str_replace("ALPHA", $lettre, $wiki_url);
    $page_number=1;
    while($page_number === 1 || count($matches[1]) > 0){

      //trigger_error("get_all() : $lettre $page_number", E_USER_NOTICE);

      $page_url=$lettre_url.$page_number++;

      //trigger_error("get_all() : $page_url", E_USER_NOTICE);

      $http_ok=false;
      while(!$http_ok){
        ++$cpt;
        ++$cpt_page;
        usleep(100000); // 100ms
        $page=file_get_contents($page_url);
        $header=$http_response_header;
        $end=strpos($page ?: "" , $end_line) !== false;
        if($page && isset($header) && isset($header[0]) &&
           $header[0] === "HTTP/1.1 200 OK" && $end){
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

            trigger_error("get_all() : end line error\n".
                          "cpt : $cpt | cpt_line : $cpt_line | cpt_retry : $cpt_retry | ".
                          "cpt_cons_retry : $cpt_cons_retry\n".
                          "url : $page_url\n".
                          c\red("FATAL ERROR"), E_USER_WARNING);

            break 3;
          }
          if($cpt_cons_retry > 99){

            trigger_error("get_all() : too many consecutive retries\n".
                          "cpt : $cpt | cpt_line : $cpt_line | cpt_retry : $cpt_retry | ".
                          "cpt_cons_retry : $cpt_cons_retry\n".
                          "url : $page_url\n".
                          c\red("FATAL ERROR"), E_USER_WARNING);

            break 3;
          }
          $random=random_int(1, 10);

          trigger_error("get_all() : page or http status or end line error\n".
                        "page : ".($page === false ? "false" : strlen($page))."\n".
                        "header : ".var_export($header, true)."\n".
                        "end line : ".var_export($end, true)."\n".
                        "sleep : $random second(s)\n".
                        "url : $page_url", E_USER_WARNING);

          $retry_time+=$random;
          sleep($random); // 1-10sec
        }
      }
      preg_match_all($regexp_smiley, $page, $matches);
      foreach($matches[1] as $smiley){

        //trigger_error("get_all() : $lettre $page_number $smiley", E_USER_NOTICE);

        $smiley=html_entity_decode($smiley, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1,
                                   "UTF-8");
        if(!in_array($smiley, $exists, true)){
          $exists[]=$smiley;
          $split=explode(":", $smiley, 2);
          $smileys[0][]=$split[0];
          $smileys[1][]=count($split) === 2 ? (int)$split[1] : 0;
        }
      }
    }

    trigger_error("get_all() : $lettre | cpt_page : $cpt_page", E_USER_NOTICE);

  }

  trigger_error("get_all() : cpt : $cpt | cpt_line : $cpt_line | cpt_retry : $cpt_retry | ".
                "retry_time : $retry_time", E_USER_NOTICE);

  $list="";
  setlocale(LC_ALL, "fr_FR");
  array_multisort($smileys[0], SORT_ASC, SORT_LOCALE_STRING | SORT_FLAG_CASE,
                  $smileys[1], SORT_ASC, SORT_NUMERIC);
  foreach($smileys[0] as $i => $smiley){
    $list.=$smiley.($smileys[1][$i] !== 0 ? ":".$smileys[1][$i] : "")."\n";
  }
  file_put_contents("../generateurs/_api/smileys.txt", trim($list));

  trigger_error("get_all() : ENDED", E_USER_NOTICE);

};



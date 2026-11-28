#!/usr/bin/php
<?php


$short=false;
if($argc === 2 && isset($argv[1]) && ($argv[1] === "short")){
  $NO_START_END_LOG=true;
  $short=true;
}


require_once("include.php");


//$DARK_BACKGROUND=true;


$message="Changement dans les smileys persos entre ";


// les dates

// commit spécifique : pour avoir la liste des commits :
//------------------------------------------------------
//git log -10 ../generateurs/_api/smileys.txt

// commit spécifique : changer log -2 à log -3 ou plus
//----------------------------------------------------
$command="git log -2 --format=%aI -- ../generateurs/_api/smileys.txt";

$dates=exec_command($command);

if(!$short) trigger_error("dates\n".print_r($dates, true), E_USER_NOTICE);

$last_date=french_date_from_iso($dates[0]);

if(!$short) trigger_error("last_date\n$last_date", E_USER_NOTICE);

// commit spécifique : changer $dates[1] à $dates[2] ou plus
//----------------------------------------------------------
$past_date=french_date_from_iso($dates[1]);

if(!$short) trigger_error("past_date\n$past_date", E_USER_NOTICE);

$message.="le $past_date et le $last_date\n\n";

if(!$short) trigger_error("message\n$message", E_USER_NOTICE);


// les changements dans les smileys

$command="git log --format=\"\" -p -1 -U0 --no-color -- ../generateurs/_api/smileys.txt".
        " | grep -v \"^@@\" | tail -n +5";

// commit spécifique : utiliser git diff <commit> :
//-------------------------------------------------
//$command="git diff -U0 --no-color <commit> -- ../generateurs/_api/smileys.txt | grep -v \"^@@\" | tail -n +5";

$smileys=exec_command($command);

if(!$short) trigger_error("smileys\n".print_r($smileys, true), E_USER_NOTICE);

if(!$short) trigger_error("smileys count\n".print_r(count($smileys), true), E_USER_NOTICE);


// changements ou pas ?

$changes=(count($smileys) !== 0);

if(!$short) trigger_error("changes\n".var_export($changes, true), E_USER_NOTICE);


// construction du message

if($changes){

  $sup=[];
  $add=[];
  foreach($smileys as $smiley){
    $type=substr($smiley, 0, 1);
    $smiley="[:".substr($smiley, 1)."]";
    if($type === "-"){
      $sup[$smiley]=$detail_url.rawurlencode($smiley);
    }else{
      $add[$smiley]=$detail_url.rawurlencode($smiley);
    }
  }
  $max_line=4;
  $nbsup=count($sup);
  $nbadd=count($add);
  if($nbsup > 0){
    if($nbsup > 1){
      $message.="$nbsup smileys supprimés :\n\n";
    }else{
      $message.="1 smiley supprimé :\n\n";
    }
    $cpt=0;
    foreach($sup as $s => $u){
      $message.="$s        ";
      if((++$cpt % $max_line) === 0){
        $message=trim($message)."\n\n";
      }
    }
    $message=trim($message)."\n\n";
  }
  if($nbsup > 0 && $nbadd > 0){
    $message.="\n";
  }
  if($nbadd > 0){
    if($nbadd > 1){
      $message.="$nbadd nouveaux smileys :\n\n";
    }else{
      $message.="1 nouveau smiley :\n\n";
    }
    $cpt=0;
    foreach($add as $s => $u){
      $message.="$s [url=$u]Détail[/url]        ";
      if((++$cpt % $max_line) === 0){
        $message=trim($message)."\n\n";
      }
    }
    $message=trim($message)."\n\n";
  }

}else{

  $message.="Aucun changement [:osweat]\n\n";

}

if(!$short) trigger_error("message\n$message", E_USER_NOTICE);


// le nombre de smileys persos total

$command="wc -l < ../generateurs/_api/smileys.txt | bc";

$nbsmileys=(int)exec_command($command)[0];

if(!$short) trigger_error("nbsmileys\n$nbsmileys", E_USER_NOTICE);

$message.=number_format($nbsmileys, 0, ",", "\u{2009}")." smileys persos au total";

if(!$short) trigger_error("message\n$message", E_USER_NOTICE);

echo "\n".$message."\n\n\n\n";



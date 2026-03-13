<?php

include "config.php";

$update = json_decode(file_get_contents("php://input"), true);

if(!$update) exit;

$message = $update["message"] ?? null;

if(!$message) exit;

$chat_id = $message["chat"]["id"];
$user_id = $message["from"]["id"];
$text = $message["text"] ?? "";

function send($chat_id,$text){
global $API;
file_get_contents($API."sendMessage?chat_id=".$chat_id."&text=".urlencode($text));
}

# ADMIN CHECK

if($user_id != $ADMIN_ID){
send($chat_id,"Access denied");
exit;
}

# START

if($text == "/start"){
send($chat_id,"Hosting Bot

Send index.html or index.php to host website.

Commands:
/sites
/delete sitename
/stats");
}

# FILE UPLOAD

if(isset($message["document"])){

$file = $message["document"];
$name = $file["file_name"];
$file_id = $file["file_id"];

if($name != "index.html" && $name != "index.php"){
send($chat_id,"Only index.html or index.php allowed");
exit;
}

file_put_contents("state.txt","wait_site");
file_put_contents("fileid.txt",$file_id);

send($chat_id,"Send site name");

}

# SITE NAME PROCESS

$state = file_exists("state.txt") ? file_get_contents("state.txt") : "";

if($state == "wait_site" && $text){

$file_id = file_get_contents("fileid.txt");

$file = json_decode(file_get_contents($API."getFile?file_id=".$file_id),true);

$file_path = $file["result"]["file_path"];

$download = "https://api.telegram.org/file/bot".$BOT_TOKEN."/".$file_path;

$site = strtolower($text);

$folder = "sites/".$site;

if(!is_dir($folder)){
mkdir($folder,0777,true);
}

$save = $folder."/index.html";

file_put_contents($save,file_get_contents($download));

$link = $BASE_URL."sites/".$site."/";

send($chat_id,"Site Hosted:

".$link);

unlink("state.txt");

}

# LIST SITES

if($text == "/sites"){

$sites = scandir("sites");

$list = "Sites:\n";

foreach($sites as $s){
if($s!="." && $s!=".."){
$list .= $s."\n";
}
}

send($chat_id,$list);

}

# DELETE SITE

if(strpos($text,"/delete") === 0){

$parts = explode(" ",$text);

$site = $parts[1] ?? "";

$folder = "sites/".$site;

if(is_dir($folder)){

array_map('unlink', glob("$folder/*"));
rmdir($folder);

send($chat_id,"Site deleted");

}else{

send($chat_id,"Site not found");

}

}

# STATS

if($text == "/stats"){

$count = count(glob("sites/*"));

send($chat_id,"Total Sites: ".$count);

}

?>
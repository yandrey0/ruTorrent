<?php

header('Content-type: application/json; charset=utf-8');
header("Expires: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store");

$j = [];

if (isset($_POST['ip']) && filter_var($_POST['ip'], FILTER_VALIDATE_IP)) {

 $j['ip'] = $_POST['ip'];

 exec('sudo -n bl a '.$j['ip'].' 2>&1', $j['o'], $j['r']);

}

echo json_encode($j, JSON_UNESCAPED_UNICODE);

<?php
$path = dirname(__FILE__) . '/../../core/';
include $path . "core_files.php";

$dbLink = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);

$idRequest = isset($_POST['idRequest']) ? $_POST['idRequest'] : 0;
$number    = isset($_POST['number']) ? $_POST['number'] : 0;

if($idRequest > 0 && $number > 0){
    $json = array();
    $rs   = new DataObj();
    $sql  = "SELECT scu.ID FROM sms_scheduler AS ss INNER JOIN sms_scheduler_users AS scu ON ss.ID=scu.ID_ORG WHERE scu.Telemovel='$number' AND ss.ID='$idRequest'";
    $rs->db_open($dbLink, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF()) {
        $sql = "UPDATE sms_scheduler_users SET Enviado='1' WHERE ID='{$rs->db_data['ID']}'";
        Runquery($db_link, $GLOBALS['DB_name'], $sql);
    }
    $rs->db_close();
}

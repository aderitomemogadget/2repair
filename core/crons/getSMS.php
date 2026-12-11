<?php
$path = dirname(__FILE__) . '/../../core/';
include $path . "core_files.php";

$dbLink = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);

$json = array();
$rs   = new DataObj();
$sql  = "SELECT ss.Texto, scu.Telemovel, ss.ID FROM sms_scheduler AS ss INNER JOIN sms_scheduler_users AS scu ON ss.ID=scu.ID_ORG WHERE scu.Enviado=0 AND ss.Data_Envio <= NOW() AND ss.Ativo=1 AND scu.Telemovel <> ''";
$rs->db_open($dbLink, $GLOBALS['DB_name'], $sql);
while (!$rs->EOF()) {
    $json[] = array(
        'id_request' => $rs->db_data['ID'],
        'msg'        => $rs->db_data['Texto'],
        'tel'        => $rs->db_data['Telemovel']
    );

    $rs->db_next();
}
$rs->db_close();

echo json_encode($json, JSON_PRETTY_PRINT);
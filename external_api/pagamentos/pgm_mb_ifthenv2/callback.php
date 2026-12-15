<?php
$body = "post = ".serialize($_POST)."\nget = ".serialize($_GET)."\nSERV = ".serialize($_SERVER)."\nreq = ".serialize($_REQUEST) ;
file_put_contents('logs/ifthen'.date('Y_m_d_h_i_s').'.txt', $body);

$path = dirname(__FILE__) . '/../../../core/';
require_once $path . 'core_files.php';

$chave = $_GET['chave'] ?? null;

if (is_string($chave) && $chave === 'i4rotcini05zgswq2gltgs2t8dyftbpssmzee5o0pfbdnz3jjo')
{
    $orderId = $_GET['orderId'] ?? null;
    if (!is_string($orderId) || !ctype_digit($orderId)) {
        http_response_code(400);
        return;
    }
    $orderNumber = (int) $orderId;
    if ($orderNumber < 1 || (string) $orderNumber !== ltrim($orderId, '0')) {
        http_response_code(400);
        return;
    }

    updateOrder($orderNumber);

}
else http_response_code(400);



function updateOrder($orderId)
{
    $dbConn = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $dbo    = new DataObj();
    $res    = false;
    $sql    = "SELECT ID FROM encomendas WHERE ID='$orderId' AND Encomenda_Paga=0 AND Data_Criacao > NOW() - INTERVAL 2 WEEK";
    $dbo->db_open($dbConn, $GLOBALS['DB_name'], $sql);
    if ( ! $dbo->EOF())
    {
        $enc_id=$dbo->db_data['ID'];
        $sql = "UPDATE encomendas SET Encomenda_Paga=1, Estado='3' WHERE ID='{$dbo->db_data['ID']}'";
        $res = Runquery($dbConn, $GLOBALS['DB_name'], $sql);
        update_encomendas_paga($enc_id);
        enviarEmailCliente($enc_id,'', 3);
    }
    $dbo->db_close();

    return $res;
}
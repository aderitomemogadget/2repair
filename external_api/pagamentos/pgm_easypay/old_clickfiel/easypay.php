<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$includes_path = "../includes/";

include $includes_path . "includes.inc.php";
include('pay.php');
$EasyPayAccountId = '8a025947-b32b-4a8d-8080-209d0e68a340';
$EasyPayAccountId = '7885de09-5880-426d-819b-0ad8419950e5';
$EasyPayApiKey = '0f674df2-b1e9-40ef-8eea-395ec24a9043';
$EasyPayApiKey = 'f61f136f-6ff7-4e37-9520-9f64e3cf7a07';;
$easyPay = new EasyPay2($EasyPayAccountId, $EasyPayApiKey, 0);


$hConn = OpenConnection($erp_Server, $erp_UserName, $erp_db_password);
$dados = new clsRecordset;
$dados2 = new clsRecordset;
$sql = "SELECT * FROM easypay_logs where ID_Encomenda='" . addslashes($_GET['t_key']) . "' ";
$dados->Open($hConn, $erp_DBName, $sql);

if ($_GET['s'] == 'err') {
    $cli_ID = return_user_id(Session::get('ss_user'), Session::get('ss_passwd'));
    if ($cli_ID > 0)
        echo "<script>window.open('https://www.clickfiel.pt/conta/encomendas','_top')</script>";
    else
        echo "<script>window.open('https://www.clickfiel.pt/','_top')</script>";
} elseif ($_GET['s'] == 'ok') {


    $x = $easyPay->getPay($dados->aFields['idPagamento']);
    
    $file = dirname(__FILE__) . '/../../files/importar/pencomendas_' . date('Y_m_d_h_') . uniqid('') . '.txt';
    file_put_contents($file, json_encode($x));
    
    if ($x['payment_status'] == 'paid') {
        $json = addslashes(json_encode($x));
        $sql = "update easypay_logs set Erros='$json',Estado='Pago' where ID='{$x['ID']}'";
        ExecQuery($hConn, $erp_DBName, $sql);

        $sql = "update encomendas set Estado=8 where ID='{$_GET['t_key']}'";
        ExecQuery($hConn, $erp_DBName, $sql);
        $cli_ID = return_user_id(Session::get('ss_user'), Session::get('ss_passwd'));
        if ($cli_ID > 0)
            echo "<script>window.open('https://www.clickfiel.pt/conta/encomendas','_top')</script>";
        else
            echo "<script>window.open('https://www.clickfiel.pt/','_top')</script>";
    } else {
        $json = addslashes(json_encode($x));
        $sql = "update easypay_logs set Erros='$json',Estado='Não aprovado' where ID='{$x['ID']}'";
        $dados->Open($hConn, $erp_DBName, $sql);
    }

//    echo "<script>window.open('https://www.clickfiel.pt/','_top')</script>";
}

//print_r($_GET);

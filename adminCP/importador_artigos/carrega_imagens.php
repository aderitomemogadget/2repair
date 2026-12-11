<?php
ini_set('max_execution_time','0');
ini_set('memory_limit','-1');
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(-1);
require_once ('settings.inc.php');
//require_once ('../layout/header.inc.php');
//require_once ('../layout/body.inc.php');

global $DB_host,$DB_user,$DB_pass,$DB_name,$key_apagar,$m_resumo,$from;
global $site_shell_url;


$path_dest = $site_shell_url."files/products/";

$db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
$rs = new DataObj;

$res = '';
$sql = "SELECT ID,Ref, fornecedor_importacao  FROM products";
$rs->db_open($db_link,$DB_name,$sql);
while(!$rs->EOF())
{
    $ID  = $rs->db_data['ID'];
    $Ref = $rs->db_data['Ref'];
    $url = $rs->db_data['fornecedor_importacao'];
    $order = 1;

    $path = pathinfo($url);
    if(isset($path['extension']) && ($path['extension'] == 'jpg' || $path['extension'] == 'png')) {
        $destino = $path_dest . $ID . "_" . $order . ".png";
die($destino);
        if (!copy($url, $destino)) {
            echo "Falha ao copiar $url...\n";
        }
        else {
            $sql = "INSERT INTO products_images (ID_ORG,img_ext,Ordem,URL_Source) VALUES (" . $ID . ",'png','1','{$url}')";
            $res = '';
            $res = Runquery($db_link, $DB_name, $sql);
        }
    }
    $rs->db_next();
}
$rs->db_close();
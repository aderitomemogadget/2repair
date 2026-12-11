<?php
	header('Content-Type: text/html; charset=utf-8');
	$includes_path = dirname( __FILE__ ).'/../core/';
	$path=$includes_path;

	include $includes_path.'core_files.php';

	ini_set('max_execution_time','60000');
	ini_set('max_input_time','60000');
	ini_set('memory_limit','-1');

	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(-1);


	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;
	$rs2=new DataObj;

	$Separador=';';


	
	global $site_http_url,$DB_host,$DB_user,$DB_pass,$DB_name;
    $rs=new DataObj;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);

    $sql = 'SELECT * FROM `products_lang`';
    $rs->db_open($db_link,$DB_name,$sql);
    while(!$rs->EOF())
    {
        $ID=$rs->db_data["ID"];
        $Texto1=$rs->db_data["Texto1"];
        $Texto1=stripslashes($Texto1);
        $Texto1=html_entity_decode($Texto1);
        $Texto1=addslashes($Texto1);




        $sql = "UPDATE products_lang set Texto1='$Texto1' WHERE ID = $ID ";
        echo "*";
        $res=Runquery($db_link,$DB_name,$sql);


        $rs->db_next();

    }
    $rs->db_close();



?>
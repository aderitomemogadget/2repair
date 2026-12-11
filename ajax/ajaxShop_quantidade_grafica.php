<?php
	$path=dirname( __FILE__ ) . '/../core/';
	include $path . 'core_files.php';

	/*$path=dirname( __FILE__ ) . '/../layout/grafica_online/code/';
	require_once $path .'produto.php';*/

	error_reporting(E_ALL);
	ini_set('display_errors',0);

	$return='';
	if(isset($_POST['codes']) && $_POST['codes'] != '' && isset($_POST['prodid']) && intval($_POST['prodid']) > 0 )
	{
		global $DB_host,$DB_user,$DB_pass,$DB_name;
		$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$combo=";".str_replace("|",";", $_POST['codes']);
		$return.=print(filtros_quantidade($_POST['prodid'],$combo,$_POST['servicos'],$_POST['multiple'],$_POST['qnt'],$_POST['tempo'],$_POST['alt'],$_POST['lar']));
	}
	return $return;
?>
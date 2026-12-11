<?php
if(isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__ ) exit();

$config=array();
if(isset($_GET['code']) && $_GET['code'] == 'memogadget')
{
	$path=dirname( __FILE__ ) . '/../../core/';
	require_once $path.'settings.php';
	require_once $path.'db_engine.php';
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
	global $site_http_url,$DB_host,$DB_user,$DB_pass,$DB_name,$site_shell_url;
	$rs=new DataObj;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);

	$config['SYS_SERVER']='SageSQL';
	$config['SYS_USER']='sa';
	$config['SYS_PASSWORD']='sage2008+';
	$config['SYS_DATABASE']='';

	$sql='SELECT MAX(Data) AS LAST_SYNC FROM sync_history WHERE Estado=1';
	$rs->db_open($db_link, $DB_name, $sql);
	if(!$rs->EOF())
	{
		if($rs->db_data['LAST_SYNC'] != NULL)
		{
			$config['LAST_SYNC']=$rs->db_data['LAST_SYNC'];
		}
	}
	$rs->db_close();

	$config['PRODUCT']=array('ItemID', 'AverageCostPrice', 'AvailableQty', 'Description', 'FamilyID', 'FDescription', 'Level', 'ParentDescription', 'ParentID', 'UnitPrice', 'TaxIncludedPrice');
}
echo json_encode($config);
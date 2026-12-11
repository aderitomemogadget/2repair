<?php
die();


	header('Content-Type: text/html; charset=utf-8');
	$includes_path = dirname( __FILE__ ).'/../core/';
	$path=$includes_path;

	include $includes_path.'core_files.php';

	ini_set('max_execution_time','60000');
	ini_set('max_input_time','60000');
	ini_set('memory_limit','-1');

	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(0);


	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;
	$rs2=new DataObj;

	$t=0;
	$sql="SELECT * FROM products_objs order by obj_type_id ASC";
	$rs->db_open($db_link,$DB_name,$sql);
    while(!$rs->EOF())
    {
    	$t++;
       	$obj_id=$rs->db_data['obj_id'];
		$obj_type_id=$rs->db_data['obj_type_id'];
		$obj_val2=$rs->db_data['obj_val2'];

		$sql="DELETE FROM products_objs WHERE obj_id <> '$obj_id' AND obj_type_id='$obj_type_id' AND obj_val2='$obj_val2'";
		echo $sql."<br>";
		$res = Runquery($db_link,$GLOBALS['DB_name'],$sql);

        $rs->db_next();
    }
    $rs->db_close();

?>	
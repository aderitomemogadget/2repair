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
	error_reporting(0);


	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;
	$rs2=new DataObj;

	$t=0;
	$sql="SELECT count( * ) num, Ref_Ean FROM products where Aproved=1 AND Ref_Ean != '' GROUP BY Ref_Ean HAVING num >1";
	$rs->db_open($db_link,$DB_name,$sql);
    while(!$rs->EOF())
    {
    	$t++;
       	$ID=$rs->db_data['ID'];
		$Ref_Ean=$rs->db_data['Ref_Ean'];
		$Total=$rs->db_data['num'];

		echo $Ref_Ean."-- $Total <br>";


		$sql="SELECT * FROM products where Ref_Ean = '".$Ref_Ean."' ORDER BY ID ASC";
		$rs2->db_open($db_link,$DB_name,$sql);
		$i=0;
		while(!$rs2->EOF())
    	{
    		$IDb=$rs2->db_data['ID'];
    		if($i==0)echo "Manter ID: ".$IDb."<br>";
    		if($i>0)
    		{
    			echo "Remover ID: ".$IDb."<br>";

    			echo $sql='DELETE FROM products_lang WHERE ID_PAI="'.$IDb.'"';
				$res = Runquery($db_link,$GLOBALS['DB_name'],$sql);
				echo $sql='DELETE FROM products WHERE ID="'.$IDb.'"';
				$res = Runquery($db_link,$GLOBALS['DB_name'],$sql);
			}

    		$rs2->db_next();
    		$i++;
    	}
    	$rs2->db_close();

    	echo "<hr>";



        $rs->db_next();
    }
    $rs->db_close();
	echo "TOTAL: $t";

echo "<hr>";



	$t=0;
	$sql="SELECT count( * ) num, Ref FROM products where Aproved=1 AND Ref != '' AND Ref_Ean = '' GROUP BY Ref HAVING num >1";
	$rs->db_open($db_link,$DB_name,$sql);
    while(!$rs->EOF())
    {
    	$t++;
       	$ID=$rs->db_data['ID'];
		$Ref=$rs->db_data['Ref'];
		$Total=$rs->db_data['num'];

		echo $Ref."-- $Total <br>";


		$sql="SELECT * FROM products where Ref = '".$Ref."' ORDER BY ID ASC";
		$rs2->db_open($db_link,$DB_name,$sql);
		$i=0;
		while(!$rs2->EOF())
    	{
    		$IDb=$rs2->db_data['ID'];
    		if($i==0)echo "Manter ID: ".$IDb."<br>";
    		if($i>0)
    		{
    			echo "Remover ID: ".$IDb."<br>";

    			echo $sql='DELETE FROM products_lang WHERE ID_PAI="'.$IDb.'"';
				//$res = Runquery($db_link,$GLOBALS['DB_name'],$sql);
				echo $sql='DELETE FROM products WHERE ID="'.$IDb.'"';
				//$res = Runquery($db_link,$GLOBALS['DB_name'],$sql);
			}

    		$rs2->db_next();
    		$i++;
    	}
    	$rs2->db_close();

    	echo "<hr>";



        $rs->db_next();
    }
    $rs->db_close();
	echo "TOTAL: $t";

?>	
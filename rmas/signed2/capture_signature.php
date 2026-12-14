<?php

ini_set('max_execution_time','60000');
	ini_set('max_input_time','60000');
	ini_set('memory_limit','-1');
	set_time_limit(0);
	$path = '../../core/';
	include $path.'core_files.php';
	


$rma = intval($_GET['rma']);
require_once 'signature-to-image.php';
$json = $_POST['output'];
$img = sigJsonToImage($json);
ob_start(); // start output buffer
imagepng($img); // output image data to buffer
imagedestroy($img);
// create Data URI for a PNG image, using the binary image
// data captured from the output buffer
$dataURI = 'data:image/png;base64,'.base64_encode(ob_get_clean());

// echo HTML img element using that Data URI, somewhere on the page
//echo 'rma:'.$rma;
//echo '<img src="'.$dataURI.'">';


if($rma>0 && $dataURI)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name;
	$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);

	$sql = 'UPDATE rmas SET signed2="'.$dataURI.'",signed2_date="'.date("Y-m-d").'" WHERE ID='.$rma;
	Runquery($db_link, $DB_name, $sql);
	echo '<script>window.open("index.php?rma='.$rma.'","_self")</script>';
}

?>
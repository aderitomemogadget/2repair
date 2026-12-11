<?php
	$path=dirname( __FILE__ ) . '/../core/';
	include $path . 'core_files.php';

	/*$path=dirname( __FILE__ ) . '/../layout/grafica_online/code/';
	require_once $path .'produto.php';*/

	error_reporting(E_ALL);
	ini_set('display_errors',0);

	//$return='';
	if(isset($_POST['tempo']) && $_POST['tempo'] != '' )
	{
			$return=print(tempo_realizacao($_POST['tempo']));
	}
	return $return;
?>
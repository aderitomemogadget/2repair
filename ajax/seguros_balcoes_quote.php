<?php
	set_time_limit(0);
	$path = dirname( __FILE__ ).'/../core/';
	require_once $path.'core_files.php';


	$x_op0 = clean_var_api($_POST['m_op0']);//balcao
	$x_op1 = clean_var_api($_POST['m_op1']);
	$x_op2 = clean_var_api($_POST['m_op2']);
	$x_op3 = clean_var_api($_POST['m_op3']);


	$sql='SELECT pontos_mapa2.ID,pontos_mapa2_lang.Nome FROM pontos_mapa2 inner join pontos_mapa2_lang ON pontos_mapa2_lang.ID_PAI=pontos_mapa2.ID WHERE ID_PAI='.$x_op0.' AND Lang = "'.$GLOBALS['site_lang'].'"';
	$rs2=new DataObj;
	$db_link=db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
	$rs2->db_open($db_link, $GLOBALS['DB_name'], $sql);
	if(!$rs2->EOF())
	{
		$nome_balcao = $rs2->db_data['Nome'];
	}
	$rs2->db_close();


	$x_op4=$_SESSION['seguros_op0'];
	$x_op5=$_SESSION['seguros_op1'];
	$x_op6=$_SESSION['seguros_op2'];
	$x_op7=$_SESSION['seguros_op3'];
	$x_op8=$_SESSION['seguros_op4'];
	$x_op9=$_SESSION['seguros_op10'];
	$x_idades=$_SESSION['seguros_idades'];


	$body = array
	(
		'[nome]'         	=> $x_op6,
		'[email]'         	=> $x_op7,
		'[telemovel]' 		=> $x_op8,
		'[nif]' 			=> $x_op5,
		'[balcao]' 			=> $nome_balcao,
		'[simulacaoid]' 	=> $x_op1,
		'[seguroid]' 		=> $x_op3,
		'[fraccionamento]' 	=> $x_op2,
		'[idades]' 			=> $x_idades
	);
	$message = template_email(13,$body);

	send_email('apoiocliente@planicare.pt',$message['subject'],$message['body']);



	echo 'ok';

	function clean_var_api($variable)
	{
	    $variable = stripslashes(strip_tags(trim(rtrim($variable))));
	    $variable = addslashes($variable);
	    return $variable;
	}
?>
<?php
	set_time_limit(0);
	$path = dirname( __FILE__ ).'/../core/';
	require_once $path.'core_files.php';


	$x_op1 = clean_var_api($_POST['m_op1']);
	$x_op2 = clean_var_api($_POST['m_op2']);
	$x_op3 = clean_var_api($_POST['m_op3']);
	$x_op4 = clean_var_api($_POST['m_op4']);
	$x_op5 = clean_var_api($_POST['m_op5']);

	$x_op6=$_SESSION['seguros_op0'];
	$x_op7=$_SESSION['seguros_op1'];
	$x_op8=$_SESSION['seguros_op2'];
	$x_op9=$_SESSION['seguros_op3'];
	$x_op10=$_SESSION['seguros_op4'];
	$x_op11=$_SESSION['seguros_op10'];
	$x_idades=$_SESSION['seguros_idades'];


	$body = array
	(
		'[nome2]'         	=> $x_op1,
		'[tel]'         	=> $x_op2,

		'[nome]'         	=> $x_op8,
		'[email]'         	=> $x_op9,
		'[telemovel]' 		=> $x_op10,
		'[nif]' 			=> $x_op7,

		'[balcao]' 			=> $nome_balcao,
		'[simulacaoid]' 	=> $x_op3,
		'[seguroid]' 		=> $x_op5,
		'[fraccionamento]' 	=> $x_op4,
		'[idades]' 			=> $x_idades
	);
	$message = template_email(14,$body);

	send_email('apoiocliente@planicare.pt',$message['subject'],$message['body']);

	echo 'ok';

	function clean_var_api($variable)
	{
	    $variable = stripslashes(strip_tags(trim(rtrim($variable))));
	    $variable = addslashes($variable);
	    return $variable;
	}
?>
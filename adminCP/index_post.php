<?php
$path='../core/';
include $path.'core_files.php';
include $path.'admin_globals.php';
global $user_cliente;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
$token = isset($_POST['seguranca_token']) ? $_POST['seguranca_token'] : null;
if (!seguranca_limitar_acesso('admin_login', 10) || !seguranca_validar_token('admin_login', $token)) {
    header('Location: index.php?show_erro=3');
    exit;
}
$x_login = isset($_POST['login']) && is_string($_POST['login']) ? trim($_POST['login']) : '';
$password = isset($_POST['password']) && is_string($_POST['password']) ? trim($_POST['password']) : '';

if ($x_login === '' || $password === '') {
    header('Location: index.php?show_erro=3');
    exit;
}

global $DB_host,$DB_user,$DB_pass,$DB_name;
$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
$logins_rs=new DataObj;
$logins_rs->db_open($db_link,$DB_name,"SELECT * FROM logins WHERE MD5(username)='".md5($x_login)."'");
if(!$logins_rs->EOF())
{


	if($logins_rs->db_data['estado']==0)echo '<script>window.open("index.php?show_erro=3","_self")</script>';
	else
	{
		$res=Runquery($db_link,$DB_name,"UPDATE logins SET failed_attempts=failed_attempts+1 WHERE ID=".$logins_rs->db_data['ID']);
		if($password)
		{

			if(encripta($password)==$logins_rs->db_data['password'])
			{
				session_regenerate_id(true);
				unset($_SESSION['seguranca_tokens']['admin_login']);
				$_SESSION['ss_admin'] = 1;
				$_SESSION['ss_admin_id'] = $logins_rs->db_data['ID'];
				$_SESSION['ss_admin_user'] = $x_login;
				$_SESSION['ss_admin_passwd'] = $logins_rs->db_data['password'];
				$_SESSION['ss_admin_perm'] = $logins_rs->db_data['Grupo_ID'];

				$res=Runquery($db_link,$DB_name,"UPDATE logins SET failed_attempts=0 WHERE ID=".$logins_rs->db_data['ID']);
				echo '<script>window.open("index.php","_self")</script>';
			}
			else
			{
				$admin_passwd="";
				$logins_rs->db_close();
				echo '<script>window.open("index.php?show_erro=3","_self")</script>';
			}
			$logins_rs->db_close();
		}
		else
		{
			$logins_rs->db_close();
			echo '<script>window.open("index.php?show_erro=2","_self")</script>';
		}
	}
}
else
{
	$logins_rs->db_close();
	echo '<script>window.open("index.php?show_erro=3","_self")</script>';
}
?>

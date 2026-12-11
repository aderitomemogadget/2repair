<?php
	$path='../core/';
	include $path.'core_files.php';
	global $admin_id,$ss_token;
	$admin_login_token = seguranca_token('admin_login');
	if($admin_id) include $path.'admin_globals.php';
	/*if(!$admin_id && !$ss_token)
	{
		global $DB_host,$DB_user,$DB_pass,$DB_name;
		$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$rs=new DataObj;

		get_cookie(chave_login);
		if($chave_login)
		{
			$sql="SELECT * FROM logins WHERE chave_login='$chave_login'";
			$hRes=$rs->db_open($db_link,$DB_name,$sql);
			if(!$rs->EOF())
			{
				$admin_id=$rs->db_data["ID"];
				$admin_user=$rs->db_data["username"];
				$admin_passwd=$rs->db_data["password"];
				$ss_token=uniqid();
				$rs->db_close();
				// if(!substr_count($referer,"index.php")  && !substr_count($referer,"logout.php") && $referer)echo'<meta http-equiv="refresh" content="0; URL='.$referer.'">';
				// else echo '<meta http-equiv="refresh" content="0; URL=index.php">';
			}
			$rs->db_close();
		}
	}*/
	if(!$admin_id)
	{
		// global $referer;
		echo comprime('<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
        <html xmlns="http://www.w3.org/1999/xhtml">
        <title>ADMIN</title>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <link rel="stylesheet" type="text/css" href="./admin_estilos.css"/>
		<link rel="stylesheet" href="layout/validationEngine.jquery.css" type="text/css" media="screen"  />
		<link rel="stylesheet" href="layout/login.css" type="text/css" media="screen"  />
		<script type="text/javascript" src="layout/jquery.min.js"></script>
	    <script src="layout/jquery.validationEngine.js" type="text/javascript" charset="utf-8"></script>
    	<script src="layout/jquery.validationEngine-en.js" type="text/javascript" charset="utf-8"></script>
		<script>
            jQuery(document).ready(function(){jQuery("#frm_login").validationEngine();});
	    </script>
        <style>body{background:#d9e0e7;</style>
        </head>
        <body onLoad="document.frm_login.login.focus();">
        <div style="padding-top:100px;text-align:center"><img style="max-width:300px" src="layout/logo.png" /></div>
        <br />
            <div>
                    <table align="center" border=0 cellpadding=0 cellspacing=0 style="background-color:#2d353c;width:100%">
                    <tr>
                        <td valign="top">
                        	<div id="formContainer">
								<form name="frm_login" id="frm_login" method="POST" action="index_post.php" enctype="application/x-www-form-urlencoded">
                                    <input type="hidden" name="seguranca_token" value="'.$admin_login_token.'" />
									<div style="padding-top:40px" class="m-b-20"><input class="form-control inverse-mode no-border" type="text" name="login" id="loginEmail" placeholder="Username" autocomplete="off" /></div>
									<div class="m-b-20"><input class="form-control inverse-mode no-border"  type="password" name="password" id="loginPass" placeholder="Password" autocomplete="off" /></div>
									<div class="login-buttons"><input class="form-control btn btn-success btn-block btn-lg" style="width:312px;height:43px;font-size:16px" type="submit" name="submit" value="Login" /></div>
								</form>
							</div>
						</td>
					</tr>
					</table>');

				if(isset($_GET['show_erro']) && $_GET['show_erro'] > 0)
				{
					if($_GET['show_erro']==1) $msg = write_lang('key_utilizador_inexistente','Utilizador errado ou inexistente!'); // Utililizador inexistente
					elseif($_GET['show_erro']==2) $msg = write_lang('key_password_errada','Passord Errada!'); // Password errada
					elseif($_GET['show_erro']==3) $msg = write_lang('key_password_errada','Passord Errada!'); // Password errada

					echo comprime('<div class="master"><div class="error"><div class="image"><img src="./layout/Warning.png" border="" alt="" /></div><div class="msg"><div>'.$msg.'</div></div></div></div>');
				}
                echo comprime('</div>
            </div>');
			if(isset($_GET['show_erro']) && $_GET['show_erro'] > 0)
			{
				echo comprime('<script>
				$(document).ready(function()
				{
					$(".error").slideDown("slow");
				});
				</script>');
			}
       echo comprime('</body></html>');
	}
	else
	{
		include "layout/header.inc.php";
		include "layout/body.inc.php";
	?>
	<table class="t3" align="center" border=0 cellpadding=0 cellspacing=0>
	<tr>
		<td valign="top" align="left"><?
			include "tasks.php";
			?>
		</td>
	</tr>
	</table>
	</form><?
		include 'layout/bottom.inc.php';
	}?>

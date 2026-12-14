<? 
	$path='../core/';
	include $path.'core_files.php';
	global $admin_id,$ss_token;
	if($admin_id) include $path.'admin_globals.php';

	if(!$admin_id && !$ss_token)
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
			}
			$rs->db_close();
		}
	}
	if(!$admin_id && !$ss_token)
	{
		echo comprime('<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
        <html xmlns="http://www.w3.org/1999/xhtml">
        <title>ADMIN</title>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <link rel="stylesheet" type="text/css" href="'.$site_http_url.'rmas/admin_estilos.css"/>
		
		<link rel="stylesheet" href="layout/validationEngine.jquery.css" type="text/css" media="screen"  />
		<link rel="stylesheet" href="layout/login.css" type="text/css" media="screen"  />
		<script type="text/javascript" src="layout/jquery.min.js"></script>
	    <script src="layout/jquery.validationEngine.js" type="text/javascript" charset="utf-8"></script>
    	<script src="layout/jquery.validationEngine-en.js" type="text/javascript" charset="utf-8"></script>
		<script>
            jQuery(document).ready(function(){jQuery("#frm_login").validationEngine();});
	    </script>
        <style>body{background:#000000;</style>
        </head>
        <body onLoad="document.frm_login.login.focus();">
        <div style="padding-top:100px;text-align:center"><img src="layout/logo.png" /></div>
        <br />
            <div>
                    <table align="center" border=0 cellpadding=0 cellspacing=0>
                    <tr>
                        <td valign="top">
                            <table width="288px" border=0 cellspacing=0 cellpadding="4" align="center">
                            <tr> 
                                <td valign="top" align="left">
                                	<div id="formContainer">
										<form name="frm_login" id="frm_login" method="POST" action="'.$site_http_url.'rmas/index_post.php" enctype="application/x-www-form-urlencoded">
											<input type="text" name="login" id="loginEmail" placeholder="Login" value="" autocomplete="off" />
											<input type="password" name="password" id="loginPass" placeholder="Password" value="" autocomplete="off" />
											<input type="submit" name="submit" value="Login" />
										</form>
									</div>
								</td>
							</tr>
							</table></td>
					</tr>
					</table>');
				if(isset($_GET['show_erro']) && $_GET['show_erro'] > 0)
				{
					if($_GET['show_erro']==1) $msg = write_lang('key_utilizador_inexistente','Utilizador errado ou inexistente!'); // Utililizador inexistente
					elseif($_GET['show_erro']==2) $msg = write_lang('key_password_errada','Passord Errada!'); // Password errada
					elseif($_GET['show_erro']==3) $msg = write_lang('key_password_errada','Passord Errada!'); // Password errada
					echo comprime('<div class="master"><div class="error"><div class="image"><img src="'.$site_http_url.'rmas/layout/Warning.png" border="" alt="" /></div><div class="msg"><div>'.$msg.'</div></div></div></div>');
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
			include "layout/menus.inc.php";
			include "tasks.php";
			?>
		</td>
	</tr>
	</table>
	</form><?
		include 'layout/bottom.inc.php';
	}?>
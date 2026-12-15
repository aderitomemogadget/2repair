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
		require_once __DIR__.'/../core/2repair_access.inc.php';
		render2repairAccess('adminCP', 'index_post.php', $admin_login_token);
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

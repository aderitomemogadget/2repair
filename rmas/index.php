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
	
		get_cookie('chave_login');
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
		$rma_login_token = seguranca_token('rma_login');
		require_once __DIR__.'/../core/2repair_access.inc.php';
		render2repairAccess('rmas', $site_http_url.'rmas/index_post.php', $rma_login_token);
	}
	else
	{
		include "layout/header.inc.php";	
		$rma_home_css = '<link rel="stylesheet" href="layout/rma-home.css?v='.filemtime(__DIR__.'/layout/rma-home.css').'" media="screen" />';
		echo $rma_home_css;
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
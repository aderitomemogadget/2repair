<?
	$path='../core/';
	include $path.'core_files.php';
	include $path.'admin_globals.php';
	$admin_id=0;
	session_destroy();
	delete_cookie(chave_login);
?>
<HTML>
	<HEAD>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
</HEAD>
	<BODY>
	<script language="JavaScript">
		open("../index.php",target="_top");
	</script>
</BODY>
</HTML>
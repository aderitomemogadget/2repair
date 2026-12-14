<?php
echo ('<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<title>ADMIN</title>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="copyright" content="memogadget.com">
<meta name="owner" content="memogadget.com 1 ilimited license to repair.pt">
<link rel="stylesheet" type="text/css" href="'.$GLOBALS['site_http_url'].'rmas/admin_estilos.css" />
'.(substr_count($_SERVER['SCRIPT_FILENAME'], 'index.php') ? '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,700">' : '').'
'.(substr_count($_SERVER['SCRIPT_FILENAME'], 'index.php') ? '<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'rmas/layout/css/bootstrap.min.css">' : '').'
'.(substr_count($_SERVER['SCRIPT_FILENAME'], 'index.php') ? '<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'rmas/layout/css/style.default.css" id="theme-stylesheet">' : '').'
'.(substr_count($_SERVER['SCRIPT_FILENAME'], 'index.php') ? '<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'rmas/layout/css/custom.css">' : '').'
'.(substr_count($_SERVER['SCRIPT_FILENAME'], 'index.php') ? '<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'rmas/myfontastic/icons.css">' : '').'

<style type="text/css">
	.menutitle{cursor:pointer;margin:0px;width:100%;padding:0px}
	.subm{margin:0px;padding:0px; position:relative}
</style>

<script type="text/javascript">

if(document.getElementById){document.write(\'<style type="text/css">\');document.write(\'.subm{display:none;}\');document.write(\'</style>\')}

function SwitchMenu(obj){if(document.getElementById){var el=document.getElementById(obj);var ar=document.getElementById("md").getElementsByTagName("span");if(el.style.display!="block"){for(var i=0;i<ar.length;i++){if(ar[i].className=="subm")ar[i].style.display="none";}el.style.display="block";}else el.style.display="none";}}

function makeSelection(selObj,campo)
{
	selObj2=document.getElementById(selObj);
	if(selObj2.checked==true)for(i=0; i<eval("document."+campo+".elements.length");i++){if(eval("document."+campo+".elements[i].name.charAt(0)")+eval("document."+campo+".elements[i].name.charAt(1)")+eval("document."+campo+".elements[i].name.charAt(2)")+eval("document."+campo+".elements[i].name.charAt(3)")=="chk_") eval("document."+campo+".elements[i].checked=true");}
	if(selObj2.checked==false)for(i=0; i<eval("document."+campo+".elements.length");i++){if(eval("document."+campo+".elements[i].name.charAt(0)")+eval("document."+campo+".elements[i].name.charAt(1)")+eval("document."+campo+".elements[i].name.charAt(2)")+eval("document."+campo+".elements[i].name.charAt(3)")=="chk_") eval("document."+campo+".elements[i].checked=false");}
}

function checkFields(){if(document.lista_paginas.flag.value==1){var r=confirm("Confirma que pretende remover todas as paginas seleccionadas?");if(r==true) return true;else return false;}return true;}


	function load(url){
		try{var ajax=new ActiveXObject("Microsoft.XMLHTTP");}catch(e){try{var ajax=new ActiveXObject("Msxml2.XMLHTTP");}catch(ex){try{var ajax=new XMLHttpRequest();}catch(exc){alert("Browser not accept Ajax");ajax=null;}}}
	if(ajax){
		ajax.open("GET",url,true);
		ajax.setRequestHeader("Content-Type","application/x-www-form-urlencoded");
		ajax.onreadystatechange=function()
		{
			if(ajax.readyState==4)
			{
				var texto=ajax.responseText;texto=texto.replace(/\+/g," ");
				texto=unescape(texto);
				var brokenstring=texto.split(";");
				setTimeout("load(\''.$GLOBALS['site_http_url'].'rmas/rmas/keepalive.php\');",1000*15);
			}
		}
		ajax.send(null);
		}
	}
	setTimeout("load(\''.$GLOBALS['site_http_url'].'rmas/rmas/keepalive.php\');",1000*15);


</script>
<script language="JavaScript" src="'.$GLOBALS['site_http_url'].'core/admin_global.js"></script>
<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'external_api/jquery-ui-1.10.3.css" />
<link rel="stylesheet" media="all" type="text/css" href="'.$GLOBALS['site_http_url'].'external_api/datepicker/jquery-ui-timepicker-addon.css" />

<script src='.$GLOBALS['site_http_url'].'rmas/layout/js/jquery-1.12.3.min.js?dp='.dumpcache.'"></script>
<script src="'.$GLOBALS['site_http_url'].'rmas/layout/js/jquery-migrate-1.3.0.min.js?dp='.dumpcache.'"></script>



<script type="text/javascript" src="'.$GLOBALS['site_http_url'].'external_api/jquery-ui-1.10.3.js"></script>
<script type="text/javascript" src="'.$GLOBALS['site_http_url'].'external_api/datepicker/jquery-ui-timepicker-addon.js"></script>
<script type="text/javascript" src="'.$GLOBALS['site_http_url'].'external_api/datepicker/jquery-ui-sliderAccess.js"></script>
<script type="text/javascript" src="'.$GLOBALS['site_http_url'].'external_api/datepicker/localization/jquery-ui-timepicker-en.js"></script>
<script type="text/javascript" src="'.$GLOBALS['site_http_url'].'external_api/jquery.easing.1.3.js"></script>
<script type="text/javascript" src="'.$GLOBALS['site_http_url'].'external_api/reveal/jquery.fancybox.js"></script>
<link rel="stylesheet" type="text/css" href="'.$GLOBALS['site_http_url'].'external_api/reveal/jquery.fancybox.css" media="screen" />
<script language="JavaScript" src="'.$GLOBALS['site_http_url'].'rmas/sa.js"></script>
<link rel="stylesheet" type="text/css" href="'.$GLOBALS['site_http_url'].'rmas/sa.css" media="screen" /><link rel="stylesheet" type="text/css" href="'.$GLOBALS['site_http_url'].'rmas/layout/choosen/chosen.css?dp='.dumpacache.'>" />');

if(!defined('PROJETO')) define('PROJETO', 'Repair');

// Layout RMA: camada exclusivamente visual; versao anterior em propostas/rmas/backup.
echo '<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'rmas/layout/rma-theme.css?v=20261214-1">
<script src="'.$GLOBALS['site_http_url'].'rmas/layout/rma-theme.js?v=20261214-1" defer></script>';

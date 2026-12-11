<?
	header('Content-Type: text/html; charset=utf-8');
	set_time_limit(0);
	ini_set('memory_limit','500M');
	$gera_lingua='pt';
	$filtro_ordem='';
	$pagina='';
	$ss_pagina='';
	$path='../core/';
	require_once $path."core_files.php";


$origem="../files/products/";
$counter=0;
$ima="";
if ($dh = opendir($origem))
{
	while (($file = readdir($dh)) !== false)
	{
	  	$ext='';
	  	$size='';
	  	$src='';
	    switch (filetype("$origem/$file")) 
	    {
			case "file":
				$ext=substr($file,strlen($file)-3, 3);
				if($ext=="jpg" || $ext=="JPG" || $ext=="png" || $ext=="PNG" || $ext=="gif" || $ext=="GIF")
				{

					$src="$origem$file";
					$size = filesize ( $src );

					echo "$src  = $size \n";

					if($size < 500) 
					{
						unlink ($src);
					}
				}
			break;
		}
	}
}

?>
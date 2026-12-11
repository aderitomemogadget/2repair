<?php

	die();

	header('Content-Type: text/html; charset=utf-8');
	$includes_path = dirname( __FILE__ ).'/../core/';
	$path=$includes_path;

	include $includes_path.'core_files.php';

	ini_set('max_execution_time','60000');
	ini_set('max_input_time','60000');
	ini_set('memory_limit','-1');

	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(-1);


	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;
	$rs2=new DataObj;

	$Separador=';';



	foreach (glob("/var/www/html/utils/*.csv",GLOB_NOSORT) as $filename)
	{
	    $arr_ficheiros[$i] = $filename;
	    $i++;
	}


	$t=$i;
	$i=0;
	while($i<$t)
	{
	    $ficheiro = $arr_ficheiros[$i];


	    $fp2 = fopen($ficheiro, "r");

	    $fim=0;
        while(!$fim)
        {
            $linha = fgetcsv($fp2, '',$Separador);
            if($linha != '')
            {
                $Ref                     = $linha[1];
                $Designacao              = $linha[2];
                $Descricao               = $linha[3];
                $PVP                     = $linha[4];
                $PrecoTipo               = $linha[5];
                $Stock                   = $linha[6];
                $IMG                     = $linha[7];

                cria_atualiza_produtos($Ref,$Designacao,$Descricao,$PVP,$PrecoTipo,$Stock,$IMG);
            }
            else $fim=1;
        }
        fclose($fp2);

	    $i++;
	}


function cria_atualiza_produtos($Ref='',$Designacao='',$Descricao='',$PVP=0,$PrecoTipo='1',$Stock=0,$IMG='')
{
    global $site_http_url,$DB_host,$DB_user,$DB_pass,$DB_name;
    $rs=new DataObj;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);

    $sql = 'SELECT * FROM products WHERE Ref = "'.$Ref.'"';
    $rs->db_open($db_link,$DB_name,$sql);
    if(!$rs->EOF())
    {
        $PROD_ID=$rs->db_data["ID"];
        $sql = "UPDATE products_lang set Cabecalho='$Designacao' WHERE ID_PAI = $PROD_ID ";
        $res=Runquery($db_link,$DB_name,$sql);

        $sql = "UPDATE products_objs set obj_iva='23',obj_pvp='$PVP' WHERE obj_type_id = $PROD_ID ";
        $res=Runquery($db_link,$DB_name,$sql);

        $sql = "UPDATE products set Carrinho='1' WHERE ID = $PROD_ID ";
        $res=Runquery($db_link,$DB_name,$sql);

   		if($IMG != '') insere_foto($PROD_ID,$IMG,1);
    }
    $rs->db_close();
}

function get_web_file($url='')
{
	$ch = curl_init();
	$timeout = 5;
	curl_setopt($ch, CURLOPT_URL,$url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT,$timeout);
	$data = curl_exec($ch);
	if (curl_errno($ch))
	{
    	$error_msg = curl_error($ch);
    	var_dump($error_msg);
	}
	curl_close($ch);
	return $data;
}

function insere_foto($PROD_ID,$IMG='',$Ordem=1)
{
	$IMG_name=str_replace('https://stagexito.com/client/stagexito/temp/','',$IMG);
	if($IMG_name=='')return;

	$path_origem = '/var/www/html/files/importar/imagens/';
	$path_destino = '/var/www/html/files/products/';

	$img_ext='png';
	$file_destino = $path_destino.$PROD_ID.'_'.$Ordem.'.'.$img_ext;

	if(!file_exists($file_destino))
	{
		$file = get_web_file($IMG);
		file_put_contents($file_destino,$file);


		global $DB_host,$DB_user,$DB_pass,$DB_name,$img_path;
		$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$rs=new DataObj;

		$sql="SELECT img_ext FROM products_images WHERE ID_ORG='".$PROD_ID."' and Ordem='".$Ordem."' order by Ordem";
		$rs->db_open($db_link,$DB_name,$sql);
		if(!$rs->EOF())
		{
			//já tem imagem				
			$sql='UPDATE products_images SET img_ext="'.$img_ext.'" WHERE ID_ORG="'.$PROD_ID.'"  and Ordem="'.$Ordem.'"';
			$res=Runquery($db_link,$DB_name,$sql);
		}
		else
		{
			//Copia a imagem
			copia_segura($path_origem.$IMG,$path_destino.$PROD_ID.'_'.$Ordem.'.'.$img_ext);
			//nova imagem
			$sql='INSERT INTO products_images(ID_ORG,URL_Source,img_ext,Ordem) VALUES ("'.$PROD_ID.'","'.$IMG.'","'.$img_ext.'","'.$Ordem.'")';
			$res=Runquery($db_link,$DB_name,$sql);				
		}
		$rs->db_close();
	}
}

?>
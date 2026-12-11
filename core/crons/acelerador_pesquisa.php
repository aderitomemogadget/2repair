<?php
//CREATE TABLE test ENGINE=MEMORY
$path = dirname( __FILE__ ) . '/../../core/';
require_once $path . 'core_files.php';

require_once dirname( __FILE__ ).'/../../admin/products/funcoesfiltros.inc.php';
require_once dirname( __FILE__ ).'/../../admin/products/filtros/funcoes.inc.php';

if(!isset($_GET['log'])) $log = 0;
error_reporting(E_ERROR);
ini_set('display_errors',-1);

header('Content-Type: text/html; charset=utf-8');
ini_set('max_execution_time','60000');
ini_set('max_input_time','60000');
ini_set('memory_limit','-1');


/*$sql = "CREATE TABLE IF NOT EXISTS `acelerador_pesquisa` (
    `ID` int(11) unsigned NOT NULL auto_increment,
    `fam_id1` int(11) unsigned NOT NULL,
    `fam_id2` int(11) unsigned NOT NULL,
    `fam_id3` int(11) unsigned NOT NULL,
    `fam_id4` int(11) unsigned NOT NULL,
    `marca_id` int(11) unsigned NOT NULL,
    `Cabecalho` varchar(255) NOT NULL default '',
    `Texto` varchar(255) NOT NULL default '',
    `Ref` varchar(30) NOT NULL default '',
    `EAN` varchar(30) NOT NULL default '',
    `Filtros` text NOT NULL default '',
    `ID_Prod` int(11) NOT NULL default '0',
    `Preco_Site` double unsigned NOT NULL default '1',
    `Flag` tinyint(1) unsigned NOT NULL default '1',
    PRIMARY KEY  (`ID`)
)ENGINE=MyISAM";*/



/*******************************************************/
/*if($GLOBALS['update_db']==1)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$obj=new DataObj;

	$fields=db_list_fields($DB_name,'acelerador_pesquisa',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('Filtros',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE acelerador_pesquisa ADD Filtros text NOT NULL ');
	}
	if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link)."\n";
}
*/
/*$sql='ALTER TABLE `acelerador_pesquisa` ADD INDEX ( `ID_Prod` )';
if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link)."\n";*/

atualiza_catalogo_produtos();
atualiza_acelerador_pesquisa2();
otimiza_filtros();

function otimiza_filtros()
{
	global $DB_host,$DB_user,$DB_pass,$DB_name;
    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs = new DataObj;    
    $sql = "SELECT * FROM filters_products GROUP BY prod_id";

    $rs->db_open($db_link,$DB_name,$sql);
    $numprods=$rs->db_rows;

    while(!$rs->EOF())
    {
    	echo $numprods."\n";
    	$FAM_ID1=$rs->db_data["fam_id1"];
    	$FAM_ID2=$rs->db_data["fam_id2"];
    	$FAM_ID3=$rs->db_data["fam_id3"];
    	$FAM_ID4=$rs->db_data["fam_id4"];
    	$CAT_ID =$rs->db_data["cat_id"];

    	$sql = "REPLACE INTO filters_categories_fast (Chave,FAM_ID,CAT_ID) VALUES ('".$FAM_ID1."_".$CAT_ID."','$FAM_ID1','$CAT_ID')"; Runquery($db_link,$GLOBALS['DB_name'],$sql);
    	$sql = "REPLACE INTO filters_categories_fast (Chave,FAM_ID,CAT_ID) VALUES ('".$FAM_ID2."_".$CAT_ID."','$FAM_ID2','$CAT_ID')"; Runquery($db_link,$GLOBALS['DB_name'],$sql);
    	$sql = "REPLACE INTO filters_categories_fast (Chave,FAM_ID,CAT_ID) VALUES ('".$FAM_ID3."_".$CAT_ID."','$FAM_ID3','$CAT_ID')"; Runquery($db_link,$GLOBALS['DB_name'],$sql);
    	$sql = "REPLACE INTO filters_categories_fast (Chave,FAM_ID,CAT_ID) VALUES ('".$FAM_ID4."_".$CAT_ID."','$FAM_ID4','$CAT_ID')"; Runquery($db_link,$GLOBALS['DB_name'],$sql);
    	
    	$prod_id =$rs->db_data["prod_id"];
    	$filtros_rel =$rs->db_data["filtros_rel2"];

    	$sql = "REPLACE INTO filters_products_fast (prod_id,filtros_rel) VALUES ('$prod_id','$filtros_rel')"; Runquery($db_link,$GLOBALS['DB_name'],$sql);
    	$rs->db_next();

    	$numprods--;
    }
    $rs->db_close();
}


//criar_filtros_familias();
function criar_filtros_familias()
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;

	$sql="SELECT ID FROM products_families WHERE visivel=1";
	$hRes=$rs->db_open( $db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$IDb=addslashes($rs->db_data["ID"]);
		echo "a gerar familia $IDb";
		gera_json_categorias(1,$IDb,'pt');
	}
	$rs->db_close();

}

function devolve_marcas($ID_Marca)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;

	$sql="SELECT Nome FROM brands_lang WHERE Lang='$site_lang' and ID_PAI=$ID_Marca";
	$hRes=$rs->db_open( $db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$cabecalho=$rs->db_data["Nome"];
	}
	$rs->db_close();

	return $cabecalho;
}

function Buscafamilianome($ID_PAI)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;

	$sql="SELECT Cabecalho FROM products_families_lang WHERE Lang='$site_lang' and ID_PAI=$ID_PAI";
	$hRes=$rs->db_open( $db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$cabecalho=addslashes($rs->db_data["Cabecalho"]);
	}
	$rs->db_close();

	return $cabecalho;

}

function atualiza_catalogo_produtos()
{
	echo "atualiza_catalogo_produtos 2 \n";


	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);

	$sql = "UPDATE acelerador_pesquisa set Flag=0";
	if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link)."\n";

	echo $sql."\n";
	
	$rs = new DataObj;
	$rs2 = new DataObj;

	$id_produtos = array();

	$sql = "SELECT
				products.*,Cabecalho,Texto3,referencias,produtos_complementares
			FROM
				products
				INNER JOIN products_lang ON products_lang.ID_PAI=products.ID
				INNER JOIN products_objs ON products_objs.obj_type_id=products.ID
				INNER JOIN products_families on products_families.ID=products.ID_ORG
			WHERE
				(products.Aproved=1 and apagado=0)
				AND products_families.visivel=1
				AND products_lang.Lang='$site_lang'
				AND products_objs.obj_pvp > 0
			GROUP BY
				products.Ref
			ORDER BY
				products.ID";

	echo "selecting products  \n";
	$rs->db_open( $db_link,$DB_name,$sql);
	$total_produtos = $rs->db_rows;
	$linha = 1;
	$ll = '';
	$ll2 = '';
	echo "start work \n";
	while(!$rs->EOF())
	{

		$ll = intval(($linha * 100 ) / $total_produtos);
		if($ll != $ll2)
		{
			$ll2 = $ll;
			echo $ll."% \n";
		}

		$id_produto = $rs->db_data["ID"];
		$cabecalho = addslashes($rs->db_data["Cabecalho"]);
		$id_fam = $rs->db_data["ID_ORG"];
		$preco_site = $rs->db_data["Preco1"];
		$ID_Marca = $rs->db_data["ID_Marca"];
		$ref = $rs->db_data["Ref"];
		$EAN = $rs->db_data["Ref_Ean"];
		$caract = addslashes($rs->db_data["Texto3"]);
		$fornecedor_importacao = $rs->db_data["fornecedor_importacao"];
		$part_number = $rs->db_data["part_number"];
		$referencias = $rs->db_data["referencias"];
		$produtos_complementares = $rs->db_data["produtos_complementares"];


		//Penso que ja nao necessito das familias
		/*$fams = encontraFamiliasRecursiva_x($id_fam);
		if(isset($fams[0])) $fam_id1 = $fams[0]; else $fam_id1 = $id_org;
		if(isset($fams[1])) $fam_id2 = $fams[1]; else $fam_id2 = 0;
		if(isset($fams[2])) $fam_id3 = $fams[2]; else $fam_id3 = 0;
		if(isset($fams[3])) $fam_id4 = $fams[3]; else $fam_id4 = 0;*/

		if($GLOBALS['use_elastic_search']==1)
		{
			//Nao necessitamos de texto para pesquisa
		}
		else
		{
			$marcax = devolve_marcas($ID_Marca);
			if($marcax) $marcax = ", ".$marcax;
			else $marcax = "";

			$familia = Buscafamilianome($id_fam);
			if($familia) $familia = ", ".$familia;
			else $familia = "";		
		
			$texto = $cabecalho.$marcax.$familia.' '.$part_number;
		}


		//$filtros=devolve_filtros($id_produto);
		$filtros='';
	

		$sql="SELECT ID_Prod FROM acelerador_pesquisa WHERE ID_Prod='$id_produto'";
		$hRes=$rs2->db_open($db_link,$DB_name,$sql);
		if(!$rs2->EOF())
        {
            $sql = "UPDATE acelerador_pesquisa set Ref='$ref',EAN='$EAN',Texto='$texto',Flag=1,Cabecalho='$cabecalho',referencias='$referencias',produtos_complementares='$produtos_complementares',Preco_Site='$preco_site',fam_id1='$fam_id1',fam_id2='$fam_id2',fam_id3='$fam_id3',fam_id4='$fam_id4',marca_id='$ID_Marca',Filtros='$filtros' WHERE ID_Prod=".$id_produto;
            echo "U ";
        }
		else
        {
            $sql = "INSERT INTO acelerador_pesquisa (Ref,EAN,Texto,ID_Prod,Flag,Cabecalho,referencias,produtos_complementares,Preco_Site,fam_id1, fam_id2, fam_id3, fam_id4, marca_id,Filtros) values ('$ref','$EAN','$texto','$id_produto',1,'$cabecalho','$referencias','$produtos_complementares','$preco_site','$fam_id1','$fam_id2','$fam_id3','$fam_id4','$ID_Marca','$filtros')";
            echo "I ";
        }
		$rs2->db_close();
		
		$id_produtos[] = $id_produto;
		if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link).$sql."<br>";
		$linha++;
		$rs->db_next();
	}
	$rs->db_close(1);


	//die();


	//Agora vamos remover os produtos nao atualizados do elastic search
	if($GLOBALS['use_elastic_search']==1)atualiza_elastic_search();

	

	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$sql = "delete from acelerador_pesquisa where Flag=0";
	if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link)."\n";


	
	if(count($id_produtos) > 0)
	{
		foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p*_" . $GLOBALS['site_lang'] . ".json") as $filename)
		{
			$fl = explode('_p',$filename);
			$prod_id = str_replace(array('_en.json', '_pt.json', '_es.json', '_de.json', '_fr.json'), '', $fl[1]);

			if(!in_array($prod_id, $id_produtos)) unlink($filename);
		}
	}


}


function devolve_filtros($ID_Prod=0)
{
	$sql = "SELECT * FROM filters_products WHERE prod_id = $ID_Prod limit 0,1";
	$rs = new DataObj;
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs->db_open( $db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$combo = $rs->db_data["filtros_rel2"];
		$rs->db_close();
		
		return $combo;
	}
}

function atualiza_elastic_search()
{
	$sql = "SELECT * FROM acelerador_pesquisa group by ID_Prod";
	$rs = new DataObj;
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs->db_open( $db_link,$DB_name,$sql);

	$i=0;
	$dados=array();
	while(!$rs->EOF())
	{
		$ID= $rs->db_data["ID"];
		$fam_id1= $rs->db_data["fam_id1"];
		$fam_id2= $rs->db_data["fam_id2"];
		$fam_id3= $rs->db_data["fam_id3"];
		$fam_id4= $rs->db_data["fam_id4"];
		$marca_id= $rs->db_data["marca_id"];
		$Cabecalho= $rs->db_data["Cabecalho"];
		$Texto= $rs->db_data["Texto"];
		$Ref= $rs->db_data["Ref"];
		$EAN= $rs->db_data["EAN"];
		$ID_Prod= $rs->db_data["ID_Prod"];
		$Preco_Site= $rs->db_data["Preco_Site"];
		$Flag= $rs->db_data["Flag"];

		$jsonData = array(
            "ID" => $ID,
		    "fam_id1" => $fam_id1,
		    "fam_id2" => $fam_id2,
		    "fam_id3" => $fam_id3,
		    "fam_id4" => $fam_id4,
		    "marca_id" => $marca_id,
		    "Cabecalho" => $Cabecalho,
		    "Texto" => $Texto,
		    "Ref" => $Ref,
		    "EAN" => $EAN,
		    "ID_Prod" => $ID_Prod,
		    "Preco_Site" => $Preco_Site,
		    "Flag" => $Flag,
    	);

    	$dados[$i][0]=$ID;
    	$dados[$i][1]=$Flag;
    	$dados[$i][2]=$jsonData;

    	$i++;

		$rs->db_next();
	}
	$rs->db_close();

	$j=0;
	while($j<$i)
	{
		$ID = $dados[$j][0];
		$Flag = $dados[$j][1];
		$jsonData = $dados[$j][2];

		if($Flag==1)  	$res=elastic_search_insert(PROJETO,$jsonData,$ID);
    	else  	$res=elastic_search_delete(PROJETO,$ID);

    	//var_dump($res);
    	echo "*";
		$j++;
	}
}

function elastic_search_insert($indice='',$jsonData='',$id=0)
{
    $jsonData = json_encode($jsonData);
    $baseUrl = 'http://localhost:9200/'.$indice.'/listing/'.$id;
    $curlInit = curl_init();
    curl_setopt($curlInit, CURLOPT_URL, $baseUrl);
    curl_setopt($curlInit, CURLOPT_PORT, '9200');
    curl_setopt($curlInit, CURLOPT_TIMEOUT, 2000);
    curl_setopt($curlInit, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curlInit, CURLOPT_FORBID_REUSE, 0);
    curl_setopt($curlInit, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($curlInit, CURLOPT_POSTFIELDS, $jsonData);
    curl_setopt($curlInit, CURLOPT_HTTPHEADER,
	    array(
	        'Content-Type:application/json'
	    )
	);
    $response = curl_exec($curlInit);
    curl_close($curlInit);
    return $response;
}
function elastic_search_delete($indice='',$id)
{
  	//Third Step: Index data - Such as add data to your database table
    
    $baseUrl = 'http://localhost:9200/'.$indice.'/listing/'.$id;

    $curlInit = curl_init();
    curl_setopt($curlInit, CURLOPT_URL, $baseUrl);
    curl_setopt($curlInit, CURLOPT_PORT, '9200');
    curl_setopt($curlInit, CURLOPT_TIMEOUT, 2000);
    curl_setopt($curlInit, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curlInit, CURLOPT_FORBID_REUSE, 0);
    curl_setopt($curlInit, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($curlInit, CURLOPT_HTTPHEADER,
	    array(
	        'Content-Type:application/json'
	    )
	);
    $response = curl_exec($curlInit);
    curl_close($curlInit);
    return $response;
}

function elastic_delete_all($indice='',$id)
{
  	//Third Step: Index data - Such as add data to your database table
    
    $baseUrl = 'http://localhost:9200/'.$indice.'/_all/';

    $curlInit = curl_init();
    curl_setopt($curlInit, CURLOPT_URL, $baseUrl);
    curl_setopt($curlInit, CURLOPT_PORT, '9200');
    curl_setopt($curlInit, CURLOPT_TIMEOUT, 2000);
    curl_setopt($curlInit, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curlInit, CURLOPT_FORBID_REUSE, 0);
    curl_setopt($curlInit, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($curlInit, CURLOPT_HTTPHEADER,
	    array(
	        'Content-Type:application/json'
	    )
	);
    $response = curl_exec($curlInit);
    curl_close($curlInit);
    return $response;
}



function atualiza_acelerador_pesquisa2()
{
	echo "atualiza_catalogo_produtos";
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$sql = "UPDATE acelerador_pesquisa2 set Flag=0";
	if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link)."\n";

	$rs = new DataObj;
	$rs2 = new DataObj;

	$id_produtos = array();
	$sql = "SELECT * FROM acelerador_pesquisa";
	echo "selecting products";
	$rs->db_open( $db_link,$DB_name,$sql);
	$total_produtos = $rs->db_rows;
	$linha = 1;
	$ll = '';
	$ll2 = '';
	echo "start work";
	while(!$rs->EOF())
	{

		$ll = intval(($linha * 100 ) / $total_produtos);
		if($ll != $ll2)
		{
			$ll2 = $ll;
			echo $ll."% \n";
		}

		$ID_Prod = $rs->db_data["ID_Prod"];
		$Cabecalho = $rs->db_data["Cabecalho"];
		$Texto = $rs->db_data["EAN"].' '.$rs->db_data["Ref"].' '.$rs->db_data["referencias"].' '.$rs->db_data["produtos_complementares"].' '.$rs->db_data["Texto"];

		$sql = "UPDATE acelerador_pesquisa2 SET Flag=1 WHERE ID_Prod = '$ID_Prod'";
		Runquery($db_link,$DB_name,$sql);

		$palavras=explode(' ',$Texto);
		$i=0;
		$t=count($palavras);
		while($i<$t)
		{
			$palavra=trim(strtolower($palavras[$i]));
			if($palavra != '')
			{
				$key=$ID_Prod.'_'.base64_encode($palavra);

	            $sql = "INSERT INTO acelerador_pesquisa2 (`Key`,ID_Prod,Cabecalho,STR,Flag) values ('$key','$ID_Prod','$Cabecalho','$palavra','1')";
	            //echo $sql."\n";
				Runquery($db_link,$DB_name,$sql);
			}
			$i++;
		}

		$linha++;
		$rs->db_next();
	}
	$rs->db_close(1);


	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$sql = "delete from acelerador_pesquisa2 where Flag=0";
	if(!Runquery($db_link,$DB_name,$sql)) echo "Data Base ERROR: " . db_error($db_link)."\n";
}
?>
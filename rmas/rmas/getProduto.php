<?php
include "settings.inc.php";
$REF = $_GET['ref'];
$PVP = ($_GET['PVP']) ? 0 : 1;
$cliente_nif = trim($_GET['cliente_nif']);

if($REF != '')
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$key_apagar;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;$rs2=new DataObj;
	if($REF != '') $cond = "products.Ref='".$REF."'";
	$sql="
	Select products_lang.ID_PAI, products_lang.Cabecalho, products_objs.obj_pvp, products_objs.obj_stock from products
	inner join products_lang on (products_lang.ID_PAI=products.ID AND products_lang.Lang='pt')
	inner join products_objs on (products_objs.obj_type_id=products.ID)
	WHERE ".$cond;



	//Caso o cliente seja revendedor, tenho de mostrar o preço de revenda


	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$prod_id = $rs->db_data['ID_PAI'];
	
		$precos = get_produtc_price($prod_id,'','',$cliente_nif);

		//print_r($precos);

		$precociva = $precos['PVP'];
		$preco_sql = $precos['sql'];
		$IsentoIVA = $precos['IsentoIVA'];
		$obj_pvp_revenda = $precos['obj_pvp_revenda'];
		
		//$precociva = $rs->db_data['obj_pvp'];
		$precosiva = round($rs->db_data['obj_pvp']/1.23,2);
		$obj_pvp_revenda = round($obj_pvp_revenda/1.23,2);

		// echo $rs->db_data['ID_PAI'].'&;'.$rs->db_data['Cabecalho'].'&;'.$precosiva.'&;'.$rs->db_data['obj_stock'];
		// echo $rs->db_data['ID_PAI'].'&;'.$rs->db_data['Cabecalho'].'&;'.$precosiva.'&;'.$rs->db_data['obj_stock'].'&;'.$preco_sql.'&;'.$IsentoIVA.'&;'.$obj_pvp_revenda;
		echo $rs->db_data['ID_PAI'].'&;'.$rs->db_data['Cabecalho'].'&;'.$obj_pvp_revenda.'&;'.$rs->db_data['obj_stock'];
	}
}
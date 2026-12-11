<?php
if(isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__ ) exit();
function show_prod_points($prodid=0,$prods2=array())
{
	global $DB_host,$DB_user,$DB_pass,$DB_name;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$rs_org=new Dataobj;
	$sql='
			SELECT
				P.ID,P.points,PF.points as fpoints,BR.points AS bpoints
			FROM
				products AS P
				INNER JOIN products_lang AS PL
				INNER JOIN products_families AS PF
				INNER JOIN products_families_lang AS PFL
				INNER JOIN brands AS BR ON P.ID_Marca=BR.ID
				INNER JOIN products_objs AS PO ON P.ID=PO.obj_type_id
				AND P.ID_ORG=PF.ID
				AND PL.ID_PAI=P.ID
				AND PFL.ID_PAI=PF.ID
			AND
				P.Aproved=1
				AND P.ID=' . $prodid . '
				AND PL.Lang="' . $GLOBALS['site_lang'] . '"
			GROUP BY
				P.ID

		';
		// echo $sql;
	$rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
	if (!$rs->EOF())
	{
		while (!$rs->EOF())
		{
			$prods['prod_id']=$rs->db_data['ID'];
			$prods['points']=rtrim(rtrim($rs->db_data['points'],'€'),'%');
			$prods['points_raw']=$rs->db_data['points'];
			$prods['fpoints']=rtrim(rtrim($rs->db_data['fpoints'],'€'),'%');
			$prods['fpoints_raw']=$rs->db_data['fpoints'];
			$prods['bpoints']=rtrim(rtrim($rs->db_data['bpoints'],'€'),'%');
			$prods['bpoints_raw']=$rs->db_data['bpoints'];

			$rs->db_next();
		}
	}
	$rs->db_close();

	$points=0;
	$points_raw=0;
	// echo $prods['points'];
	if ($prods['points'] > 0){ $points=$prods['points'];  $points_raw=$prods['points']; }
	elseif ($prods['bpoints'] > 0){ $points=$prods['bpoints'];  $points_raw=$prods['bpoints_raw'];  }
	else
	{
		// NEW QUERY
		$sql_org='SELECT PF.ID_ORG FROM products_families PF,products P WHERE P.ID=' . $prods['prod_id'] . ' and P.ID_ORG=PF.ID';
		$rs_org->db_open($db_link,$GLOBALS['DB_name'],$sql_org);
		if (!$rs_org->EOF())
		{
			$rs_org2=new DataObj;
			$sql_org2='SELECT points FROM products_families WHERE ID=' . $rs_org->db_data['ID_ORG'] . '';
			$rs_org2->db_open($db_link,$GLOBALS['DB_name'],$sql_org2);
			if (!$rs_org2->EOF()){ $points= rtrim(rtrim($rs_org2->db_data['points'],'€'),'%'); $points_raw= $rs_org2->db_data['points']; }
			$rs_org2->db_close();
		}
		$rs_org->db_close();
	}
	if ($points == 0) $points=$prods['fpoints'];

	$prods=$prods2;

	// POINT FIX
	if (strpos($points_raw,"%") != false)
	{
		$points=floatval($points);
		$points=floatval($prods2['PVP']) * ($points / 100);
	}
	else
	{
		if (strpos($points_raw,"€") != false)$points=floatval($points);
	}
	return $points;
}
function show_points($userid=0,$format='no')
{
	if(isset($GLOBALS['cli_id']) && ($userid==0 || empty($userid) || !$userid)) $userid=$GLOBALS['cli_id'];
	$pontos=0;
	if($userid > 0)
	{
		global $DB_host,$DB_user,$DB_pass,$DB_name;
		$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$rs=new Dataobj;
		$yesterdate=strtotime('-1 day',time()); //24 horas
		$yestermonth=strtotime('-3 month',time()); //90 dias
		$sql='
				SELECT
					cb.*,e.Estado
				FROM
					clientes_bonus as cb
					LEFT JOIN encomendas as e ON e.ID=cb.ID_Encomenda
				WHERE
					cb.ID_cliente='.$userid;
		$rs->db_open($db_link,$DB_name,$sql);
		$pontos=0; $usados_total=0;
		while(!$rs->EOF())
		{
			$tipo=$rs->db_data["Tipo"];
			$valor=$rs->db_data["Valor"];
			$estado=$rs->db_data["Estado"];
			$data=strtotime($rs->db_data["Data"]);

			switch ($tipo)
			{
				case 0:
					//Bonus adicionado por voucher
					$pontos += $valor;
					break;
				case 1:
					//Bonus adicionado por encomenda (produtos)
					if($data <= $yesterdate && $data > $yestermonth && $estado != 0) $pontos += $valor;
					break;
				case 2:
					//Bonus adicionado pelo admin
					if( $data>$yestermonth ) $pontos += $valor;
					break;
				case 3:
					//Bonus utilizado pelo cliente numa encomenda
					$usados_total += $valor;
					break;
				case 4:
					//bonus removido e atribuido ao cliente em dinheiro
					$usados_total += $valor;
					break;
			}
			$rs->db_next();
		}
		$rs->db_close();

		$pontos=$pontos - $usados_total;
		if ($pontos < 0) $pontos=0;
	}
	if($format == 'yes') return numberformat($pontos);
	else return $pontos;
}


function getPortesCarrinhoPersonalizados($metodo_expedicao,$pais,$bd=0,$id_enc=0)
{
	// return 0;//nao tem portes porque vao estar no preco do produto


	global $DB_host,$DB_user,$DB_pass,$DB_name;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$sql="SELECT * FROM country_zones WHERE zone_id=$pais";
	
	// var_dump($sql);
	$rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
	if (!$rs->EOF())
	{
		$zone_type=$rs->db_data['zone_type'];
	}
	$rs->db_close();

	// var_dump($zone_type);
	/*ZONA 1 - Portugal (Continental)
	ZONA 2 – Portugal (Madeira)
	ZONA 3 – Portugal (Açores)
	ZONA 4 – Espanha (Peninsular)
	ZONA 5 – Espanha (Baleares)
	ZONA 6 – Espanha (Áreas remotas)
	ZONA 7 – Espanha (Canárias)
	ZONA 8 - Alemanha
	ZONA 9 - França 
	ZONA 10 - Austria/Bélgica/Croácia/Eslováquia/Eslovénia/Holanda/Hungria/Itália/Luxemburgo/Polónia/Reino Unido/Rep. Checa/Roménia/Mónaco
	ZONA 11 - Bulgária/Estónia/Grécia/Irlanda/Letónia/Lituânia
	ZONA 12 - Dinamarca/Finlândia/Suécia/Liechtenstein/Noruega/San Marino/Suíça*/

	$peso_total=0;
	$portes=0;
	$enc_total=0;

	global $n_enc,$enc,$shop;
	$found=0;
	$i=1;
	while ($i <= $n_enc && $found == 0)
	{
		$prod_id=$shop[$i][1];
		$qtd=$shop[$i][2];
		$tipo=$shop[$i][3];
		$chave=$shop[$i][4];
		$prod_obj=$shop[$i][5];
		$info=get_produtc_info($prod_id,$prod_obj);

		$peso = (floatval($info['prod_peso']) * $qtd);
		//$peso_total += (floatval($info['prod_peso']) * $qtd);


		$fam_id=$info['fam_id'];
		//Vamos ler os portes da familia
		$valor = 0;
		$portes_formula=get_product_families_Portes_formula($fam_id);
		if(strlen($portes_formula)>0 && $portes_formula !='')
		{
			$portes_formula=str_replace('PESO',$peso,$portes_formula);
			ob_start();
			eval($portes_formula);
			$valor = ob_get_contents();
			ob_end_clean();
		}
		$portes+=$valor;
		



		//$enc_total += ($info['prod_precos']['PVP'] * $qtd);

		$i++;
	}

	return $portes;
	// if($zone_type==1) //Portugal
	// {
	// 	if($peso_total<=3)return 3.12;
	// 	if($peso_total>3 && $peso_total<=5)return 3.31;
	// 	if($peso_total>5 && $peso_total<=10)return 3.52;
	// 	if($peso_total>10 && $peso_total<=15)return 3.67;
	// 	if($peso_total>15 && $peso_total<=20)return 3.67;
	// 	if($peso_total>20 && $peso_total<=25)return 3.82;
	// 	if($peso_total>25 && $peso_total<=30)return 3.82;
	// 	if($peso_total>30) return 3.82 + (( $peso_total - 30 ) * 0.13);
	// }
	// else if($zone_type==2) //Portugal (Madeira)
	// {
	// 	if($peso_total<=3)return 3.12;
	// 	if($peso_total>3 && $peso_total<=5)return 3.31;
	// 	if($peso_total>5 && $peso_total<=10)return 3.52;
	// 	if($peso_total>10 && $peso_total<=15)return 3.67;
	// 	if($peso_total>15 && $peso_total<=20)return 3.67;
	// 	if($peso_total>20)return 3.82;
	// }
	// else if($zone_type==3) //Portugal (Açores)
	// {
	// 	if($peso_total<=3)return 3.12;
	// 	if($peso_total>3 && $peso_total<=5)return 3.31;
	// 	if($peso_total>5 && $peso_total<=10)return 3.52;
	// 	if($peso_total>10 && $peso_total<=15)return 3.67;
	// 	if($peso_total>15 && $peso_total<=20)return 3.67;
	// 	if($peso_total>20)return 3.82;
	// }

	/*
	switch ($zone_type) {
		case 1: //Portugal
			if($peso_total<=3)return 3.12;
			else if($peso_total>3 && $peso_total<=5)return 3.31;
			else if($peso_total>5 && $peso_total<=10)return 3.52;
			else if($peso_total>10 && $peso_total<=15)return 3.67;
			else if($peso_total>15 && $peso_total<=20)return 3.67;
			else if($peso_total>20 && $peso_total<=25)return 3.82;
			else if($peso_total>25 && $peso_total<=30)return 3.82;
			else if($peso_total>30) return 3.82 + (( $peso_total - 30 ) * 0.13);
			break;
		case 2: //Portugal (Madeira)
			if($peso_total<=3)return 6.23;
			else if($peso_total>3 && $peso_total<=5)return 7.70;
			else if($peso_total>5 && $peso_total<=10)return 10.26;
			else if($peso_total>10 && $peso_total<=15)return 16.52;
			else if($peso_total>15 && $peso_total<=20)return 16.52;
			else if($peso_total>20 && $peso_total<=25)return 22.69;
			else if($peso_total>25 && $peso_total<=30)return 22.69;
			else if($peso_total>30) return 22.69 + (( $peso_total - 30 ) * 0.76);
			break;
		case 3: //Portugal (Açores)
			if($peso_total<=3)return 6.23;
			else if($peso_total>3 && $peso_total<=5)return 7.70;
			else if($peso_total>5 && $peso_total<=10)return 10.26;
			else if($peso_total>10 && $peso_total<=15)return 16.52;
			else if($peso_total>15 && $peso_total<=20)return 16.52;
			else if($peso_total>20 && $peso_total<=25)return 22.69;
			else if($peso_total>25 && $peso_total<=30)return 22.69;
			else if($peso_total>30) return 22.69 + (( $peso_total - 30 ) * 0.76);
			break;
		case 4: //Espanha (Peninsular)
			if($peso_total<=3)return 5.50;
			else if($peso_total>3 && $peso_total<=5)return 6.50;
			else if($peso_total>5 && $peso_total<=10)return 7;
			else if($peso_total>10 && $peso_total<=15)return 8;
			else if($peso_total>15 && $peso_total<=20)return 9;
			else if($peso_total>20 && $peso_total<=25)return 10;
			else if($peso_total>25 && $peso_total<=32)return 11.25;
			else if($peso_total>32) return 11.25 + (( $peso_total - 32 ) * 0.25);
			break;
		case 5: //Espanha (Baleares)
			if($peso_total<=3)return 5.50;
			else if($peso_total>3 && $peso_total<=5)return 6.50;
			else if($peso_total>5 && $peso_total<=10)return 7;
			else if($peso_total>10 && $peso_total<=15)return 8;
			else if($peso_total>15 && $peso_total<=20)return 9;
			else if($peso_total>20 && $peso_total<=25)return 10;
			else if($peso_total>25 && $peso_total<=32)return 11.25;
			else if($peso_total>32) return 11.25 + (( $peso_total - 32 ) * 0.25);
			break;
		case 6: //Espanha (Areas Remotas)
			if($peso_total<=3)return 5.50;
			else if($peso_total>3 && $peso_total<=5)return 6.50;
			else if($peso_total>5 && $peso_total<=10)return 7;
			else if($peso_total>10 && $peso_total<=15)return 8;
			else if($peso_total>15 && $peso_total<=20)return 9;
			else if($peso_total>20 && $peso_total<=25)return 10;
			else if($peso_total>25 && $peso_total<=32)return 11.25;
			else if($peso_total>32) return 11.25 + (( $peso_total - 32 ) * 0.25);
			break;
		case 7: //Espanha (Canárias)
			if($peso_total<=3)return 5.50;
			else if($peso_total>3 && $peso_total<=5)return 6.50;
			else if($peso_total>5 && $peso_total<=10)return 7;
			else if($peso_total>10 && $peso_total<=15)return 8;
			else if($peso_total>15 && $peso_total<=20)return 9;
			else if($peso_total>20 && $peso_total<=25)return 10;
			else if($peso_total>25 && $peso_total<=32)return 11.25;
			else if($peso_total>32) return 11.25 + (( $peso_total - 32 ) * 0.25);
			break;
		case 8: //Alemanha
			if($peso_total<=3)return 5.50;
			else if($peso_total>3 && $peso_total<=5)return 6.50;
			else if($peso_total>5 && $peso_total<=10)return 7;
			else if($peso_total>10 && $peso_total<=15)return 8;
			else if($peso_total>15 && $peso_total<=20)return 9;
			else if($peso_total>20 && $peso_total<=25)return 10;
			else if($peso_total>25 && $peso_total<=32)return 11.25;
			else if($peso_total>32) return 11.25 + (( $peso_total - 32 ) * 0.25);
			break;
		case 9: //França
			if($peso_total<=3)return 9.50;
			else if($peso_total>3 && $peso_total<=5)return 12.25;
			else if($peso_total>5 && $peso_total<=10)return 15.50;
			else if($peso_total>10 && $peso_total<=15)return 19;
			else if($peso_total>15 && $peso_total<=20)return 22.50;
			else if($peso_total>20 && $peso_total<=25)return 26;
			else if($peso_total>25 && $peso_total<=32)return 30.50;
			else if($peso_total>32) return 30.50 + (( $peso_total - 32 ) * 0.81);
			break;
		case 10: //Austria/Bélgica/Croácia/Eslováquia/Eslovénia/Holanda/Hungria/Itália/Luxemburgo/Polónia/Reino Unido/Rep. Checa/Roménia/Mónaco
			if($peso_total<=3)return 11;
			else if($peso_total>3 && $peso_total<=5)return 14;
			else if($peso_total>5 && $peso_total<=10)return 17.25;
			else if($peso_total>10 && $peso_total<=15)return 20.75;
			else if($peso_total>15 && $peso_total<=20)return 24;
			else if($peso_total>20 && $peso_total<=25)return 27.75;
			else if($peso_total>25 && $peso_total<=32)return 32;
			else if($peso_total>32) return 32 + (( $peso_total - 32 ) * 0.81);
			break;
		case 11: //Bulgária/Estónia/Grécia/Irlanda/Letónia/Lituânia
			if($peso_total<=3)return 12.50;
			else if($peso_total>3 && $peso_total<=5)return 15.25;
			else if($peso_total>5 && $peso_total<=10)return 18.50;
			else if($peso_total>10 && $peso_total<=15)return 21.50;
			else if($peso_total>15 && $peso_total<=20)return 24.75;
			else if($peso_total>20 && $peso_total<=25)return 28;
			else if($peso_total>25 && $peso_total<=32)return 32.25;
			else if($peso_total>32) return 32.25 + (( $peso_total - 32 ) * 1.15);
			break;
		case 12: //Dinamarca/Finlândia/Suécia/Liechtenstein/Noruega/San Marino/Suíça
			if($peso_total<=3)return 9.50;
			else if($peso_total>3 && $peso_total<=5)return 12.25;
			else if($peso_total>5 && $peso_total<=10)return 15.50;
			else if($peso_total>10 && $peso_total<=15)return 19;
			else if($peso_total>15 && $peso_total<=20)return 22.50;
			else if($peso_total>20 && $peso_total<=25)return 26;
			else if($peso_total>25 && $peso_total<=32)return 30.50;
			else if($peso_total>32) return 30.50 + (( $peso_total - 32 ) * 0.81);
			break;
		
		default:
			if($peso_total<=3)return 3.12;
			else if($peso_total>3 && $peso_total<=5)return 3.31;
			else if($peso_total>5 && $peso_total<=10)return 3.52;
			else if($peso_total>10 && $peso_total<=15)return 3.67;
			else if($peso_total>15 && $peso_total<=20)return 3.67;
			else if($peso_total>20 && $peso_total<=25)return 3.82;
			else if($peso_total>25 && $peso_total<=30)return 3.82;
			else if($peso_total>30) return 3.82 + (( $peso_total - 30 ) * 0.13);
			break;
	}
	*/
	
}

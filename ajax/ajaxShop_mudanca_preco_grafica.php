<?php
	$path=dirname( __FILE__ ) . '/../core/';
	include $path . 'core_files.php';
	/*$path=dirname( __FILE__ ) . '/../layout/grafica_online/code/';
	require_once $path .'produto.php';*/

	error_reporting(E_ALL);
	ini_set('display_errors',0);
	$preco_final_siva='';
	$return='';
	global $DB_host,$DB_user,$DB_pass,$DB_name;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);

	if(isset($_POST['codes']) && $_POST['codes'] != '' && isset($_POST['prodid']) && intval($_POST['prodid']) > 0  && isset($_POST['tempo']) )
	{

		$qnt_esp=get_qnt_esp($_POST['prodid']);

		if($qnt_esp['flag_esp']==1 && $_POST['alt']>0 && $_POST['lar']>0 )
		{

			//nececitamos de calcular a área do produto antes de fazermos a query
			$area=($_POST['alt']/100)*($_POST['lar']/100);
			$rs=new DataObj;
			$sql='Select products_objs_combo.obj_id, products_objs_combo.obj_pvp, products_objs_combo.obj_iva, products_objs_combo.obj_promo, products_objs.obj_promo_ativo, products_objs_combo.obj_qtdmin from products_objs_combo INNER JOIN products_objs ON products_objs.obj_type_id=products_objs_combo.obj_type_id where products_objs_combo.obj_combo2=";'.$_POST['codes'].'" and products_objs_combo.obj_type_id='.$_POST['prodid'].' and products_objs_combo.obj_qtdmin < '.$area.' order by products_objs_combo.obj_qtdmin DESC';
			$rs->db_open($db_link,$DB_name,$sql);
			//echo $produto_civa;

			$id=$rs->db_data['obj_id'];
			//$produto_civa=number_format(($rs->db_data['obj_pvp'])*$area,2);
			$produto_civa=$rs->db_data['obj_pvp']*$area;
			$produto_iva=(intval($rs->db_data['obj_iva']))/100;

			//$obj_promo=number_format($rs->db_data['obj_promo']*$area,2);
			$obj_promo=$rs->db_data['obj_promo']*$area;
			$obj_promo_ativo=$rs->db_data['obj_promo_ativo'];
			if($obj_promo_ativo=1 && $obj_promo > 0 && $obj_promo < $produto_civa)
			{
				$produto_civa=$obj_promo;
			}
			$produto_Siva=$produto_civa/(1+$produto_iva);
			$preco_final_siva=$produto_Siva;


		}
		else
		{

			// 1º vamos buscar o valor da combinacao escolhida e da quantidade minima

			if(isset($_POST['qnt']))
			{

				$rs=new DataObj;
				$sql='Select products_objs_combo.obj_id, products_objs_combo.obj_pvp, products_objs_combo.obj_iva, products_objs_combo.obj_promo, products_objs.obj_promo_ativo from products_objs_combo INNER JOIN products_objs ON products_objs.obj_type_id=products_objs_combo.obj_type_id where products_objs_combo.obj_combo2=";'.$_POST['codes'].'" and products_objs_combo.obj_type_id='.$_POST['prodid'].' and products_objs_combo.obj_qtdmin='.$_POST['qnt'];
				$rs->db_open($db_link,$DB_name,$sql);
				//$return= print($sql);
				$id=$rs->db_data['obj_id'];
				//$produto_civa=number_format($rs->db_data['obj_pvp'],2);
				$produto_civa=$rs->db_data['obj_pvp'];
				$produto_iva=(intval($rs->db_data['obj_iva']))/100;

				//$obj_promo=number_format($rs->db_data['obj_promo'],2);
				$obj_promo=$rs->db_data['obj_promo'];
				$obj_promo_ativo=$rs->db_data['obj_promo_ativo'];
				if($obj_promo_ativo=1 && $obj_promo > 0 && $obj_promo < $produto_civa)
				{
					$produto_civa=$obj_promo;
				}
				$produto_Siva=$produto_civa/(1+$produto_iva);


				$preco_final_siva=$produto_Siva;

			}

		}

		// vamos verificar se existe quantidade
		if(isset($_POST['multiple']) && $_POST['multiple']>0 )
		{
			$preco_final_siva=$preco_final_siva*intval($_POST['multiple']);
		}

		$rs->db_close();


		if($id!='' && $produto_civa!='' && $produto_iva!='' && isset($_POST['tempo']) )
		{
			// 2º vamos agora a verificar o valor acrescido do tempo de entrega
			$rs1=new DataObj;
			$sql='Select ID, custo_entrega from entrega where ID='.$_POST['tempo'];
			$rs1->db_open($db_link,$DB_name,$sql);

			$id_entrega=$rs1->db_data['ID'];
			$custo_entrega=($rs1->db_data['custo_entrega'])/100; // é um custo % em relação ao valor total do produto

			if($custo_entrega>0)$preco_final_siva=$preco_final_siva*$custo_entrega;
			$rs1->db_close();

			//3º vamos verificar se existe algum serviço selecionado
			if(isset($_POST['servicos']) && $_POST['servicos']!='' )
			{
				$array_servicos=explode(";",$_POST['servicos']);
				foreach($array_servicos as $servico_id)
				{
					$rs2=new DataObj;
					$sql='Select ID, Tipo, Custos, margem from servicos where ID='.$servico_id.' and Visivel=1';

					$rs2->db_open($db_link,$DB_name,$sql);
					if(!$rs2->EOF())
					{
						$tipo=$rs2->db_data['Tipo'];  // tipo = 1 é valor fixo tipo = 2 percentual
						$custo=$rs2->db_data['Custos'];
						$margem=$rs2->db_data['margem'];

						$custo=$custo/1.23;

						if($tipo==1)
						{
							$preco_final_siva=$preco_final_siva+$custo;
						}else{
							// vai ficar por fazer as do tipo margem
						}
					}
					$rs2->db_close();
				}

			}

			// 4º por final vamos calcular o valor com iva e arredondar os valores da saida
			$preco_final_civa=$preco_final_siva*(1+$produto_iva);
			$preco_final_civa=numberFormatPrecision($preco_final_civa);
			$preco_final_siva=numberFormatPrecision($preco_final_siva);
			$produto_iva=numberFormatPrecision($produto_iva);

			/*$preco_final_civa=number_format($preco_final_civa,2,"."," ");
			$preco_final_siva=number_format($preco_final_siva,2,"."," ");*/

			$retrun.=print($preco_final_civa.','.$preco_final_siva.','.$produto_iva);
		}

		//$return.=print($preco_final_siva);
		}else{
			$return=print('erro!');
		}

	//return array('preco_Civa' => $preco_final_civa, 'preco_Siva' => $preco_final_siva);
	return $return;
?>
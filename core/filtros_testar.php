<?php

	$includes_path = dirname( __FILE__ ).'/';
	include $includes_path.'core_files.php';

	ini_set('max_execution_time','60000');
	ini_set('max_input_time','60000');
	ini_set('memory_limit','-1');

	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(-1);


	gera_json_categorias(1,77,'pt');

	function gera_json_categorias($gera=0,$cat=0,$lingua='')
	{
		if($cat!=0)$id_org_gerador=$cat;
		else $id_org_gerador=isset($_GET['cat']) ? $_GET['cat']:(isset($_GET['c']) && $_GET['c'] > 0 ? $_GET['c']:$fam_id_cf); // FAMILIAS

		if($lingua == '')
		{
			if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], '/adminCP/')) $lingua=$GLOBALS['admin_lang'];
			else $lingua=$GLOBALS['site_lang'];
		}

		$and=$id_org_gerador;
		// get all the child families
		$id_org_to_process=$id_org_gerador;
		$f_original=$GLOBALS['site_shell_url'].'files/filtros/json_'.$id_org_gerador.'_'.$lingua.'.js';

		$time_expire=time() - (60*5); // Expire Time (5 minutos)
		if( (is_file($f_original) && !isset($GLOBALS['gerar']) && !$gera && filectime($f_original) > $time_expire) || (isset($GLOBALS['gerar']) && $GLOBALS['gerar']!=1) )
		{
			$myFile_com_filtros=$GLOBALS['site_shell_url'].'files/filtros/jsonf_'.$id_org_gerador.'_'.$lingua.'.js';
			if(is_file($myFile_com_filtros))
			{
				$f_original=$myFile_com_filtros;
			}

			$myFile=$f_original;
			$fh=fopen($myFile, 'r');
			$f_json=(fread($fh, filesize($myFile)));
			fclose($fh);
		}
		else
		{
			global $DB_host,$DB_user,$DB_pass,$DB_name;
			$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
			$rs=new DataObj;
			$rs2=new DataObj;

			if($id_org_to_process>0)
			{
				$sql="SELECT ID FROM products_families WHERE ID_ORG='".$id_org_to_process."'";
				$rs->db_open($db_link,DB_NAME,$sql);
				if(!$rs->EOF())
				{
					while(!$rs->EOF())
					{
						$and.=",".$rs->db_data['ID'];
						// LEVEL 2
						$sql="SELECT ID FROM products_families WHERE ID_ORG='".$rs->db_data['ID']."'";
						$rs2->db_open($db_link,DB_NAME,$sql);
						if(!$rs2->EOF())
						{
							while(!$rs2->EOF())
							{
								$and.=",".$rs2->db_data['ID'];
								$rs2->db_next();
							}
						}
						$rs2->db_close();
						// end of LEVEL 2
						$rs->db_next();
					}
				}
				$rs->db_close();
			}
			
			$sql='SELECT products_objs.*,Cabecalho,Ref,u_catetiq,u_coretiq,u_imagetiq,P.ID_Marca,P.Ordem as Ordem2,FPO.ID_ORG as ID_Fam, P.store_icons as store_icons, P.sync
			FROM products_objs
			INNER JOIN products_families_obj FPO on FPO.ID_PROD=products_objs.obj_type_id
			INNER JOIN products_lang PL on PL.ID_PAI=products_objs.obj_type_id
			INNER JOIN products P on P.ID=products_objs.obj_type_id
			WHERE FPO.ID_ORG IN ('.$and.') AND PL.Lang="pt" AND P.Aproved=1 AND products_objs.Visivel=1 group by products_objs.obj_type_id';
            
            echo"<pre>"; echo $sql; echo"</pre>";

			$rs->db_open($db_link,DB_NAME,$sql);

			//Definir o formato dos preços
			date_default_timezone_set("Europe/Lisbon");
			setlocale(LC_TIME,"Portuguese_Standard");
			setlocale(LC_ALL,"en_US.UTF-8;LC_NUMERIC=C");
			setlocale(LC_NUMERIC,'en_US');

			$descontos=array();

			if(!$rs->EOF())
			{
				$prods=array();
				$f_json='var products=[';
				$j=0;
				while(!$rs->EOF())
				{
					$prod_id=$rs->db_data['obj_type_id'];
					$obj_pvp=$price2=$rs->db_data['obj_pvp'];
					$obj_stock=$rs->db_data['obj_stock'];
					$prod_ordem=$rs->db_data['Ordem2'];
					$ID_Marca=$rs->db_data['ID_Marca'];
					$Carrinho=$rs->db_data['Carrinho'];
					$obj_promo_ativo = $rs->db_data['obj_promo_ativo'];
					$precopromo=$obj_promo = $rs->db_data['obj_promo'];
					$obj_destaque = $rs->db_data['obj_destaque'];
					$obj_novo = $rs->db_data['obj_novo'];
					$obj_outlet = $rs->db_data['obj_outlet'];
					$prods['prod_nome']=$rs->db_data['Cabecalho'];
					$prods['prod_id']=$rs->db_data['obj_type_id'];
					$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods,$GLOBALS['site_lang']);
					$ID_Sub_Familia=$rs->db_data['ID_Fam'];

					$aux_icons=$rs->db_data['store_icons'];
					$aux_icons = substr($aux_icons, 0, strlen($aux_icons)-1);
					$aux_icons = str_replace(';', ',', $aux_icons);


					$sync = $rs->db_data['sync'];


					$prod_precos = get_produtc_price($prod_id,'',$rs);//se passar o rs ja faz menos 1 query a bd
					$obj_pvp=$prod_precos['PVP'];
					$obj_promo=$prod_precos['PRECO_ANTIGO'];
					if($obj_pvp != $obj_promo)
					{
						$price2=$prod_precos['PRECO_ANTIGO'];
						
						$obj_promo_ativo=$prod_precos['PROMOCAO'];
						$Promo_descricao=$prod_precos['Promo_descricao'];
						$Promo_data_ini=$prod_precos['Promo_data_ini'];
						$Promo_data_fim=$prod_precos['Promo_data_fim'];
					}
					
					/*
					//Agora vamos ler a margem do produto:
					if($GLOBALS['ignorar_margens']==1 && $Sync==1)
					{
						//Vamos ignorar as margens
					}
					else
					{
						if(!$descontos[$ID_Sub_Familia])
						{
							// VAMOS VERIFICAR SE AS FAMILIAS DO PRODUTO TEM ALGUMA MARGEM
							$margem_formula=get_product_families_Margem_formula($ID_Sub_Familia);
							if(strlen($margem_formula)>0 && $margem_formula !='')
							{
								$margem_formula=str_replace('PVP',$obj_pvp,$margem_formula);
								ob_start();
								eval($margem_formula);
								$margem = ob_get_contents();
								ob_end_clean();
							}
							else $margem=get_product_families($ID_Sub_Familia);
							
							$descontos[$ID_Sub_Familia] = $margem;

						}
						else $margem = $descontos[$ID_Sub_Familia];

						// VAMOS COLOCAR MARGEM
						$pc=$obj_pvp;
						if(isset($GLOBALS['Margem_personalizada']) && $GLOBALS['Margem_personalizada']==1)
						{
							if($precopromo>0)$precopromo=get_margem_personalizada($precopromo,$obj_Supplier_ID,$fornecedor_importacao,$ID_Sub_Familia);
							if($obj_pvp>0)$obj_pvp=get_margem_personalizada($obj_pvp,$obj_Supplier_ID,$fornecedor_importacao,$ID_Sub_Familia);
						}
						if(!is_array($margem))
						{
							if($margem != 0 && $obj_pvp > 0) $obj_pvp=$obj_pvp + ($obj_pvp * ($margem / 100));
							if($margem != 0 && $precopromo > 0) $precopromo=$precopromo + ($precopromo * ($margem / 100));
						}

					}
					*/




					if($j>0)$f_json.=',';

					$prod_ref = $rs->db_data['Ref'];
					$Codigo_Desconto = $rs->db_data['Codigo_Desconto'];
					$titulo= $rs->db_data['Cabecalho'];					

					$titulo = mb_convert_encoding($titulo,'HTML-ENTITIES','UTF-8');
					$titulo = strip_tags($titulo,'<br>');
					$titulo = preg_replace( "/\r|\n/", " ", $titulo);
					$titulo = str_replace('"','',$titulo);
					$titulo = str_replace('\\','',$titulo);




						$ordem=1;
						$ext='png';
						$img_file='files/products/'.$prod_id.'_'.$ordem.'_thum.'.$ext;
						if(!is_file($GLOBALS['site_shell_url'].$img_file) )
						{
							$img_file_original='files/products/'.$prod_id.'_'.$ordem.'.jpg';
							if(is_file($GLOBALS['site_shell_url'].$img_file_original))
							{
								$i_thum=unserialize(IMG_THUM);
								geraimagens($img_file_original,$img_file, $i_thum['w'],$i_thum['h'],$i_thum['crop'],$i_thum['m_trans'],$i_thum['c_white']);
							}
							if(!is_file($GLOBALS['site_shell_url'].$img_file) )$img_file=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo.png';
						}


						$prods['u_catetiq']=$rs->db_data['u_catetiq'];
						$prods['u_coretiq']=$rs->db_data['u_coretiq'];
						if($rs->db_data['u_imagetiq'] != '' && is_file($GLOBALS['site_shell_url'].'files/products/EE/'.$rs->db_data['u_imagetiq'])) $prods['u_imagetiq']=SITE_HTTP_URL.'files/products/EE/'.$rs->db_data['u_imagetiq'];
						else $prods['u_imagetiq']='';


						if($prods['u_catetiq'] == 'A+++')$prods['u_coretiq']='#00a651';
						if($prods['u_catetiq'] == 'A++')$prods['u_coretiq']='#50b848';
						if($prods['u_catetiq'] == 'A+')$prods['u_coretiq']='#bfd730';
						if($prods['u_catetiq'] == 'A')$prods['u_coretiq']='#fff200';
						if($prods['u_catetiq'] == 'B')$prods['u_coretiq']='#fdb913';
						if($prods['u_catetiq'] == 'C')$prods['u_coretiq']='#f36f21';
						if($prods['u_catetiq'] == 'D')$prods['u_coretiq']='#ed1d24';
						if($prods['u_catetiq'] == 'E')$prods['u_coretiq']='#ed1d24';
						if($prods['u_catetiq'] == 'F')$prods['u_coretiq']='#ed1d24';
						if($prods['u_catetiq'] == 'G')$prods['u_coretiq']='#ed1d24';




						$global_promos='[{}]';
						if($price2 != $obj_pvp && $obj_promo > 0 && $obj_promo_ativo == 1)
						{
							$global_promos='['.\show_global_promos($prod_id).']';
						}
						else $price2=0;

						$categories_prod='{}';
						$categories_prod = \getCategoriesProds($prod_id);
						$families_prod = \getFamiliesProds($families);


						// if ($aux_icons != ''){
						// 	echo '<pre>';
						// 	echo 'prod_id: '.$prod_id.'<br>aux_icons: '.($aux_icons);
						// 	echo '</pre>';
						// }

						if($obj_promo<=0)$obj_promo=$obj_pvp;
						
						$f_json.='{
							"a0":"1",
							"linha":"3922",
							"a1":"'.$prod_id.'",
							"a2":'.$prod_ordem.',
							"a3":"'.$prod_ref.'",
							"a4":"'.$obj_pvp.'",
							"a5":"'.$price2.'",
							"a6":"'.$obj_promo.'",
							"a7":"'.$obj_stock.'",
							"a8":"",
							"a9":"'.$img_file.'",
							"a10":"'.$titulo.'",
							"a11":"",
							"a12":"'.$link.'",
							"a13":"'.$obj_promo_ativo.'",
							"a14":"",
							"a15":'.$global_promos.',
							"a16":"'.$obj_destaque.'",
							"a17":"'.$ID_Marca.'",
							"a32":"'.$prods['prod_marca']['marca_nome'].'",
							"a18":['.$categories_prod.'],
							"a19":['.$families_prod.'],
							"a20":"'.$prods["u_imagetiq"].'",
							"a21":"'.$prods["u_catetiq"].'",
							"a22":"'.$prods["u_coretiq"].'",
							"a23":"'.$Carrinho.'",
							"a24":"'.$obj_novo.'",
							"a25":"",
							"a26":"'.$obj_outlet.'",
							"a27":"",
							"a28":"",
							"a29":"",
							"a30":"0",
							"a31":"'.$sync.'",
							"a33":"'.$aux_icons.'"
							}';

							$j++;
					

					$rs->db_next();
				}
				$f_json.='];';
			}
			else
			{
				$f_json='var products=[];';
			}
			$rs->db_close();



			// GRAVAR EM FICHEIRO, nao necessita porque no header ja esta a gravar
			$myFile=$f_original;
			$fh=fopen($myFile, 'w');
			fwrite($fh, $f_json);
			fclose($fh);
		}
		return str_replace("\n","",$f_json);
	}


?>
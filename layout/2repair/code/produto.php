<?php
if(isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__ ) exit();
function containsDecimal($value)
{
    $dec=explode('.', $value);
    if (isset($dec[1]) && $dec[1] > 0) return true;

    return false;
}

function mostra_bloco_simples($prods)
{
    $url=str_replace($GLOBALS['site_http_url'], '', seo('pages.php?page_id='.$GLOBALS['products_page_id'], $prods['prod_id'], 2));
    $dados=cliente_logado();

    // $return ='<div class="col-md-3">';
    $return .= '<div class="prd_d">';
    $return .= '<div class="prd_img"><a style="text-decoration:none" href="'.$url.'" title="'.$prods['prod_nome'].'"><img border="0" src="'.($prods['prd_imgm_new'] == '' ? 'layout/'.PROJETO.'/images/no_photo.png' : $prods['prd_imgm_new']).'" alt="..."></a></div>';
    $return .= '<div class="prd_layer">';
    $return .= '<div class="prd_title"><a target="_top" href="'.$url.'" title="'.$prods['prod_nome'].'">'.$prods['prod_nome'].'</a></div>';
    $return .= '<div class="clear"></div>';
    if ($prods['Ref_Ean'] != '')
	{
        $return .= '<div style="font-size:12px;color:#999">';
        $return .= $prods['Ref_Ean'];
        $return .= '</div>';
        $return .= '<div class="clear"></div>';
    }

    if ($dados)
    {
        if ($prods['prod_precos']['PROMOCAO'] == 1 && $prods['prod_precos']['PRECO_ANTIGO'] > 0 && $prods['prod_precos']['PRECO_ANTIGO'] > $prods['prod_precos']['PVP'])
		{
			$return .= '<div style="text-align: center; display: block; padding: 5px; background: #f8f8f8;">
							<h5 style="padding: 0px; margin: 0px">'.$prod['global_promos'][0]['designacao'].'</h5>
							<span style="font-size: 10px;">'.substr($prod['global_promos'][0]['data_inicio'], 0, 10).' - '.substr($prod['global_promos'][0]['data_fim'], 0,10).'
								<b data-toggle="tooltip" title="" data-original-title="'.$prod['global_promos']['descricao'].'">&nbsp<img src="layout/'.PROJETO.'/images/alert.png" width="13"></b>
							</span>
						</div>';
            $return .= '<div info="'.$prods['prod_id'].'" id="precos_'.$prods['prod_id'].'" class="prdprice_n"><div class="promo"><p>'.numberformat(($prods['prod_precos']['PRECO_ANTIGO']), 3).'</p></div><div class="price"><p>'.numberformat($prods['prod_precos']['PVP'], 3).'</p></div></div>';
        }
		else
		{
            $return .= '<div info="'.$prods['prod_id'].'" id="precos_'.$prods['prod_id'].'" class="prdprice_n"><div class="price"><p>'.numberformat(($prods['prod_precos']['PVP']), 3).'</p></div></div>';
        }
        $return .= '<div class="clear"></div>';
    }
    $return .= '</div>';

    if ($prods['prod_precos']['PVP'] > 0 && $dados) {
        $return .= '<div class="prodby">'.getLinguas('key_adicionar').'<input type="hidden" name="prodid" value="'.$prods['prod_id'].'"><input type="hidden" name="prodfiltros" value=""></div>';
    }
    /* if($dados=cliente_logado())
    {
        $cli_id=$dados['cli_id'];
        if(isProductInWishList($prods['prod_id'], $cli_id))
        {
            $return .= '<div class="prd_whish HvRm produtowl'.$prods['prod_id'].'"  onclick="removeProductWishList2(\''.$prods['prod_id'].'\',\'0\');"><img src="layout/'.PROJETO.'/images/wishlist2_added.png" alt="Favorito" /></div>';
        }
        else
        {
            $return .= '<div class="prd_whish HvRm produtowl'.$prods['prod_id'].'"  onclick="addProductWishList2(\''.$prods['prod_id'].'\');"><img src="layout/'.PROJETO.'/images/wishlist2.png" alt="Favorito" /></div>';
        }
    }
    else
    {
        if(isset($_SESSION['wish_prod_'.$prods['prod_id']]))
        {
            $return .= '<div class="prd_whish HvRm produtowl'.$prods['prod_id'].'"  onclick="removeProductWishList2Offline(\''.$prods['prod_id'].'\',\'0\');"><img src="layout/'.PROJETO.'/images/wishlist2_added.png" alt="Favorito" /></div>';
        }
        else
        {
            $return .= '<div class="prd_whish HvRm produtowl'.$prods['prod_id'].'" onclick="addProductWishList2Offline(\''.$prods['prod_id'].'\');"><img src="layout/'.PROJETO.'/images/wishlist2.png" alt="Favorito" /></div>';
        }
    } */
    $return .= '</div>';
    // $return .= '</div>';

    return $return;
}



function get_personalizacao_produto($prod_id=0, $bloco_filho=0)
{

	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$obj=new DataObj;
	$ordem=0;$on=0;
	$sql2='
			SELECT
				bloco_titulo, Outros
			FROM

				products_personalizacao2 pp
				INNER JOIN personalizacao p ON (p.bloco_id=pp.bloco_id)
				INNER JOIN personalizacao_lang pl ON pl.bloco_id=p.bloco_id
			WHERE
				pp.prod_id="'.$prod_id.'"
				AND pp.Outros_on=1
				AND pp.Outros <> ""
			GROUP BY
				pp.bloco_id
			ORDER BY
				pp.ordem
			';
			 // echo $sql2.'<br>';
	$obj->db_open($db_link,$DB_name,$sql2);

	if(!$obj->EOF())
	{
		$return=''; $a=1; $b=0;
		$TOTAL=$obj->db_rows;
		$TOTAL_COLUNA=ceil($TOTAL / 2);
		//echo $TOTAL;
		$return .= '<div class="col-md-12">';
		while(!$obj->EOF())
		{
			$ordem=$obj->db_data['ordem'];
			$bloco_id=$obj->db_data['bloco_id'];
			$bloco_titulo=$obj->db_data['bloco_titulo'];
			$Outros=$obj->db_data['Outros'];
			$bloco_resumo=$obj->db_data['bloco_resumo'];
			$bloco_titulo_campo=limpa_special($obj->db_data['bloco_titulo']);
			$bloco_id_filho=$obj->db_data['bloco_id_filho'];
			$bloco_tipo=$obj->db_data['bloco_tipo'];

			$bloco_obrigatorio=$obj->db_data['obrigatorio'];
			$obrigatorio_el_id=$obj->db_data['obrigatorio_el_id'];
			$bloco_aparece=$obj->db_data['aparece'];
			$aparece_el_id=$obj->db_data['aparece_el_id'];

			$bloco_preco=$obj->db_data['bloco_preco'];

			// $atributos=get_personalizacao_produto2($prod_id, $bloco_id, $bloco_tipo, $bloco_titulo, $bloco_resumo, $bloco_titulo_campo, $bloco_obrigatorio, $bloco_preco, $obrigatorio_el_id);
			// $return1=$atributos['return'];

			// $atributos2=get_personalizacao_produto2_outros($prod_id, $bloco_id);
			// $return2=$atributos2['return'];

			// if($return1 != '' || $return2 != '')
			// {

				$return .= '<div class="clear"></div>';
				$return .= '<div class="col-md-3" style="padding-top:5px">';

				$return .= '<h5 style="margin-top:0;"><b>'.$bloco_titulo.'</b></h5>';

				$return .= '</div><div class="col-md-9" style="padding-top:5px">';
				$return .= nl2br($Outros);
				// if($return1 != '') $return .= $return1;
				// if($return2 != '') $return .= $return2;


				$return .= '</div>';
			// }
			$b++;
			$obj->db_next();
		}
		$return .='</div>';
	}
	$obj->db_close(1);

	return array('return' => $return);
}

function get_personalizacao_produto2($prod_id=0, $bloco_id_pai=0, $bloco_tipo=0, $bloco_titulo_p='', $bloco_titulo_p2='', $bloco_titulo_campo='', $bloco_obrigatorio=0, $bloco_preco=0, $obrigatorio_el_id=0)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$obj=new DataObj;
	$ordem=0;$on=0;
	$sql2='
			SELECT
				pp.bloco_id, pp.ordem,bloco_titulo, bloco_resumo, bloco_preco, pp.bloco_id_filho
			FROM

				products_personalizacao pp
				INNER JOIN personalizacao p ON (p.bloco_id=pp.bloco_id_filho)
				INNER JOIN personalizacao_lang pl ON pl.bloco_id=p.bloco_id
			WHERE
				pp.prod_id="'.$prod_id.'"
				AND pp.bloco_id="'.$bloco_id_pai.'"
				AND pp.Outros_on=0
				AND pl.bloco_lang="'.$GLOBALS['site_lang'].'"
			ORDER BY
				pp.ordem, pp.ordemp
			';
			// echo $sql2.'<br>';
	$obj->db_open($db_link,$DB_name,$sql2);

	if(!$obj->EOF())
	{
		$return='';


		$return2='';
		while(!$obj->EOF())
		{
			$ordem=$obj->db_data['ordem'];
			$bloco_id=$obj->db_data['bloco_id'];
			$bloco_titulo=$obj->db_data['bloco_titulo'];
			$bloco_id_filho=$obj->db_data['bloco_id_filho'];
			$bloco_preco=$obj->db_data['bloco_preco'];


			$return .= '<h5 style="margin-top:0;font-weight:normal">'.$bloco_titulo.'</h5>';

			$obj->db_next();
		}


	}
	$obj->db_close(1);

	return array('return' => $return);
}

function get_personalizacao_produto2_outros($prod_id=0, $bloco_id_pai=0)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$obj=new DataObj;
	$ordem=0;$on=0;
	$sql2='
			SELECT
				pp.Outros
			FROM

				products_personalizacao pp
			WHERE
				pp.prod_id="'.$prod_id.'"
				AND pp.bloco_id="'.$bloco_id_pai.'"
				AND pp.Outros_on=1
			ORDER BY
				pp.ordem
			';
			// $return .= $sql2.'<br>';
	$obj->db_open($db_link,$DB_name,$sql2);

	if(!$obj->EOF())
	{
		$return='';


		$return2='';
		while(!$obj->EOF())
		{

			$bloco_titulo=$obj->db_data['Outros'];



			$return .= '<h5 style="margin-top:0;font-weight:normal">'.str_replace("\n", '<br>', $bloco_titulo).'</h5>';

			$obj->db_next();
		}
	}
	$obj->db_close(1);

	return array('return' => $return);
}

function ficha_produto_amp($prods)
{
	$tem_qtt=0; $label_promo='';
	$precos=$prods['prod_precos'];
	$PODE_ENCOMENDAR=$precos['PODE_ENCOMENDAR'];
    $w=322;
	$h=79;
    $tam=count($prods['prd_imgs']['img_cart']);

	$return .= "<div class='container'><div class=\"header\">";
	$return .= '<div class="amp">';
    $return .= '<amp-img src="/files/modulos_config_site/1_1.png"
	    width="'.$w.'"
	    height="'.$h.'"
	    layout="responsive"
	    alt="'.rtrim($prods['prod_nome'], '-').'"></amp-img>';
	$return .= '</div></div>';

	$return .='



      <h2 class="m1">'.rtrim($prods['prod_nome'], '-').'</h2>';
    if ($prods['Ref_Ean'] != '') $return .= '<h5 class="amp"><strong>EAN '.$prods['Ref_Ean'].'</strong></h5>';
	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		$w=298;
		$h=298;

		$return .= '<amp-img src="'.$prods['prd_imgs']['img_med'][0].'"
	    width="'.$w.'"
	    height="'.$h.'"
	    layout="responsive"
	    alt="'.rtrim($prods['prod_nome'], '-').'"></amp-img>';
	}
	else
	{
		$return .= '<amp-img src="'.$prods['prd_imgm_med'].'"
	    width="'.$w.'"
	    height="'.$h.'"
	    layout="responsive"
	    alt="'.rtrim($prods['prod_nome'], '-').'"></amp-img><br>';
	}


	$return .='

      <div class="m1">
        <amp-social-share type="twitter"
                          width="30"
                          height="22"></amp-social-share>
        <amp-social-share type="gplus"
                          width="30"
                          height="22"></amp-social-share>
        <amp-social-share type="email"
                          width="30"
                          height="22"></amp-social-share>
        <amp-social-share type="pinterest"
                          width="33"
                          height="22"></amp-social-share>
      </div>

      <p id="product-description" class="m1">'.strip_html_tagsc($prods['prod_nome'].' '.$prods['prod_descricao2']);




	$return .='
	</p>


	<p class="price-description">Preço:';


	$tem_qtt=0;
	if($prods['prod_precos']['PVP'] > 0)
	{
		$pvp=$prods['prod_precos']['PVP'];
		if($prods['prod_precos']['TEM_IVA'] == 0 && $pvp) $return .= numberformat($pvp);
		else if($pvp) $return .= '<div class="amp"><strong class="amp_preco">'.numberformat($pvp).'</strong></div><br>';
	}



	$stock_txt='';
	if($precos['STOCK'] >= 2) $stock_txt='<div class="amp disponivel" title="Disponibilidade Total"> Stock : Disponibilidade Total</div>';
	elseif($precos['STOCK'] == 1) $stock_txt='<div class="amp limitado" title="Disponibilidade Reduzida"> Stock : Disponibilidade Reduzida</div>';
	else $stock_txt='<div class="amp esgotado" title="Disponivel Brevemente"> Stock : Disponivel Brevemente</div>';
	$return .= $stock_txt;

	$return .='</p>';


	$return .='

  <amp-selector role="tablist" layout="container" class="ampTabContainer ampstart-headerbar-nav" keyboard-select-mode="select">
  <div role="tab" class="tabButton h4 ampstart-nav-item" selected option="a">SOBRE</div>
  <div role="tabpanel" class="tabContent p1 p">';

	$tem_filtros=0;
    $filtros=filtros_ficha_produto($prods['prod_id'], $prods['fam_id']);
	if ($filtros) $tem_filtros=1;
	$filtros2=filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
	if($filtros2)
	{
		$return .= $filtros2;
	}



	global $https;
	$canonical=str_replace('amp','p',$https.$_SERVER['HTTP_HOST'].parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ));
	$return .= '<a href="'.$canonical.'"><button class="amp amp_btn btn" type="button"><span>'.getLinguas('key_comprar').'</span></button></a>';
	$tem_qtt=1;


	$descricao_verifica=strip_html_tags($prods['prod_descricao']);
	$detalhe_verifica=strip_html_tags($prods['prod_como_funciona']);
	$ficha_verifica=strip_html_tags($prods['prod_envio']);
	$prod_video=$prods['prod_video'];
	$script=str_replace(array('http://youtu.be/', 'https://youtu.be/', 'http://www.youtube.com/watch?v=', 'https://www.youtube.com/watch?v='), '//www.youtube.com/embed/',$prod_video);


	if($descricao_verifica !='' || $detalhe_verifica != '' || $ficha_verifica != '' || $prod_video != '')
	{
		$return .= '<div class="amp">

		<div class="resp-tabs-container amp">
		'.($descricao_verifica!='' ? '<div class="amp amp_small"><p>'.nl2br(strip_html_tags_fp($prods['prod_descricao2'])).'</p></div>' : '').'
		'.($detalhe_verifica!='' ? '<div class="amp amp_small"><p>'.$prods['prod_como_funciona'].'</p></div>' : '').'
		'.($ficha_verifica!='' ? '<div class="amp amp_small"><p>'.$prods['prod_envio'].'</p></div>' : '').'
		'.($prod_video!='' ? '<div class="amp"><p><amp-youtube layout="responsive" autoplay width="480" height="270" data-videoid="'.str_replace('//www.youtube.com/embed/','',$script).'"></amp-youtube></p></div>' : '').'

		</div>
		</div>';
	}
	$return .= "</div>";
	$return .= '
	</div>
	</amp-selector>';
	/*

    $tem_filtros=0;
    $filtros=filtros_ficha_produto($prods['prod_id'], $prods['fam_id']);
	if ($filtros) $tem_filtros=1;

	$return .= '<h1 itemprop="name" class="amp titulo-prod">'.rtrim($prods['prod_nome'], '-').'</h1><br><br>';

	$filtros2=filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
	if($filtros2)
	{
		$return .= '<div class="amp">'.$filtros2.'</div>';

	}
	$tem_qtt=0;
	if($prods['prod_precos']['PVP'] > 0)
	{
		$pvp=$prods['prod_precos']['PVP'];
		if($prods['prod_precos']['TEM_IVA'] == 0 && $pvp) $return .= numberformat($pvp);
		else if($pvp) $return .= '<div class="amp"><strong>'.numberformat($pvp).'</strong></div><br>';
	}
	if(($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1)&& $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
	{
		if($tem_filtros) $return .= $filtros;
	}

	$stock_txt='';

	if($precos['STOCK'] >= 3) $stock_txt='<div class="amp disponivel" title="Disponibilidade Total"> Stock : Disponibilidade Total</div>';
	elseif($precos['STOCK'] == 2) $stock_txt='<div class="amp limitado" title="Disponibilidade Reduzida"> Stock : Disponibilidade Reduzida</div>';
	elseif($precos['STOCK'] == 1) $stock_txt='<div class="amp porencomenda" title="Disponivel por Encomenda"> Stock : Disponivel por Encomenda</div>';
	else $stock_txt='<div class="amp esgotado" title="Disponivel Brevemente"> Stock : Disponivel Brevemente</div>';

	$return .= $stock_txt;
	global $https;
	$canonical=str_replace('amp','p',$https.$_SERVER['HTTP_HOST'].parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ));
	$return .= '<a href="'.$canonical.'"><button class="amp amp_btn btn" type="button"><span>'.getLinguas('key_comprar').'</span></button></a>';
	$tem_qtt=1;


	$descricao_verifica=strip_html_tags($prods['prod_descricao']);
	$detalhe_verifica=strip_html_tags($prods['prod_como_funciona']);
	$ficha_verifica=strip_html_tags($prods['prod_envio']);
	$prod_video=$prods['prod_video'];
	$script=str_replace(array('http://youtu.be/', 'https://youtu.be/', 'http://www.youtube.com/watch?v=', 'https://www.youtube.com/watch?v='), '//www.youtube.com/embed/',$prod_video);


	if($descricao_verifica !='' || $detalhe_verifica != '' || $ficha_verifica != '' || $prod_video != '')
	{
		$return .= '<div class="amp">

		<div class="resp-tabs-container amp">
		'.($descricao_verifica!='' ? '<div class="amp amp_small"><p>'.nl2br(strip_html_tags_fp($prods['prod_descricao2'])).'</p></div>' : '').'
		'.($detalhe_verifica!='' ? '<div class="amp amp_small"><p>'.$prods['prod_como_funciona'].'</p></div>' : '').'
		'.($ficha_verifica!='' ? '<div class="amp amp_small"><p>'.$prods['prod_envio'].'</p></div>' : '').'
		'.($prod_video!='' ? '<div class="amp"><p><amp-youtube layout="responsive" autoplay width="480" height="270" data-videoid="'.str_replace('//www.youtube.com/embed/','',$script).'"></amp-youtube></p></div>' : '').'

		</div>
		</div>';
	}

	$return .= "</div>";
	*/
	$return .= '<div class="amp amp_bg_dark"><a class="amp_url" href="http://amp.memogadget.com">powered by AMP memogadget.com</a></div>';

    return $return;
}

function ficha_produtoold($prods)
{
    
	$new_prods = verifica_promo($prods['prod_id'], $prods['prod_precos']);
        
	if(!empty($new_prods))
	{
		$prods = $new_prods;
	}
	if(isset($_GET['amp']) && intval($_GET['amp']) == 1) return ficha_produto_amp($prods);

	$not_produto_standard=$prods['produto_standard'];
	$c_submissao_ficheiro=$prods['c_submissao_ficheiro'];

	if($not_produto_standard==1)return ficha_produto_nstandard($prods);

	global $tem_produtos_visualizados;
    $dados_cliente=cliente_logado();


    $P_CONF=unserialize(PROD_CONF);

    if($tem_produtos_visualizados)
    {
	    ?>

	    <script>
		$(document).ready(function()
		{
			$.ajax({
	        type: "POST",
	        url: SITE_HTTP_AJAX_URL + "addRemoveProductVisualizados.php",
	        data: {action: "add", prodid: <?php echo $prods['prod_id']; ?>}
		    }).done(function (resultado) {


		    });
		});

	    </script>

	    <?php
	}

	$return='<link rel="stylesheet" href="layout/'.PROJETO.'/css/css_external/product_v_'.filemtime('layout/'.PROJETO.'/css/css_external/product.css').'.css" media="all"/> ';

	$return .= '<script>quantityAvailable=9999;</script>';
	$return .= '<script type="text/javascript" src="layout/'.PROJETO.'/css/css_external/product.js"></script> ';
    $return .= BREADCRUMBS(1, intval($prods['fam_id']));


	$tem_qtt=0;
	$label_promo='';
	$precos=$prods['prod_precos'];

	$PODE_ENCOMENDAR=$precos['PODE_ENCOMENDAR'];

	$today = date("U");

	if ((($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1))
	{
		if ($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
		{
			//$return .= '<div style="text-align: center; display: block; padding: 5px; background: #f8f8f8;"><h5 style="padding: 0px; margin: 0px">'.$prods['global_promos'][0]['designacao'].'</h5><span style="font-size: 10px;">'.substr($prods['global_promos'][0]['data_inicio'], 0, 10).' - '.substr($prods['global_promos'][0]['data_fim'], 0,10).'<b data-toggle="tooltip" title="" data-original-title="'.$prods['global_promos']['descricao'].'">&nbsp<img src="layout/'.PROJETO.'/images/alert.png" width="13"></b></span></div>';
			$label_promo='<div class="ribbon-wrapper2"><img src="layout/'.PROJETO.'/images_gerado/promo.png" alt="" /></div>';
		}
	}

    $return .= '<div class="primary_block row"><div class="container"><div class="top-hr"></div></div>';


    if($not_produto_standard)$return.='<input type="hidden" id="produto_standard" name="produto_standard" value="0">';
	else $return.='<input type="hidden" id="produto_standard" name="produto_standard" value="1">';


    $return .= '<div class="pb-left-column col-xs-12 col-sm-12 col-md-6">';



    $tam=count($prods['prd_imgs']['img_cart']);
	if($prods['u_catetiq'] )
	{
		if($prods['u_imagetiq'] != '')
		{
			$temp=explode(".",$prods['u_imagetiq']);
			if(strtolower(end($temp)) == "pdf" ||  strtolower(end($temp)) == "jpg" ||  strtolower(end($temp)) == "png")
			{
				$return .= '<a href="'.$prods['u_imagetiq'].'" target="_blank" class="eenergia " style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</a>';
			}
			else
			{
				$return .= '<a class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].';cursor:pointer;" href="'.$prods['u_imagetiq'].'">'.$prods['u_catetiq'].'</a>';
			}
		}
		else
		{
			$return .= '<div class="eenergia " style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</div>';
		}
		if($prods['EtiquetaEnergiaNova']==1) $return .= '<div class="g_a">&nbsp;</div>';
	}

	if (!strpos($prods['prd_imgs']['img'], 'no_photo') !== false) {
		$img_type = array('img_cart','img_med','img_new','img_news','img_fb');
		$m = 1;
		foreach ($img_type as $imty) {
			if (strpos($prods['prd_imgs'][$imty], 'no_photo') !== false) {
			    $m = 0;
			    break;
			}
		}
		if(!$m){
			$newimg = gerarneededimages($prods['prod_id']);
		}
	}

	$return .= "<div class='product-gallery-block resp1_ '>";
	$return .= '<div class="campanhas-prods" style="display:none;position:absolute;top:0;z-index:9999"></div>';
	$return .= "<ul class='product-gallery'>";

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
			if($figi==0)
			{
				$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
				$return .= $label_promo;
				//$return .= '<span class="helper"></span>';
				if($tam>1)$return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
				else $return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
				$return .= '</li>';
			}
			else
			{
				$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
			}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul>';

	$return .= "</div>";
	/*$return .= "<div class='product-gallery-block resp2'>";
	$return .= '<div class="campanhas-prods" style="display:none;position:relative;z-index:9999"></div>';
	$return .= "<ul class='product-gallery-resp'>";

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
		if($figi==0) {$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		else {$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul>';
	$return .= '</div>';*/


    $tem_filtros=0;
    $filtros = filtros_ficha_produto($prods['prod_id'], $prods['fam_id']);

	if ($filtros) $tem_filtros=1;


	$return .= '</div>';
	$return .= '<div class="pb-right-column col-xs-12 col-sm-12  col-md-1"></div>';

	$return .= '<div class="pb-center-column col-xs-12 col-sm-12 col-md-5">
	<div class="row">
	<div class="col-sm-12">
	<h1 itemprop="name" class="titulo-prod">'.rtrim($prods['prod_nome'], '-').'</h1>';

	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang,$site_http_url;
	$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);
	$obj = new Dataobj;
	$sql = 'SELECT * FROM brands_lang WHERE ID_PAI =(SELECT ID_Marca FROM products whERE id = '.$prods['prod_id'].')';
	$obj->db_open($db_link, $DB_name, $sql);
	if(!$obj->EOF())
	{
		$prods_marca_lang = $obj->db_data['Nome'];
	}
	$obj->db_close();

	if ($prods['Ref_Ean'] != '') $return .= '<h5 style="margin-top:0"><strong>EAN '.$prods['Ref_Ean'].'</strong></h5>';
	$return .= '<span><h4>'.$prods_marca_lang.'</h4></span>';
	$return .= '<div class="clear"></div> <br>';
	

	$return .= '<style> .awesome-content{display:inline-block; width: 10px; height: 10px; opacity:0.8; font-size: 13px; margin-left: 4px; margin-top: -2px; } </style>';
	$return .= '<div class="inputs">';

	// $filtros2 = filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
	if($filtros2)
	{
		$return .= '<div class="descricao">';
		$return .= $filtros2;
		$return .= '</div>';
	}

	/* if (strip_html_tags($prods['prod_descricao']) != '')
	{

		$return .= '
		<div class="descricao">
		<p>'.nl2br(strip_html_tags_fp($prods['prod_descricao'])).'</p>
		</div>';
	} */

	$return .= '</div></div></div><div class="clear"></div>';


	$return .= '<div class="box-info-product">';
	$tem_qtt=0;
		$return .= '<div class="content_prices clearfix">';
		if ($prods['prod_precos']['PROMOCAO'] == 1 && strtotime($prods['prod_precos']['Promo_data_fim']) >= strtotime($prods['prod_precos']['Promo_data_ini']) && $prods['prod_precos']['Promo_data_fim']!='0000-00-00' && $prods['prod_precos']['Promo_data_ini']!='0000-00-00')
		{
			$return .= '<div class="tag tag-promocao" style="font-size:20px;line-height:28px">';
			$return .= '<span style="text-decoration:line-through;color:#656565">'.numberformat($prods['prod_precos']['PRECO_ANTIGO'],2).'</span><br>';
			$return .= '</div>';
		}
		$return .= '<div class="price" id="pricechange">';
		$txt_campanhas = '';
		if ($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
		{
			$txt_campanhas = $prods['prod_precos']['Promo_descricao'];
		}
		$return .= '<p class="our_price_display" itemtype="http://schema.org/Offer" itemscope="" itemprop="offers">';
		if($prods['prod_precos']['PVP'] > 0)
		{
			$pvp=$prods['prod_precos']['PVP'];

			if($prods['prod_precos']['IVA'] > 0)
			{
				$pvp_com_iva=$prods['prod_precos']['PVP'];
				$pvp_sem_iva=($prods['prod_precos']['PVP']/(1+$prods['prod_precos']['IVA']/100));
			}
			else
			{
				$pvp_sem_iva=$prods['prod_precos']['PVP'];
				$pvp_com_iva=($prods['prod_precos']['PVP']*(1+$prods['prod_precos']['IVA']/100));
			}
			// a pedido do cliente dia 18-01-2021
			// $return .= '<span style="font-size:16px">'.numberformat($pvp_sem_iva).' (Sem IVA)</span><br>';
			//$return .= '<span style="font-size:26px;color:#10892b">'.numberformat($pvp_com_iva).' (Com IVA)</span><br>';
			$return .= '<span style="font-size:26px">'.numberformat($pvp_com_iva).'</span><br>';
			/*if($prods['prod_precos']['TEM_IVA'] == 0 && $pvp) $return .= numberformat($pvp).' ';
			else if($pvp) $return .= numberformat($pvp);*/
		}
		$return .= '</p>';
		$return .='</div>';
		$return .= '</div>';
		//***********************************tem_extensao_garantia
			if(isset($GLOBALS['carrinho_conf']) && $GLOBALS['carrinho_conf']['tem_extensao_garantia'] == 1)
			{
				$garantia=extensao_garantia_prod($prods['prod_id'],$prods['prod_precos']['PVP']);
				if(!empty($garantia))
				{
					$return.='<div class="clear"></div><div class="blocos_escolha 902"><h3 style="font-size:16px">Extensão de Garantia</h3><div>';
					$return.='<div class="cont" style="padding-bottom:5px"><div class="prdprice_n" style="font-size:11px;text-align:left"><label class="lbl_radio" for="prod_garantia" style="width:auto;padding:0;padding-left:25px;text-align:left">Sem Garantia Extra<input type="radio" name="prod_garantia" id="prod_garantia" value="0" checked="checked" /></label></div><div class="clear"></div></div>';
					$return.='<div class="clear"></div>';

					for($a=0; $a<count($garantia); $a++)
					{
						$garantia[$a]['titulo'] = 'Garantia Extra de '.$garantia[$a]['anos'].($garantia[$a]['anos'] > 1 ? ' anos' : ' ano' ).'&nbsp';
						$return.='<div class="cont"><div class="prdprice_n floatleft" style="font-size:11px;text-align:left"><label class="lbl_radio " for="prod_garantia_'.$garantia[$a]['id'].'" style="width:auto;padding:0;padding-left:25px">'.$garantia[$a]['titulo'].'&nbsp; '.($garantia[$a]['info'] != '' ? '<div class="awesome-content tooltip" title="'.htmlentities($garantia[$a]['info']).'" aria-hidden="false" ><i class="fa fa-info-circle " ></i></div>' : '').'  <input type="radio" name="prod_garantia" id="prod_garantia_'.$garantia[$a]['id'].'" value="'.$garantia[$a]['id'].'" /></label></div>';
						$return.='<div class="prdprice_n floatright " style="text-align:right;width:100%;">';
						$return.=($garantia[$a]['promo_ativo'] == 1 ? '<span style="text-decoration: line-through; font-size:11px;color:#333333">'.numberformat($garantia[$a]['valor_antigo']).'</span>&nbsp; <span style="font-size:12px">'.($garantia[$a]['valor'] > 0 ? 'Agora: ' : '').'</span>&nbsp;' : '&nbsp; ').''.($garantia[$a]['valor'] > 0 ? '+ '.numberformat($garantia[$a]['valor']) : 'Gratuíto');
						$return.='</div><div class="clear"></div></div>';
					}
					$return .='</div>';
					$return .='</div>';
				}
			}
			//***********************************tem_servicos_extra
			if(isset($GLOBALS['carrinho_conf']) && $GLOBALS['carrinho_conf']['tem_servicos_extra'] == 1)
			{
				$servicos_extra=servicos_extra_prod($prods['prod_id'],$prods['prod_precos']['PVP']);
				if(!empty($servicos_extra))
				{
					$return.='<div class="clear"></div><div class="blocos_escolha 902"><h3 style="font-size:16px">Serviços Extra</h3><div>';
					$return.='<div class="cont" style="padding-bottom:5px"><div class="prdprice_n" style="font-size:11px;text-align:left"><label class="lbl_radio" for="prod_servicos_extra" style="width:auto;padding:0;padding-left:25px;text-align:left">Sem Serviços Extra<input type="radio" name="prod_servicos_extra" id="prod_servicos_extra" value="0" checked="checked" /></label></div><div class="clear"></div></div>';
					$return.='<div class="clear"></div>';

					for($a=0; $a<count($servicos_extra); $a++)
					{
						$return.='<div class="cont"><div class="prdprice_n floatleft" style="font-size:11px;text-align:left"><label class="lbl_radio " for="prod_servicos_extra_'.$servicos_extra[$a]['id'].'" style="width:auto;padding:0;padding-left:25px">'.$servicos_extra[$a]['titulo'].'&nbsp; '.($servicos_extra[$a]['info'] != '' ? '<div class="awesome-content tooltip" title="'.htmlentities($servicos_extra[$a]['info']).'" aria-hidden="false" ><i class="fa fa-info-circle " ></i></div>' : '').'  <input type="radio" name="prod_servicos_extra" id="prod_servicos_extra_'.$servicos_extra[$a]['id'].'" value="'.$servicos_extra[$a]['id'].'" /></label></div>';
						$return.='<div class="prdprice_n floatright " style="text-align:right;width:100%;">';
						$return.=($servicos_extra[$a]['promo_ativo'] == 1 ? '<span style="text-decoration: line-through; font-size:11px;color:#333333">'.numberformat($servicos_extra[$a]['valor_antigo']).'</span>&nbsp; <span style="font-size:12px">'.($servicos_extra[$a]['valor'] > 0 ? 'Agora: ' : '').'</span>&nbsp;' : '&nbsp; ').''.($servicos_extra[$a]['valor'] > 0 ? '+ '.numberformat($servicos_extra[$a]['valor']) : 'Gratuíto');
						$return.='</div><div class="clear"></div></div>';
					}
					$return .='</div>';
					$return .='</div>';
				}
			}
			//***********************************tem_multiportes
			if(isset($GLOBALS['carrinho_conf']) && $GLOBALS['carrinho_conf']['tem_multiportes'] == 1)
			{
				$portes=multi_portes_prod($prods['prod_id'],$prods['prod_precos']['PVP']);
				if(!empty($portes))
				{
					$return.='<div class="clear"></div><div class="blocos_escolha xpto"><h3 style="font-size:16px;">Entrega</h3><div>';
					$return.='<div class="clear"></div>';
					for($a=0; $a<count($portes); $a++)
					{
						$return.='<div class="cont"><div class="prdprice_n floatleft" style="font-size:11px;text-align:left"><label class="lbl_radio " for="prod_porte_'.$portes[$a]['id'].'" style="width:auto;padding:0;padding-left:25px">'.$portes[$a]['titulo'].'&nbsp; '.($portes[$a]['info'] != '' ? '<div class="awesome-content tooltip" title="'.htmlentities($portes[$a]['info']).'" aria-hidden="false"><i class="fa fa-info-circle " ></i></div>' : '').'  <input type="radio" name="prod_porte" id="prod_porte_'.$portes[$a]['id'].'" value="'.$portes[$a]['id'].'" /></label></div>';
						$return.='<span class="termos">Li e aceito os <a href="'.$portes[$a]['termos'].'" target="_blank"><u>Termos e Condições</u></a></span><div class="clear"></div>';
						$return.='<div class="prdprice_n floatright" style="text-align:right;width:100%">';
						$return.=($portes[$a]['promo_ativo'] == 1 ? '<span style="text-decoration:line-through;font-size:11px;color:#333333">'.numberformat($portes[$a]['valor_antigo']).'</span>&nbsp; <span style="font-size:12px">'.($portes[$a]['valor'] > 0 ? 'Agora: ' : '').'</span>&nbsp;' : '&nbsp; ').''.($portes[$a]['valor'] > 0 ? '+ '.numberformat($portes[$a]['valor']) : 'Gratuíto');
						$return.='</div><div class="clear"></div></div>';
					}
					$return .='</div></div>';
				}
			}
			//***********************************
		$return .= '<div class="product_attributes clearfix">';
	
		$stock_txt='';

		if($precos['STOCK'] >= 2) $stock_txt='<span class="disponivel" title="Disponibilidade Total" > <img src="layout/'.PROJETO.'/images/status.png" alt="Disponibilidade Total" title="Disponibilidade Total"> Em stock</span>';
		elseif($precos['STOCK'] == 1) $stock_txt='<span class="limitado" title="Disponibilidade Reduzida"> <img src="layout/'.PROJETO.'/images/status_away.png" alt="Disponibilidade Reduzida" title="Disponibilidade Reduzida"> Stock Reduzido</span>';
		else $stock_txt='<span class="esgotado" title="Disponivel Brevemente"> <img src="layout/'.PROJETO.'/images/status_busy.png" alt="Disponivel por Encomenda" title="Disponivel por Encomenda"> Disponível Brevemente</span>';

		$wish=''; $res=0;
		if($dados_cliente)
		{
			$cli_id=$dados_cliente['cli_id'];
			if(isProductInWishList($prods['prod_id'], $cli_id, $_SESSION['CLIENTE_ID_TEMP'])) $res=1;
			else $res=0;
		}
		elseif($_SESSION['CLIENTE_ID_TEMP'] != '')
		{
			if(isProductInWishList($prods['prod_id'], 0, $_SESSION['CLIENTE_ID_TEMP'])) $res=1;
			else $res=0;
		}

		if($res == 1) $wish='<a class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\', 0);return false;"><span title="'.getLinguas('key_wishlist_rem').'">'.getLinguas('key_wishlist_rem').'<i style="margin-left:5px;" class="fas fa-heart" aria-hidden="true"></i></span></a>';
		else $wish='<a class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="addProductWishList(\''.$prods['prod_id'].'\');return false;"><span title="'.getLinguas('key_wishlist_add').'">'.getLinguas('key_wishlist_add').'<i style="margin-left:5px;" class="far fa-heart" aria-hidden="true"></i></span></a>';



		$return .= '</div>';


		$return .= '<div class="clear"></div><br>';

		if($prods['prod_estado'] != ''){
			$return .= '<div class="grade">';
			$return .= '<h4><strong>GRADE</strong></h4>';
			// $return .= '<br>';
			$return .= '<span style="border: 1px solid;border-radius: 5px; padding: 5px 25px;font-weight: 900;font-size: 15px;">GRADE '.$prods['prod_estado'].'</span>';
			
			if($prods['prod_estado'] == 'SWAP'){
				$return .= '<br><br>';
				$return .= '<span style="font-size: 12px;"><strong>  (SWAP: </strong> O telefone está selado, não foi aberto.)</span>';
			}
			elseif ($prods['prod_estado'] == 'A+') {
				$return .= '<br><br>';
				$return .= '<span style="font-size: 12px;"><strong>  (A+: </strong> Como novo: O telefone encontra-se igual a novo, sem marcas ou riscos.)</span>';
			}
			elseif ($prods['prod_estado'] == 'A') {
				$return .= '<br><br>';
				$return .= '<span style="font-size: 12px;"><strong>  (A: </strong>  Muito bom: O telefone pode apresentar marcas ligeiras, pouco visíveis, tais como pequenos riscos, no entanto nunca marcas muito perceptíveis.)</span>';
			}
			elseif ($prods['prod_estado'] == 'B') {
				$return .= '<br><br>';
				$return .= '<span style="font-size: 12px;"><strong>  (B: </strong> Bom: Apresenta marcas visíveis, tais como riscos, amolgadelas e outras marcas.)</span>';
			}
			elseif ($prods['prod_estado'] == 'C') {
				$return .= '<br><br>';
				$return .= '<span style="font-size: 12px;"><strong>  (C: </strong> Satisfatório: O telefone apresenta marcas muito visíveis, tais como riscos muito acentuados e amolgadelas profundas.)</span>';
			}
			$return .= '</div>';
			
		}



		$return .= '<div class="clear"></div><br>';

		//if($prods['prod_bateria'] != ''){
		if(($prods['fam_id'] == '163')&&($prods['prod_bateria'] != '' ) ){// echo '<pre>'.$prods['fam_id'].'</pre>';
		
		$bateria = str_replace('%', '', $prods['prod_bateria']);

			if($bateria > 0 ){
				//$bateria = '100';

			$return .= '<div class="bateria">';
			$return .= '<h4><strong>BATERIA</strong></h4>';
			// $return .= '<br>';
			$return .= '<span style="border: 1px solid;border-radius: 20px;padding: 5px 25px;font-weight: 900;font-size: 15px;">BATERIA '.$prods['prod_bateria'].'</span>';
			$return .= '</div>';
            }
		}

	/*	if($prods['fam_id'] == '163'){
			$return .= '<br><div class="clear"></div><br>';
			$return .= '<a class="bt_imgs fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProdutoImgs.php?idprod='.$prods['prod_id'].'"> <img src="/layout/weblec/images/camara.svg"> SOLICITAÇÃO DE FOTOS DO EQUIPAMENTO </a>';
		}
*/
		$return .= '<br><div class="clear"></div><br>';

		
		if($prods['prod_localizacao_fisica'] != '')
		{
			$return .= '<div class="localizacao_fisica">';
			$return .= '<h4 style="margin-top: 9px;"><strong>STOCK: </strong>';

			$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_on.svg"><strong>ONLINE | </strong><strong style="color: #0fa200;">(Disponível) </strong></span>';
			$return .= '</h4><br>';

			$loc_loja = $prods['prod_localizacao_fisica'];
			if($loc_loja == 'Porto' || $loc_loja == 'PORTO' || $loc_loja == 'porto')
			{
				$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_on.svg"> <strong style="text-transform: uppercase;">LOJA '.$prods['prod_localizacao_fisica'].' | </strong><strong style="color: #0fa200;">(Disponível) </strong></span>';
				$return .= '<br>';
				$return .= '<span> <img src=/weblec"/layout/weblec/images/stock_encomenda.svg"> <strong style="text-transform: uppercase;">LOJA MATOSINHOS | </strong><strong>(Por Encomenda) </strong></span>';
			}
			elseif($loc_loja == 'Matosinhos' || $loc_loja == 'MATOSINHOS' || $loc_loja == 'matosinhos')
			{
				$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_on.svg"> <strong style="text-transform: uppercase;">LOJA '.$prods['prod_localizacao_fisica'].' | </strong><strong style="color: #0fa200;">(Disponível) </strong></span>';
				$return .= '<br>';
				$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_encomenda.svg"> <strong style="text-transform: uppercase;">LOJA PORTO | </strong><strong>(Por Encomenda) </strong></span>';
			}
		
			$return .= '</div>';
			$return .= '<br><div class="clear"></div><br>';
		}
		else
		{
			$return .= '<div class="localizacao_fisica">';
			$return .= '<h4 style="margin-top: 9px;"><strong>STOCK: </strong>';
			$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_on.svg"><strong>ONLINE | </strong><strong style="color: #0fa200;">(Disponível) </strong></span>';
			$return .= '</h4><br>';
			$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_encomenda.svg"> <strong style="text-transform: uppercase;">LOJA MATOSINHOS | </strong><strong>(Por Encomenda) </strong></span>';
			$return .= '<br>';
			$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_encomenda.svg"> <strong style="text-transform: uppercase;">LOJA PORTO | </strong><strong>(Por Encomenda) </strong></span>';
			$return .= '</div>';
			$return .= '<br><div class="clear"></div><br>';
		}

    if($prods['fam_id'] == '163'){
        $return .= '<br><div class="clear"></div><br>';
        $return .= '<a class="bt_imgs fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProdutoImgs.php?idprod='.$prods['prod_id'].'"> <img src="/layout/weblec/images/camara.svg"> Clique para solicitar fotos do equipamento </a>';
    }

		$return .= '<div class="box-cart-bottom">';


		if(($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
		{
			$return .= '<p id="quantity_wanted_p">
			<label>'.getLinguas('key_quantidade',$GLOBALS['site_lang']).'</label>
			<input type="text" value="1" class="text" id="quantity_wanted" name="qty" style="border: 1px solid rgb(189, 194, 201);border-radius: 5px;">
			<a class="btn btn-default button-minus product_quantity_down" data-field-qty="qty" href="#">
			<span>
			<i class="fa fa-minus"></i>
			</span>
			</a>
			<a class="btn btn-default button-plus product_quantity_up" data-field-qty="qty" href="">
			<span>
			<i class="fa fa-plus"></i>
			</span>
			</a>
			<span class="clearfix"></span>
			</p>';
		}

	

		$return .= '<div class="buttons_bottom_block no-print" id="add_to_cart">';
		$return .= $wish;
		$return .= '<div class="clear"></div>';
		// $return .= $stock_txt;
		$return .= '<div class="clear"></div>';

		if((($precos['STOCK'] == 0) && $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
		{
			$return .= '<button  class="btn btn-default ajax_add_to_cart_product_button fp_comprar" onclick="adicionarCarrinhoProdutoOpcoes('.$prods['prod_id'].',$(\'#quantity_wanted\').val());" type="button"><span>'.getLinguas('key_comprar').'</span></button>';
		}
		elseif($precos['STOCK'] > 0 && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1) 
			$return .= '<button  class="btn btn-default fp_comprar" type="button">
                          <span>'.getLinguas('key_comprar').'</span>
                        </button>';
		//else $return .= '<button class="fp_comprar_esgotado fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProduto.php?idprod='.$prods['prod_id'].'">ALERTA DE STOCK</button>';

		$return .= '<div class="clear"></div>
		</div>';

		$return .= '<div class="row">';
		$return .= '<div class="col-md-4">';
		$return .= '<img style="width: 100%;max-width: 120px;height: 65px;" src="layout/weblec/images/cadeado.svg" alt="compra segura" border="0">';
		$return .= '</div>';
		$return .= '<div class="col-md-4">';
		$return .= '<img style="width: 100%;max-width: 120px;height: 65px;" src="layout/weblec/images/garantia24meses2.svg" alt="3 Anos de Garantia" border="0">';
		$return .= '</div>';
		$return .= '<div class="col-md-4">';
		$return .= '<img style="width: 100%;max-width: 120px;height: 65px;" src="layout/weblec/images/envios_rapidos.svg" alt="envio gratis" border="0">';
		$return .= '</div>';
		$return .= '</div>';

		//$return .= '<img style="max-width:130px" border="0" src="layout/'.PROJETO.'/images/garantia1.png" alt="3 Anos de Garantia">';
		//$return .= '<img style="max-width:130px" border="0" src="layout/'.PROJETO.'/images/compra-segura2.png" alt="compra segura">';
		//$return .= '<img style="max-width:130px" border="0" src="layout/'.PROJETO.'/images/envio_gratis.png" alt="envio gratis">*<br>';
		
		$return .= '<span style="padding:30px"><p><b>*Para entregas nos Açores ou Madeira consultar a loja.</p></b></span>';
		
		
		/*$return .= '

		<div class="panel-group" id="accordion" role="tablist" aria-multiselectable="true">
			<div class="panel panel-default sidebar-prod">
		    	<div class="panel-heading" role="tab" id="heading-vantages">
		      		<h4 class="panel-title">
		          		<i class="fa fa-check-circle"></i> As nossas vantagens
		      		</h4>
		    	</div>
		    	<div id="collapse-vantages" class="panel-collapse" aria-labelledby="heading-vantages">
		      		<div class="panel-body" style="background-color: whitesmoke">
		      			<p>
				            <i class="fa fa-truck"></i> <b data-toggle="tooltip" title="" data-original-title="*apenas em Portugal Continental">Portes grátis para Portugal Continental em todos os artigos<p>(Não inclui Ilhas)</p></b>
				            </p><div class="hidden-md hidden-lg">*apenas em Portugal Continental</div>
				        <p></p>
				        <p>
				             <i class="fas fa-ship"></i>  <b data-toggle="tooltip" title="" data-original-title="*Enviar email para geral@on4tech.pt">Para entregas personalizadas contactar a nossa loja</b>
				            </p><div class="hidden-md hidden-lg">*Enviar email para geral@on4tech.pt</div>
				        <p></p>
				        <p>
				             <i class="fa fa-calendar-alt"></i> <b data-toggle="tooltip" title="" data-original-title="A garantia de todos os produtos comprados em nossa loja online é de 36 meses.">3 Anos de Garantia</b>
				            </p><div class="hidden-md hidden-lg">A garantia de todos os produtos comprados em nossa loja online é de 24 meses.</div>
				        <p></p>
				        <p>
				            <i class="fa fa-exchange-alt"></i>  <b data-toggle="tooltip" title="" data-original-title="Você pode devolver os artigos comprados no prazo de 14 dias. Os produtos devem estar em condições normais e na embalagem original do fábrica.">Trocas e devoluções  - <a href="p22-trocas-e-devolucoes-pt"> Ver Condições</a></b>
				            </p><div class="hidden-md hidden-lg">Você pode devolver os artigos comprados no prazo de 14 dias. Os produtos devem estar em condições normais e na embalagem original do fábrica.</div>
				        <p></p>

		      		</div>
		    	</div>
		  	</div>
		  	<div class="panel panel-default sidebar-prod">
				<div class="panel-heading" role="tab" id="heading-payment">
		      		<h4 class="panel-title">
		          		 <i class="fa fa-credit-card"></i> Opções de Pagamento
		      		</h4>
		    	</div>
		    	<div id="collapse-payment" class="panel-collapse" role="tabpanel" aria-labelledby="heading-payment">
		      		<div class="panel-body" style="background-color: whitesmoke">
				    	<p>Referência Multibanco</p>
				    	<p>Transferência Bancária</p>
		      		</div>
		    	</div>
		  	</div>
		</div>

		';*/


		$prod_txt1 = get_more_text($prods['prod_id']);
		if($prod_txt1!='')$return .= '<span style="padding-top:30px">'.$prod_txt1.'</span>';


		$return .= '<div class="clear"></div></div>';

		$tem_qtt=1;


    $return .= '</div><div class="clear"></div>';
	$return .= '</div>';


	$return .= '</div>';






	//configurado em PROD_CONF no conf/conf.php
	if($P_CONF['tem_relacionados'] == 1)
	{
		$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
		/*if($produtosrelacionados > 0)
		{
			$return.='<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
			$return.='<div class="clear"></div>';
			$return.=bloco_catalogo_fp().'</div>';
		}*/




		$return .= '
			<div class="c"></div><br><br><div class="c"></div>
			<div class="catalogo_topo_filtros" style="background:none; color:#000">
				<div class="destaque_img">
					<div class="titulo" style="width:100%;background-color:#fff;color:#000">RECOMENDADO <span>PARA SI</span></div>
					<div class="clear"></div>
					<div class="item">
						<div class="leftbutton" id="goToPrevSlide_promocao"></div>
						<div class="slidercontent">
							<ul id="home-promocao">';

							ob_start();

							global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
						    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
						    $rs=new DataObj;

							//$sql='SELECT p.ID FROM products p INNER JOIN products_families_obj pfo on p.ID=pfo.ID_Prod WHERE pfo.ID_ORG='.$prods['fam_id'].' AND p.Aproved=1 AND p.Aproved>=1 group by pfo.ID_Prod Limit 0,10';
							$sql='SELECT pfo.ID_Prod as idprod FROM products p
							INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
							INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
							WHERE pfo.ID_ORG='.$prods['fam_id'].' AND pfo.ID_Prod!='.$_GET['prod_id'].' AND p.Aproved=1  GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC LIMIT 10 ';

                            $rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
							while(!$rs->EOF())
							{
								$prods2=get_produtc_info($rs->db_data['idprod']);

								$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);

								$prod2['id']=$prods2['prod_id'];
								$prod2['title']=$prods2['prod_nome'];
								$prod2['caminho']=$link;
								$prod2['image']=$prods2['prd_imgm_med'];
								$prod2['subtitle']=$prods2['prod_subtitulo'];
								$prod2['ref']=$prods2['prod_ref'];
								$prod2['carrinho']=$prods2['prod_carrinho'];

								$prod2['price']=$prods2['prod_precos']['PVP'];
								$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
								$prod2['stock']=$prods2['prod_precos']['STOCK'];
								$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];

								$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
								$prod2['novo']=$prods2['prod_precos']['NOVO'];
								$prod2['outlet']=$prods2['prod_precos']['OUTLET'];

								$prod2['u_c']=$prods2['u_catetiq'];
								$prod2['u_i']=$prods2['u_imagetiq'];
								$prod2['u_co']=$prods2['u_coretiq'];


								show_blocos_destaque3($prod2);
								$rs->db_next();
							}
							$tam=$rs->db_rows;
							$rs->db_close();


							$txt = ob_get_contents();
							$return .= $txt;

							ob_end_clean();
							$return .= '
							</ul>
						</div>
						<div class="rightbutton" id="goToNextSlide_promocao"></div>
						<div class="clear"></div>
					</div>
				</div>
			</div>';
	}
	/*


	if ($prn['bydef'] > 0)
	{
		//echo 'we are defined';

		$return .= '<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
		$return .= '<div class="clear"></div>';
		$return .= bloco_catalogo_fp_rela();
		$return .=  '</div>';
	}
	if ($prn['default'] > 0 && $prn['bydef']==0)
	{
		//echo 'we are by default';

		$return .= '<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
		$return .= '<div class="clear"></div>';
		$return .= bloco_catalogo_fp_rela();
		$return .=  '</div>';
	}*/

    return $return;	
}

function ficha_produto($prods){
    $new_prods = verifica_promo($prods['prod_id'], $prods['prod_precos']);

    if(!empty($new_prods))
    {
        $prods = $new_prods;
    }
	
    if(isset($_GET['amp']) && intval($_GET['amp']) == 1) return ficha_produto_amp($prods);

    $not_produto_standard=$prods['produto_standard'];
    $c_submissao_ficheiro=$prods['c_submissao_ficheiro'];

    if($not_produto_standard==1)return ficha_produto_nstandard($prods);


    global $tem_produtos_visualizados;
    $dados_cliente=cliente_logado();

	
    $P_CONF=unserialize(PROD_CONF);

    if($tem_produtos_visualizados)
    {
        ?>

        <script>
            $(document).ready(function()
            {
                $.ajax({
                    type: "POST",
                    url: SITE_HTTP_AJAX_URL + "addRemoveProductVisualizados.php",
                    data: {action: "add", prodid: <?php echo $prods['prod_id']; ?>}
                }).done(function (resultado) {


                });
            });

        </script>

        <?php
    }

    $return='<link rel="stylesheet" href="layout/'.PROJETO.'/css/css_external/product_v_'.filemtime('layout/'.PROJETO.'/css/css_external/product.css').'.css" media="all"/> ';
    $return='<link rel="stylesheet" href="layout/'.PROJETO.'/assets/vendor/swiper/swiper-bundle.min.css" media="all"/> ';



    $return .= '<script>quantityAvailable=9999;</script>';
    $return .= '<script type="text/javascript" src="layout/'.PROJETO.'/css/css_external/product.js"></script> ';
    $return .= BREADCRUMBS(1, intval($prods['fam_id']));


    $tem_qtt=0;
    $label_promo='';
    $precos=$prods['prod_precos'];

    $PODE_ENCOMENDAR=$precos['PODE_ENCOMENDAR'];

    $today = date("U");

    if ((($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1))
    {
        if ($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
        {
            //$return .= '<div style="text-align: center; display: block; padding: 5px; background: #f8f8f8;"><h5 style="padding: 0px; margin: 0px">'.$prods['global_promos'][0]['designacao'].'</h5><span style="font-size: 10px;">'.substr($prods['global_promos'][0]['data_inicio'], 0, 10).' - '.substr($prods['global_promos'][0]['data_fim'], 0,10).'<b data-toggle="tooltip" title="" data-original-title="'.$prods['global_promos']['descricao'].'">&nbsp<img src="layout/'.PROJETO.'/images/alert.png" width="13"></b></span></div>';
            $label_promo='<div class="ribbon-wrapper2"><img src="layout/'.PROJETO.'/images_gerado/promo.png" alt="" /></div>';
        }
    }

	/*
    $return .= '<div class="primary_block row">
                    <div class="container"><div class="top-hr"></div>
                </div>';
	*/

    if($not_produto_standard) $return.='<input type="hidden" id="produto_standard" name="produto_standard" value="0">';
    else $return.='<input type="hidden" id="produto_standard" name="produto_standard" value="1">';

    $fam2 = $prods['fam_id'];
    $return .= ' <div class="product row" style="margin-top:30px"> 
                    <div class="col-xs-12 col-sm-12 col-md-12">
	                     <div id="part1"  style="position: relative; z-index: 2">
	                       '.ficha_p1($prods).'
	                     </div>
                	</div>
                </div>
                ';


    return $return;

}

function img_prod($prodsimg, $tam, $zoom =0 )
{

/*
    $return = '<div class="swiper-slide slide_1"><img src="files/products/25538_1_prod.png?dp=1685636848" alt="(SEMINOVO)  IPHONE 12 128GB BLACK" border="0"></div>
           <div class="swiper-slide slide_2"><img src="files/products/25538_2_prod.png?dp=1685636848" alt="(SEMINOVO)  IPHONE 12 128GB BLACK" border="0"></div>
           <div class="swiper-slide slide_3"><img src="files/products/25538_3_prod.png?dp=1685636848" alt="(SEMINOVO)  IPHONE 12 128GB BLACK" border="0"></div>
           <div class="swiper-slide slide_4"><img src="files/products/25538_4_prod.png?dp=1685636848" alt="(SEMINOVO)  IPHONE 12 128GB BLACK" border="0"></div>
           <div class="swiper-slide slide_5"><img src="files/products/25538_5_prod.png?dp=1685636848" alt="(SEMINOVO)  IPHONE 12 128GB BLACK" border="0"></div>';
*/
    if (!substr_count($prodsimg, 'no_photo'))
    {
        for ($figi=0; $figi < $tam; $figi++)
        {
            if($figi==0)
            {
                $return .=  '<div class="swiper-slide slide_'.$figi.'">';
                    if($zoom == 1 ) {
                        //$return .= '<figure class="product-image_sw" id="product-image_sw'.$figi.'" style="position: relative; overflow: hidden; cursor: pointer;">';
                        $return .= ' <a href="'.$prodsimg['prd_imgs'][$figi].'" target="_blank" class="fancybox " id="big'.$figi.'" data-fancybox-group="gallery" >';
                        $return .=  ' <img class="zoom"  src="'.$prodsimg['img_med'][$figi].'" ';
                    }else{
                        //$return .=  ' <img   src="'.$prodsimg['img_med'][$figi].'" ';
                        $return .=  '<img class="zoom" src="'.$prodsimg['img_med'][$figi].'" ';

                    }
                    if($zoom == 1 ) {
                        $return .= '';
                    }
                        $return .=  '  alt="'.rtrim($prodsimg['prod_nome'], '-').'" border="0">';
                        if($zoom == 1 ) {
                                $return .= ' </a> ';
                        }
                    $return .= ' </div>';
            }
            else
            {
                $return .=  '<div class="swiper-slide slide_'.$figi.'">';
                if($zoom == 1 ) {
                    ///$return .= '<figure class="product-image_sw" id="product-image_sw'.$figi.'" style="position: relative; overflow: hidden; cursor: pointer;">';
                    $return .= ' <a href="'.$prodsimg['prd_imgs'][$figi].'" target="_blank" class="fancybox " id="big'.$figi.'" data-fancybox="gallery"  >';
                }
                $return .=  ' <img class="zoom"  src="'.$prodsimg['img_med'][$figi].'" ';
                    if($zoom == 1 ) {
                        $return .= '';
                    }
                    $return .=  '  alt="'.rtrim($prodsimg['prod_nome'], '-').'" border="0">';
                    if($zoom == 1 ) {
                        $return .= ' </a></figure>';
                    }
                    $return .= ' </div>';
                  //  $return .= '<li class="item" data-thumb="'.$prodsimage['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
            }
        }
    }
    else
    {
        $return .= '<li class="item "  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'
                        <span class="helper"></span>
                        <img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" />
                    </li>';
    }



return $return;
}


function validateDates($initialDate, $finalDate) {
	$initialTimestamp = strtotime($initialDate);
	$finalTimestamp = strtotime($finalDate);
	
	if ($initialTimestamp === false || $finalTimestamp === false) {
		// Invalid date format
		return false;
	}
	
	if ($finalTimestamp > $initialTimestamp) {
		return true;
	} else {
		return false;
	}
}

function ficha_p1($prods)
{
    if($_GET['dd']== 1){ echo"<pre>"; print_r($prods); echo"</pre>"; }
    global $DB_host, $DB_user, $DB_pass, $DB_name, $site_lang, $site_http_url;
    $db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);
    $obj = new Dataobj;
    $sql = 'SELECT * FROM brands_lang WHERE ID_PAI =(SELECT ID_Marca FROM products whERE id = '.$prods['prod_id'].')';
    $obj->db_open($db_link, $DB_name, $sql);
    if (!$obj->EOF())
    {
        $brand_id = $obj->db_data['ID_PAI'];
        $prods_marca_lang = $obj->db_data['Nome'];
    }
    $obj->db_close();


    $IsentoIVA=0;

	    $sql='SELECT IsentoIVA FROM clientes WHERE ID="'.$_SESSION['ss_cli_id'].'"';
	    $obj->db_open($db_link,$GLOBALS['DB_name'],$sql);
	    if(!$obj->EOF())
	    {
	        $IsentoIVA=$obj->db_data['IsentoIVA'];
	    }
	    $obj->db_close();



    $url_brand = 'm-'.$brand_id.'-'.str_replace(' ', '', limpa_special($prods_marca_lang)).'-'.$site_lang;

    $precos = $prods['prod_precos'];

    $PODE_ENCOMENDAR = $precos['PODE_ENCOMENDAR'];
    $tam = count($prods['prd_imgs']['img_cart']);

    $p_way = geraCatalogoRecursivo(intval($prods['fam_id']));
    $fam = get_family_info(intval($p_way[0]));

    $reparacoes = 0;
    if (!empty($fam) && is_array($fam) && $fam['reparacoes'] == 1) $reparacoes = 1;

    $return .= '<!-- L1 --> ';
    $return .= '<script src="layout/'.PROJETO.'/assets/vendor/zoom/jquery.zoom.js"></script> ';

    $return .= '<link rel="stylesheet" type="text/css" href="layout/'.PROJETO.'/assets/vendor/photoswipe/photoswipe.min.css"></script> ';
    $return .= '<link rel="stylesheet" type="text/css" href="layout/'.PROJETO.'/assets/vendor/photoswipe/default-skin/default-skin.min.css">';
    $return .= '<div class="product product-single row">
             <div class="col-xs-12 col-sm-12 col-md-6">';


    $tam = count($prods['prd_imgs']['img_cart']);
    $return .= "<div class='product-gallery-block resp1_'><!--1380 -->";
    $return .= "<ul class='product-gallery'>";

	// echo '<pre>';
	// print_r($prods['prd_imgs']);
	// echo '</pre>';

    for ($figi = 0; $figi < $tam; $figi++)
    {
		/*
        if ($figi == 0)
        {
            $return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
            $return .= $label_promo;
            if ($tam > 1) $return .= '<a href="'.$prods['prd_imgs']['img_med'][$figi].'" target="_blank" class="fancybox " id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
			else $return .= '<a href="'.$prods['prd_imgs']['img_med'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
            $return .= '</li>';
        }
        else
        {
            $return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
        }
		*/

		if($figi==0)
		{
			$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
			$return .= $label_promo;
			if($tam>1)$return .= '<a href="'.$prods['prd_imgs']['img_zoom'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
			else $return .= '<a href="'.$prods['prd_imgs']['img_zoom'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
			$return .= '</li>';
		}
		else
		{
			$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img_zoom'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
		}
    }
    $return .= '</ul>';    

    if($prods['u_catetiq'] )
	{
		$return .= '<div style="height:26px;display:table;width:47px;position:absolute;top:0px;right:15px">';
		if($prods['u_imagetiq'] != '')
		{
			$temp=explode(".",$prods['u_imagetiq']);
			if(strtolower(end($temp)) == "pdf" ||  strtolower(end($temp)) == "jpg" ||  strtolower(end($temp)) == "png")
			{
				$return .= '<a href="'.$prods['u_imagetiq'].'" target="_blank" class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</a>';
			}
			else
			{
				$return .= '<a class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].';cursor:pointer;" href="'.$prods['u_imagetiq'].'">'.$prods['u_catetiq'].'</a>';
			}
		}
		else
		{
			$return .= '<div class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</div>';
		}
		$return .= '<div class="g_a">&nbsp;</div>';
    	$return .= '</div>';
	}


    $return .= '</div>';

    
    

    if ($prods['store_icons'] != 'undefined' && $prods['store_icons'] != '')
    {
        $grau_t = $prods['store_icons'];
        $grau = explode(';', $grau_t);
        $top = 5;
        $grau_c = count($grau) - 1;
        $grau_c = ($grau_c > 4) ? 4 : $grau_c;
        for ($a = 0; $a < $grau_c; $a++) {


            $gg = explode('-', $grau[$a]);
            $return .= '<div class="prod_cat_icons" style="top:'.$top.'px;" ><img title="'.nome_icons($gg[0]).'" src="../../files/products_components/'.$gg[0].'_2.svg" height="48"></div>';
            $top += 45;
        }
    }

    /*
    if ($prods['fam_id'] == '163') {
        $return .= '<div class="garantia_icons" >
                    <img style="width: 100%;max-width: 310px;height: 70px;" src="layout/weblec/images/garantia24meses2.svg" alt="3 Anos de Garantia" border="0"> 
                    </div>';
    }*/


    $stock_txt='';
	// if($precos['STOCK'] >= 3) $stock_txt='<span class="disponivel" title="Disponibilidade Total" > <img src="layout/'.PROJETO.'/images/status.png" alt="Disponibilidade Total" title="Disponibilidade Total"> Em stock</span>';
	// elseif($precos['STOCK'] == 2) $stock_txt='<span class="limitado" title="Disponibilidade Reduzida"> <img src="layout/'.PROJETO.'/images/status_away.png" alt="Disponibilidade Reduzida" title="Disponibilidade Reduzida"> Stock Reduzido</span>';
	// elseif($precos['STOCK'] == 1) $stock_txt='<span class="porencomenda" title="Disponivel por Encomenda"> <img src="layout/'.PROJETO.'/images/status_blue.png" alt="Disponivel Brevemente" title="Disponivel Brevemente"> Por Encomenda</span>';
	// else $stock_txt='<span class="esgotado" title="Disponivel Brevemente"> <img src="layout/'.PROJETO.'/images/status_busy.png" alt="Disponivel por Encomenda" title="Disponivel por Encomenda"> Disponível Brevemente</span>';

	if($precos['STOCK'] >= 2)
	{
		$stock_txt='<span class="disponivel" title="Disponibilidade Total" > <img src="layout/'.PROJETO.'/images/status.png" alt="Disponibilidade Total" title="Disponibilidade Total"> Em stock</span>';
	}
	elseif($precos['STOCK'] == 1)
	{
		$stock_txt='<span class="limitado" title="Disponibilidade Reduzida"> <img src="layout/'.PROJETO.'/images/status_away.png" alt="Disponibilidade Reduzida" title="Disponibilidade Reduzida"> Stock Reduzido</span>';
	}
	else
	{
		$stock_txt='<span class="esgotado" title="Por encomenda"> <img src="layout/'.PROJETO.'/images/status_blue.png" alt="Disponivel por Encomenda" title="Disponivel por Encomenda"> Por encomenda</span>';
	}




    
    $return .= '</div>
             	<div class="product-detail col-md-6">
                	<div class="product-info">
                  		<div class="product-info-header">
							<h1 itemprop="name" class="product-title">'.rtrim($prods['prod_nome'], '-').'</h1>';
		
							// echo '<pre>';
							// print_r($prods);
							// echo '</pre>';

							if ($prods['Ref_Ean'] != ''){
								$return .= '<div class="categ" data="subval12" style="font-size: 13px;"><div style="text-transform:uppercase;font-weight:bold;float:left;margin-right:10px">EAN: </div><span style="margin-left:10px" title="18">'.$prods['Ref_Ean'].'</span></div>';
							}

							if ($prods['prod_ref'] != ''){
								$return .= '<div class="categ" data="subval12" style="font-size: 13px;"><div style="text-transform:uppercase;font-weight:bold;float:left;margin-right:10px">REf: </div><span style="margin-left:10px" title="18">'.$prods['prod_ref'].'</span></div>';
							}

							$tem_filtros=0;
							$filtros = filtros_ficha_produto($prods['prod_id'], $prods['fam_id']);
							if ($filtros) $tem_filtros=1;
							$filtros2 = filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
							// if($filtros){
							// 	$return .= '<div class="descricao">';
							// 	$return .= $filtros;
							// 	$return .= '</div>';
							// 	$return .= '</div>';
							// }
							// if($filtros2){
							// 	$return .= '<div class="descricao">';
							// 	$return .= $filtros2;
							// 	$return .= '</div>';
							// }

							
							$return .= '<br>';

							if($prods['selo_ext'] != '')
							{
								$return .='<div id="selos_prd" class="row">
												<div class="col-md-8">';
													if($prods_marca_lang)
													{
														$return .='<span style="border: 1px solid;border-radius: 5px;padding: 5px 25px;font-weight: 900;font-size: 14px;display: block;max-width: max-content;">'.$prods_marca_lang.'</span>';
													}													
													$return .='<div class="product-stock"> ';
														$return .= '<div class="">';
															$return .= '<h4><strong>STOCK: </strong><span> '.$stock_txt.'</span></h4>';
															if($precos['STOCK'] >= 2)
															{
																$return .= '<div class="row" style="display: inline;">';
																	$return .= '<h4 style="display: inline;padding-right: 0;"> <i class="fas fa-truck-moving" ></i> Entrega em 24/48h via GLS </h4>';
																	$return .= '<span style="vertical-align: bottom;display: inline;font-size: 15px;"></span>';
																	$return .= '<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal_48" style="display: inline;width: max-content;padding: 0;background: transparent;border: 0;vertical-align: top;color: #0088dd;"><i class="fa fa-info-circle" aria-hidden="true"></i></button>';
																	// $return .= '<b data-toggle="tooltip" title="" data-original-title="Entregas ate 48 horas (uteis) apos validação da encomenda e respetivo pagamento por parte dos nossos serviços.">&nbsp;<i class="fa fa-info-circle" aria-hidden="true"></i></b>';	
																$return .= '</div>';
								
																$return .= '<div class="modal fade" id="modal_48" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" >
																				<div class="modal-dialog modal-dialog-centered" role="document">
																					<div class="modal-content">
																						<div class="modal-header">
																							<h5 class="modal-title" id="exampleModalLabel">Iformação</h5>
																							<button type="button" class="close" data-dismiss="modal" aria-label="Close">
																								<span aria-hidden="true">&times;</span>
																							</button>
																						</div>
																						<div class="modal-body">
																							<p>► Entregas até 48 horas (uteis) após validação da encomenda e respetivo pagamento por parte dos nossos serviços.</p>
																						</div>
																					</div>
																				</div>
																			</div>';
															}
															else
															{
																if($precos['STOCK']>0)
																{
																	$return .= '<h4> <i class="fas fa-truck-moving" ></i> Entrega em 24/48h via GLS </h4>';
																}
																else $return .= '<h4> <i class="fas fa-truck-moving" ></i> Prazo estimado de entrega entre 8/9 dias úteis </h4>';
														}
														$return .= '</div>';
													$return .= '</div>
												</div>
												<div class="col-md-4">';
													$return .= '<img title="'.$prods['selo_txt'].'" src="files/products/selos/'.$prods['prod_id'].'.'.$prods['selo_ext'].'">';
													$return .= '<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal_selo" style="display: inline;width: max-content;padding: 0;background: transparent;border: 0;vertical-align: top;color: #0088dd;position: absolute;bottom: 10%;"><i class="fa fa-info-circle" aria-hidden="true"></i></button>';

													$return .= '<div class="modal fade" id="modal_selo" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" >
																				<div class="modal-dialog modal-dialog-centered" role="document">
																					<div class="modal-content">
																						<div class="modal-header">
																							<h5 class="modal-title" id="exampleModalLabel" style="width: 100%;text-align: center;">INFORMAÇÃO</h5>
																							<button type="button" class="close" data-dismiss="modal" aria-label="Close">
																								<span aria-hidden="true">&times;</span>
																							</button>
																						</div>
																						<div class="modal-body">
																							<p>A informação constante neste ícone pode ser : <br><br>
																								► Informativa relativamente a uma campanha diferida, com a oferta mencionada.
																								Caso adquira este produto contacte-nos de forma a efetuar o resgate.<br><br>
																								► Informativa relativamente a uma característica e ou informação diferenciadoras deste produto.</p>
																						</div>
																					</div>
																				</div>
																			</div>';
													
												$return .= '</div>
											</div>';
							}
							else
							{
								if($prods_marca_lang)
								{
									if($prods['prod_marca']['marca_img_small2']!='')
									{
										$return .='<span style="border: 1px solid;border-radius: 5px;padding: 5px 25px;font-weight: 900;font-size: 14px;display: block;max-width: max-content;"><img src="'.$prods['prod_marca']['marca_img_small2'].'"></span>';

									}
									else $return .='<span style="border: 1px solid;border-radius: 5px;padding: 5px 25px;font-weight: 900;font-size: 14px;display: block;max-width: max-content;">'.$prods_marca_lang.'</span>';
								}

								$return .='<div class="product-stock"> ';
									$return .= '<div class="">';
										$return .= '<br><h4 style="font-size: 16px;"><strong>STOCK: </strong><span> '.$stock_txt.'</span></h4>';
										if($precos['STOCK'] >= 2){
											$return .= '<br><div class="row" style="display: inline;">';
												$return .= '<h4 style="display: inline;padding-right: 0;font-size: 16px;"> <i class="fas fa-truck-moving" ></i> Entrega em 24/48h via GLS </h4>';
												$return .= '<span style="vertical-align: bottom;display: inline;font-size: 13px;"></span>';
												$return .= '<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal_48" style="display: inline;width: max-content;padding: 0;background: transparent;border: 0;vertical-align: top;color: #0088dd;"><i class="fa fa-info-circle" aria-hidden="true"></i></button>';
												// $return .= '<b data-toggle="tooltip" title="" data-original-title="Entregas ate 48 horas (uteis) apos validação da encomenda e respetivo pagamento por parte dos nossos serviços.">&nbsp;<i class="fa fa-info-circle" aria-hidden="true"></i></b>';	
											$return .= '</div>';
			
											$return .= '<div class="modal fade" id="modal_48" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" >
															<div class="modal-dialog modal-dialog-centered" role="document">
																<div class="modal-content">
																	<div class="modal-header">
																		<h5 class="modal-title" id="exampleModalLabel">Informação</h5>
																		<button type="button" class="close" data-dismiss="modal" aria-label="Close">
																			<span aria-hidden="true">&times;</span>
																		</button>
																	</div>
																	<div class="modal-body">
																		<p>► Entregas até 48 horas (uteis) após validação da encomenda e respetivo pagamento por parte dos nossos serviços.</p>
																	</div>
																</div>
															</div>
														</div>';
										}
										else{
											if($precos['STOCK']>0){
												$return .= '<h4> <i class="fas fa-truck-moving" ></i> Entrega em 24/48h via GLS </h4>';	
											}
											else $return .= '<h4> <i class="fas fa-truck-moving" ></i> Prazo estimado de entrega entre 8/9 dias úteis </h4>';
											
										}
									$return .= '</div>';
								$return .= '</div>';
							}
						          	    
						$return .= '</div>';
				 
                     
						/*$loc_loja = $prods['prod_localizacao_fisica'];
						if($loc_loja == 'Porto' || $loc_loja == 'PORTO' || $loc_loja == 'porto')
						{
							$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_on.svg"> 
                                                <span style="text-transform: uppercase;">LOJA '.$prods['prod_localizacao_fisica'].'  </span>
                                                <span style="color: #0fa200;">(Disponível) </span>
                                         </span>';
							$return .= '<br>';
							$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_encomenda.svg"> LOJA MATOSINHOS  <strong>(Por Encomenda) </strong></span>';
						}
						elseif($loc_loja == 'Matosinhos' || $loc_loja == 'MATOSINHOS' || $loc_loja == 'matosinhos')
						{
							$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_on.svg"> <strong style="text-transform: uppercase;">LOJA '.$prods['prod_localizacao_fisica'].'  </strong><strong style="color: #0fa200;">(Disponível) </strong></span>';
							$return .= '<br>';
							$return .= '<span> <img src="layout/'.PROJETO.'/images/stock_encomenda.svg"> <strong style="text-transform: uppercase;">LOJA PORTO  </strong><strong>(Por Encomenda) </strong></span>';
						}

                        if($prods['fam_id'] == '163')
                        {
                            $return .= '<div>
		                    <button class="btn btn-lg btn-primary1 btn-outline btn-icon-left fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProdutoImgs.php?idprod='.$prods['prod_id'].'"> 
		                    <i class="fa fa-camera"></i>
		                    Clique para solicitar fotos do equipamento </button></div>';
                        }
                        */
						
				
				 
    $txt_iva = "";

    /*
    $bateria = str_replace('%', '', $prods['prod_bateria']);

    if( ($bateria < 0 ) && ($prods['prod_id_marca'] == 5 ) ) {$bat = '100%';}
    else{ $bat =  $bateria ;}
    if(($prods['fam_id'] == '163')&&( $bateria < 0 ))
    {
        $txt_iva = "";
        $return .=  bateria($bat, $prods['prod_estado'] );
	    $txt_cont = ' row';
        $txt1_a = '';
        $txt1_f = '';
        $txt12_a = '';
        $txt12_f = '';
    }
    else
    {
        $txt_cont = '';
        if(($prods['fam_id'] != '163')) 
        {
            $txt_iva = "(iva incluido)";
        }
        else{
            $txt_iva = "";

            $prod_ref =  strtoupper(substr($prods['prod_ref'], -3));
            if($prod_ref == 'RFB'){
                $txt_iva = "(iva incluido)";

            }   if($prod_ref == 'IVA'){
                $txt_iva = "(iva incluido)";

            }
        }


    }
    */

          $return .= ' <div class="product-purchase-container"> ';

	// echo __LINE__;
	// echo '<br>promo data fim: '.$prods['prod_precos']['Promo_data_fim'];
	// echo '<br>promo data inicio: '.$prods['prod_precos']['Promo_data_ini'];
	// echo '<br>';
	// echo '<br>prods: <pre>'; print_r($prods); echo '</pre>';
	// echo 'PROMOCAO: '.$prods['prod_precos']['PROMOCAO'].'<br>';

	/*
	if ($prods['prod_precos']['PROMOCAO'] == 1 && validateDates($prods['prod_precos']['Promo_data_ini'], $prods['prod_precos']['Promo_data_fim']))
	{
		$return .= '<div class="tag tag-promocao" style="font-size:20px;line-height:28px">';
		$return .= '<span style="text-decoration:line-through;color:#656565">'.numberformat($prods['prod_precos']['PRECO_ANTIGO'],2).'</span><br>';
		$return .= '</div>';	
	}*/

	$txt_campanhas = '';

    // if($_GET['dados_prod']== 1){
    //     echo "<pre>";
    //     print_r($prods);
    //     echo "</pre>";

    // }

	if ($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))$txt_campanhas = $prods['prod_precos']['Promo_descricao'];
	$return .= '<p class="our_price_display" itemtype="http://schema.org/Offer" itemscope="" itemprop="offers">';
    if ($prods['prod_precos']['PROMOCAO'] == 1 && strtotime($prods['prod_precos']['Promo_data_fim']) >= strtotime($prods['prod_precos']['Promo_data_ini']) && $prods['prod_precos']['Promo_data_fim']!='0000-00-00' && $prods['prod_precos']['Promo_data_ini']!='0000-00-00')
    {
		$return .= '<div class="tag tag-promocao" style="font-size:30px;line-height:32px;font-weight:600;font-family:"Poppins",sans-serif">';
		$return .= '<span style="font-size:16px;color:#ec870e;display: none;">PVP:</span> <span style="color:#656565;text-decoration:line-through;font-size:18px">'.numberformat($prods['prod_precos']['PRECO_ANTIGO'] ).'</span>';
		$return .= ' <span style="font-size:27px;color:#000;font-weight:800">'.numberformat($prods['prod_precos']['PVP']).'</span><br>';
		$return .= '</div>';
		//$return .= $txt_campanhas;
		//$return .= $prods['prod_precos']['Promo_descricao'];
		$return .= '<div style="text-align:left; display: block; padding: 5px; background: #f8f8f8;"><h5 style="padding: 0px; margin: 0px">'.$prods['prod_precos']['Promo_descricao'].'</h5>';
		$return .= '<span style="font-size: 10px;">'.substr($prods['prod_precos']['Promo_data_ini'], 0, 10).' - '.substr($prods['prod_precos']['Promo_data_fim'], 0,10);
		$return .= '<b data-toggle="tooltip" title="" data-original-title="'.$prods['prod_precos']['Promo_descricao'].'">&nbsp<img src="layout/' . PROJETO . '/images/alert.png" width="13"></b></span></div>';
	}
    else
    {
        if($prods['prod_precos']['PVP'] > 0)
        {
			$pvp=$prods['prod_precos']['PVP'];
    
            if($prods['prod_precos']['IVA'] > 0)
            {
                $pvp_com_iva=$prods['prod_precos']['PVP'];
                $pvp_sem_iva=($prods['prod_precos']['PVP']/(1+$prods['prod_precos']['IVA']/100));
            }
            else
            {
                $pvp_sem_iva=$prods['prod_precos']['PVP'];
                $pvp_com_iva=($prods['prod_precos']['PVP']*(1+$prods['prod_precos']['IVA']/100));
            }
    
            // $return .= '<span style="font-size:16px;color:#ec870e">PVP:</span> ';

			$dados_cliente=cliente_logado();
			$revenda=$dados_cliente['Grupo'];

            if(($IsentoIVA==1) || ($revenda==1))
            {
            	$return .= '<span style="font-size:27px;color:#000;font-weight:800">'.numberformat($pvp_com_iva).'</span>
							<span style="font-size:10px">'.$txt_iva.'</span>
							<span style="font-size:13px"> (SEM IVA)</span><br>';
            }
            else
            {
				$return .= '<span style="font-size:27px;color:#000;font-weight:800">'.numberformat($pvp_com_iva).'</span>
							<span style="font-size:10px">'.$txt_iva.'</span>
							<span style="font-size:13px"> (IVA incluído)</span><br>';
            }

        }
    }

	$return .= '</p>'; 

	$return .='<div class="product-form container">';
	$return .='<div class="row" style="width: 100%;max-width: 100%;"><h5>QTD</h5></div>';
	$return .= '<div class="row" style="width:100%;max-width:400px">';
	$P_CONF=unserialize(PROD_CONF);

	if(($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1 || $P_CONF['tem_encomenda_sem_stock'] == 1)
	{
		// $return .= '<div class="col-md-5 col-xs-6">';
		$return .= '<div class="col-md-2 col-xs-6">';
			$return .= '<div class="product-qty-form" id="quantity_wanted_p">';
				$return .= '<div class="input-group">';
				// $return .= '<label>'.getLinguas('key_quantidade',$GLOBALS['site_lang']).'</label>';
					$return .= '<input type="number" value="1" class="text qtde_a" id="quantity_wanted" name="qty" style="border: 1px solid rgb(189, 194, 201);border-radius:5px">';
					// $return .= '<button type="button" data-field-qty="qty" class="quantity-plus w-icon-plus product_quantity_up"> </button>';
					// $return .= '<button type="button" data-field-qty="qty" class="quantity-minus w-icon-minus product_quantity_down"> </button>';

					// $return .= '<a class="btn btn-default button-minus product_quantity_down" data-field-qty="qty" href="#">';
					// $return .= '<span> <i class="fa fa-minus"></i> </span>';
					// $return .= '</a>';
					// $return .= '<a class="btn btn-default button-plus product_quantity_up" data-field-qty="qty" href="">';
					// $return .= '<span> <i class="fa fa-plus"></i> </span>';
					// $return .= '</a>';
					$return .= '<span class="clearfix"></span>';
				$return .= '</div>';
			$return .= '</div>';
        $return .= '</div>';

	}


	

	if((($precos['STOCK'] == 0) && $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
	{ 
		$return .= '<div class="col-md-10 col-xs-6">';
        $return .= '<button class="btn btn-cart btn-default " onclick="adicionarCarrinhoProdutoOpcoes('.$prods['prod_id'].',$(\'.qtde_a\').val());" type="button">
                        <span>'.getLinguas('key_comprar').'</span>
                    </button>';
	}
	elseif($precos['STOCK'] > 0 && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1 || $P_CONF['tem_encomenda_sem_stock'] == 1) {
		$return .= '<div class="col-md-10 col-xs-6">';
        $return .= '<button  class="btn btn-cart btn-default btn-cart" onclick="adicionarCarrinhoProdutoOpcoes(' . $prods['prod_id'] . ',$(\'.qtde_a\').val());" type="button">
                      <span>' . getLinguas('key_comprar') . '</span>
					</button>';
    }
	else
	{
        /*$return .= '<div class="col-md-10 col-xs-12">';
        $return .= '<h5>Stock <img src="layout/' . PROJETO . '/images/status_busy.png" alt="Disponivel por Encomenda" title="Disponivel por Encomenda"> </h5>
					<span style="font-size: 12px">Este Produto encontra-se <b>SEM STOCK</b><br>
					Caso pretenda receber uma notificação por email,<br>';
		$return .= '<a class="fancy_stock" style="color: blue" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProduto.php?idprod=' . $prods['prod_id'].'">clique aqui</a> para realizar o seu pedido </span>';*/
    }
	$return .='</div>';
    $return .='</div>';
    $return .= '<div class="clear"></div>';
    $return .='</div>';

    //Agora vou motrar outras sugestões:
    $referencias = $prods['referencias'];
    if($referencias!='')
    {
    	$array_ref=explode(' ',$referencias);
		
		$i=0;
		$or='';
		if($i<$t)
		{
			$or=' AND (';
			while($i<$t)
			{
				$ref=$array_ref[$i];
				if($i>0)$or.=' OR ';
				$or.=' referencias LIKE "%$ref%"';
				$i++;
			}
			$or=' )';
		}
		global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
		$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$rs2=new DataObj;

		$array_ref=explode(';',$referencias);

		if(count($array_ref) > 0){
			$outras_pecas_html = '';

			foreach ($array_ref as $ref) {
				$ref = trim($ref);
				if($ref === '') continue;
				$ref_escaped = addslashes($ref);

				$sql = "SELECT ID as idprod, Ref FROM products WHERE Ref LIKE '%$ref_escaped%';";

				$rs2->db_open($db_link,$GLOBALS['DB_name'],$sql);

				if(!$rs2->EOF())
				{
					$prods2=get_produtc_info($rs2->db_data['idprod']);

					$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);
					$prod2['id']=$prods2['prod_id'];
					$prod2['title']=$prods2['prod_nome'];
					$prod2['caminho']=$link;
					$prod2['image']=$prods2['prd_imgm_med'];
					$prod2['subtitle']=$prods2['prod_subtitulo'];
					$prod2['ref']=$prods2['prod_ref'];
					$prod2['carrinho']=$prods2['prod_carrinho'];
					$prod2['price']=$prods2['prod_precos']['PVP'];
					$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
					$prod2['stock']=$prods2['prod_precos']['STOCK'];
					$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];
					$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
					$prod2['novo']=$prods2['prod_precos']['NOVO'];
					$prod2['outlet']=$prods2['prod_precos']['OUTLET'];
					$prod2['u_c']=$prods2['u_catetiq'];
					$prod2['u_i']=$prods2['u_imagetiq'];
					$prod2['u_co']=$prods2['u_coretiq'];
						
					$outras_pecas_html .= show_bloco_simples($prod2);

					
				}
			}

			if(trim($outras_pecas_html) !== '') {
				$return .= '<div class="clear"></div><div style="padding:10px;margin-top:30px;margin-bottom:30px;display:table;box-shadow: rgba(0, 0, 0, 0.05) 0px 6px 24px 0px, rgba(0, 0, 0, 0.08) 0px 0px 0px 1px;">';
				$return .= '<font style="font-size:16px">Outras peças do mesmo modelo: </font><br>';
				$return .= $outras_pecas_html . '</div>';
			}
		}

		$rs2->db_close();
		
		/* CODIGO ANTIGO REFERENCIAS
		$sql='SELECT pfo.ID_Prod as idprod FROM products p
		INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
		INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
		WHERE pfo.ID_Prod!='.$prods['prod_id'].' AND p.Aproved=1 '.$or.' GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC limit 0,5';
		$rs2->db_open($db_link,$GLOBALS['DB_name'],$sql);

		if(!$rs2->EOF())
		{
			$return .= '<div class="clear"></div><div style="padding:10px;margin-top:30px;margin-bottom:30px;display:table;box-shadow: rgba(0, 0, 0, 0.05) 0px 6px 24px 0px, rgba(0, 0, 0, 0.08) 0px 0px 0px 1px;">';
			$return .= '<font style="font-size:16px">Outras peças do mesmo modelo: </font><br>';


			while(!$rs2->EOF())
			{
				$prods2=get_produtc_info($rs2->db_data['idprod']);

				$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);
				$prod2['id']=$prods2['prod_id'];
				$prod2['title']=$prods2['prod_nome'];
				$prod2['caminho']=$link;
				$prod2['image']=$prods2['prd_imgm_med'];
				$prod2['subtitle']=$prods2['prod_subtitulo'];
				$prod2['ref']=$prods2['prod_ref'];
				$prod2['carrinho']=$prods2['prod_carrinho'];
				$prod2['price']=$prods2['prod_precos']['PVP'];
				$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
				$prod2['stock']=$prods2['prod_precos']['STOCK'];
				$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];
				$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
				$prod2['novo']=$prods2['prod_precos']['NOVO'];
				$prod2['outlet']=$prods2['prod_precos']['OUTLET'];
				$prod2['u_c']=$prods2['u_catetiq'];
				$prod2['u_i']=$prods2['u_imagetiq'];
				$prod2['u_co']=$prods2['u_coretiq'];
				
				$return .= show_bloco_simples($prod2);		

				$rs2->db_next();
			}
			$rs2->db_close();

			$return .= '</div>';
		}
		*/
    }
    $produtos_complementares = $prods['produtos_complementares'];

	//$return .= '<div class="clear"></div><a class="fancybox2" data-fancybox-type="iframe" href="https://gpt.memogadget.com/?k=2r&n='.$prods['prod_nome'].'"><img style="width:100px" src="layout/AI_info.svg"></a>';

    $wish='';
    $res=0;

    /*

    <a href="http://www.linkedin.com/shareArticle?mini=true&url='.$site_http_url.$url.'" target="_blank">
		<img class="share2" src="layout/weblec3/images/linkedin.svg">
	</a>

	*/

          $return .=' </div> <!-- product-purchase-container -->';
    		/*
    		 *$return .= '<div class="social-links-wrapper">
    		                <div class="produto-share">
    		                  <div class="titulo-share">Partilhe esta página:</div>
    		                    <div style="background-color:#4267B2;min-width: 120px;border-radius: 4px;border: none;cursor: pointer;display: inline-block;font-size: 11px;height: 32px;line-height: 32px;margin-right: 8px;padding: 0 8px;position: relative;text-align: center;top: 0;vertical-align: top;white-space: nowrap">
									<a style="color:#fff" href="#" onclick="window.open(\'https://www.facebook.com/sharer/sharer.php?u='.$site_http_url.$url.'\',\'facebook-share-dialog\',\'width=626,height=436\');return false;">
										<img class="share2" src="layout/weblec3/images/facebook.svg" style="height:24px">
										Share
									</a>
								</div>
    		                    
								<div style="background-color:#CB2027;min-width: 120px;border-radius: 4px;border: none;cursor: pointer;display: inline-block;font-size: 11px;height: 32px;line-height: 32px;margin-right: 8px;padding: 0 8px;position: relative;text-align: center;top: 0;vertical-align: top;white-space: nowrap">
									<a style="color:#fff" href="#" onclick="window.open(\'http://pinterest.com/pin/create/bookmarklet/?media=layout/redes_sociais/pinterest.png&amp;url='.$site_http_url.$url.'\',\'\',\'width=650, height=350, toolbar=no, status=no\'); return(false);">
										<img class="share2" src="layout/weblec3/images/pinterest.svg" style="height:24px">
										Pin
									</a>
								</div>
								<div style="background-color:#000000;min-width: 120px;border-radius: 4px;border: none;cursor: pointer;display: inline-block;font-size: 11px;height: 32px;line-height: 32px;margin-right: 8px;padding: 0 8px;position: relative;text-align: center;top: 0;vertical-align: top;white-space: nowrap">
									<a style="color:#fff" href="#" onclick="window.open(\'https://twitter.com/intent/tweet?text=Tweet%20this&amp;url='.$site_http_url.$url.'\',\'\',\'width=650, height=350, toolbar=no, status=no\'); return(false);">
										<img class="share2" src="layout/weblec3/images/twitter_x.svg" style="height:24px">
										Tweet
									</a>
    		                	</div>
    		                </div> 
    		                <span class="divider d-xs-show"></span>
    		                <div class="product-link-wrapper d-flex">';

							//if($res == 1) $wish='<a title="'.getLinguas('key_wishlist_rem').'" class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\', 0);return false;"><i style="margin-left:5px; margin-top: 29px; font-size: 30px;" class="fas fa-heart" aria-hidden="true"></i></a>';
							//else $wish='<a title="'.getLinguas('key_wishlist_add').'" class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="addProductWishList(\''.$prods['prod_id'].'\');return false;"><i style="margin-left:5px; margin-top: 29px; font-size: 30px;" class="far fa-heart" aria-hidden="true"></i></a>';
							//$return .= $wish;
	 	$return .='</div>
	 			</div>';*/

/*
			$return .='<div class="social-links-wrapper">';
				$return .='<div class="social-links">';
					$return .= '<div class="produto-share">';
						// $return .='<div class="social-icons social-no-color border-thin">';
							$return .='<a href="#"  onclick="window.open(\'https://www.facebook.com/sharer/sharer.php?u='.$site_http_url.$url.'\',\'facebook-share-dialog\',\'width=626,height=436\');return false;" class="social-icons icon-facebook" href="#"><img src="/layout/weblec/images/facebook.svg"></a>';
							$return .='<a href="#"  onclick="window.open(\'https://www.facebook.com/sharer/sharer.php?u='.$site_http_url.$url.'\',\'facebook-share-dialog\',\'width=626,height=436\');return false;" class="social-icons icon-instagran" href="#"><img src="/layout/weblec/images/instagram.svg"></a>';

                            //$return .='<a href="#" onclick="window.open(\'https://twitter.com/intent/tweet?text=Tweet%20this&amp;url='.$site_http_url.$url.'\',\'\',\'width=650, height=350, toolbar=no, status=no\'); return(false);" class="social-icons icon-twitter" href="#"><img src="/layout/weblec/images/twitter.svg"></a>';
							//$return .='<a href="#" onclick="window.open(\'http://pinterest.com/pin/create/bookmarklet/?media=layout/redes_sociais/pinterest.png&amp;url='.$site_http_url.$url.'\',\'\',\'width=650, height=350, toolbar=no, status=no\'); return(false);" class="social-icons icon-pinterest" ><img src="/layout/weblec/images/pinterest.svg"></a>';
							//$return .='<a class="social-icons icon-whatsapp" href="#"><img src="/layout/weblec/images/whatsapp.svg"></a>';
							//$return .='<a href="http://www.linkedin.com/shareArticle?mini=true&url='.$site_http_url.$url.'" target="_blank" class="social-icons icon-linkedin	" href="#"><img src="/layout/weblec/images/linkedin.svg"></a>';
						// $return .='</div>';
					$return .='</div>';
				$return .='</div>';
				$return .='<span class="divider d-xs-show"></span>';
				$return .='<div class="product-link-wrapper d-flex">';
                */
				/*	if($res == 1) 
						$wish='<a class="social-icons icon-fav" title="'.getLinguas('key_wishlist_rem').'" class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\', 0);return false;">
									<i style="font-size: 15px;" class="fas fa-heart" aria-hidden="true"></i>
								</a>';
					else 
						$wish='<a class="social-icons icon-fav" title="'.getLinguas('key_wishlist_add').'" class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="addProductWishList(\''.$prods['prod_id'].'\');return false;">
									<i style="font-size: 15px;" class="far fa-heart" aria-hidden="true"></i>
								</a>';

					$return .= $wish;*/
			//	$return .='</div>';
			//$return .='</div> ';



		// $garantia=extensao_garantia_prod($prods['prod_id'], $prods['prod_precos']['PVP']);
		// if(!empty($garantia))
		// {
		// 	$return .= '<br><div class="row"><h4>Seguro de Extensão de Garantia</h4></div>';
		// 	$return .= '<div onclick="toggle_blocos_escolha()" style="cursor:pointer;"><img src="layout/'.PROJETO.'/images/seg_logo.png" style="width: 100%;max-width: max-content;"></div>';

		// 	$return .= '<div class="clear"></div>';
		// 	$return .= '<div class="blocos_escolha"><h3 style="font-size:16px">Extensão de Garantia</h3><div>';
		// 	$return .= '<div class="cont" style="padding-bottom:5px"><div class="prdprice_n" style="font-size:11px;text-align:left"><label class="lbl_radio" for="prod_garantia" style="width:auto;padding:0;padding-left:25px;text-align:left">Sem Garantia Extra<input type="radio" name="prod_garantia" id="prod_garantia" value="0" checked="checked" /></label></div><div class="clear"></div></div>';
		// 	$return .= '<div class="clear"></div>';

		// 	for($a=0; $a<count($garantia); $a++)
		// 	{
		// 		$return .= '<div class="cont"><div class="prdprice_n floatleft"><label class="lbl_radio" for="prod_garantia_'.$garantia[$a]['id'].'" style="width:auto;padding:0;padding-left:25px">Garantia Extra de '.$garantia[$a]['anos'].($garantia[$a]['anos'] > 1 ? ' anos' : ' ano' ).'&nbsp; '.($garantia[$a]['info'] != '' ? '<div class="awesome-content tooltip" title="'.htmlentities($garantia[$a]['info']).'" aria-hidden="false" ><i class="fa fa-info-circle" ></i></div>' : '').' <input type="radio" name="prod_garantia" id="prod_garantia_'.$garantia[$a]['id'].'" value="'.$garantia[$a]['id'].'" /></label>
		// 		<span class="termos"><a class="fancybox-link" href="'.$garantia[$a]['termos'].'" target="_blank"><u>Ficha de produto Extensão de Garantia</u></a></span><div class="clear"></div>
		// 		</div>';
		// 		$return .= '<div class="prdprice_n floatright" >';
		// 		$return .= ($garantia[$a]['promo_ativo'] == 1 ? '<span style="text-decoration: line-through; font-size:11px;color:#333333">'.numberformat($garantia[$a]['valor_antigo']).'</span>&nbsp; <span style="font-size:12px">'.($garantia[$a]['valor'] > 0 ? 'Agora: ' : '').'</span>&nbsp;' : '&nbsp; ').''.($garantia[$a]['valor'] > 0 ? '+ '.numberformat($garantia[$a]['valor']) : 'Gratuíto');
		// 		$return .= '</div><div class="clear"></div></div><div class="clear"></div>';
		// 	}
		// 	$return .='</div>';
		// 	$return .='</div>';
		// }

        if($_GET['ver_prod']==1){ echo"<pre>"; print_r($prods); echo"<pre>";  }

        // if($prods['selo_ext'] != ''){
        //     $return .=' <img title="'.$prods['selo_txt'].'" src="files/products/selos/'.$prods['prod_id'].'.'.$prods['selo_ext'].'"> ';
        // }

		?>
		<script>
		$(document).ready(function() {
			$(".fancybox-link").fancybox({
			type: 'iframe', 
			iframe: {
				preload: false 
			}
			});
		});
		</script>
		<?

         $return .=' 
                </div> <!-- product-info-->
            </div> <!-- product-detail 1853 --> 
      </div> <!-- row--> 
	  <div class="clear"></div> 
	  <br>
      <div class="row">
        <div class="col-md-12">';
                //$descricao_verifica = strip_html_tags($prods['prod_descricao']);
                //$detalhe_verifica = strip_html_tags($prods['prod_como_funciona']);
                $descricao_verifica = ($prods['prod_descricao']);
                $detalhe_verifica = ($prods['prod_como_funciona']);
                $ficha_verifica = strip_html_tags($prods['prod_envio']);
                $prod_video = $prods['prod_video'];
                $customizado_titulo= strip_html_tags($prods['prod_customizado_titulo']);
                $customizado= strip_html_tags($prods['prod_customizado']);
                $script=str_replace(array('http://youtu.be/', 'https://youtu.be/', 'http://www.youtube.com/watch?v=', 'https://www.youtube.com/watch?v='), '//www.youtube.com/embed/',$prod_video);

                //$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
                //$prn=hasProdutosRelacionados_novo($_GET['prod_id']);


                if($descricao_verifica !='' || $detalhe_verifica != '' || $ficha_verifica != '' || $prod_video != '' || $customizado != '')
                { //echo('aqquui'.strlen($descricao_verifica).'<br>'.$descricao_verifica );
                    // $return .= '<div class="horizontalTab">
					// 				<ul class="resp-tabs-list">
					// 					'.($descricao_verifica!='' ? '<li>'.getLinguas('txt_descricao',$GLOBALS['site_lang']).'</li>' : '').'
					// 					'.($detalhe_verifica!='' ? '' /*'<li>'.getLinguas('key_detalhes',$GLOBALS['site_lang']).'</li>'*/ : '').'
					// 					'.($ficha_verifica!='' ? '<li>'.getLinguas('key_ficha_tecnica',$GLOBALS['site_lang']).'</li>' : '').'
					// 					'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '<li>'.getLinguas('key_outros_fxs',$GLOBALS['site_lang']).'</li>' : '').'
					// 					'.($prod_video != '' ? '<li>'.getLinguas('key_video',$GLOBALS['site_lang']).'</li>' : '').'
					// 					'.($customizado != '' ? '<li>'.$customizado_titulo.'</li>' : '').'
					// 				</ul>
					// 				<div class="resp-tabs-container">
					// 					'.($descricao_verifica!='' ? '<div><p>'.text_smart($prods['prod_descricao']).'</p></div>' : '').'
					// 					'.($detalhe_verifica!='' ? '<div><p>'.text_smart($prods['prod_como_funciona']).'</p></div>' : '').'
					// 					'.($ficha_verifica!='' ? '<div><p>'.$prods['prod_envio'].'</p></div>' : '').'
					// 					'.($prods['prod_ee'] != '' || $prods['prod_ue'] != ''  || $prods['prod_dt'] != '' ? '<div><p>' : '').'
					// 					'.($prods['prod_ee'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ee'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_etiqueta_energ',$GLOBALS['site_lang']).'</a><br>' : '').'
					// 					'.($prods['prod_ue'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ue'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_fx_produto_ue',$GLOBALS['site_lang']).'</a><br>' : '').'
					// 					'.($prods['prod_dt'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_dt'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_desenho_tecnico',$GLOBALS['site_lang']).'</a>' : '').'
					// 					'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '</p></div>' : '').'
					// 					'.($prod_video!='' ? '<div><p><iframe width="100%" height="450" src="'.$script.'" frameborder="0" allowfullscreen></iframe></p></div>' : '').'
					// 					'.($customizado!='' ? '<div><p>'.nl2br(strip_html_tags_fp($customizado)).'</p></div>' : '').'                    
					// 				</div>
                    //         	</div>';

								$return .= '<div class="horizontalTab">';
									$return .= '<ul class="resp-tabs-list">';
										$return .= ($descricao_verifica!='' ? '<li>'.getLinguas('txt_descricao',$GLOBALS['site_lang']).'</li>' : '');
										$return .= ($detalhe_verifica!='' ? '<li>'.getLinguas('key_detalhes',$GLOBALS['site_lang']).'</li>' : '');
										$return .= ($ficha_verifica!='' ? '<li>'.getLinguas('key_ficha_tecnica',$GLOBALS['site_lang']).'</li>' : '');
										$return .= ($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '<li>'.getLinguas('key_outros_fxs',$GLOBALS['site_lang']).'</li>' : '');
										$return .= ($prod_video != '' ? '<li>'.getLinguas('key_video',$GLOBALS['site_lang']).'</li>' : '');
										$return .= ($customizado != '' ? '<li>'.$customizado_titulo.'</li>' : '');
									$return .= '</ul>';
									$return .= '<div class="resp-tabs-container">';
										$return .=($descricao_verifica!='' ? '<div><p>'.($prods['prod_descricao']).'</p></div>' : '');
										$return .=($detalhe_verifica!='' ? '<div><p>'.($prods['prod_como_funciona']).'</p></div>' : '');
										$return .=($ficha_verifica!='' ? '<div><p>'.$prods['prod_envio'].'</p></div>' : '');
										$return .=($prods['prod_ee'] != '' || $prods['prod_ue'] != ''  || $prods['prod_dt'] != '' ? '<div><p>' : '');
										$return .=($prods['prod_ee'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ee'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_etiqueta_energ',$GLOBALS['site_lang']).'</a><br>' : '');
										$return .=($prods['prod_ue'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ue'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_fx_produto_ue',$GLOBALS['site_lang']).'</a><br>' : '');
										$return .=($prods['prod_dt'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_dt'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_desenho_tecnico',$GLOBALS['site_lang']).'</a>' : '');
										$return .=($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '</p></div>' : '');
										$return .=($prod_video!='' ? '<div><p><iframe width="100%" height="450" src="'.$script.'" frameborder="0" allowfullscreen></iframe></p></div>' : '');
										$return .=($customizado!='' ? '<div><p>'.nl2br(strip_html_tags_fp($customizado)).'</p></div>' : '');                   
									$return .= '</div>';
								$return .= '</div>';

                }
    $return .='    </div>
                </div> ';



	//configurado em PROD_CONF no conf/conf.php
	$P_CONF=unserialize(PROD_CONF);
	if($P_CONF['tem_relacionados'] == 1)
	{
		$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
		/*if($produtosrelacionados > 0)
		{
			$return.='<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
			$return.='<div class="clear"></div>';
			$return.=bloco_catalogo_fp().'</div>';
		}*/

		$return .='</div>';

		$return .= '<div class="row banner-product-wrapper banner-product-wrapper2 appear-animate pb-1 mb-10">
						<div class="banner-product col-xl-3 col-md-4 mb-4 mb-md-0">
							<h2 class="title pt-3 mb-5 appear-animate">Recomendado <span>para si</h2>
						</div>
						<div 2097 class="product-wrapper col-xl-12 col-md-12">
							<div class="catprod_wrap swiper-container swiper-theme" data-swiper-options="{
								\'spaceBetween\':30,
								\'breakpoints\':{
									\'0\':{\'slidesPerView\':2},
									\'768\':{\'slidesPerView\':4},
									\'992\':{\'slidesPerView\':6},
									\'1200\':{\'slidesPerView\':8}}
								}">
								<div class="swiper-wrapper">';

									ob_start();

									global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
									$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
									$rs=new DataObj;

									//$sql='SELECT p.ID FROM products p INNER JOIN products_families_obj pfo on p.ID=pfo.ID_Prod WHERE pfo.ID_ORG='.$prods['fam_id'].' AND p.Aproved=1 AND p.Aproved>=1 group by pfo.ID_Prod Limit 0,10';
									$sql='SELECT pfo.ID_Prod as idprod FROM products p
									INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
									INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
									WHERE pfo.ID_ORG='.$prods['fam_id'].' AND pfo.ID_Prod!='.$_GET['prod_id'].' AND p.Aproved=1  GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC LIMIT 5 ';
									$rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
									while(!$rs->EOF())
									{
										$prods2=get_produtc_info($rs->db_data['idprod']);

										$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);

										$prod2['id']=$prods2['prod_id'];
										$prod2['title']=$prods2['prod_nome'];
										$prod2['caminho']=$link;
										$prod2['image']=$prods2['prd_imgm_med'];
										$prod2['subtitle']=$prods2['prod_subtitulo'];
										$prod2['ref']=$prods2['prod_ref'];
										$prod2['carrinho']=$prods2['prod_carrinho'];

										$prod2['price']=$prods2['prod_precos']['PVP'];
										$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
										$prod2['stock']=$prods2['prod_precos']['STOCK'];
										$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];

										$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
										$prod2['novo']=$prods2['prod_precos']['NOVO'];
										$prod2['outlet']=$prods2['prod_precos']['OUTLET'];

										$prod2['u_c']=$prods2['u_catetiq'];
										$prod2['u_i']=$prods2['u_imagetiq'];
										$prod2['u_co']=$prods2['u_coretiq'];

										?><div id="prd_d_<?= $prods2['prod_id']?>" class="prd_d" style="margin-right: 10px;"><?php
										show_blocos_destaque3($prod2)
										?></div><?php
										$rs->db_next();
									}
									$tam=$rs->db_rows;
									$rs->db_close();


									$txt = ob_get_contents();
									$return .= $txt;

									ob_end_clean();
						
		$return .= '			</div>
							</div>
						</div>
					</div>';

		// $return .= '
		// 	<div class="c"></div><br><br><div class="c"></div>
		// 	<div class="catalogo_topo_filtros" style="background:none; color:#000">
		// 		<div class="destaque_img">
		// 			<div class="titulo" style="width:100%;background-color:#fff;color:#000">RECOMENDADO <span>PARA SI</span></div>
		// 			<div class="clear"></div>
		// 			<div class="item">
		// 				<div class="leftbutton" id="goToPrevSlide_promocao"></div>
		// 				<div class="slidercontent">
		// 					<ul id="home-promocao">';

		// 					ob_start();

		// 					global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
		// 				    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
		// 				    $rs=new DataObj;

		// 					//$sql='SELECT p.ID FROM products p INNER JOIN products_families_obj pfo on p.ID=pfo.ID_Prod WHERE pfo.ID_ORG='.$prods['fam_id'].' AND p.Aproved=1 AND p.Aproved>=1 group by pfo.ID_Prod Limit 0,10';
		// 					$sql='SELECT pfo.ID_Prod as idprod FROM products p
		// 					INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
		// 					INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
		// 					WHERE pfo.ID_ORG='.$prods['fam_id'].' AND pfo.ID_Prod!='.$_GET['prod_id'].' AND p.Aproved=1  GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC LIMIT 10 ';
		// 					$rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
		// 					while(!$rs->EOF())
		// 					{
		// 						$prods2=get_produtc_info($rs->db_data['idprod']);

		// 						$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);

		// 						$prod2['id']=$prods2['prod_id'];
		// 						$prod2['title']=$prods2['prod_nome'];
		// 						$prod2['caminho']=$link;
		// 						$prod2['image']=$prods2['prd_imgm_med'];
		// 						$prod2['subtitle']=$prods2['prod_subtitulo'];
		// 						$prod2['ref']=$prods2['prod_ref'];
		// 						$prod2['carrinho']=$prods2['prod_carrinho'];

		// 						$prod2['price']=$prods2['prod_precos']['PVP'];
		// 						$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
		// 						$prod2['stock']=$prods2['prod_precos']['STOCK'];
		// 						$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];

		// 						$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
		// 						$prod2['novo']=$prods2['prod_precos']['NOVO'];
		// 						$prod2['outlet']=$prods2['prod_precos']['OUTLET'];

		// 						$prod2['u_c']=$prods2['u_catetiq'];
		// 						$prod2['u_i']=$prods2['u_imagetiq'];
		// 						$prod2['u_co']=$prods2['u_coretiq'];


		// 						show_blocos_destaque($prod2);
		// 						$rs->db_next();
		// 					}
		// 					$tam=$rs->db_rows;
		// 					$rs->db_close();


		// 					$txt = ob_get_contents();
		// 					$return .= $txt;

		// 					ob_end_clean();
		// 					$return .= '
		// 					</ul>
		// 				</div>
		// 				<div class="rightbutton" id="goToNextSlide_promocao"></div>
		// 				<div class="clear"></div>
		// 			</div>
		// 		</div>
		// 	</div>';
	}

    $return.= '<script src="layout/'.PROJETO.'/assets/vendor/swiper/swiper-bundle.min.js"></script> ';

    // $return .= ' ';

    // $return .= '   <script>   
	// 					if ($ && $.fn.zoom)
	// 					{
	// 						$("#product-image_sw").zoom();
	// 					}
                         
    //                   let swiper = new Swiper(".mySwiper", {
    //                      spaceBetween: 10,
    //                      slidesPerView: 4,
    //                      freeMode: true,
    //                      watchSlidesProgress: true,
                         
    //                     });
                        
    //                     let swiper2 = new Swiper(".mySwiper2", {
    //                      spaceBetween: 10,
    //                      navigation: {
    //                        nextEl: ".swiper-button-next",
    //                        prevEl: ".swiper-button-prev",
    //                      },
    //                      thumbs: {
    //                        swiper: swiper,
    //                      },
    //                     });
                     
    //                     var swiperSlide = document.getElementsByClassName(\'swiper-slide\')
    //                         for(var index = 0; index< swiperSlide.length; index++){
    //                         swiperSlide[index].addEventListener(\'mouseover\',function(e){
    //                             swiper2.zoom.in();
    //                         })
                            
    //                         swiperSlide[index].addEventListener(\'mouseout\',function(e){
    //                             swiper2.zoom.out();
    //                         })
    //                         }
                    
    //                 </script>';

    return $return;
}

function ficha_p3($rep){ //die('aqqq'.$rep);
    if($rep == 0) {

        $return = ' <div class="row">
                       <div class="col-md-2">
                        
                       </div>
                       <div class="col-md-10" >
                            <div class="widget widget-icon-box mb-6" style="background: #FFF; position: relative; z-index: 2; justify-content: left;">
                                <div class="col-xs-4 col-md-12 icon-box icon-box-side" style="display: grid; justify-content: left;">
                                   <img style="width: 100%;max-width: 310px;height: 70px;" src="layout/weblec/images/cadeado.svg" alt="compra segura" border="0">
                                </div>
                                <div class="col-xs-4 col-md-12 icon-box icon-box-side" style="display: grid; justify-content: left;">
                                   <img style="width: 100%;max-width: 310px;height: 70px;" src="layout/weblec/images/garantia24meses2.svg" alt="3 Anos de Garantia" border="0">
                                </div>
                                <div class="col-xs-4 col-md-12 icon-box icon-box-side" style="display: grid; justify-content: left;">
                                    <img style="width: 100%;max-width: 310px;height: 70px;" src="layout/weblec/images/envios_rapidos.svg" alt="envio gratis" border="0">
                                </div>
                            </div>
                       </div>
                    </div>
             ';
    }else{
        $return = ' 
 
            <div class="widget widget-icon-box mb-6" style="background: #FFF; position: relative; z-index: 2">
                <div class="col-xs-4 col-md-12 icon-box icon-box-side">
                   <img style="width: 100%;max-width: 310px;height: 65px;" src="layout/weblec/images/tecnicos.svg" alt="compra segura" border="0">
		        </div>
                <div class="col-xs-4 col-md-12 icon-box icon-box-side">
                   <img style="width: 100%;max-width: 310px;height: 65px;" src="layout/weblec/images/lab_certificados.svg" alt="3 Anos de Garantia" border="0">
                </div>
                <div class="col-xs-4 col-md-12 icon-box icon-box-side">
                    <img style="width: 100%;max-width: 310px;height: 65px;" src="layout/weblec/images/pecas_originais.svg" alt="envio gratis" border="0">
                </div>
            </div> ';


    }
return $return ;

}

function prod_mais_vendido($fam)
{
    $return = '';
    $return .= ' <div id="w_prod" class="widget widget-products" style=" height: 370px; ">
                <div class="title-link-wrapper mb-2">
                    <h4 class="title title-link font-weight-bold" style="margin-top: 0px">Outras Sugestões</h4>
                </div>
                <div 2333 class="swiper-container">
                <div class="swiper mySwiper3" style="position: relative; z-index: 1">
                <div class="swiper-wrapper">';

    $i = 0;

    global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new DataObj;

    //$sql='SELECT p.ID FROM products p INNER JOIN products_families_obj pfo on p.ID=pfo.ID_Prod WHERE pfo.ID_ORG='.$prods['fam_id'].' AND p.Aproved=1 AND p.Aproved>=1 group by pfo.ID_Prod Limit 0,10';
    $sql='SELECT pfo.ID_Prod as idprod FROM products p
							INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
							INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
							WHERE pfo.ID_ORG='.$fam/*$prods['fam_id']*/.' AND pfo.ID_Prod!='.$_GET['prod_id'].' AND p.Aproved=1  GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC LIMIT 10 ';
    $rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
    while(!$rs->EOF())
    {
        $prods2=get_produtc_info($rs->db_data['idprod']);

        $link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);

        $prod2['id']=$prods2['prod_id'];
        $prod2['title']=$prods2['prod_nome'];
        $prod2['caminho']=$link;
        $prod2['image']=$prods2['prd_imgm_med'];
        $prod2['subtitle']=$prods2['prod_subtitulo'];
        $prod2['ref']=$prods2['prod_ref'];
        $prod2['carrinho']=$prods2['prod_carrinho'];

        $prod2['price']=$prods2['prod_precos']['PVP'];
        $prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
        $prod2['stock']=$prods2['prod_precos']['STOCK'];
        $prod2['promo']=$prods2['prod_precos']['PROMOCAO'];

        $prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
        $prod2['novo']=$prods2['prod_precos']['NOVO'];
        $prod2['outlet']=$prods2['prod_precos']['OUTLET'];

        $prod2['u_c']=$prods2['u_catetiq'];
        $prod2['u_i']=$prods2['u_imagetiq'];
        $prod2['u_co']=$prods2['u_coretiq'];



        $return .= '  <div class="swiper-slide slide_'.$i.'" onclick="window.location.href = \''.$prod2['caminho'].'\'" style="cursor:pointer;">
                        <div class="product product-widget "> 
                            <img class="product-media" src="'.$prod2['image'].'" alt="'.rtrim( $prod2['title'], '-').'" border="0">
                            <div class="product-details_r">
                                <h5 class="product-name"><a href="#">'.$prod2['title'].'</a></h5> 
                             <div class="product-price1">'. numberformat($prod2['price'], 1) .'</div>
                                
                             </div>
                        </div> 
                     </div> ';

        /*
         <div class="swiper-slide slide_2">Slide 2</div>
                         <div class="swiper-slide slide_3">Slide 3</div>
                         <div class="swiper-slide slide_4">Slide 4</div>
                         <div class="swiper-slide slide_5">Slide 5</div>
         * */


        $i++;

        $rs->db_next();
    }
    $tam=$rs->db_rows;
    $rs->db_close();
    $return .= '   </div>
                    </div>
                       <div class="swiper-pagination" style="display: none"></div>
                   </div>
        </div> ';

	$return .= '<div class="clear"></div>';
    
	$return .= ' <script>                        
				$(document).ready(function () {
					function updateVariable() {
						 var width = $(window).width();
                         
                        if ( width <= 480) 
                        {
                            $("#w_prod").css({\'height\': \'110px\'});
							console.log(\'celular\');
							
						} else if ( width <= 767) {
                            $("#w_prod").css({\'height\': \'190px\'});
                             console.log(\'ipad\');
                        } else {
                              $("#w_prod").css({\'height\': \'670px\'});
							console.log(\'computador\');	
						}
					}

					updateVariable();

                    var mySwiper = new Swiper (\'.mySwiper3\', {
					
						autoplay: {
							delay: 1500,
						},
						
                        pagination: \'.swiper-pagination\', 
                        paginationClickable: true,
                        mousewheelControl: true,
                          breakpoints: {
                                    1920: {
                                        slidesPerView: 6,
                                        spaceBetween: 30,
                                        direction: \'vertical\'
                                    },
                                    1028: {
                                        slidesPerView: 6,
                                        spaceBetween: 30,
                                         direction: \'vertical\'
                                    },
                                    720: {
                                      slidesPerView: 2,
                                      spaceBetween: 6 ,
                                       direction: \'horizontal\'
                                    },
                                    480: {
                                        slidesPerView: 1,
                                        spaceBetween: 10,
                                         direction: \'vertical\'
                                    }
                                },
                    })        
                });
        
        </script>
        
        ';
/*
 <div class="widget widget-products">
                <div class="title-link-wrapper mb-2">
                    <h4 class="title title-link font-weight-bold">Recomendado para Si</h4>
                </div>
                <div class="swiper mySwiper3">
                       <div class="swiper-wrapper">
                         <div class="swiper-slide slide_1">Slide 1</div>
                         <div class="swiper-slide slide_2">Slide 2</div>
                         <div class="swiper-slide slide_3">Slide 3</div>
                         <div class="swiper-slide slide_4">Slide 4</div>
                         <div class="swiper-slide slide_5">Slide 5</div>
                       </div>
                       <div class="swiper-pagination"></div>
                   </div>
        </div>
 * */


return $return;
}

function bateria($perc , $prod_estado){

    $bateria = str_replace('%', '', $perc);
	
		if($bateria == ''){
			$bateria = '100';
			}

    $return =  ' <div class="product-stock row"> <div class="col-md-12 col-xs-12">';
    $return .=  '<div class="col-md-6 col-xs-6 ">';

    $return.= '<script src="layout/'.PROJETO.'/js/radial-progress-bar.js"></script> ';
    $return .= '<div class="bateria" style="text-align: center;">';
    $return .= '<h4><strong>BATERIA</strong></h4>';
    $return .= '    <div id="pie"  style="width: 100px;"></div>';
    $return .= '</div>';
    $return.= '<script>
                jQuery("#pie").radialPieChart("init", {
                          \'font-size\': 20,
                          \'text-color\': \'#ec870e\',
                          \'fill\': 20,
                          \'data\': [
                            {\'color\': "#0fa200", \'perc\': "'.$bateria.'"},
                            
                          ]
                        });
                </script> ';
    $return .= ' </div>';

    $return .= '<div class="col-md-6 col-xs-6" style="border-left: 1px solid #eee;">';

    if($prod_estado != ''){
        $return .= '<div class="grade" style="padding-left: 20px;">';
                            $return .= '<h4><strong>GRADE</strong></h4>';
                            // $return .= '<br>';
                            $return .= '<span style="border: 1px solid;border-radius: 5px;padding: 5px 25px;font-weight: 900;font-size: 15px;">GRADE '.$prod_estado.'</span>';

                            if($prod_estado == 'SWAP'){
                                $return .= '<br><br>';
                                $return .= '<span style="font-size: 12px;"><strong>  (SWAP: </strong> O telefone está selado, não foi aberto.)</span>';
                            }
                            elseif ($prod_estado == 'A+') {
                                $return .= '<br><br>';
                                $return .= '<span style="font-size: 12px;"><strong>  (A+: </strong> Como novo: O telefone encontra-se igual a novo, sem marcas ou riscos.)</span>';
                            }
                            elseif ($prod_estado== 'A') {
                                $return .= '<br><br>';
                                $return .= '<span style="font-size: 12px;"><strong>  (A: </strong>  Muito bom: O telefone pode apresentar marcas ligeiras, pouco visíveis, tais como pequenos riscos, no entanto nunca marcas muito perceptíveis.)</span>';
                            }
                            elseif ($prod_estado == 'B') {
                                $return .= '<br><br>';
                                $return .= '<span style="font-size: 12px;"><strong>  (B: </strong> Bom: Apresenta marcas visíveis, tais como riscos, amolgadelas e outras marcas.)</span>';
                            }
                            elseif ($prod_estado == 'C') {
                                $return .= '<br><br>';
                                $return .= '<span style="font-size: 12px;"><strong>  (C: </strong> Satisfatório: O telefone apresenta marcas muito visíveis, tais como riscos muito acentuados e amolgadelas profundas.)</span>';
                            }
        $return .= '</div>';

    }

    $return .= ' </div>';
    $return .= ' </div>';
    $return .= ' </div>';


    return $return;
}
function ficha_produto____($prods)
{

	$new_prods = verifica_promo($prods['prod_id'], $prods['prod_precos']);
	if(!empty($new_prods))
	{
		$prods = $new_prods;
	}
	if(isset($_GET['amp']) && intval($_GET['amp']) == 1) return ficha_produto_amp($prods);

	$not_produto_standard=$prods['produto_standard'];
	$c_submissao_ficheiro=$prods['c_submissao_ficheiro'];

	if($not_produto_standard==1)return ficha_produto_nstandard($prods);

	global $tem_produtos_visualizados;
    $dados_cliente=cliente_logado();


    $P_CONF=unserialize(PROD_CONF);

    if($tem_produtos_visualizados)
    {
	    ?>

	    <script>
		$(document).ready(function()
		{
			$.ajax({
	        type: "POST",
	        url: SITE_HTTP_AJAX_URL + "addRemoveProductVisualizados.php",
	        data: {action: "add", prodid: <?php echo $prods['prod_id']; ?>}
		    }).done(function (resultado) {


		    });
		});

	    </script>

	    <?php
	}

	$return='<link rel="stylesheet" href="layout/'.PROJETO.'/css/css_external/product_v_'.filemtime('layout/'.PROJETO.'/css/css_external/product.css').'.css" media="all"/> ';

	$return .= '<script>quantityAvailable=9999;</script>';
	$return .= '<script type="text/javascript" src="layout/'.PROJETO.'/css/css_external/product.js"></script> ';
    $return .= BREADCRUMBS(1, intval($prods['fam_id']));


	$tem_qtt=0;
	$label_promo='';
	$precos=$prods['prod_precos'];

	$PODE_ENCOMENDAR=$precos['PODE_ENCOMENDAR'];

	$today = date("U");

	if ((($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1))
	{
		if ($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
		{
			//$return .= '<div style="text-align: center; display: block; padding: 5px; background: #f8f8f8;"><h5 style="padding: 0px; margin: 0px">'.$prods['global_promos'][0]['designacao'].'</h5><span style="font-size: 10px;">'.substr($prods['global_promos'][0]['data_inicio'], 0, 10).' - '.substr($prods['global_promos'][0]['data_fim'], 0,10).'<b data-toggle="tooltip" title="" data-original-title="'.$prods['global_promos']['descricao'].'">&nbsp<img src="layout/'.PROJETO.'/images/alert.png" width="13"></b></span></div>';
			$label_promo='<div class="ribbon-wrapper2"><img src="layout/'.PROJETO.'/images_gerado/promo.png" alt="" /></div>';
		}
	}

    $return .= '<div class="primary_block row"><div class="container"><div class="top-hr"></div></div>';


    if($not_produto_standard)$return.='<input type="hidden" id="produto_standard" name="produto_standard" value="0">';
	else $return.='<input type="hidden" id="produto_standard" name="produto_standard" value="1">';


    $return .= '<div class="pb-left-column col-xs-12 col-sm-12 col-md-6">';



    $tam=count($prods['prd_imgs']['img_cart']);
	if($prods['u_catetiq'] )
	{
		if($prods['u_imagetiq'] != '')
		{
			$temp=explode(".",$prods['u_imagetiq']);
			if(strtolower(end($temp)) == "pdf" ||  strtolower(end($temp)) == "jpg" ||  strtolower(end($temp)) == "png")
			{
				$return .= '<a href="'.$prods['u_imagetiq'].'" target="_blank" class="eenergia" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</a>';
			}
			else
			{
				$return .= '<a class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].';cursor:pointer;" href="'.$prods['u_imagetiq'].'">'.$prods['u_catetiq'].'</a>';
			}
		}
		else
		{
			$return .= '<div class="eenergia" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</div>';
		}
		if($prods['EtiquetaEnergiaNova']==1) $return .= '<div class="g_a">&nbsp;</div>';
	}

	if (!strpos($prods['prd_imgs']['img'], 'no_photo') !== false) {
		$img_type = array('img_cart','img_med','img_new','img_news','img_fb');
		$m = 1;
		foreach ($img_type as $imty) {
			if (strpos($prods['prd_imgs'][$imty], 'no_photo') !== false) {
			    $m = 0;
			    break;
			}
		}
		if(!$m){
			$newimg = gerarneededimages($prods['prod_id']);
		}
	}

	$return .= "<div class='product-gallery-block resp1'>";
	$return .= '<div class="campanhas-prods" style="display:none;position:absolute;top:0;z-index:9999"></div>';
	$return .= "<ul class='product-gallery'>";

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
			if($figi==0)
			{
				$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
				$return .= $label_promo;
				$return .= '<span class="helper"></span>';
				if($tam>1)$return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
				else $return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
				$return .= '</li>';
			}
			else
			{
				$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
			}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul>';

	$return .= "</div>";
	$return .= "<div class='product-gallery-block resp2'>";
	$return .= '<div class="campanhas-prods" style="display:none;position:relative;z-index:9999"></div>';
	$return .= "<ul class='product-gallery-resp'>";

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
		if($figi==0) {$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		else {$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul>';
	$return .= '</div>';


    $tem_filtros=0;
    $filtros = filtros_ficha_produto($prods['prod_id'], $prods['fam_id']);

	if ($filtros) $tem_filtros=1;


	$return .= '</div>';
	$return .= '<div class="pb-right-column col-xs-12 col-sm-12  col-md-1"></div>';

	$return .= '<div class="pb-center-column col-xs-12 col-sm-12 col-md-5">
	<div class="row">
	<div class="col-sm-12">
	<h1 itemprop="name" class="titulo-prod">'.rtrim($prods['prod_nome'], '-').'</h1>';
	if ($prods['Ref_Ean'] != '') $return .= '<h5 style="margin-top:0"><strong>EAN '.$prods['Ref_Ean'].'</strong></h5>';

	$return .= '<style> .awesome-content{display:inline-block; width: 10px; height: 10px; opacity:0.8; font-size: 13px; margin-left: 4px; margin-top: -2px; } </style>';
	$return .= '<div class="inputs">';

	$filtros2 = filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
	if($filtros2)
	{
		$return .= '<div class="descricao">';
		$return .= $filtros2;
		$return .= '</div>';
	}

	/* if (strip_html_tags($prods['prod_descricao']) != '')
	{

		$return .= '
		<div class="descricao">
		<p>'.nl2br(strip_html_tags_fp($prods['prod_descricao'])).'</p>
		</div>';
	} */

	$return .= '</div></div></div><div class="clear"></div>';


	$return .= '<div class="box-info-product">';
	$tem_qtt=0;
		$return .= '<div class="content_prices clearfix">';
		if ($prods['prod_precos']['PROMOCAO'] == 1 && strtotime($prods['prod_precos']['Promo_data_fim']) >= strtotime($prods['prod_precos']['Promo_data_ini']) && $prods['prod_precos']['Promo_data_fim']!='0000-00-00' && $prods['prod_precos']['Promo_data_ini']!='0000-00-00')
		{
			$return .= '<div class="tag tag-promocao" style="font-size:20px;line-height:28px">';
			$return .= '<span style="text-decoration:line-through;color:#656565">'.numberformat($prods['prod_precos']['PRECO_ANTIGO'],2).'</span><br>';
			$return .= '</div>';
		}
		$return .= '<div class="price" id="pricechange">';
		$txt_campanhas = '';
		if ($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
		{
			$txt_campanhas = $prods['prod_precos']['Promo_descricao'];
			$return .='<div style="font-size:10px">'.$txt_campanhas. ' válida de ('.$prods['prod_precos']['Promo_data_ini'].') até ('.$prods['prod_precos']['Promo_data_fim'].')</div><br>';
		}
		$return .= '<p class="our_price_display" itemtype="http://schema.org/Offer" itemscope="" itemprop="offers">';
		if($prods['prod_precos']['PVP'] > 0)
		{
			$pvp=$prods['prod_precos']['PVP'];

			if($prods['prod_precos']['IVA'] > 0)
			{
				$pvp_com_iva=$prods['prod_precos']['PVP'];
				$pvp_sem_iva=($prods['prod_precos']['PVP']/(1+$prods['prod_precos']['IVA']/100));
			}
			else
			{
				$pvp_sem_iva=$prods['prod_precos']['PVP'];
				$pvp_com_iva=($prods['prod_precos']['PVP']*(1+$prods['prod_precos']['IVA']/100));
			}
			// a pedido do cliente dia 18-01-2021
			// $return .= '<span style="font-size:16px">'.numberformat($pvp_sem_iva).' (Sem IVA)</span><br>';
			//$return .= '<span style="font-size:26px;color:#10892b">'.numberformat($pvp_com_iva).' (Com IVA)</span><br>';
			$return .= '<span style="font-size:26px">'.numberformat($pvp_com_iva).'</span><br>';
			/*if($prods['prod_precos']['TEM_IVA'] == 0 && $pvp) $return .= numberformat($pvp).' ';
			else if($pvp) $return .= numberformat($pvp);*/
		}
		$return .= '</p>';
		$return .='</div>';
		$return .= '</div>';
		// $garantia=extensao_garantia_prod($prods['prod_id'], $prods['prod_precos']['PVP']);
		// if(!empty($garantia))
		// {
		// 	$return .= '<div class="clear"></div><div class="blocos_escolha"><h3 style="font-size:16px">Extensão de Garantia</h3><div>';
		// 	$return .= '<div class="cont" style="padding-bottom:5px"><div class="prdprice_n" style="font-size:11px;text-align:left"><label class="lbl_radio" for="prod_garantia" style="width:auto;padding:0;padding-left:25px;text-align:left">Sem Garantia Extra<input type="radio" name="prod_garantia" id="prod_garantia" value="0" checked="checked" /></label></div><div class="clear"></div></div>';
		// 	$return .= '<div class="clear"></div>';

		// 	for($a=0; $a<count($garantia); $a++)
		// 	{
		// 		$return .= '<div class="cont"><div class="prdprice_n floatleft"><label class="lbl_radio" for="prod_garantia_'.$garantia[$a]['id'].'" style="width:auto;padding:0;padding-left:25px">Garantia Extra de '.$garantia[$a]['anos'].($garantia[$a]['anos'] > 1 ? ' anos' : ' ano' ).'&nbsp; '.($garantia[$a]['info'] != '' ? '<div class="awesome-content tooltip" title="'.htmlentities($garantia[$a]['info']).'" aria-hidden="false" ><i class="fa fa-info-circle" ></i></div>' : '').' <input type="radio" name="prod_garantia" id="prod_garantia_'.$garantia[$a]['id'].'" value="'.$garantia[$a]['id'].'" /></label>
		// 		<span class="termos"><a href="'.$garantia[$a]['termos'].'" target="_blank"><u>'.getLinguas('key_termos',$GLOBALS['site_lang']).'</u></a></span><div class="clear"></div>
		// 		</div>';
		// 		$return .= '<div class="prdprice_n floatright" >';
		// 		$return .= ($garantia[$a]['promo_ativo'] == 1 ? '<span style="text-decoration: line-through; font-size:11px;color:#333333">'.numberformat($garantia[$a]['valor_antigo']).'</span>&nbsp; <span style="font-size:12px">'.($garantia[$a]['valor'] > 0 ? 'Agora: ' : '').'</span>&nbsp;' : '&nbsp; ').''.($garantia[$a]['valor'] > 0 ? '+ '.numberformat($garantia[$a]['valor']) : 'Gratuíto');
		// 		$return .= '</div><div class="clear"></div></div><div class="clear"></div>';
		// 	}
		// 	$return .='</div>';
		// 	$return .='</div>';
		// }
		$portes=multi_portes_prod($prods['prod_id'], $prods['prod_precos']['PVP']);
		if(!empty($portes))
		{
			$return .= '<div class="clear"></div><div class="blocos_escolha"><h3 style="font-size:16px;">Entrega</h3><div>';
			$return .= '<div class="clear"></div>';
			for($a=0; $a<count($portes); $a++)
			{
				$return .= '<div class="cont"><div class="prdprice_n floatleft" style="font-size:11px;text-align:left"><label class="lbl_radio" for="prod_porte_'.$portes[$a]['id'].'" style="width:auto;padding:0;padding-left:25px">'.$portes[$a]['titulo'].'&nbsp; '.($portes[$a]['info'] != '' ? '<div class="awesome-content tooltip" title="'.htmlentities($portes[$a]['info']).'" aria-hidden="false" ><i class="fa fa-info-circle " ></i></div>' : '').'  <input type="radio" name="prod_porte" id="prod_porte_'.$portes[$a]['id'].'" value="'.$portes[$a]['id'].'" /></label>
				<span class="termos">Li e aceito os <a href="'.$portes[$a]['termos'].'" target="_blank"><u>Termos e Condições</u></a></span><div class="clear"></div>
				</div>';
				$return .= '<div class="prdprice_n floatright">';
				$return .= ($portes[$a]['promo_ativo'] == 1 ? '<span style="text-decoration: line-through; font-size:11px;color:#333333">'.numberformat($portes[$a]['valor_antigo']).'</span>&nbsp; <span style="font-size:12px">'.($portes[$a]['valor'] > 0 ? 'Agora: ' : '').'</span>&nbsp;' : '&nbsp; ').''.($portes[$a]['valor'] > 0 ? '+ '.numberformat($portes[$a]['valor']) : 'Gratuíto');
				$return .= '</div><div class="clear"></div></div>';
			}
			$return .='</div></div>';
		}
		$return .= '<div class="product_attributes clearfix">';
		if(($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
		{
			$return .= '<p id="quantity_wanted_p">
			<label>'.getLinguas('key_quantidade',$GLOBALS['site_lang']).'</label>
			<input type="text" value="1" class="text" id="quantity_wanted" name="qty" style="border: 1px solid rgb(189, 194, 201);border-radius:5px">
			<a class="btn btn-default button-minus product_quantity_down" data-field-qty="qty" href="#">
			<span>
			<i class="fa fa-minus"></i>
			</span>
			</a>
			<a class="btn btn-default button-plus product_quantity_up" data-field-qty="qty" href="">
			<span>
			<i class="fa fa-plus"></i>
			</span>
			</a>
			<span class="clearfix"></span>
			</p>';
		 }
		$stock_txt='';

		if($precos['STOCK'] >= 2) $stock_txt='<span class="disponivel" title="Disponibilidade Total" > Stock disponivel</span>';
		elseif($precos['STOCK'] == 1) $stock_txt='<span class="limitado" title="Disponibilidade Reduzida"> Stock Reduzido</span>';
		//elseif($precos['STOCK'] == 1) $stock_txt='<span class="porencomenda" title="Disponivel por Encomenda"> Por Encomenda</span>';
		else $stock_txt='<span class="esgotado" title="Disponivel Brevemente"> Disponivel Brevemente</span>';

		$wish=''; $res=0;
		if($dados_cliente)
		{
			$cli_id=$dados_cliente['cli_id'];
			if(isProductInWishList($prods['prod_id'], $cli_id, $_SESSION['CLIENTE_ID_TEMP'])) $res=1;
			else $res=0;
		}
		elseif($_SESSION['CLIENTE_ID_TEMP'] != '')
		{
			if(isProductInWishList($prods['prod_id'], 0, $_SESSION['CLIENTE_ID_TEMP'])) $res=1;
			else $res=0;
		}

		/*if($res == 1) $wish='<a class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\', 0);return false;"><span title="'.getLinguas('key_wishlist_rem').'"><i class="fas fa-star" aria-hidden="true"></i></span></a>';
		else $wish='<a class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="addProductWishList(\''.$prods['prod_id'].'\');return false;"><span title="'.getLinguas('key_wishlist_add').'"><i class="far fa-star" aria-hidden="true"></i></span></a>';*/

		$return .= '</div>';




		$return .= '<div class="box-cart-bottom">';



		$return .= '<div class="buttons_bottom_block no-print" id="add_to_cart">';
		/*$return .= $wish;
		$return .= '<div class="clear"></div>';*/
		$return .= $stock_txt;
		$return .= '<div class="clear"></div>';

		if((($precos['STOCK'] == 0) && $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
		{
			$return .= '<button  class="btn btn-default ajax_add_to_cart_product_button fp_comprar" onclick="adicionarCarrinhoProdutoOpcoes('.$prods['prod_id'].',$(\'#quantity_wanted\').val());" type="button"><span>'.getLinguas('key_comprar').'</span></button>';
			$return .= '<br> <br> <button class="fp_comprar_esgotado fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProduto.php?idprod='.$prods['prod_id'].'">Alerta de Stock</button>';
		}
		elseif($precos['STOCK'] > 0 && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1) $return .= '<button  class="btn btn-default ajax_add_to_cart_product_button fp_comprar" onclick="adicionarCarrinhoProdutoOpcoes('.$prods['prod_id'].',$(\'#quantity_wanted\').val());" type="button"><span>'.getLinguas('key_comprar').'</span></button>';
		//else $return .= '<button class="fp_comprar_esgotado fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProduto.php?idprod='.$prods['prod_id'].'">Alerta de Stock</button>';

		$return .= '<div class="clear"></div>
		</div>';


		$return .= '<img style="max-width:130px" border="0" src="layout/'.PROJETO.'/images/compra-segura2.png" alt="compra segura"><br>';

		$prod_txt1 = get_more_text($prods['prod_id']);
		if($prod_txt1!='')$return .= '<span style="padding-top:30px">'.$prod_txt1.'</span>';


		$return .= '<div class="clear"></div></div>';

		$tem_qtt=1;


    $return .= '</div><div class="clear"></div>';
	$return .= '</div>';


	$return .= '</div>';



	$descricao_verifica = strip_html_tags($prods['prod_descricao']);
	$detalhe_verifica = strip_html_tags($prods['prod_como_funciona']);
	$ficha_verifica = strip_html_tags($prods['prod_envio']);
	$prod_video = $prods['prod_video'];
	$customizado_titulo= strip_html_tags($prods['prod_customizado_titulo']);
	$customizado= strip_html_tags($prods['prod_customizado']);
	$script=str_replace(array('http://youtu.be/', 'https://youtu.be/', 'http://www.youtube.com/watch?v=', 'https://www.youtube.com/watch?v='), '//www.youtube.com/embed/',$prod_video);
	
	//$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
	//$prn=hasProdutosRelacionados_novo($_GET['prod_id']);

	if($descricao_verifica !='' || $detalhe_verifica != '' || $ficha_verifica != '' || $prod_video != '' || $customizado != '')
	{
		$return .= '<div class="horizontalTab">
		<ul class="resp-tabs-list">
		'.($descricao_verifica!='' ? '<li>'.getLinguas('txt_descricao',$GLOBALS['site_lang']).'</li>' : '').'
		'.($detalhe_verifica!='' ? '<li>'.getLinguas('key_detalhes',$GLOBALS['site_lang']).'</li>' : '').'
		'.($ficha_verifica!='' ? '<li>'.getLinguas('key_ficha_tecnica',$GLOBALS['site_lang']).'</li>' : '').'
		'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '<li>'.getLinguas('key_outros_fxs',$GLOBALS['site_lang']).'</li>' : '').'
		'.($prod_video != '' ? '<li>'.getLinguas('key_video',$GLOBALS['site_lang']).'</li>' : '').'
		'.($customizado != '' ? '<li>'.$customizado_titulo.'</li>' : '').'
		</ul>
		<div class="resp-tabs-container">

		'.($descricao_verifica!='' ? '<div><p>'.nl2br(strip_html_tags_fp($prods['prod_descricao2'])).'</p></div>' : '').'
		'.($detalhe_verifica!='' ? '<div><p>'.str_replace('´´','"',str_replace('|','<br>',str_replace('. ','.<br>',$prods['prod_como_funciona']))).'</p></div>' : '').'
		'.($ficha_verifica!='' ? '<div><p>'.$prods['prod_envio'].'</p></div>' : '').'
		'.($prods['prod_ee'] != '' || $prods['prod_ue'] != ''  || $prods['prod_dt'] != '' ? '<div><p>' : '').'
		'.($prods['prod_ee'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ee'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_etiqueta_energ',$GLOBALS['site_lang']).'</a><br>' : '').'
		'.($prods['prod_ue'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ue'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_fx_produto_ue',$GLOBALS['site_lang']).'</a><br>' : '').'
		'.($prods['prod_dt'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_dt'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_desenho_tecnico',$GLOBALS['site_lang']).'</a>' : '').'
		'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '</p></div>' : '').'
		'.($prod_video!='' ? '<div><p><iframe width="100%" height="450" src="'.$script.'" frameborder="0" allowfullscreen></iframe></p></div>' : '').'
		'.($customizado!='' ? '<div><p>'.nl2br(strip_html_tags_fp($customizado)).'</p></div>' : '').'

		</div>';
	}


	//configurado em PROD_CONF no conf/conf.php
	if($P_CONF['tem_relacionados'] == 1)
	{
		$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
		/*if($produtosrelacionados > 0)
		{
			$return.='<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
			$return.='<div class="clear"></div>';
			$return.=bloco_catalogo_fp().'</div>';
		}*/

		$return .= '
			<div class="c"></div><br><br><div class="c"></div>
			<div class="catalogo_topo_filtros" style="background:none; color:#000">
				<div class="destaque_img">
					<div class="titulo" style="width:100%;background-color:#232323;color:#fff">RECOMENDADO <span>PARA SI</span></div>
					<div class="clear"></div>
					<div class="item">
						<div class="leftbutton" id="goToPrevSlide_promocao"></div>
						<div class="slidercontent">
							<ul id="home-promocao">';

							ob_start();

							global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
						    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
						    $rs=new DataObj;

							//$sql='SELECT p.ID FROM products p INNER JOIN products_families_obj pfo on p.ID=pfo.ID_Prod WHERE pfo.ID_ORG='.$prods['fam_id'].' AND p.Aproved=1 AND p.Aproved>=1 group by pfo.ID_Prod Limit 0,10';
							$sql='SELECT pfo.ID_Prod as idprod FROM products p
							INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
							INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
							WHERE pfo.ID_ORG='.$prods['fam_id'].' AND pfo.ID_Prod!='.$_GET['prod_id'].' AND p.Aproved=1  GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC LIMIT 10 ';
							$rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
							while(!$rs->EOF())
							{
								$prods2=get_produtc_info($rs->db_data['idprod']);

								$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);

								$prod2['id']=$prods2['prod_id'];
								$prod2['title']=$prods2['prod_nome'];
								$prod2['caminho']=$link;
								$prod2['image']=$prods2['prd_imgm_med'];
								$prod2['subtitle']=$prods2['prod_subtitulo'];
								$prod2['ref']=$prods2['prod_ref'];
								$prod2['carrinho']=$prods2['prod_carrinho'];

								$prod2['price']=$prods2['prod_precos']['PVP'];
								$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
								$prod2['stock']=$prods2['prod_precos']['STOCK'];
								$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];

								$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
								$prod2['novo']=$prods2['prod_precos']['NOVO'];
								$prod2['outlet']=$prods2['prod_precos']['OUTLET'];

								$prod2['u_c']=$prods2['u_catetiq'];
								$prod2['u_i']=$prods2['u_imagetiq'];
								$prod2['u_co']=$prods2['u_coretiq'];


								show_blocos_destaque($prod2);
								$rs->db_next();
							}
							$tam=$rs->db_rows;
							$rs->db_close();


							$txt = ob_get_contents();
							$return .= $txt;

							ob_end_clean();
							$return .= '
							</ul>
						</div>
						<div class="rightbutton" id="goToNextSlide_promocao"></div>
						<div class="clear"></div>
					</div>
				</div>
			</div>';
	}
	/*


	if ($prn['bydef'] > 0)
	{
		//echo 'we are defined';

		$return .= '<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
		$return .= '<div class="clear"></div>';
		$return .= bloco_catalogo_fp_rela();
		$return .=  '</div>';
	}
	if ($prn['default'] > 0 && $prn['bydef']==0)
	{
		//echo 'we are by default';

		$return .= '<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
		$return .= '<div class="clear"></div>';
		$return .= bloco_catalogo_fp_rela();
		$return .=  '</div>';
	}*/

    return $return;
}

function produto_velho_prod($prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang,$site_http_url;
	$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);

	$obj = new Dataobj;

	$return = array();

	$sql = '
			SELECT
				familia_id, garantia_id, garantia_n_anos, garantia_valor
			FROM
				troca_velho eg
				INNER JOIN troca_velho_products egp ON egp.promo_id=eg.garantia_id
			WHERE
				egp.PROD_ID = "'.$prod_id.'"
				AND garantia_visivel=1
			ORDER BY
				garantia_n_anos ASC
			';
			// echo $sql;
	$obj->db_open($db_link, $DB_name, $sql);
	if(!$obj->EOF())
	{

		while(!$obj->EOF())
		{
			$garantia_id = $obj->db_data['garantia_id'];

			$familia_id = $obj->db_data['familia_id'];
			$garantia_n_anos = $obj->db_data['garantia_n_anos'];
			$garantia_valor  = $obj->db_data['garantia_valor'];

			$return[] = array('familia_id' => $familia_id, 'garantia_id' => $garantia_id, 'garantia_anos' => $garantia_n_anos, 'garantia_valor' => $garantia_valor);

			$obj->db_next();
		}
	}
	$obj->db_close();

	return $return;
}
function montagem_prod($prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang,$site_http_url;
	$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);

	$obj = new Dataobj;

	$return = array();

	$sql = '
			SELECT
				familia_id,garantia_id, garantia_n_anos, garantia_valor
			FROM
				montagem eg
				INNER JOIN montagem_products egp ON egp.promo_id=eg.garantia_id
			WHERE
				egp.PROD_ID = "'.$prod_id.'"
				AND garantia_visivel=1
			ORDER BY
				garantia_n_anos ASC
			';
			// echo $sql;
	$obj->db_open($db_link, $DB_name, $sql);
	if(!$obj->EOF())
	{

		while(!$obj->EOF())
		{
			$garantia_id = $obj->db_data['garantia_id'];

			$familia_id = $obj->db_data['familia_id'];
			$garantia_n_anos = $obj->db_data['garantia_n_anos'];
			$garantia_valor  = $obj->db_data['garantia_valor'];

			$return[] = array('familia_id' => $familia_id,'garantia_id' => $garantia_id, 'garantia_anos' => $garantia_n_anos, 'garantia_valor' => $garantia_valor);

			$obj->db_next();
		}
	}
	$obj->db_close();

	return $return;
}
function ficha_produto_nstandard($prods)
{
    $dados_cliente=cliente_logado();

	$return='<link rel="stylesheet" href="layout/'.PROJETO.'/css/css_external/product_v_'.filemtime('layout/'.PROJETO.'/css/css_external/product.css').'.css" media="all"/> ';

	$return .= '<script>quantityAvailable=9999;</script>';
	$return .= '<script type="text/javascript" src="layout/'.PROJETO.'/css/css_external/product.js"></script> ';
    $return .= BREADCRUMBS(1, intval($prods['fam_id']));


	$tem_qtt=0;
	$label_promo='';
	$precos=$prods['prod_precos'];

	$PODE_ENCOMENDAR=$precos['PODE_ENCOMENDAR'];

	$today = date("U");

	if ((($precos['STOCK'] > 0 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1))
	{
		if ($prods['prod_precos']['PROMOCAO'] == 1 && $prods['prod_precos']['PRECO_ANTIGO'] > 0 && $prods['prod_precos']['PRECO_ANTIGO'] > $prods['prod_precos']['PVP'] && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
		{
			$label_promo='<div class="ribbon-wrapper2"><img src="layout/'.PROJETO.'/images_gerado/promo.png" alt="" /></div>';
		}
	}

    $return .= '<div class="primary_block row"><div class="container"><div class="top-hr"></div></div>';
    $return .= '<div class="pb-left-column col-xs-12 col-sm-12 col-md-6">';
    $tam=count($prods['prd_imgs']['img_cart']);

	if($prods['u_catetiq'] )
	{
		if($prods['u_imagetiq'] != '')
		{
			$temp=explode(".",$prods['u_imagetiq']);
			if(strtolower(end($temp)) == "pdf")
			{
				$return .= '<a href="'.$prods['u_imagetiq'].'" target="_blank" class="eenergia" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</a>';
			}
			else
			{
				$return .= '<a class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].';cursor:pointer;" href="'.$prods['u_imagetiq'].'">'.$prods['u_catetiq'].'</a>';
			}
		}
		else
		{
			$return .= '<div class="eenergia" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</div>';
		}

	}


	$return .= "<div class='product-gallery-block resp1'>";
	$return .= '<div class="campanhas-prods" style="display:none;position:absolute;top:0;z-index:9999"></div>';
	$return .= "<ul class='product-gallery'>";

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
			if($figi==0)
			{
				$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_new'][$figi].'">';
				$return .= $label_promo;
				$return .= '<span class="helper"></span>';
				if($tam>1)$return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
				else $return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" style="" /></a>';
				$return .= '</li>';
			}
			else
			{
				$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_new'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
			}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_new'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul>';

	$return .= "</div>";
	$return .= "<div class='product-gallery-block resp2'>";
	$return .= '<div class="campanhas-prods" style="display:none;position:relative;z-index:9999"></div>';
	$return .= "<ul class='product-gallery-resp'>";

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
		if($figi==0) {$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		else {$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul>';
	$return .= '</div>';


    $tem_filtros=0;
    $filtros = filtros_ficha_produto($prods['prod_id'], $prods['fam_id']);

	if ($filtros) $tem_filtros=1;


	$return .= '</div>';
	$return .= '<div class="pb-right-column col-xs-12 col-sm-12  col-md-1"></div>';

	$return .= '<div class="pb-center-column col-xs-12 col-sm-12 col-md-5">
	<div class="row">
	<div class="col-sm-12">
	<h1 itemprop="name" class="titulo-prod">'.rtrim($prods['prod_nome'], '-').'</h1>';
	if ($prods['Ref_Ean'] != '') $return .= '<h2 style="margin-top:0"><strong>EAN '.$prods['Ref_Ean'].'</strong></h2>';

	$return .= '<style> .awesome-content{display:inline-block; width: 10px; height: 10px; opacity:0.8; font-size: 13px; margin-left: 4px; margin-top: -2px; } </style>';
	$return .= '<div class="inputs">';

	$filtros2 = filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
	$return .= '<div class="descricao">';
	if($tem_filtros)
	{
		$return .= $filtros;
	}
	if($filtros2)
	{
		$return .= $filtros2;
	}
	$return .= '</div>';

	/* if (strip_html_tags($prods['prod_descricao']) != '')
	{

		$return .= '
		<div class="descricao">
		<p>'.nl2br(strip_html_tags_fp($prods['prod_descricao'])).'</p>
		</div>';
	} */

	$return .= '</div></div></div><div class="clear"></div>';
	$return .= '<div class="box-info-product">';

	$tem_qtt=0;
		$return .= '<div class="content_prices clearfix">';

		$return .= '<div class="price" id="pricechange">';

		$txt_campanhas = '';
		if ($prods['prod_precos']['PROMOCAO'] == 1 && $prods['prod_precos']['PRECO_ANTIGO'] > 0 && $prods['prod_precos']['PRECO_ANTIGO'] > $prods['prod_precos']['PVP'])
		{
			$txt_campanhas = $prods['prod_precos']['Promo_descricao'];
			$return .= '<div class="tag tag-promocao" style="font-size:16px;line-height:28px">';
			$return .= 'Antes: '.numberformat($prods['prod_precos']['PRECO_ANTIGO'],2).' <sup>(1)</sup><br>';
			$return .= '</div>';
		}

		$return .= '<p class="our_price_display" itemtype="http://schema.org/Offer" itemscope="" itemprop="offers">';
		if($prods['prod_precos']['PVP'] > 0)
		{
			$pvp=$prods['prod_precos']['PVP'];

			if($prods['prod_precos']['TEM_IVA'] == 0 && $pvp) $return .= number_format($pvp,2,',','.').' &euro;';
			else if($pvp) $return .= number_format($pvp,2,',','.').' &euro;';
		}

		$return .= '</p></div>';

		$return .= '</div>';

		// $garantia = extensao_garantia_prod($prods['prod_id'], $prods['prod_precos']['PVP']);
		// if(!empty($garantia))
		// {
		// 	$return .= '<div class="c"></div><div style="border-bottom:#e2e2e2 1px solid;margin-bottom:5px;height:1px">&nbsp;</div><div class="c"></div><div style="text-align:center;font-size:14px;color:#d1488a;background:#f3f4f4;padding:5px"><h3>Extensão de garantia</h3></div><div style="text-align:center;font-size:14px;background:#f3f4f4;padding:5px">';

		// 	$return .= '<div class="prdprice_n" style="font-size:14px;text-align:left"><label class="lbl_radio" for="prod_garantia" style="width:auto;padding:0;padding-left:25px;text-align:left">Sem Extensão<input type="radio" name="prod_garantia" id="prod_garantia" value="0" checked="checked" /></label></div>';
		// 	$return .= '<div class="prdprice_n floatright"  style="font-size:15px">';
		// 	$return .= '</div><div class="c"></div>';

		// 	for($a=0; $a<count($garantia); $a++)
		// 	{
		// 		$return .= '<div class="prdprice_n" style="font-size:14px;text-align:left"><label class="lbl_radio" for="prod_garantia_'.$garantia[$a]['garantia_id'].'" style="width:auto;padding:0;padding-left:25px">Com Extensão ('.$garantia[$a]['garantia_anos'].($garantia[$a]['garantia_anos'] > 1 ? ' anos' : ' ano' ).') <input type="radio" name="prod_garantia" id="prod_garantia_'.$garantia[$a]['garantia_id'].'" value="'.$garantia[$a]['garantia_id'].'" /></label></div>';
		// 		$return .= '<div class="prdprice_n floatright"  style="font-size:15px">';
		// 		//$return .= numberformat($garantia[$a]['garantia_valor']).' (com IVA) ';
		// 		$return .= '+ '.numberformat($garantia[$a]['garantia_valor']);
		// 		$return .= '</div><div class="c"></div>';
		// 	}

		// 	$return .='</div>';
		// }

		$garantia = produto_velho_prod($prods['prod_id']);
		if(!empty($garantia))
		{
			$return .= '<div class="c"></div><div style="border-bottom:#e2e2e2 1px solid;margin-bottom:5px;height:1px">&nbsp;</div><div class="c"></div><div style="text-align:center;font-size:14px;color:#d1488a;background:#f3f4f4;padding:5px"><h3>Recolha de Equipamento Antigo</h3></div><div style="text-align:center;font-size:14px;background:#f3f4f4;padding:5px">';

			$return .= '<div class="prdprice_n" style="font-size:14px;text-align:left"><label class="lbl_radio" for="prod_troca" style="width:auto;padding:0;padding-left:25px">Sem Recolha <input type="radio" name="prod_troca" id="prod_troca" value="0" checked="checked" /></label></div>';
			$return .= '<div class="prdprice_n floatright"  style="font-size:15px">';
			$return .= '</div><div class="c"></div>';

			for($a=0; $a<count($garantia); $a++)
			{
				$return .= '<div class="prdprice_n" style="font-size:14px;text-align:left"><label class="lbl_radio" for="prod_troca_'.$garantia[$a]['garantia_id'].'" style="width:auto;padding:0;padding-left:25px;text-align:left">Com Recolha <input type="radio" name="prod_troca" id="prod_troca_'.$garantia[$a]['garantia_id'].'" value="'.$garantia[$a]['garantia_id'].'" /></label></div>';
				$return .= '<div class="prdprice_n floatright"  style="font-size:15px">';
				//$return .= numberformat($garantia[$a]['garantia_valor']).' (com IVA) ';
				$return .= '+ '.numberformat($garantia[$a]['garantia_valor']);
				$return .= '</div><div class="c"></div>';
			}
			$return .='</div>';
		}

		$montagem = montagem_prod($prods['prod_id']);
		if(!empty($montagem))
		{
			$return .= '<div class="c"></div><div style="border-bottom:#e2e2e2 1px solid;margin-bottom:5px;height:1px">&nbsp;</div><div class="c"></div><div style="text-align:center;font-size:14px;color:#d1488a;background:#f3f4f4;padding:5px"><h3>Montagem</h3></div><div style="text-align:center;font-size:14px;background:#f3f4f4;padding:5px">';

			$return .= '<div class="prdprice_n" style="font-size:14px;text-align:left"><label class="lbl_radio" for="montagem" style="width:auto;padding:0;padding-left:25px">Sem Montagem <input type="radio" name="montagem" id="montagem" value="0" checked="checked" /></label></div>';
			$return .= '<div class="prdprice_n floatright"  style="font-size:15px">';
			$return .= '</div><div class="c"></div>';

			for($a=0; $a<count($montagem); $a++)
			{
				$return .= '<div class="prdprice_n" style="font-size:14px;text-align:left"><label class="lbl_radio" for="montagem_'.$montagem[$a]['garantia_id'].'" style="width:auto;padding:0;padding-left:25px;text-align:left">Com Montagem <input type="radio" name="montagem" id="montagem_'.$montagem[$a]['garantia_id'].'" value="'.$montagem[$a]['garantia_id'].'" /></label></div>';
				$return .= '<div class="prdprice_n floatright"  style="font-size:15px">';
				//$return .= numberformat($garantia[$a]['garantia_valor']).' (com IVA) ';
				$return .= '+ '.numberformat($montagem[$a]['garantia_valor']);
				$return .= '</div><div class="c"></div>';
			}
			$return .='</div>';
		}


		$return .= '<div class="product_attributes clearfix">';
		if(($precos['STOCK'] > 1 || $PODE_ENCOMENDAR == 1) && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
		{
			$return .= '<p id="quantity_wanted_p">
			<label>'.getLinguas('key_quantidade',$GLOBALS['site_lang']).'</label>
			<input type="text" value="1" class="text" id="quantity_wanted" name="qty" style="border:1px solid rgb(189,194,201);border-radius:5px">
			<a class="btn btn-default button-minus product_quantity_down" data-field-qty="qty" href="#">
			<span>
			<i class="fa fa-minus"></i>
			</span>
			</a>
			<a class="btn btn-default button-plus product_quantity_up" data-field-qty="qty" href="">
			<span>
			<i class="fa fa-plus"></i>
			</span>
			</a>
			<span class="clearfix"></span>
			</p>';
		 }
		$stock_txt='';


		if($PODE_ENCOMENDAR || ($prods['prod_carrinho'] > 0 && $precos['STOCK'] > 1 && $prods['prod_precos']['PVP'] > 0))
		{
			if($precos['STOCK'] >= 2) $stock_txt='<span class="disponivel" title="Disponibilidade Total" > Stock disponivel</span>';
			elseif($precos['STOCK'] == 1) $stock_txt='<span class="limitado" title="Disponibilidade Reduzida"> Stock Reduzido</span>';
			//elseif($precos['STOCK'] == 0) $stock_txt='<span class="porencomenda" title="Disponivel por Encomenda"> Por Encomenda</span>';
			else $stock_txt='<span class="esgotado" title="Disponivel Brevemente"> Disponivel Brevemente</span>';
		}
		else
		{
			$stock_txt='<span class="esgotado" title="Disponivel Brevemente"> Disponivel Brevemente</span>';
		}
		// if($precos['STOCK'] >= 1) $stock_txt='<span class="limitado">Stock <img src="layout/'.PROJETO.'/images/status_away.png" /></span>';
		// elseif($precos['STOCK'] == 1) $stock_txt='<span class="limitado">Stock <img src="layout/'.PROJETO.'/images/status_away.png" /></span>';
		// else if($precos['STOCK'] > 1) $stock_txt='<span class="disponivel">Stock <img src="layout/'.PROJETO.'/images/status.png" /></span>';
		// else $stock_txt='<span class="esgotado">Stock <img src="layout/'.PROJETO.'/images/status_busy.png" /></span>';


		$wish=''; $res=0;
		if($dados_cliente)
		{
			$cli_id=$dados_cliente['cli_id'];
			if(isProductInWishList($prods['prod_id'], $cli_id, $_SESSION['CLIENTE_ID_TEMP'])) $res=1;
			else $res=0;
		}
		elseif($_SESSION['CLIENTE_ID_TEMP'] != '')
		{
			if(isProductInWishList($prods['prod_id'], 0, $_SESSION['CLIENTE_ID_TEMP'])) $res=1;
			else $res=0;
		}

		if($res == 1) $wish='<a class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\', 0);return false;"><span title="'.getLinguas('key_wishlist_rem').'"><i class="fas fa-star" aria-hidden="true"></i></span></a>';
		else $wish='<a class="icon-coracao produtowl'.$prods['prod_id'].'" href="#" onclick="addProductWishList(\''.$prods['prod_id'].'\');return false;"><span title="'.getLinguas('key_wishlist_add').'"><i class="far fa-star" aria-hidden="true"></i></span></a>';

		$return .= '</div>';



	if($PODE_ENCOMENDAR || ($prods['prod_carrinho'] == 1 ))
	{
		$return .= '<div class="box-cart-bottom">';

		$return .= '<div class="buttons_bottom_block no-print" id="add_to_cart">';
		$return .= $wish;
		$return .= '<div class="clear"></div>';
		$return .= $stock_txt;
		$return .= '<div class="clear"></div>';

		if($precos['STOCK'] > 0 && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1) $return .= '<button  class="btn btn-default ajax_add_to_cart_product_button fp_comprar" onclick="adicionarCarrinhoProdutoOpcoes('.$prods['prod_id'].',$(\'#quantity_wanted\').val());" type="button"><span>'.getLinguas('key_comprar').'</span></button>';
		else $return .= '<button class="fp_comprar_esgotado fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProduto.php?idprod='.$prods['prod_id'].'">Alerta de Stock</button>';

		$return .= '<div class="clear"></div>
		</div>';

		$return .= '<img style="max-width:130px" border="0" src="layout/'.PROJETO.'/images/compra-segura2.png" alt="compra segura">';
		$return .= '<span style="padding:30px">Entrega prevista entre 2 a 3 dias úteis.</span>';
		$return .= '<div class="clear"></div></div>';
	}
	$tem_qtt=1;
    $return .= '</div><div class="clear"></div>';
	$return .= '</div>';


	$return .= '</div>';

	$today = date("U");
	if($prods['prod_precos']['PROMOCAO'] == 1 && (strtotime($prods['prod_precos']['Promo_data_ini']) <= $today && strtotime($prods['prod_precos']['Promo_data_fim']) >=$today))
	{
		if($txt_campanhas != '')
		{
			$return .= '<span style="text-align:left;font-weight:bold;color:#C51015;font-size:14px;margin-bottom:10px">(1) - '.$txt_campanhas.'</span><br><br>';
		}
		else
		{
			$Promo_data_ini = $prods['prod_precos']['Promo_data_ini'];
			$Promo_data_fim = $prods['prod_precos']['Promo_data_fim'];

			$return .= '<span style="text-align:left;font-weight:bold;color:#C51015;font-size:14px;margin-bottom:10px">(1) - Promoção válida de '.$Promo_data_ini.' a '.$Promo_data_fim.'</span><br><br>';
		}
	}

	$descricao_verifica = strip_html_tags($prods['prod_descricao']);
	$detalhe_verifica = strip_html_tags($prods['prod_como_funciona']);
	$ficha_verifica = strip_html_tags($prods['prod_envio']);
	$prod_video = $prods['prod_video'];
	$script=str_replace(array('http://youtu.be/', 'https://youtu.be/', 'http://www.youtube.com/watch?v=', 'https://www.youtube.com/watch?v='), '//www.youtube.com/embed/',$prod_video);
	// $prod_campanhas = $prods['prod_video'];
	//printr($prods);

	//$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
	//$prn=hasProdutosRelacionados_novo($_GET['prod_id']);

	if($descricao_verifica !='' || $detalhe_verifica != '' || $ficha_verifica != '' || $prod_video != '')
	{
		$return .= '<div class="horizontalTab">
		<ul class="resp-tabs-list">
		'.($descricao_verifica!='' ? '<li>'.getLinguas('txt_descricao',$GLOBALS['site_lang']).'</li>' : '').'
		'.($detalhe_verifica!='' ? '<li>'.getLinguas('key_detalhes',$GLOBALS['site_lang']).'</li>' : '').'
		'.($ficha_verifica!='' ? '<li>'.getLinguas('key_ficha_tecnica',$GLOBALS['site_lang']).'</li>' : '').'
		'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '<li>'.getLinguas('key_outros_fxs',$GLOBALS['site_lang']).'</li>' : '').'
		'.($prod_video != '' ? '<li>'.getLinguas('key_video',$GLOBALS['site_lang']).'</li>' : '').'
		'/**.($prn['bydef'] || $prn['default'] ? '<li>'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</li>' : '')/**/.'
		</ul>
		<div class="resp-tabs-container">

		'.($descricao_verifica!='' ? '<div><p>'.nl2br(strip_html_tags_fp($prods['prod_descricao2'])).'</p></div>' : '').'
		'.($detalhe_verifica!='' ? '<div><p>'.str_replace('´´','"',str_replace('|','<br>',str_replace('. ','.<br>',$prods['prod_como_funciona']))).'</p></div>' : '').'
		'.($ficha_verifica!='' ? '<div><p>'.$prods['prod_envio'].'</p></div>' : '').'
		'.($prods['prod_ee'] != '' || $prods['prod_ue'] != ''  || $prods['prod_dt'] != '' ? '<div><p>' : '').'
		'.($prods['prod_ee'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ee'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_etiqueta_energ',$GLOBALS['site_lang']).'</a><br>' : '').'
		'.($prods['prod_ue'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ue'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_fx_produto_ue',$GLOBALS['site_lang']).'</a><br>' : '').'
		'.($prods['prod_dt'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_dt'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_desenho_tecnico',$GLOBALS['site_lang']).'</a>' : '').'
		'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '</p></div>' : '').'
		'.($prod_video!='' ? '<div><p><iframe width="100%" height="450" src="'.$script.'" frameborder="0" allowfullscreen></iframe></p></div>' : '').'

		</div>';
	}


	//configurado em PROD_CONF no conf/conf.php
	if($P_CONF['tem_relacionados'] == 1)
	{
		$produtosrelacionados=hasProdutosRelacionados($_GET['prod_id']);
		/*if($produtosrelacionados > 0)
		{
			$return.='<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
			$return.='<div class="clear"></div>';
			$return.=bloco_catalogo_fp().'</div>';
		}*/

		$return .= '
			<div class="c"></div><br><br><div class="c"></div>
			<div class="catalogo_topo_filtros" style="background:none; color:#000">
				<div class="destaque_img">
					<div class="titulo" style="width:100%;background-color:#232323;color:#fff">RECOMENDADO <span>PARA SI</span></div>
					<div class="clear"></div>
					<div class="item">
						<div class="leftbutton" id="goToPrevSlide_promocao"></div>
						<div class="slidercontent">
							<ul id="home-promocao">';

							ob_start();

							global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
						    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
						    $rs=new DataObj;

							//$sql='SELECT p.ID FROM products p INNER JOIN products_families_obj pfo on p.ID=pfo.ID_Prod WHERE pfo.ID_ORG='.$prods['fam_id'].' AND p.Aproved=1 AND p.Aproved>=1 group by pfo.ID_Prod Limit 0,10';
							$sql='SELECT pfo.ID_Prod as idprod FROM products p
							INNER JOIN products_families_obj pfo ON p.ID=pfo.ID_Prod
							INNER JOIN products_objs po ON po.obj_type_id=pfo.ID_Prod
							WHERE pfo.ID_ORG='.$prods['fam_id'].' AND pfo.ID_Prod!='.$_GET['prod_id'].' AND p.Aproved=1  GROUP BY pfo.ID_Prod ORDER BY po.obj_pvp ASC LIMIT 10 ';
							$rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
							while(!$rs->EOF())
							{
								$prods2=get_produtc_info($rs->db_data['idprod']);

								$link=$site_http_url.\seo2(2,$GLOBALS['products_page_id'],$prods2,$GLOBALS['site_lang']);

								$prod2['id']=$prods2['prod_id'];
								$prod2['title']=$prods2['prod_nome'];
								$prod2['caminho']=$link;
								$prod2['image']=$prods2['prd_imgm_med'];
								$prod2['subtitle']=$prods2['prod_subtitulo'];
								$prod2['ref']=$prods2['prod_ref'];
								$prod2['carrinho']=$prods2['prod_carrinho'];

								$prod2['price']=$prods2['prod_precos']['PVP'];
								$prod2['price_riscado']=$prods2['prod_precos']['PRECO_ANTIGO'];
								$prod2['stock']=$prods2['prod_precos']['STOCK'];
								$prod2['promo']=$prods2['prod_precos']['PROMOCAO'];

								$prod2['destaque']=$prods2['prod_precos']['DESTAQUE'];
								$prod2['novo']=$prods2['prod_precos']['NOVO'];
								$prod2['outlet']=$prods2['prod_precos']['OUTLET'];

								$prod2['u_c']=$prods2['u_catetiq'];
								$prod2['u_i']=$prods2['u_imagetiq'];
								$prod2['u_co']=$prods2['u_coretiq'];


								// show_blocos_destaque($prod2);
								$rs->db_next();
							}
							$tam=$rs->db_rows;
							$rs->db_close();


							$txt = ob_get_contents();
							$return .= $txt;

							ob_end_clean();
							$return .= '
							</ul>
						</div>
						<div class="rightbutton" id="goToNextSlide_promocao"></div>
						<div class="clear"></div>
					</div>
				</div>
			</div>';
	}
	/*


	if ($prn['bydef'] > 0)
	{
		//echo 'we are defined';

		$return .= '<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
		$return .= '<div class="clear"></div>';
		$return .= bloco_catalogo_fp_rela();
		$return .=  '</div>';
	}
	if ($prn['default'] > 0 && $prn['bydef']==0)
	{
		//echo 'we are by default';

		$return .= '<div class="relacionados_wp col-md-12"><div class="titulo_a">'.getLinguas('txt_relacionados',$GLOBALS['site_lang']).'</div>';
		$return .= '<div class="clear"></div>';
		$return .= bloco_catalogo_fp_rela();
		$return .=  '</div>';
	}*/

    return $return;
}

function ficha_produto_nstandard__grafica($prods)
{
	$not_produto_standard=1;
	$c_submissao_ficheiro=$prods['c_submissao_ficheiro'];
    $dados_cliente=cliente_logado();
	$return='<link rel="stylesheet" href="layout/'.PROJETO.'/css/css_external/product_v_'.filemtime('layout/'.PROJETO.'/css/css_external/product.css').'.css" media="all"/> ';

	$return .= '<script>quantityAvailable=9999;</script>';
	$return .= '<script type="text/javascript" src="layout/'.PROJETO.'/css/css_external/product.js"></script> ';
    $return .= BREADCRUMBS(1, intval($prods['fam_id']));

	$tem_qtt=0; $label_promo='';
	$precos=$prods['prod_precos'];
	$PODE_ENCOMENDAR=$precos['PODE_ENCOMENDAR'];

    $return .= '<div class="primary_block row"><div class="container"><div class="top-hr"></div></div>';
	$return.='<input type="hidden" id="produto_standard" name="produto_standard" value="0">';

	//************************************************

		$return .= '<div class="pb-left-column col-xs-12 col-sm-12 col-md-6">';
		$return .= '<h1 itemprop="name" class="titulo-prod" style="padding-left:30px">'.rtrim($prods['prod_nome'], '-').'</h1>';
	    $tam=count($prods['prd_imgs']['img_cart']);
		if($prods['u_catetiq'] )
		{
			if($prods['u_imagetiq'] != '')
			{
				$temp=explode(".",$prods['u_imagetiq']);
				if(strtolower(end($temp)) == "pdf")
				{
					$return .= '<a href="'.$prods['u_imagetiq'].'" target="_blank" class="eenergia" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</a>';
				}
				else
				{
					$return .= '<a class="eenergia fancybox" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].';cursor:pointer;" href="'.$prods['u_imagetiq'].'">'.$prods['u_catetiq'].'</a>';
				}
			}
			else
			{
				$return .= '<div class="eenergia" style="background-color:'.$prods['u_coretiq'].'; border-right-color:'.$prods['u_coretiq'].'">'.$prods['u_catetiq'].'</div>';
			}
		}
		$return .= "<div class='product-gallery-block resp1' style=\"padding-left:30px\">";
		$return .= '<div class="campanhas-prods" style="display:none;position:absolute;top:0;z-index:9999;height:400px"></div>';
		$return .= "<ul class='product-gallery' style='height:400px'>";
		if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
		{
			for ($figi=0; $figi < $tam; $figi++)
			{
				if($figi==0)
				{
					$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
					$return .= $label_promo;
					$return .= '<span class="helper"></span>';
					if($tam>1)$return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
					else $return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
					$return .= '</li>';
				}
				else
				{
					$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
				}
			}
		}
		else
		{
			$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
		}
		$return .= '</ul>';
		$return .= "</div>";
		$return .= "<div class='product-gallery-block resp2'>";
		$return .= '<div class="campanhas-prods" style="display:none;position:relative;z-index:9999"></div>';
		$return .= "<ul class='product-gallery-resp'>";

		if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
		{
			for ($figi=0; $figi < $tam; $figi++)
			{
			if($figi==0) {$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
			else {$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
			}
		}
		else
		{
			$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
		}
		$return .= '</ul>';
		$return .= '</div>';
	    $tem_filtros=0;
	    $array_filtro = filtros_ficha_produto_grafica($prods['prod_id'], $prods['fam_id']);
	    $filtros=$array_filtro['html'];
	    $prod_combo=$array_filtro['combo'];
		$quantidade_id=$array_filtro['quantidade'];

		if ($filtros) $tem_filtros=1;

		$return .= '</div>';
		$return .= '<div class="pb-right-column col-xs-12 col-sm-12  col-md-1"></div>';
		$return .= '<div class="pb-center-column col-xs-12 col-sm-12 col-md-5">
		<div class="row ">
		<div class="col-sm-12">
		';

		$return .= '<div class="inputs">';

		$filtros2 = filtros_lista_produto($prods['prod_id'], $prods['fam_id']);
		if($filtros2)
		{
			$return .= '<div class="descricao">';
			$return .= $filtros2;
			$return .= '</div>';
		}

		$return .= '</div></div></div><div class="clear"></div>';
		$return .= '<div class="box-info-product">';
		$return .='<div class="container_caracteristicas">';


		$descricao_verifica = strip_html_tags($prods['prod_descricao']);
		$detalhe_verifica = strip_html_tags($prods['prod_como_funciona']);
		$ficha_verifica = strip_html_tags($prods['prod_envio']);
		$prod_video = $prods['prod_video'];
		$script=str_replace(array('http://youtu.be/', 'https://youtu.be/', 'http://www.youtube.com/watch?v=', 'https://www.youtube.com/watch?v='), '//www.youtube.com/embed/',$prod_video);


		if($descricao_verifica !='' || $detalhe_verifica != '' || $ficha_verifica != '' || $prod_video != '')
		{
			$return .= '<div class="horizontalTab">
			<ul class="resp-tabs-list">
			'.($descricao_verifica!='' ? '<li style="width:50%">'.getLinguas('txt_descricao',$GLOBALS['site_lang']).'</li>' : '').'
			'.($detalhe_verifica!='' ? '<li style="width:50%">'.getLinguas('key_detalhes',$GLOBALS['site_lang']).'</li>' : '').'
			'.($ficha_verifica!='' ? '<li style="width:50%">'.getLinguas('key_ficha_tecnica',$GLOBALS['site_lang']).'</li>' : '').'
			'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '<li>'.getLinguas('key_outros_fxs',$GLOBALS['site_lang']).'</li>' : '').'
			'.($prod_video != '' ? '<li style="width:50%">'.getLinguas('key_video',$GLOBALS['site_lang']).'</li>' : '').'
			'.($prod_video != '' ? '<li style="width:50%">'.getLinguas('key_video',$GLOBALS['site_lang']).'</li>' : '').'
			</ul>
			<div class="resp-tabs-container" style="padding:0px">

			'.($descricao_verifica!='' ? '<div><p>'.nl2br(strip_html_tags_fp($prods['prod_descricao2'])).'</p></div>' : '').'
			'.($detalhe_verifica!='' ? '<div><p>'.$prods['prod_como_funciona'].'</p></div>' : '').'
			'.($ficha_verifica!='' ? '<div><p>'.$prods['prod_envio'].'</p></div>' : '').'
			'.($prods['prod_ee'] != '' || $prods['prod_ue'] != ''  || $prods['prod_dt'] != '' ? '<div><p>' : '').'
			'.($prods['prod_ee'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ee'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_etiqueta_energ',$GLOBALS['site_lang']).'</a><br>' : '').'
			'.($prods['prod_ue'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_ue'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_fx_produto_ue',$GLOBALS['site_lang']).'</a><br>' : '').'
			'.($prods['prod_dt'] != '' ? '<a style="color:#666;text-decoration:none;text-transform:uppercase;font-weight:bold" href="'.$prods['prod_dt'].'" target="_blank">&#9658;&nbsp;&nbsp;'.getLinguas('key_desenho_tecnico',$GLOBALS['site_lang']).'</a>' : '').'
			'.($prods['prod_ee'] != '' || $prods['prod_ue'] != '' || $prods['prod_dt'] != '' ? '</p></div>' : '').'
			'.($prod_video!='' ? '<div><p><iframe width="100%" height="450" src="'.$script.'" frameborder="0" allowfullscreen></iframe></p></div>' : '').'

			</div>
			</div>';
		}


		//submição de ficheiros :
		$prods['dpi'] = '300';
		$prods['formatos']='jpg;png;jpeg;JPG;PNG;JPEG;pdf;PDF;heic;HEIC';
		if($prods['dpi']!='' && $prods['formatos']!='' && $prods['c_submissao_ficheiro']==1)
		{
			$return.='<div class="container_qualidade_produto"><div class="imagem_sub_produto"><div><div class="nome_tab">Envia-nos o teu Ficheiro</div></div></div>';
			$return.='<div class="container_info_imagem_sub">';
			$link=seo('pages.php?page_id=114');
			//$return.='<p>Caso seja a primeira vez que esteja a utilizar os nossos serviços, ou tenha alguma dúvida <b><a class="fancy_content" href="'.$link.'?popup=1" target="_blank" >clique aqui</a></b>. </p><br>';
			$formatos=explode(';',$prods['formatos']);
			$tipo_ficheiros='';
			$sting_para_java='';
			foreach($formatos as $type)
			{
				if($type!='')
				{
					if($tipo_ficheiros!='')
					{
						$tipo_ficheiros.=', '.$type;
						$sting_para_java.=';'.$type;
					}
					else
					{
						$tipo_ficheiros.=$type;
						$sting_para_java.=$type;
					}
				}
			}
			$return.="<p>DPI's ( resolução ) minimo recomendado: <b>".$prods['dpi']." dpi's</b></p>";
			$return.='<p>Formatos permitidos: <b>'.$tipo_ficheiros.'</b></p>';

			$return.='<div id="input_file"><input type="file" name="ficheiro_sub" id="ficheiro_sub" class="inputfile"><label id="ficheiro_sub_lable" for="ficheiro_sub">Insira o seu ficheiro</label></div>';
			$return.='</div></div>';
			$return.='<input type="hidden" id="ficheiros_permitidos" name="ficheiros_permitidos" value="'.$sting_para_java.'">
					  <input type="hidden" id="tem_ficheiro" name="tem_ficheiro" value="1">';
			?><script>
			   $( document ).ready(function()
			   {
			   		var inputs = document.querySelectorAll( ".inputfile" );
					var ficheiros_port=$("#ficheiros_permitidos").val();
					Array.prototype.forEach.call( inputs, function( input )
					{
						var label = input.nextElementSibling,
						labelVal = label.innerHTML;

						input.addEventListener( "change", function( f )
						{
							var fileName = f.target.value.split("\\").pop();
							if( fileName )
							{
								var formato_ficheiro_submetido=fileName.split(".").pop();
								var formatos=ficheiros_port.split(";");
								var erro=1;
								formatos.forEach(function(element) {
									if (element==formato_ficheiro_submetido)erro=0;
								});
								if(erro==1)
								{
									Apprise('O formato do ficheiro submetido não é permitido. <br><br>Em caso de duvida verifique a página de Ajuda ou contacte-nos.');
									$("#ficheiro_sub").val('');
									document.getElementById("ficheiro_sub_lable").innerHTML ="Insira o seu ficheiro";
								}
								else{
									document.getElementById("ficheiro_sub_lable").innerHTML = fileName;
								}
							}
							else
							{
								label.innerHTML = labelVal;
							}
						});
					});
				});
			</script><?php
		}


		$return .='<div class="caracteristicas_produto" style="margin-top:10px"><div><div class="resp-tab-item">Personalizar o artigo <b>'.$prods['prod_nome'].'</b></div></div></div>';
		if($filtros)
		{
			$filtros=str_replace('col-md-3', 'col-md-12', $filtros);
			$return .= '<div class="filtros_produtos">';
			$return .= $filtros;
			$return .= '</div>';
		}
		$return .='</div>';
		// vamos verificar se existe algum serviço associado ao produto
		$servicos=filtros_servicos($prods['prod_id']);
		if($servicos!='')
		{
			$return.= $servicos;
		}
		// vamos agora criar a tab de Quantidade
		$quantidade=filtros_quantidade($prods['prod_id'],$prod_combo);
		if($quantidade!='')
		{
			$return.='<div style="display:none" class="container_qualidade_produto"><div class="quantidade_produto"><div><div class="nome_tab">Quantidade</div></div></div>';
			$return.='<div class="container_info_quantidade">';
			$return.= $quantidade;
			$return.='</div></div>';
		}

		$return.='<input type="hidden" id="code" value="">';
		$return .='<div class="resumo_produto col-md-12"><div class="row">';
		$return .='<div class="col-md-12 row preco_prod">';
		$return .=gera_resumo_carrinho_grafica($prods['prod_id'],$prod_combo,$quantidade_id);
		$return .='</div>';

		$return .='<div class="col-md-12 resumo_produto_texto"> <p class="resumo">RESUMO</p>';
		$return .=gera_resumo($prods['prod_id'],$prod_combo,$quantidade_id);
		$return .='</div>';
		$return .='</div>';
		$return .='</div>';

    $return .= '</div><div class="clear"></div>';
	$return .= '</div>';

	$return .= '</div>';


    return $return;
}
function ficha_produto_nstandard_($prods)
{
	global $shop;
	$dados = cliente_logado();
	$loja_id = 0;
	if(isset($_GET['loja']) && $_GET['loja'] > 0)
	{
		$loja_id = intval($_GET['loja']);
	}


	if($prods['prod_precos']['STOCK'] > 0 && $prods['prod_precos']['STOCK'] < 2)$disponibilidade = 'Disponibilidade: <span class="limitado">Stock limitado</span>';
	elseif($prods['prod_precos']['STOCK'] >= 2)$disponibilidade = 'Disponibilidade: <span class="disponivel">Em stock</span>';
	else $disponibilidade = 'Disponibilidade: <span class="esgotado">Esgotado</span>';


	$return = '<link rel="stylesheet" href="layout/'.PROJETO.'/css/css_external/product.css" media="all"/>';
	$return .= '<script>quantityAvailable = 9999;</script>';
	$return .= '<script type="text/javascript" src="layout/'.PROJETO.'/css/css_external/product.js"></script>';
	$return .= BREADCRUMBS(1);
	$return .= '<div class="primary_block row"><div class="container"><div class="top-hr"></div></div>';
	$tam = count($prods['prd_imgs']['img_cart']);
	$return .= '<div class="clear"></div>';
	$return .= '<div class="clear"></div>';


	$return .= '<div class="pb-left-column col-xs-12 col-sm-6">';
	$return .= '<div class="class-1"><ul class="class-1 product-gallery">';
	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{
			if($figi==0)
			{
				$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
				$return .= $label_promo;
				$return .= '<span class="helper"></span>';
				$return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
				$return .= '</li>';
			}
			else
			{
				$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';
			}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul></div>';

	$return .= '<div class="class-2"><ul class="product-gallery2">';

	if (!substr_count($prods['prd_imgm_med'], 'no_photo'))
	{
		for ($figi=0; $figi < $tam; $figi++)
		{

		if($figi==0)
		{
			$return .= '<li class="item active" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">';
			$return .= $label_promo;
			$return .= '<span class="helper"></span>';
			$return .= '<a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img class="zoom" src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a>';
			$return .= '</li>';
		}
		else
		{
			$return .= '<li class="item" data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><a href="'.$prods['prd_imgs']['img'][$figi].'" target="_blank" class="fancybox" id="big'.$figi.'" data-fancybox-group="gallery"><img src="'.$prods['prd_imgs']['img_med'][$figi].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></a></li>';}
		}
	}
	else
	{
		$return .= '<li class="item active"  data-thumb="'.$prods['prd_imgs']['img_med'][$figi].'">'.$label_promo.'<span class="helper"></span><img src="'.$prods['prd_imgm_med'].'" alt="'.rtrim($prods['prod_nome'], '-').'" border="0" /></li>';
	}

	$return .= '</ul></div>';

	$precos = $prods['prod_precos'];
	$tem_filtros = 0;
	$filtros = filtros_ficha_produto($prods['prod_id'],$prods['prod_ref_pai'], $prods['fam_id']);
	if($filtros) $tem_filtros = 1;

	$return .= '<div class="box-info-product" style="padding: 30px 20px">';
	$return .='<div class="row">
		   <h1 itemprop="name">'.rtrim($prods['prod_nome'], '-').'</h1>';
	$return .= '<div class="inputs">';
	if ($prods['prod_ref'] != '') $return .= '<div class="ref" title="Referência"><span class="car">Referência: </span><span class="car2 ">'.$prods['prod_ref'].'</span></div>';

	if ($prods['prod_ref_ean'] != '') $return .= '<div class="ref" title="EAN"><span class="car">EAN: </span><span class="car2 ">'.$prods['prod_ref_ean'].'</span></div>';

	$return .= '</div>';
	$tem_qtt = 0;
	if ($precos['STOCK'] > 0 && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1 && 1)
	{
		if ($prods['prod_descricao'] != '')
		{
			$return .= '<div class="descricao clear">'.$prods['prod_descricao'].'</div>';
		}

		//tamanhos
		// if($tem_filtros) $return .= $filtros;

	}

	$return .= '</div><div class="clear"></div>';
	if ($precos['STOCK'] > 0 && $prods['prod_precos']['PVP'] > 0 && $prods['prod_carrinho'] == 1)
	{

	}
	elseif($dados)
	{
		$return .= '<div class="produto_estado_stock">'.$disponibilidade.'</div>';
		$return .= '<div class="fp_comprar_esgotado fancy_stock" href="'.$GLOBALS['site_http_ajax_url'].'setNotificacaoProduto.php?idprod='.$prods['prod_id'].'">Esgotado - Deseja receber uma notificação quando o produto estiver disponível? Deixe-nos o seu e-mail.</div>';
	}

	$return .= '</div>';


	$return .='<div class="clear"></div>';
	//accordions
	$return .='<div class="especificacoes">';
	if (rtrim(strip_tags($prods['prod_como_funciona'])) != "")
	{
		$return .='<div class="panel-group accordion xpto1" id="accordion" role="tablist" aria-multiselectable="true">';
		$return .='		<div class="panel panel-default">
							<div class="panel-heading" role="tab" id="heading_1">
							    <div class="panel-title">
							        <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapse_1" aria-expanded="true" aria-controls="collapse_1" onclick="plusminus(1,this)">
							            MAIS DETALHES
							            <span class="accplus" id="accplus1" style="float:right;" data-open="0">+</span>
							        </a>

							    </div>
							</div>
					        <div id="collapse_1" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading_1">
								<div class="panel-body">'.$prods['prod_como_funciona'].'</div>';
	    $return .='			</div>
						</div>
					</div>';
	}

	if (rtrim(strip_tags($prods['prod_features'])) != "")
	{
		$return .='<div class="panel-group accordion xpto2" id="accordion" role="tablist" aria-multiselectable="true">';
		$return .='		<div class="panel panel-default">
							<div class="panel-heading" role="tab" id="heading_2">
							    <div class="panel-title">
							        <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapse_2" aria-expanded="true" aria-controls="collapse_2" onclick="plusminus(2,this)">
							            INFORMAÇÃO ADICIONAL
							            <span class="accplus" id="accplus2" style="float:right;" data-open="0">+</span>
							        </a>
							    </div>
							</div>
					        <div id="collapse_2" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading_2">
								<div class="panel-body">'.$prods['prod_features'].'</div>';
	   $return .='			</div>
						</div>
					</div>';
	}

	/*if (rtrim(strip_tags($prods['prod_features'])) != "")
	{
		$return .='<div class="panel-group accordion xpto3" id="accordion" role="tablist" aria-multiselectable="true">';
		$return .='		<div class="panel panel-default">
							<div class="panel-heading" role="tab" id="heading_3">
							    <div class="panel-title">
							        <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapse_3" aria-expanded="true" aria-controls="collapse_3" onclick="plusminus(3,this)">
							            REVIEWS
							            <span class="accplus" id="accplus3" style="float:right;" data-open="0">+</span>
							        </a>
							    </div>
							</div>
					        <div id="collapse_3" class="panel-collapse collapse" role="tabpanel" aria-labelledby="heading_3">
								<div class="panel-body">'.$prods['prod_features'].'</div>';
	    $return .='			</div>
						</div>
					</div>';
	}*/
	$return .= '</div>';
	$return .= '<div class="clear"></div>';
	//--FIM accordions--
	$return .= '<div class="share container" style="padding-right: 0px;">';
	$return .= '<div style="float:left;width:100%;padding-top:23px;font-size:11px">';

	/**********************************************/

	$dados = cliente_logado();
	$cli_id = $dados['cli_id'];

	$sql='SELECT * from clientes_wishlist WHERE CLIENT_ID='.$cli_id.' AND PROD_ID='.$prods['prod_id'];
	//echo $sql;
	global $DB_host, $DB_user, $DB_pass, $DB_name,$site_lang;
	$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);
	$rsw = new DataObj;

	$ewishlist = 0;
	$rsw->db_open($db_link, $GLOBALS['DB_name'], $sql);
	if(!$rsw->EOF())
	{
		$ewishlist = 1;
	}
	$rsw->db_close();

	/**
		echo '<pre>';
		print_r($prods);
		echo '</pre>';
	/**/
	if($cli_id>0)
	{
		$returnwn = '<div class="wishlist-heart" style="">Wishlist</div> <span style="cursor:pointer;" class="produtowl'.$prods['prod_id'].' " href="#" onclick="addProductWishList(\''.$prods['prod_id'].'\');return false;"><span title="Adicionar à Wishlist"> <i class="fa fa-coracao-o GTM_adicionar_wishlist" aria-hidden="true"></i></span></span>';

		$returnwy = '<div class="wishlist-heart " style="">Wishlist</div> <span style="cursor:pointer;" class="produtowl'.$prods['prod_id'].' " href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\',\'0\');return false;"><span title="Remover da Wishlist"> <i class="fa fa-coracao GTM_remover_wishlist" aria-hidden="true"></i></span></span>';
	}
	//$returnwy = '<span style="cursor:pointer;" class="produtowl'.$prods['prod_id'].'  active_heart" href="#" onclick="removeProductWishList(\''.$prods['prod_id'].'\');return false;"><span title="Adicionar à Wishlist"><i class="fa fa-star GTM_remover_wishlist" aria-hidden="true"></i></span></span>';

	$return .= $ewishlist?$returnwy:$returnwn;

	// $return .= '<div class="icon-coracao prd_whish produtowl'.$prods['prod_id'].'"  onclick="addProductWishList(\''.$prods['prod_id'].'\');" style="cursor:pointer;">Wishlist &#x2661;</div>';
	$return .= '<div class="memo-social no-print" style="float: right;text-align:right;"></div>';
	$return .= '</div>';
	$return .= '</div>';
	$return .= '</div>';

	$return .= '<script>';
	$return .= 'function plusminus(num,obj){
					$(".accplus").html("+");
					if($("#accplus"+num).attr("data-open")!=1){
						$("#accplus"+num).attr("data-open",1);
						$("#accplus"+num).html("-");
						return true;
					}
					$(".accplus").attr("data-open",0);
				}';
	$return .= '</script>';

	$return .= '<div class="pb-right-column col-xs-12 col-sm-6" >';

	$produtosrelacionados = hasProdutosRelacionados($prods['prod_id']);
	if ($produtosrelacionados > 0)
	{
		$return .= '<div class="c"></div>';
		$return .= bloco_catalogo_fp_filtros();
	}

	$tem_filtros = 0;
	$filtros = filtros_ficha_produto($prods['prod_id'],$prods['prod_ref_pai'], $prods['fam_id']);


	if($filtros) $tem_filtros = 1;
	//tamanhos
	if($tem_filtros) $return .= $filtros;

	//$return .= alterarproductloja();

	if($loja_id == 0)
	{


	}
	else
	{
		$t = $_GET['o']==1?1:0;
		$order = array(0=>'ASC',1=>'DESC');//isset($_GET['o']==1)
		$sql='SELECT * from products_objs WHERE obj_type_id='.$prods['prod_id'].' AND obj_store = "'.$loja_id.'" AND obj_type="products" order by obj_pvp '.$order[$t].' ';
		//echo $sql;
		global $DB_host, $DB_user, $DB_pass, $DB_name,$site_lang;
		$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);
		$rs = new DataObj;
		$rs2 = new DataObj;

		$rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
		if(!$rs->EOF())
		{
			$loja_nome='';
			$obj_store=$rs->db_data['obj_store'];
			$obj_pvp=$rs->db_data['obj_pvp'];
			$sql='SELECT * from logins_lojas WHERE ID='.$obj_store;
			$rs2->db_open($db_link, $GLOBALS['DB_name'], $sql);
			if(!$rs2->EOF())
			{
				$loja_nome=$rs2->db_data['Nome'];
			}
			$rs2->db_close();
		}
		$rs->db_close();



		$return .= '<div style="width:100%;background-color:#F9F9F9;display:table;padding:30px">';

		$return .= '<div style="width:100%;height:50px">';
		$return .= '<div style="float:left;width:50%">
			<div style="color:#007DC2;font-size:16px;font-weight:300;float:left">'.$loja_nome.'</div>
			<div style="margin-left:10px;color:#000;font-size:12px;font-weight:300;float:left">(945 vendas)</div>
			<div style="float:left;width:100%">';
			$return .= '<i class="fa fa-star disable" aria-hidden="true"></i>';
			$return .= '<i class="fa fa-star blue" aria-hidden="true"></i>';
			$return .= '<i class="fa fa-star blue" aria-hidden="true"></i>';
			$return .= '<i class="fa fa-star blue" aria-hidden="true"></i>';
			$return .= '<i class="fa fa-star blue" aria-hidden="true"></i>';
			$return .= '</div>
			</div>';

		$valor_portes = '';
		$prazo_de_entrega = '';
		$sql='SELECT valor_portes, prazo_de_entrega from lojas WHERE ID_PAI='.$obj_store;
		$rs2->db_open($db_link, $GLOBALS['DB_name'], $sql);
		if(!$rs2->EOF())
		{
			if($rs2->db_data['valor_portes'] != '')$valor_portes='<div>Custos de envio: '.number_format($rs2->db_data['valor_portes'],2).'€</div>';
			if($rs2->db_data['prazo_de_entrega'] != '') $prazo_de_entrega='<div>Prazo de entrega: '.$rs2->db_data['prazo_de_entrega'].'</div>';
		}
		$rs2->db_close();

		$return .= '<div style="float:left;width:50%;text-align:right">
			<div style="color:#007DC2;font-size:18px;font-weight:600;float:left;width:100%;height:30px">'.number_format($obj_pvp,2).'€</div>
			<div style="color:#000;font-size:12px;font-weight:300;float:left;width:100%;height:30px">'.$valor_portes.$prazo_de_entrega.'999</div></div>';
		$return .= '</div>';

		$return .= '<div style="float:left;width:100%;color:#000;margin-top:20px;text-align:center;background-color:#F0F0F0"><a class="form-control btn btn-success btn-block btn-lg" href="#">COLOCAR UMA QUESTÃO AO VENDEDOR</a></div>';
		$return .= '<div onclick="$(\'#aproductnamef\').text($(\'#aproductname\').text());" style="float:left;width:100%;color:#000;margin-top:5px;margin-bottom:5px;text-align:center;background-color:#F0F0F0"><a class="form-control btn btn-success btn-block btn-lg" href="#errorreport" class="fancybox" data-width="1200" onclick="$(\'#reportsuccess\').html(\'\');">REPORTAR UM ERRO</a></div>';
		$return .= '</div>';

		// //tamanhos
		$return .= '<br>';
		$return .= '<div class="produto_estado_stock">'.$disponibilidade.'</div>';
		$return .= '<div class="product_attributes clear">
					<div class="quantidade" id="quantity_wanted_p">
						<div class="quantidade-input">
							<input type="text" value="1" class="text" id="quantity_wanted" name="qty">
						</div>
						<div class="quantidade-buttons" style="width: 30px; float: left;">
							<a class="product_quantity_up" data-field-qty="qty" href="#" style="width: 100%;float:left">
								<span>
									<i class="fa fa-plus"></i>
								</span>
							</a>
							<a class="product_quantity_down" data-field-qty="qty" href="#" style="width:100%;float:left">
								<span>
									<i class="fa fa-minus"></i>
								</span>
							</a>

						</div>
					</div>
					</div>';

		$return .= '<div class="box-cart-bottom">
		<div class="buttons_bottom_block no-print" id="add_to_cart">';

		//antes de permitir a compra verificar si o EAN é único
		$rs3 = new DataObj;
	    $sql3 = 'select ID from products where ref_ean="'.$prods['prod_ref_ean'].'" and ref_ean!=""';
	    $rs3->db_open($db_link, $GLOBALS['DB_name'], $sql3);
	    if($rs3->db_rows>0 && $rs3->db_rows==1){
			$return .= '<button  class="ajax_add_to_cart_product_button fp_comprar" onclick="adicionarCarrinhoProdutoOpcoes('.$prods['prod_id'].',$(\'#quantity_wanted\').val(),'.intval($_GET['loja']).');" type="button">
			<span>'.getLinguas('key_adicionar').'<i class="fa fa-angle-right"></i></span>
			</button>';
		}else{
			$return .= '<div style="color:#ff0000; font-weight:bold;font-size:20px;line-height: 1.3;">O botão de compra não é apressentado porque o produto apresentado contém erros na sua configuração EAN. A Fisiopartner agradeçe ao o report do erro mencionado</div>';
		}

		$return .= '</div>
		</div>';


		$return .= '<div style="width:100%;height:50px;margin-top:50px">';
		$return .= '<div style="float:left;width:50%;color:#007DC2">Outras ofertas</div>';
		$return .= '<div style="float:left;width:50%;text-align:right;padding:10px 0 10px 10px">';
		$al = explode("&",(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http")."://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}");

			$actual_link = 	$al[0];

		$return .= '<select style="border: none; border-top: solid 1px; width: 150px; padding: 5px;" onchange="reorder(this.value,\''.$actual_link.'\')">';
		$return .= '<option value="" '.($_GET['o']==0?'selected':'').'>Mais Barato</option>';
		$return .= '<option value="1" '.($_GET['o']==1?'selected':'').'>Mais Caro</option>';
		$return .= '</select>';
		$return .= '</div>';
		$return .= '</div>';
		$return .= '<script>
			function reorder(val,url){
				if(val=="" || val==0)
				window.open(url,"_top");
				else
				window.open(url+"&o="+val,"_top");
			}
		</script>';
	}


	$return .= '<div id="errorreport" style="display:none" data-width="1200">';
	$return .= '<h2><span id="aproductnamef"></span></h2>';
	$return .= '<input type="hidden" class="form-control" placeholder="product" name="id_prod" value="'.$_GET['prod_id'].'">';



	$return .= '<textarea id="producterrortext" class="form-control" placeholder="Message de erro" style="width:400px;"  rows="4" ></textarea>';
	$return .= '<div class="ver_mais" onclick="reportaerro('.$prods['prod_id'].')" "><a>Submeter</a></div><span id="reportsuccess"></span>';
	$return .= '</div>';

	$return .= '<script>';
	$return .= 'function reportaerro(id){';
	$return .= 'var erro = $("#producterrortext").val();';
	$return .= 'var params = {"id" : id,"producterro" : erro };';

	/**/
	$return .= 'if(erro!=""){';
	$return .= '$.ajax({
				        data:  params,
				        url:   "'.$GLOBALS['site_http_url'].'ajax/producterror.php",
				        dataType: "json",
				        success: function (json) {
				          $("#reportsuccess").html("<div class=\'alert\'>Obrigado<br>O seu reporte de erro foi submetido com sucesso<a href=\'#\' class=\'close\' data-dismiss=\'alert\' aria-label=\'close\' title=\'close\'>×</a></div>");
				          $("#producterrortext").val(\'\');
				        },
				type:  "post"
				    });';
				    /**/
	$return .= '}else{';
	$return .= '$("#reportsuccess").html("<div class=\'alert\' style=\'color:red;\'>O seu reporte ainda não foi preenchido<a href=\'#\' class=\'close\' data-dismiss=\'alert\' aria-label=\'close\' title=\'close\'>×</a></div>");';
	$return .= '}';
	$return .= '}';
	$return .= '</script>';
	$return .= '</div><div class="clear"></div></div>';
	$return .= '<div class="clear"></div>';

	$produtosrelacionados = hasProdutosRelacionados($prods['prod_id']);
	if ($produtosrelacionados > 0)
	{
		$return .= '<div class="relacionados_wp clear"><div class="titulo_a">PRODUTOS RELACIONADOS</div>';
		$return .= '<div class="c"></div>';
		$return .= bloco_catalogo_fp();
		$return .= '</div>';
	}

	return $return;
}
function getProdutosAlternativos($id_marca, $prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass, $DB_name;

    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new DataObj;

    $result='';
	// produtos_alternativos
    $sql='
			SELECT
				ID AS idprod
			FROM
				products
			WHERE
				ID_ORG='.$id_marca.'
				AND ID<>'.$prod_id.'
			ORDER BY RAND()
			LIMIT 50

		';
    // echo $sql;
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);

    if (!$rs->EOF()) {
        $i=0;
        $z=0;

        while (!$rs->EOF()) {
            $i++;
            $prod_id=$rs->db_data['idprod'];
            $prods=get_produtc_info($prod_id);
            if ($prods && !substr_count($prods['prd_imgm_new'], 'no_photo') && $z <= 3) {
                $result .= '<li>'.mostra_bloco_simples($prods).'</li>';

                $z++;
            }
            $rs->db_next();
        }


    }
    $rs->db_close();
    return $result;
}

function getProdutosColecao($id_marca, $prod_id)
{
    global $DB_host,$DB_user,$DB_pass, $DB_name;

    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new DataObj;

    $result='';
	// produtos_alternativos
    $sql='
			SELECT
				ID_Prod2 AS idprod
			FROM
				produtos_alternativos
			WHERE
				ID_Prod='.$prod_id.'
				AND ID_Prod2<>'.$prod_id.'
			GROUP BY
				ID_Prod2

		';
    // echo $sql;
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);

    if (!$rs->EOF()) {
        $i=0;
        $z=0;

        while (!$rs->EOF()) {
            $i++;
            $prod_id=$rs->db_data['idprod'];
            $prods=get_produtc_info($prod_id);
            if ($prods) {
                $result .= '<li>'.mostra_bloco_simples($prods).'</li>';
            }
            $rs->db_next();
        }

        // $result.='<div class="clear"></div>';

    }
    $rs->db_close();
    return $result;
}

function getProdutosRelacionados2($prod_id)
{
    global $DB_host,$DB_user,$DB_pass, $DB_name;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new DataObj;
    // $prods=get_produtc_info($prod_id);
    // $idfam=$prods['fam_id'];

    $result='';
    $sql='
			SELECT
				ID_Prod2 AS idprod
			FROM
				produtos_opcoes
			WHERE
				ID_Prod='.$prod_id.'
				AND ID_Prod2<>'.$prod_id.'
			GROUP BY
				ID_Prod2

		';
    // echo $sql;
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);

    if (!$rs->EOF()) {
        $i=0;
        $z=0;

        while (!$rs->EOF()) {
            $i++;
            $prod_id=$rs->db_data['idprod'];
            $prods=get_produtc_info($prod_id);
            if ($prods) {
                $result .= '<li>'.mostra_bloco_simples($prods).'</li>';
            }
            $rs->db_next();
        }

        // $result.='<div class="clear"></div>';

    }
    $rs->db_close();


    return $result;
}

function filtros_lista_produto2($prod_id=0, $fam_id=0)
{
    global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $obj2=new DataObj;
    $cores=new DataObj;
    $filtros=array();
    $return='';
    $sql2='
			SELECT
				fp.cat_id, fp.valor_id, fp.filtro_area
			FROM
				filters_products fp
			WHERE
				prod_id='.$prod_id.'
				AND fp.filtros_rel2 <> ""
				AND fp.filtro_active=1
				AND  (fp.filtro_area=0)
			GROUP BY
				fp.valor_id, fp.cat_id
			ORDER BY
				fp.valor_id DESC
			';

    $obj2->db_open($db_link, $DB_name, $sql2);
    $a=0;
    while (!$obj2->EOF()) {
        $filtros[$obj2->db_data['cat_id']][]=$obj2->db_data['valor_id'];

        $obj2->db_next();
    }
    $obj2->db_close();

    foreach ($filtros as $key => $value) {
        $cat=buscacategoriaTipoeNome($key);
        $category_type=buscacategoriaTipofiltros($key);

        $return .= '<div class="spacing"><span class="car">'.$cat['category_name'].': </span>';

        for ($a=0; $a < count($value); $a++) {
            $nm_value=buscavalorfiltros_arr($value[$a]);
            $return .= '<span class="car2">'.$nm_value['values_name'].'</span>';
        }

        $return .= '</div>';
    }

    return $return;
}

function filtros_lista_produto3($prod_id=0, $fam_id=0)
{
    global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $obj2=new DataObj;
    $cores=new DataObj;
    $filtros=array();
    $return='';
    $sql2='
			SELECT
				fp.cat_id, fp.valor_id, fp.filtro_area
			FROM
				filters_products fp
			WHERE
				prod_id='.$prod_id.'
				AND fp.filtros_rel2 <> ""
				AND fp.filtro_active=1
				AND  (fp.filtro_area=2 OR fp.filtro_area=1)
			GROUP BY
				fp.valor_id, fp.cat_id
			ORDER BY
				fp.valor_id DESC
			';
    $obj2->db_open($db_link, $DB_name, $sql2);
    $a=0;
    while (!$obj2->EOF()) {
        $filtros[$obj2->db_data['cat_id']][]=$obj2->db_data['valor_id'];

        $obj2->db_next();
    }
    $obj2->db_close();

    foreach ($filtros as $key => $value) {
        $cat=buscacategoriaTipoeNome($key);
        $category_type=buscacategoriaTipofiltros($key);

        // $return .= '<div class="spacing"><span class="car">'.$cat['category_name'].': </span>';

        for ($a=0; $a < count($value); $a++) {
            $nm_value=buscavalorfiltros_arr($value[$a]);
            $return .= ', '.$nm_value['values_name'].'';
        }


    }

    return $return;
}

function stock_plataforma()
{
	global $DB_host,$DB_user,$DB_pass, $DB_name, $site_lang;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new DataObj;
    $rs2='';

    $sql ="SELECT  * FROM modulos_config_site";
    $rs->db_open($db_link, $DB_name, $sql);
    if(!$rs->EOF()) $rs2 = $rs->db_data;
    $rs->db_close();
    return $rs2;
}

function get_stock_text($prod_id = 0)
{
	if(!isset($_SESSION))session_start();
	if(isset($_SESSION['configs']))
	{
		$configs = $_SESSION['configs'];
	}
	else
	{
		$_SESSION['configs']=$configs = stock_plataforma();
	}

	$stock_txt='';

	$precos = get_produtc_price($prod_id);

	if($configs['stock_verde_ativo'] == 1 && $precos['STOCK'] >= $configs['stock_verde_qtd']) //3
	{
		// var_dump('ola');
		$stock_txt='<span class="disponivel" title="'.getLinguas($configs['stock_verde'],$GLOBALS['site_lang']).'">'.getLinguas($configs['stock_verde'],$GLOBALS['site_lang']).'<i class="fa fa-circle" alt="'.getLinguas($configs['stock_verde'],$GLOBALS['site_lang']).'" title="'.getLinguas($configs['stock_verde'],$GLOBALS['site_lang']).'" aria-hidden="true"></i></span>';
	}
	elseif($configs['stock_amarelo_ativo'] == 1 && $precos['STOCK'] == $configs['stock_amarelo_qtd']) //2
	{
		$stock_txt='<span class="limitado" title="'.getLinguas($configs['stock_amarelo'],$GLOBALS['site_lang']).'">'.getLinguas($configs['stock_amarelo'],$GLOBALS['site_lang']).'<i class="fa fa-circle" alt="'.getLinguas($configs['stock_amarelo'],$GLOBALS['site_lang']).'" title="'.getLinguas($configs['stock_amarelo'],$GLOBALS['site_lang']).'" aria-hidden="true"></i></span>';
	}
	elseif($configs['stock_azul_ativo'] == 1 && $precos['STOCK'] == $configs['stock_azul_qtd']) //1
	{
		$stock_txt='<span class="porencomenda" title="'.getLinguas($configs['stock_azul'],$GLOBALS['site_lang']).'">'.getLinguas($configs['stock_azul'],$GLOBALS['site_lang']).'<i class="fa fa-circle" alt="'.getLinguas($configs['stock_azul'],$GLOBALS['site_lang']).'" title="'.getLinguas($configs['stock_azul'],$GLOBALS['site_lang']).'" aria-hidden="true"></i></span>';
	}
	elseif($configs['stock_vermelho_ativo'] == 1 && $precos['STOCK'] == $configs['stock_vermelho_qtd']) //1
	{
		$stock_txt='<span class="esgotado" title="'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'">'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'<i class="fa fa-circle" alt="'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'" title="'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'" aria-hidden="true"></i></span>';
	}
	else
	{
		$stock_txt='<span class="esgotado" title="'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'">'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'<i class="fa fa-circle" alt="'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'" title="'.getLinguas($configs['stock_vermelho'],$GLOBALS['site_lang']).'" aria-hidden="true"></i></span>';
	}

	return $stock_txt;
}

function gerarneededimages($prod_id='')
{
	$arr_imagens=get_product_images($prod_id);

	if(count($arr_imagens) > 0)
	{
		$webp=0;
		if( strpos( $_SERVER['HTTP_ACCEPT'], 'image/webp' ) !== false )$webp=1;// webp is supported!
		$webp=0;

		$i_small=unserialize(IMG_SMALL);
		$i_thum=unserialize(IMG_THUM);
		$i_prod=unserialize(IMG_PROD);


		for ($i=0; $i < count($arr_imagens); $i++)
		{
			$ext=$arr_imagens[$i]['img_ext'];
			$ordem=$arr_imagens[$i]['Ordem'];
			$img_file='files/products/'.$prod_id.'_'.$ordem.'.'.$ext;

			$img_file_small='files/products/'.$prod_id.'_'.$ordem.'_small.png';
			$img_file_thum='files/products/'.$prod_id.'_'.$ordem.'_thum.png';
			$img_file_prod='files/products/'.$prod_id.'_'.$ordem.'_prod.png';
			$img_file_zoom='files/products/'.$prod_id.'_'.$ordem.'_zoom.png';

			$marcaagua = array('ativo' => 1, 'imagem' => 'layout/'.PROJETO.'/logos/watermark_white.png');

			// VAMOS PRIMEIRO GERADAR
			if($i_small['ativo'] == 1)	geraimagens($img_file,$img_file_small,$i_small['w'],$i_small['h'],$i_small['crop'],$i_small['m_trans'],$i_small['c_white'],$marcaagua);
			if($i_thum['ativo'] == 1) 	geraimagens($img_file,$img_file_thum,  $i_thum['w'],$i_thum['h'],$i_thum['crop'],$i_thum['m_trans'],$i_thum['c_white'],$marcaagua);
			if($i_prod['ativo'] == 1)
			{
				geraimagens($img_file,$img_file_prod,  $i_prod['w'],$i_prod['h'],$i_prod['crop'],$i_prod['m_trans'],$i_prod['c_white'],$marcaagua);
				geraimagens($img_file,$img_file_zoom,1024,768,$i_prod['crop'],$i_prod['m_trans'],$i_prod['c_white'],$marcaagua);
			}

			$img_file_small_cache='';
			$img_file_thum_cache='';
			$img_file_prod_cache='';
			$img_file_zoom_cache='';

			// VAMOS PASSAR A USAR APENAS 3 TAMANHOS,PEQUENA, MEDIA, E FICHA DE PRODUTO

			//Se existir a original
			if(file_exists($GLOBALS['site_shell_url'].$img_file) && $ext!='')
			{
				if(!file_exists($GLOBALS['site_shell_url'].$img_file_small))geraimagens($img_file,$img_file_small,$i_small['w'],$i_small['h'],$i_small['crop'],$i_small['m_trans'],$i_small['c_white'],$marcaagua);
				if(!file_exists($GLOBALS['site_shell_url'].$img_file_thum))geraimagens($img_file,$img_file_thum,  $i_thum['w'],$i_thum['h'],$i_thum['crop'],$i_thum['m_trans'],$i_thum['c_white'],$marcaagua);
				if(!file_exists($GLOBALS['site_shell_url'].$img_file_prod))geraimagens($img_file,$img_file_prod,  $i_prod['w'],$i_prod['h'],$i_prod['crop'],$i_prod['m_trans'],$i_prod['c_white'],$marcaagua);
			}

			if(file_exists($GLOBALS['site_shell_url'].$img_file_small) && $ext!='') $img_file_small_cache='files/products/'.$prod_id.'_'.$ordem.'_small.png?dp='.filemtime($GLOBALS['site_shell_url'].$img_file_small);
			if(file_exists($GLOBALS['site_shell_url'].$img_file_thum) && $ext!='') $img_file_thum_cache='files/products/'.$prod_id.'_'.$ordem.'_thum.png?dp='.filemtime($GLOBALS['site_shell_url'].$img_file_thum);
			if(file_exists($GLOBALS['site_shell_url'].$img_file_prod ) && $ext!='') $img_file_prod_cache='files/products/'.$prod_id.'_'.$ordem.'_prod.png?dp='.filemtime($GLOBALS['site_shell_url'].$img_file_prod);
			if(file_exists($GLOBALS['site_shell_url'].$img_file_zoom ) && $ext!='') $img_file_zoom_cache='files/products/'.$prod_id.'_'.$ordem.'_zoom.png?dp='.filemtime($GLOBALS['site_shell_url'].$img_file_zoom);



			if($webp==1)
			{
				$img_webp_small='files/products/'.$prod_id.'_'.$ordem.'_small.webp';
				$img_webp_thum='files/products/'.$prod_id.'_'.$ordem.'_thum.webp';
				$img_webp_prod='files/products/'.$prod_id.'_'.$ordem.'_prod.webp';

				if(file_exists($GLOBALS['site_shell_url'].$img_file_small))
				{
					if(!file_exists($GLOBALS['site_shell_url'].$img_webp_small))
						imgtowepp($GLOBALS['site_shell_url'].$img_file_small,$GLOBALS['site_shell_url'].$img_webp_small);

					$img_file_small='files/products/'.$prod_id.'_'.$ordem.'_small.webp';
					$img_file_small_cache='files/products/'.$prod_id.'_'.$ordem.'_small.webp?dp='.filemtime($GLOBALS['site_shell_url'].$img_webp_small);

				}

				if(file_exists($GLOBALS['site_shell_url'].$img_file_thum))
				{
					if(!file_exists($GLOBALS['site_shell_url'].$img_webp_thum))imgtowepp($GLOBALS['site_shell_url'].$img_file_thum,$GLOBALS['site_shell_url'].$img_webp_thum);


					$img_file_thum='files/products/'.$prod_id.'_'.$ordem.'_thum.webp';
					$img_file_thum_cache='files/products/'.$prod_id.'_'.$ordem.'_thum.webp?dp='.filemtime($GLOBALS['site_shell_url'].$img_webp_thum);

				}
				if(file_exists($GLOBALS['site_shell_url'].$img_file_prod))
				{
					if(!file_exists($GLOBALS['site_shell_url'].$img_webp_prod))imgtowepp($GLOBALS['site_shell_url'].$img_file_prod,$GLOBALS['site_shell_url'].$img_webp_prod);

					$img_file_prod='files/products/'.$prod_id.'_'.$ordem.'_prod.webp';
					$img_file_prod_cache='files/products/'.$prod_id.'_'.$ordem.'_prod.webp?dp='.filemtime($GLOBALS['site_shell_url'].$img_webp_prod);/*
					showimg($img_webp_prod);
					showimg($img_file_prod);
					showimg($img_file_prod_cache);*/
				}
			}

			if(file_exists($GLOBALS['site_shell_url'].$img_file_small) && $ext!='') $img_file_small=$img_file_small_cache; else $img_file_small=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo_cart.png';
			if(file_exists($GLOBALS['site_shell_url'].$img_file_thum) && $ext!='') $img_file_thum=$img_file_thum_cache; else $img_file_thum=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo.png';
			if(file_exists($GLOBALS['site_shell_url'].$img_file_prod) && $ext!='') $img_file_prod=$img_file_prod_cache; else $img_file_prod=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo2.png';
			if(file_exists($GLOBALS['site_shell_url'].$img_file_zoom) && $ext!='') $img_file_zoom=$img_file_zoom_cache; else $img_file_zoom_cache=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo2.png';
			if($ext)
			{
				$arr_img[]=$img_file_zoom;
				$arr_img_new[]=$img_file_thum;
				$arr_img_news[]=$img_file_thum;
				$arr_img_cart[]=$img_file_small;
				$arr_img_med[]=$img_file_prod;

				$arr_img_fb[]  =$img_file_prod;
			}
			else
			{
				$arr_img[]=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo.png';
				$arr_img_cart[]=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo_cart.png';
				$arr_img_med[]=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo2.png';
				$arr_img_new[]=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo.png';
				$arr_img_news[]=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo_cart.png';
				$arr_img_fb[]=$GLOBALS['site_http_url'].'layout/'.PROJETO.'/images/no_photo.png';
			}/**/
		}
	}

	$oimages = array();
	$oimages['prd_imgm']=$arr_img[0];
	$oimages['prd_imgm_new']=$arr_img_new[0];
	$oimages['prd_imgm_news']=$arr_img_news[0];
	$oimages['prd_imgm_cart']=$arr_img_cart[0];
	$oimages['prd_imgm_med']=$arr_img_med[0];
	$oimages['prd_imgm_fb']=$arr_img_fb[0];

}

function showimg($src = ''){
	echo '<img src='.$src.'>';
}
function text_smart($txt='')
{
	

	$return='';
	//$txt_array=explode("\n",$txt);	
	//$txt_array = preg_split('/ (<p>|<br>) /', $txt);

	$txt=str_replace(' | ','/',$txt);

	$txt=str_replace('<br  | >','<br>',$txt);
	$txt=str_replace('. ','.<br>',$txt);
	$txt=str_replace('|',' ',$txt);
	$txt=str_replace('´´','"',$txt);
	$txt=str_replace("\n",'<br>',$txt);



    $txt_array = explode('<br>',$txt);


	$i=0;
	$t=count($txt_array);
	while($i<$t)
	{
		$txt_original = trim($txt_array[$i]);
		/*$txt_caps = strtoupper($txt_original);*/

		if($txt_original != '')
		{			
			/*if($txt_original == $txt_caps) $return.='<div style="margin-top:10px;width:100%;color:#ff8a00;font-weight:600">'.$txt_caps.'</div>';
			else */$return.=$txt_original.'<br>';
		}

		$i++;
	}

	/*$return=nl2br(strip_html_tags_fp($txt));*/

	return $return;
}
function  get_more_text($prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang,$site_http_url;
	$db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);
	$obj = new Dataobj;
	$return = '';
	$sql = 'SELECT prod_txt1 FROM products_families_lang INNER JOIN products_families_obj ON products_families_obj.ID_ORG=products_families_lang.ID_PAI
			WHERE products_families_obj.ID_PROD='.$prod_id.' AND products_families_lang.Lang="'.$site_lang.'"';
	$obj->db_open($db_link, $DB_name, $sql);
	if(!$obj->EOF())
	{
		$return = $obj->db_data['prod_txt1'];
	}
	$obj->db_close();

	return $return;
}

function nome_icons($id){

    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang,$site_http_url;
    $db_link = db_opendb_conection($DB_host, $DB_user, $DB_pass);
    $obj = new Dataobj;
    $return = '';
    $sql = 'SELECT products_components.ID, img_ext, Nome 
            FROM products_components 
            inner JOIN products_components_lang 
            ON products_components.ID=products_components_lang.ID_PAI 
            and products_components.ID='.$id.' and products_components_lang.Lang = "'.$site_lang.'"
            WHERE Visivel=1';
   // echo '<pre>'.$sql.'</pre>';
    $obj->db_open($db_link, $DB_name, $sql);
    if(!$obj->EOF())
    {
        $txt_nome = $obj->db_data['Nome'];
    }
    $obj->db_close();

    return $txt_nome;


}

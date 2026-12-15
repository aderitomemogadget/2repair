<?php
if(isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__ ) exit();

function show_area_cliente($class='PC')
{ die('aaaa');
	$dados_cliente = cliente_logado();

	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$rs2=new Dataobj;
	$rs3=new Dataobj;
	$return='';
	$return_resp='';
	$sql = '
			SELECT
				m.ID, m.catalogo_id, m.tipo_catalogo, m.img_ext, m.TipoMenu, m.URL_Link,
				ml.URL_Nome2
			FROM
				menus_links m
				INNER JOIN	menus_links_lang ml ON ml.ID_PAI=m.ID
			WHERE
				m.TipoMenu = "menu_reservado"
				AND m.Visivel=1
				AND ml.Lang="'.$GLOBALS['site_lang'].'"
				'.(isset($dados_cliente) && is_array($dados_cliente) ? ' AND (Logado = 2 OR Logado = 0)' : ' AND (Logado = 1 OR Logado = 0)').'
			ORDER BY
				m.Ordem ASC
			';

	// echo $sql;
	$rs->db_open($db_link,$DB_name,$sql);

	$return = '';
	if(!$rs->EOF())
	{
		echo '<div class="tabs" id="tabs-edit" style="margin-top:50px">';
		$tabs = 0;
		while(!$rs->EOF())
		{
			$menu_id = $rs->db_data['ID'];
			$menu_ext = $rs->db_data['img_ext'];
			$catalogo_id = $rs->db_data['catalogo_id'];
			$catalogo_tipo = $rs->db_data['tipo_catalogo']; // CAMPO 'Catálogo de Produtos' MARCAS ou CATEGORIAS
			$menu_tipo = $rs->db_data['TipoMenu']; // SELECT BOX BACKOFFICE 'Tipo Menu'
			$menu_nome = $rs->db_data['URL_Nome2'];

			// echo $rs->db_data['URL_Link'];
			$menu_url = seo($rs->db_data['URL_Link']); 

			if(isset($_GET['show_carteira']) && substr_count($menu_url,'show_carteira')) echo '<div class="tab active" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';
			elseif(isset($_GET['show_compras']) && substr_count($menu_url,'show_compras')) echo '<div class="tab active" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';
			elseif(isset($_GET['show_reparacoes']) && substr_count($menu_url,'show_reparacoes')) echo '<div class="tab aaaaa active" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';
			/*elseif(isset($_GET['show_wishlist']) && substr_count($menu_url,'show_wishlist')) echo '<div class="tab active" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';*/
			elseif(isset($_GET['show_rmas']) && substr_count($menu_url,'show_rmas')) echo '<div class="tab active" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';
			elseif(!isset($_GET['show_carteira']) && !isset($_GET['show_compras']) && !isset($_GET['show_reparacoes']) && !isset($_GET['show_rmas']) && !isset($_GET['show_wishlist']) && !substr_count($menu_url,'show_wishlist') && !substr_count($menu_url,'show_compras') && !substr_count($menu_url,'show_reparacoes') && !substr_count($menu_url,'show_carteira') && !substr_count($menu_url,'show_rmas')) echo '<div class="tab active" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';
			elseif(isset($_GET['show_lojas']) && substr_count($menu_url,'show_lojas')) echo '<div class="tab active" id="tab4" onclick="window.open(\'p5-registo-utilizador-pt?&show_lojas=1\',\'_self\')"><div class="titulo-edit">GERIR AS MINHAS LOJAS</div></div>';
			else echo '<div class="tab" id="tab'.$menu_id.'" onclick="window.open(\''.$menu_url.'\',\'_self\')"><div class="titulo-edit">'.$menu_nome.'</div></div>';

			$tabs = 1;

			$rs->db_next();
		}

		echo '<div class="tab" style="background-color:#02acc3;color:#ffffff" onclick="window.open(\'marketgest/index.php\',\'_self\')"><div class="titulo-edit" style="color: #fff;">GERIR A MINHA LOJA</div></div>';
		
		//echo '<div class="tab" id="tab-content4" style="background-color:#02acc3;color:#ffffff" onclick="window.open(\'p5-registo-utilizador-pt?&show_lojas=1\',\'_self\')"><div class="titulo-edit" style="color: #fff;">GERIR AS MINHAS LOJAS</div></div>';


		echo '<div class="clear"></div>';


		if(isset($tabs) && $tabs > 0)
		{
			echo '<div class="tabs-content">';

			if(!isset($_GET['show_carteira']) && !isset($_GET['show_compras']) && !isset($_GET['show_rmas']) && !isset($_GET['show_wishlist']) && !isset($_GET['show_reparacoes'])){?> <div class="tab-content active" id="tab-content1"><?php showFormEditarPerfil($dados_cliente);?></div><?php }
			elseif(isset($_GET['show_carteira']) && $_GET['show_carteira'] == 1){?><div class="tab-content active" id="tab-content2"><?php echo loadLivroEnderecos();?></div><?php }
			elseif(isset($_GET['show_compras']) && $_GET['show_compras'] == 1){?><div class="tab-content active" id="tab-content3"><?php echo showMenageOrders($dados_cliente);?></div><?php }
			elseif(isset($_GET['show_reparacoes']) && $_GET['show_reparacoes'] == 1){?><div class="tab-content active" id="tab-content4"><?php echo show_reparacoes();?></div><?php }
			elseif(isset($_GET['show_lojas']) && $_GET['show_lojas'] == 1){?><div class="tab-content active" id="tab-content4"><?php echo showlojas();?></div><?php }
			/*elseif(isset($_GET['show_wishlist']) && $_GET['show_wishlist'] == 1){?><div class="tab-content active" id="tab-content3"><div class="catprod_wrap"><?php bloco_catalogo();?></div></div><?php }*/
			elseif(isset($_GET['show_rmas']) && $_GET['show_rmas'] == 1){ } // TODO

			echo '</div>';
		}



		echo '</div>';
	}
	$rs->db_close(1);
}

function showFormEditarPerfil()
{
    $db_link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $dados_cliente = cliente_logado();
    $dbo = new DataObj();
    $sql = "SELECT * FROM clientes WHERE ID='{$dados_cliente['cli_id']}'";
    $dbo->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$dbo->EOF())
	{
        $nome = htmlentities($dbo->db_data['Nome']);
        $apelido = htmlentities($dbo->db_data['Apelido']);
        $email = htmlentities($dbo->db_data['Email']);
        if (isset($_POST['m_nome'])) $nome = htmlentities($_POST['m_nome']);
        if (isset($_POST['m_apelido'])) $apelido = htmlentities($_POST['m_apelido']);
        if (isset($_POST['m_email'])) $email = htmlentities($_POST['m_email']);

        ?>
        <script type="text/javascript">
            function validar_editarperfil() {
                var campos_obrigatorios = ["m_nome", "m_apelido", "m_email"];
                var campos_preenchidos;
                var form_name = "editarperfil_form";
                var i = 0;
                while (i < campos_obrigatorios.length) {
                    var $cmp = $('#' + form_name + ' input[name="' + campos_obrigatorios[i] + '"]');
                    $cmp.closest('.form-group').removeClass('has-success');
                    $cmp.closest('.form-group').removeClass('has-error');
                    i = i + 1;
                }
                i = 0;
                while (i < campos_obrigatorios.length) {
                    if (document.forms[form_name].elements[campos_obrigatorios[i]].value == "") {
                        campos_preenchidos = 1;
                        $('#' + form_name + ' input[name="' + campos_obrigatorios[i] + '"]').closest('.form-group').addClass('has-error');
                    }
                    i = i + 1;
                }

                if (document.forms[form_name].elements["m_password"].value != '' || document.forms[form_name].elements["m_password_repete"].value != '') {
                    if (document.forms[form_name].elements["m_password"].value != document.forms[form_name].elements["m_password_repete"].value) {
                        $('#' + form_name + ' input[name="m_password"]').closest('.form-group').addClass('has-error');
                        $('#' + form_name + ' input[name="m_password_repete"]').closest('.form-group').addClass('has-error');
                        new Apprise("<?=getLinguas('key_password_repetida',$GLOBALS['site_lang'])?>");
                        return false;
                    }
                }

                if (campos_preenchidos == 1) {
                    new Apprise("<?=getLinguas('key_camposobr',$GLOBALS['site_lang']);?>");
                    return false;
                }
                return true;
            }
        </script>

        <h2 class="customer-page-title">Perfil</h2><p class="customer-page-intro">Mantenha os seus dados atualizados. Para conservar a palavra-passe atual, deixe os campos de nova palavra-passe vazios.</p>

        <div class="row">
            <div class="col-md-12">
                <form id="editarperfil_form" class="editarperfil_form" method="post" name="editarperfil_form" onSubmit="return validar_editarperfil()">
                    <input type="hidden" name="registar_update" value="1"/>
                    <input type="hidden" name="submit1" value="1"/> 


					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label for="m_email">Email <span class="mandatory">*</span></label>
								<input id="m_email" maxlength="255" autocomplete="off" value="<?php echo $email; ?>" name="m_email" class="form-control" style="" type="text">
							</div>
						</div>


						<div class="clear"></div>
						<div class="col-md-6">
							<div class="form-group">
								<label for="m_nome">Nome <span class="mandatory">*</span></label>
								<input id="m_nome" maxlength="255" autocomplete="off" value="<?php echo $nome; ?>" name="m_nome" class="form-control" style="" type="text">
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">

								<label for="m_apelido">Apelido <span class="mandatory">*</span></label>
								<input id="m_apelido" maxlength="255" autocomplete="off" value="<?php echo $apelido; ?>" name="m_apelido" class="form-control" style="" type="text">
							</div>
						</div>

						<div class="clear"></div>
						<div class="col-md-6">
							<div class="form-group">
								<label for="m_password">Nova palavra-passe</label>
								  <input type="password" autocomplete="new-password" name="m_password" id="m_password" value="" class="form-control" />
							</div>
						</div>
						<div class="col-md-6">
							<div class="form-group">
								<label for="m_password_repete">Repetir nova palavra-passe</label>
								 <input type="password" autocomplete="new-password" name="m_password_repete" id="m_password_repete" value="" class="form-control"/>
							</div>
						</div>
					</div>

					<p>

                    <div class="form-group text-center customer-form-actions">
                        <input type="submit" value="GUARDAR ALTERAÇÕES" class="button3">
                    </div>
                    <br><br>
                </form>
            </div>
        </div>
        <?php
    }
    $dbo->db_close();
}

function show_reparacoes() 
{
	//echo 'ola';
}
function showMenageOrders($dados)
{

	global $DB_host,$DB_user,$DB_pass,$DB_name,$key_apagar,$m_resumo,$from,$cli_id,$page_id,$key_wishlist_notloggedin,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;$rs2=new DataObj;$rs3=new Dataobj;
	$i=0;
	if(!$dados)
    {
		echo ($key_wishlist_notloggedin[$site_lang]);
	}
    else
    {

		$url = seo('pages.php?page_id='.$GLOBALS['areacliente_page_id']).'?show_compras=1';


		if(!$from)$from=0;
		$qtd=10;

		if(isset($_GET['id_enc']) && $_GET['id_enc'] > 0)
		{
			 $total = 1;
		}
		else
		{
			$sql_all="Select * from encomendas where ID_Cliente=$cli_id AND Estado > -1";
			$rs->db_open($db_link,$DB_name,$sql_all);
			if(!$rs->EOF()) $total = $rs->db_rows;
			$rs->db_close();
		}


		define('N_PAGINAS', 5);

		if(isset($_GET['id_enc']) && $_GET['id_enc'] > 0) $sql = "SELECT * FROM encomendas where ID_Cliente=$cli_id AND  Estado > -1 AND ID='".$_GET['id_enc']."' Order by ID desc";
		else $sql = "Select * from encomendas where ID_Cliente=$cli_id AND  Estado > -1 Order by ID desc";


		// $rs->bind_params($params);
		$rs->db_open($db_link, $DB_name, $sql);
		$total = $rs->db_rows;
		$rs->db_close();

		$n_pags = ceil($total / N_PAGINAS);
		if(!isset($_GET['pagina'])) $pagina = 1;
		else $pagina = $_GET['pagina'];

		$inicio = $pagina - 1;
		$inicio = $inicio * N_PAGINAS;

		$sql2 = $sql.' LIMIT '.$inicio.', '.N_PAGINAS;
		$rs->db_open($db_link,$DB_name, $sql2);
		if(!$rs->EOF())
		{
			if($n_pags > 1)
			{
				$return2 = '<div class="clear" style="height:10px"></div><div class="paginacao" style="text-align:right">';

				$p_seo = seo('pages.php?page_id='.$GLOBALS['registo_page_id']).'?show_compras=1';

				if(substr_count($p_seo, '?')) $ash = '&pagina='.($pagina <= 1 ? 1 : ($pagina-1)).'&show_compras=1';	else $ash = '?pagina='.($pagina <= 1 ? 1 : ($pagina-1)).'&show_compras=1';
				$pgn = $p_seo.$ash;
				$return2 .= '<a href="'.$pgn.'" style="display:inline-block;cursor:pointer;padding:0 9px;margin-top: -9px;color:#000;font-size:40px;text-decoration:none" class="col-md"><i class="fa fa-angle-left" aria-hidden="true"></i></a>';


				if($pagina > 2)
				{

					if(substr_count($p_seo, '?')) $ash = '&pagina=1&show_compras=1';	else $ash = '?pagina=1&show_compras=1';
					$pgn = $p_seo.$ash;
					$return2 .= '<a href="'.$pgn.'" style="display:inline-block;cursor:pointer;padding:2px 4px;color:#000;font-size:14px;text-decoration:none" class="col-md">1....</a>';
				}
				$ultimo_num = 0;
				for($pi = ($pagina - 1); $pi < ($pagina + 2); $pi++)
				{
					$arr_pag[] = $pi;
					if(substr_count($p_seo, '?')) $ash = '&pagina='.$pi.'&show_compras=1';	else $ash = '?pagina='.$pi.'&show_compras=1';
					$pgn = $p_seo.$ash;
					$return2 .= ($pi >= 1 && $pi <= $n_pags) ? $pagina == $pi ? ($pi!=1 ? '<div style="font-size:20px;padding:2px 4px;display:inline-block;color:#000">,</div>' : '').'<div style="font-size:14px;color:#FFF;padding:2px 4px;background:#000;display:inline-block" >'.$pi.'</div>' : ($pi!=1 ? '<div style="font-size:20px;padding:2px 4px;display:inline-block;color:#000">,</div>' : '').'<a href="'.$pgn.'" style="display:inline-block;font-size:14px;cursor:pointer;padding:2px 4px;color:#000;text-decoration:none" >'.$pi.'</a>' :'';
					$ultimo_num = ($pi > $n_pags) ? $n_pags : 0;
				}

				if($n_pags!=$ultimo_num && !in_array($n_pags, $arr_pag))
				{

					if(substr_count($p_seo, '?')) $ash = '&pagina='.$n_pags.'&show_compras=1';	else $ash = '?pagina='.$n_pags.'&show_compras=1';
					$pgn = $p_seo.$ash;
					$return2 .= '<div style="font-size:14px;padding:2px;display:inline-block;color:#000">,</div><a href="'.$pgn.'" style="display:inline-block;font-size:14px;cursor:pointer;padding:2px 4px;color:#000;text-decoration:none" >....'.$n_pags.'</a>';
				}

				if(substr_count($p_seo, '?')) $ash = '&pagina='.($pagina >= $n_pags ? $n_pags : ($pagina+1)).'&show_compras=1';	else $ash = '?pagina='.($pagina >= $n_pags ? $n_pags : ($pagina+1)).'&show_compras=1';
				$pgn = $p_seo.$ash;
				$return2 .= '<a href="'.$pgn.'" style="display:inline-block;cursor:pointer;padding:0 4px;margin-top: -9px;color:#000;font-size:40px;text-decoration:none" class="col-md"><i class="fa fa-angle-right" aria-hidden="true"></i></a>';
				$return2 .= '</div>';
			}


			$i = $count = 0;?>
			<script>
			function cancelarEncomenda(id_enc){

				if(confirm("Deseja Cancelar a Encomenda Nº: "+id_enc+"?"))
				{
					return true;
				}
				return false;
			}
			function submitopt(id_enc, enc_token)
			{

				<?php if($GLOBALS['n_enc'] > 0){?>

				Apprise("<?=getLinguas('key_prod_cart_on')?>");

				<?php }else{?>
				var empty = '';	var escolha = '';
				$('.opt_subs').each(function(i, obj){ if($(this).val()=='' || $(this).val()==0) empty = 1;});

				if(empty == 1)
				{
					Apprise("<?=getLinguas('key_shop_msg_sub')?>");
				}
				else if(confirm("<?=getLinguas('key_shop_msg_alterar')?>"))
				{
					//window.open('<?php echo seo('pages.php?page_id='.$GLOBALS['cart_page_id'])?>?id_enc='+id_enc+'&enc_token='+enc_token);
					return true;
				}
				<?php }?>

				return false;
			}
			</script>
			<?php

			while(!$rs->EOF())
			{
				$count++;
				$IDb=$rs->db_data["ID"];
				$Referencia=$rs->db_data["Referencia"];
				$Cond_pag=$rs->db_data["Cond_pag"];
				$Local_Entrega=$rs->db_data["Local_Entrega"];
				$Tipo=$rs->db_data["Tipo"];
				$Anulada=$rs->db_data["Anulada"];
				$RazaoAnulacao=$rs->db_data["RazaoAnulacao"];
				$ID_Cliente=$rs->db_data["ID_Cliente"];
				$N_Contribuinte=$rs->db_data["enc_Nif"];
				$Des_Social=$rs->db_data["Des_Social"];
				$enc_Nome = $rs->db_data["enc_Nome"];
				$enc_Apelido = $rs->db_data["enc_Apelido"];
				$enc_NomeEntrega = $rs->db_data["enc_Apelido_ent"];
				$enc_ApelidoEntrega = $rs->db_data["enc_Apelido_ent"];
				$Morada=$rs->db_data["enc_Morada"];
				$Localidade=$rs->db_data["enc_Localidade"];
				$Cod_Pos=$rs->db_data["enc_Codigo_Postal"];
				$Cidade=$rs->db_data["enc_Cidade"];
				$CidadeEntrega=$rs->db_data["enc_Cidade_ent"];
				$Pais=country_name($rs->db_data["enc_Pais"]);
				$PaisEntrega=country_name($rs->db_data["enc_Pais_ent"]);
				$MoradaEntrega=$rs->db_data["enc_Morada_ent"];
				$LocalidadeEntrega=$rs->db_data["LocalidadeEntrega"];
				$Cod_PosEntrega=$rs->db_data["enc_Codigo_Postal_ent"];
				$telefone=$rs->db_data["enc_Telefone"];
				$email=$rs->db_data["enc_Email"];
				$Obs=$rs->db_data["Obs"];
				$Portes=$rs->db_data["Portes"];
				$PortesSemIva=$rs->db_data["PortesSemIva"];
				$Taxas=$rs->db_data["Taxas"];
				$TaxasSemIva=$rs->db_data["TaxasSemIva"];
				$Cobrar=$rs->db_data["Cobrar"];
				$TaxasPaypal=$rs->db_data["TaxasPaypal"];
				$ValorDesconto=$rs->db_data["ValorDesconto"];
				$ID_Vendedor=$rs->db_data["ID_Vendedor"];
				$ID_Distribuidor=$rs->db_data["ID_Distribuidor"];
				$PropostaDe=$rs->db_data["PropostaDe"];
				$ID_Armazem=$rs->db_data["ID_Armazem"];
				$Local_carga=$rs->db_data["Local_carga"];
				$Local_descarga=$rs->db_data["Local_descarga"];
				$Expedicao=$rs->db_data["Expedicao"];
				$Viatura_expedicao=$rs->db_data["Viatura_expedicao"];
				$ID_Expedicao=$rs->db_data["ID_Expedicao"];
				$IDGuia=$rs->db_data["IDGuia"];
				$Operador=$rs->db_data["Operador"];
				$ValorDescontoExtra=$rs->db_data["ValorDescontoExtra"];
				$ValorJustificado=$rs->db_data["ValorJustificado"];
				$TotalDocComIva=$rs->db_data["TotalDocComIva"];
				$TotalDocSemIva=$rs->db_data["TotalDocSemIva"];
				$TotalDocDescontos=$rs->db_data["TotalDocDescontos"];
				$TotalDocOutrasTaxas=$rs->db_data["TotalDocOutrasTaxas"];
				$TotalDocIva=$rs->db_data["TotalDocIva"];
				$Data_Criacao=$rs->db_data["Data_Criacao"];
				$Data_Impressao=$rs->db_data["Data_Impressao"];
				$Data_Doc_Forn=$rs->db_data["Data_Doc_Forn"];
				$Data_expedicao=$rs->db_data["Data_expedicao"];
				$Data_entrega=$rs->db_data["Data_entrega"];
				$Estado=$rs->db_data["Estado"];
				$m_guia=$rs->db_data["IDGuia"];
				$MOEDA=$rs->db_data["MOEDA"];
				$entidadeatm=$rs->db_data["Ent_atm"];
				$referenciaatm=$rs->db_data["Ref_atm"];
				$Metodo_pagamento=$rs->db_data["Metodo_pagamento"];
				$Metodo_expedicao=$rs->db_data["Metodo_envio"];
				$Encomenda_Paga=$rs->db_data["Encomenda_Paga"];
				$enc_token=$rs->db_data["enc_token"];
				$TotalIva=$rs->db_data["TotalIva"];

				$enc_Fatura = $rs->db_data["enc_Fatura"];


				$enc_info='';

				$corTexto = '#FFF';
				if($count % 2 != 0)	{$cor="#999";$n="1";}
				else				{$cor="#777";$n="2";}


				$enc_state =  estado_encomenda($Estado, $GLOBALS['site_lang']);

				$enc_info = ($enc_state['titulo2']!='' ? $enc_state['titulo2']: $enc_state['titulo']);
				$cor =  '#'.$enc_state['cor'];
				$corTexto = '#000';


				$extra='';

				$i =0;

				global $id_enc;
				if(isset($id_enc)) $id_enc=intval($id_enc);
				if(isset($_GET['pagina']) && intval($_GET['pagina']) > 0) $fromurl = '&paginato='.intval($_GET['pagina']);
				if(isset($_GET['paginato']) && intval($_GET['paginato']) > 0) $tourl = '?pagina='.intval($_GET['paginato']);
				$url_on = seo('pages.php?page_id='.$GLOBALS['registo_page_id']).'?id_enc='.$IDb.$fromurl.'&show_compras=1';
				$url_off = seo('pages.php?page_id='.$GLOBALS['registo_page_id']).$tourl.'?show_compras=1';



				?>
			<div class="row">
				<?

				if(file_exists($GLOBALS['site_shell_url'].'files/encomendas/'.$enc_Fatura) && $enc_Fatura!=''){?>
					<div class="col-xs-12 col-sm-12 col-md-12 text-right padding3">
						<b>Clique no icon para fazer download da Fatura: </b><a href="<?php echo $GLOBALS['site_http_url'].'files/encomendas/'.$enc_Fatura?>?dp=<?php echo date('YmdHis')?>" target="_blank"><img style="height:30px" src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/images/fatura.png" border="0" /></a>
					</div>
				<?php }?>
			<div class="col-xs-12 col-sm-12 col-md-12 text-center">

			<div class="row margin-bottom" style="margin-left:-10px; margin-right:-10px;">

			<div class="col-xs-12 col-sm-12 col-md-6 text-left padding3">
			<div class="col-xs-12 col-sm-12 col-md-12 text-left padding3">
				<b>Número da Encomenda</b>
			</div>
			<div class="col-xs-12 col-sm-12 col-md-12 text-left padding3">
				<input type="text" autocomplete="off" title="" maxlength="255" readonly="" value="#<?php echo $IDb;?>" class="inputregisto" />
				</div>
			</div>
			<div class="col-xs-12 col-sm-12 col-md-6 text-left padding3">
			<div class="col-xs-12 col-sm-12 col-md-12 text-left padding3">
			<b>Estado</b>
			</div>
			<div class="col-xs-12 col-sm-12 col-md-12 text-left padding3">
				<div class="inputregisto" style="line-height:40px"><b><?php echo $enc_info.($Estado == 7 ? ' '.str_replace(',','<span style="font-family:verdana,sans-serif">,</span>', date('M d, Y', strtotime($Data_expedicao))) : '');?></b> </div>
				</div>
			</div>
			</div>

			</div>
			<?php if(isset($_GET['id_enc']) && intval($_GET['id_enc']) == $IDb ){?>
			<div class="col-xs-12 col-sm-12 col-md-12 text-right"><div style="font-size:14px;padding:10px 0;margin-bottom:0;cursor:pointer" onclick="window.open('<?php echo $url_off?>', '_self')"> - Fechar Resumo</div></div>
			<?php }else{?>
			<div class="col-xs-12 col-sm-12 col-md-12 text-right"><div style="border-bottom:#000 1px solid;font-size:14px;padding:10px 0;margin-bottom:10px;cursor:pointer" onclick="window.open('<?php echo $url_on?>', '_self')"> + Ver Resumo da Encomenda</div></div><br>
			<?php }?>
			</div>







				<?php
				if($id_enc == $IDb)
				{
						?>
						<div class="row shopping-cart2">
						<div class="col-md-6 product">
						<b>Dados de Facturação</b><br>	<br>
						<div class="row">
							<div class="clear"></div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">
									<label for="m_nome">Nome</label><br>
									<?php echo $enc_Nome;?>
								</div>
							</div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">

									<label for="m_apelido">Apelido</label><br>
									<?php echo $enc_Apelido;?>
								</div>
							</div>
							<div class="clear"></div>
							<div class="col-xs-12">
								<div class="form-group">
									<label for="m_nome">Morada</label><br>
									<?php echo $Morada;?>
								</div>
							</div>
							<div class="clear"></div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">

									<label for="m_apelido">Código Postal</label><br>
									<?php echo $Cod_Pos;?>
								</div>
							</div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">

									<label for="m_apelido">Localidade</label><br>
									<?php echo $Cidade;?>
								</div>
							</div>
						</div>
						</div>
						<div class="col-md-6 product">
						<b>Dados de Entrega</b><br>	<br>
						<div class="row">
							<div class="clear"></div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">
									<label for="m_nome">Nome</label><br>
									<?php echo $enc_NomeEntrega;?>
								</div>
							</div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">

									<label for="m_apelido">Apelido</label><br>
									<?php echo $enc_ApelidoEntrega;?>
								</div>
							</div>
							<div class="clear"></div>
							<div class="col-xs-12">
								<div class="form-group">
									<label for="m_nome">Morada</label><br>
									<?php echo $MoradaEntrega;?>
								</div>
							</div>
							<div class="clear"></div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">

									<label for="m_apelido">Código Postal</label><br>
									<?php echo $Cod_PosEntrega;?>
								</div>
							</div>
							<div class="col-xs-12 col-md-6">
								<div class="form-group">

									<label for="m_apelido">Localidade</label><br>
									<?php echo $CidadeEntrega;?>
								</div>
							</div>
						</div>
						</div>
						</div>
						<form name="substituir_enc" action="<?php echo seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>" method="GET" onsubmit="return submitopt('<?php echo $IDb?>', '<?php echo $enc_token?>')">


						<br>



						<div class="shopping-cart2">

						<div class="column-labels">
						<label class="product-image">Produto</label>
						<label class="product-details">&nbsp;</label>
						<label class="product-price"><?=getLinguas('key_preco'); ?></label>
						<label class="product-quantity"><?=getLinguas('key_quantidade'); ?></label>
						<label class="product-line-price">Total</label>
						</div>

						<?php
						$altera = 0;
						$sql = "SELECT * FROM encomendas_produtos WHERE ID_PAI=".intval($_GET['id_enc'])." AND Apagar = 0 AND voucher_id = 0 AND Estado!=8";
						// echo $sql.'<br>';
						$rs2->db_open($db_link, $DB_name, $sql);
						while(!$rs2->EOF())
						{
							$IDb = $rs2->db_data["ID"];
							$ID_Cliente = $rs2->db_data["ID_Cliente"];
							$ID_Produto = $rs2->db_data["ID_Produto"];
							$Ref = ''; $Ref = $rs2->db_data["Ref"];
							$Nome = ''; $Nome = $rs2->db_data["Nome"];

							// INFO DO PRODUTO
							$info = get_produtc_info($ID_Produto);

							// MODELO DO PRODUTO
							// $modelo = getModelos($info['prod_modelo']);

							// STYLE DO PRODUTO
							// $style = getTipos($info['prod_tipo']);
							$Ref = rtrim($rs2->db_data["Ref"],'-');
							$Nome = $rs2->db_data["Nome"];
							$Qtd = $rs2->db_data["Qtd"];
							$Tamanho = $rs2->db_data["Tamanho"];
							$Cor = $rs2->db_data["Cor"];
							$Valor = $rs2->db_data["Valor"];
							$Valor_Desconto = $rs2->db_data["Valor_Desconto"];
							$Tipo = $rs2->db_data["Tipo"];
							$m_estado = $rs2->db_data["Estado"];
							$enc_state2 =  estado_encomenda($m_estado, $GLOBALS['site_lang']);
							$ID_Conf = $rs2->db_data["ID_Conf"];
							$login = $rs2->db_data["login"];
							$Chave = $rs2->db_data["Chave"];
							$Obs = $rs2->db_data["Obs"];

							$url = str_replace($site_http_url,'',seo('pages.php?page_id='.$GLOBALS['products_page_id'], $ID_Produto, 2));

							?>
							<div class="product">
							<div class="product-image text-center">
							<?php if($Tipo == 0){echo '&nbsp;';}else{?><img src="<?php echo $info['prd_imgm']; ?>" alt="" border="0" /><?php }?>
							</div>
							<div class="product-details">
							<div class="product-title"><?php echo ($Ref!='' ? '<b>'.$Ref.'</b><br>' : ''); ?><?php echo $Nome; ?></div>

							</div>
							<div class="product-price"><?php echo numberformat($Valor)?></div>
							<div class="product-quantity"><?php echo number_format($Qtd,0); ?></div>
							<div class="product-line-price"><?php echo numberformat(($Valor * $Qtd))?></div>
							</div>
							<?php if($Valor_Desconto > 0){?>
							<div class="product">
							<div class="product-image text-center">
							&nbsp;
							</div>
							<div class="product-details" style="min-height:auto">
							<div class="product-title"><b>DESCONTO</b></div>

							</div>
							<div class="product-price">- <?php echo numberformat($Valor_Desconto)?></div>
							<div class="product-quantity">&nbsp;</div>
							<div class="product-line-price"><?php echo numberformat(($Valor * $Qtd)-$Valor_Desconto);?></div>
							</div><br>
							<?php }

							// getIMEIS($ID_Produto);

							$rs2->db_next();
						}

						$rs2->db_close();

						if($TotalDocIva==0)
						{
							$TotalDocIva = $TotalDocComIva-($TotalDocComIva/1.23);
						}


						?>

						<div class="totals">
							<div class="totals-item">
								<label class="text-left">Portes</label>
								<div class="totals-value" id="cart-shipping"><?php echo numberformat($Portes, 1);?></div>
							</div>
							<div class="clear"></div>
							<div class="totals-item totals-item-total">
								<label class="text-left">IVA</label>
								<div class="totals-value" id="cart-total"><?php echo numberformat($TotalDocIva, 1);?></div>
							</div>
							<div class="clear"></div>
							<div class="totals-item totals-item-total">
								<label class="text-left">Total com IVA</label>
								<div class="totals-value" id="cart-total"><?php echo numberformat($TotalDocComIva, 1);?></div>
							</div>
							<div class="clear"></div>
							</div>
						</div>


						<br />


						<?php


					?></form><?php
				}

				$rs->db_next();
				$i++;
			}


			$rs->db_close();
			// echo show_paginacao_encomendas($total,$qtd);
			echo $return2;
		}
	}
	// return $i;
}

function showlojas(){

	?>
	<h2>Minhas Lojas:</h2>
	<div class="row">
		<div class="col-md-12">
			<div class="row">
				<div class="col-md-10">
					
				</div>
				<div class="col-md-2">
					<button>Aceder</button>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function getIMEIS($ID_Produto=0)
{
	if($ID_Produto > 0)
	{
		global $DB_host,$DB_user,$DB_pass,$DB_name,$key_apagar,$m_resumo,$from,$cli_id,$page_id,$key_wishlist_notloggedin,$site_lang;
		$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$rs3=new Dataobj;

		$sql = "SELECT rma_imei, rma_n_serie, rma_obs FROM encomendas_produtos_rmas WHERE ID_PAI=".intval($_GET['id_enc'])." AND ID_Produto='".$ID_Produto."'";
		$rs3->db_open($db_link, $DB_name, $sql);
		while(!$rs3->EOF())
		{
			$rma_imei = $rs3->db_data["rma_imei"];
			$rma_n_serie = $rs3->db_data["rma_n_serie"];
			$rma_obs = $rs3->db_data["rma_obs"];


			?>
			<div class="product">
			<div class="product-image text-center">&nbsp;</div>
			<div class="product-details" style="width:28%;min-height:auto">
			<div class="product-title"><b>IMEI</b><br><?php echo $rma_imei; ?></div>
			</div>
			<div class="product-details" style="width:28%;min-height:auto">
			<div class="product-title"><b>Nº Série</b><br><?php echo $rma_n_serie; ?></div>
			</div>
			<div class="product-details" style="width:28%;min-height:auto">
			<div class="product-title"><b>Observações</b><br><?php echo $rma_obs; ?></div>
			</div>
			</div>
			<?php
			$rs3->db_next();
		}

		$rs3->db_close();
		echo '<br>';
	}
}

function loadLivroEnderecos($id=0)
{
    if($id > 0) $dados = cliente_perfil($id); else $dados = cliente_logado();


	/* 	if($id == 0)
	{
		if($dados)
		{
			// $html .= '<h1 class="text-center">OS MEUS ENDEREÇOS</h1>';
			// $html .= '<h2 class="subtitle text-center">'.mb_strtoupper(html_entity_decode($dados['Nome'] . ' ' . $dados['Apelido']), 'UTF-8').'</h2>';
		}
		else
		{
			// $html .= '<h1 class="text-center">SIGN IN</h1>';
			// $html .= '<h2 class="subtitle text-center">'.mb_strtoupper(html_entity_decode($dados['Nome'] . ' ' . $dados['Apelido']), 'UTF-8').'</h2>';
		}
    } */
	$html .= '<div class="row"><div class="col-md-12">';


    $html .= '<div class="c"></div>
                <div class="row">

                    <div class="col-md-12">';
    if ($dados && $GLOBALS['tem_modulo_enderecos'] == 1)
	{

        if (isset($_GET['id_endereco']))
		{
            $idEndereco = intval($_GET['id_endereco']);
            if ($idEndereco > 0)
			{
                if (isset($_GET['apagar']))
				{
                    //obter a pagina de apagar
                    $html .= showFormLivroEnderecos($idEndereco, 1, $dados);
                }
				else
				{
                    //obter a pagina de edicao
                    $html .= showFormLivroEnderecos($idEndereco, 0, $dados);
                }
            }
            else
			{
                $html .= showFormLivroEnderecos(0, 0, $dados);
            }
        }
		else
		{
            //obter a pagina de listagem
            $html .= showListLivroEnderecos($dados);
            $html .= showFormLivroEnderecos(0, 0, $dados);
        }
    }

    $html.='<br> <br>
                    </div>

                </div>
            </div>

        </div>';

    return $html;
}


function showFormLivroEnderecos($idEndereco = 0, $apagar = 0, $dados=array())
{
    $db_link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs_paises = new Dataobj();
    // $dados = cliente_logado();

   	if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], 'admin/clientes/')) $action = 'pagina.php?ID='.intval($_GET['ID']).'&tab=1&show_carteira=1&id_endereco=' . $idEndereco;
	else $action = seo('pages.php?page_id=' . $GLOBALS['registo_page_id']) . '?show_carteira=1&id_endereco=' . $idEndereco;

    if(isset($_GET['apagar']))
    {
        $action .= '&apagar=1';
    }

	if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], 'admin/clientes/')) $action_back = 'pagina.php?ID='.intval($_GET['ID']).'&tab=1&show_carteira=1';
	else $action_back = seo('pages.php?page_id=' . $GLOBALS['registo_page_id']) . '?show_carteira=1';

	if(isset($_GET['show_carteira']) && isset($_GET['id_endereco']) && isset($_GET['apagar']) && intval($_GET['show_carteira']) == 1 && intval($_GET['id_endereco']) > 0 && intval($_GET['apagar']) == 1) $html = '<h3 class="text-left">Apagar endereço</h3>';
	elseif(isset($_GET['show_carteira']) && isset($_GET['id_endereco']) && intval($_GET['show_carteira']) == 1 && intval($_GET['id_endereco']) > 0) $html = '<h3 class="text-left">Alterar endereço</h3>';
	elseif(isset($_GET['show_carteira']) && intval($_GET['show_carteira']) == 1) $html = '<h3 class="text-left">Criar novo endereço</h3>';


	$html .= '<div class="row">';
    $html .= '<div class="col-md-12">';
    $html .= '<script type="text/javascript">';
    $html .= "function validarEndereco() {
        var cor = '#ffffe5';
        var cor2 = '#FFFFFF';
        var campos_obrigatorios;
        campos_obrigatorios = new Array('m_nome', 'm_apelido', 'm_morada', 'm_telefone', 'm_codigo_postal', 'm_cidade', 'm_pais');

        var campos_preenchidos;
        var i = 0;
        while (i < campos_obrigatorios.length) {
            $('input[name=\"' + campos_obrigatorios[i] + '\"]').css('background-color', cor2);
            i = i + 1;
        }
        i = 0;
        while (i < campos_obrigatorios.length) {
            if (document.forms['enderecoform'].elements[campos_obrigatorios[i]].value == \"\") {
                campos_preenchidos = 1;
                $('input[name=\"' + campos_obrigatorios[i] + '\"]').css('background-color', cor);
            }
            i = i + 1;
        }
        if (campos_preenchidos == 1) {
            Apprise('" . getLinguas('key_camposobr',$GLOBALS['site_lang']) . "');
            return false;
        }
        return true;
    }";
    $html .= '</script>';
    $html .= '<form class="customer-address-form" method="post" onsubmit="return validarEndereco();" name="enderecoform" action="' . $action . '">';
    $titulo = 'ADICIONAR NOVO ENDEREÇO';
    $nomeBtn = 'ADICIONAR ENDEREÇO';
    $showForm = 0;
    $nome = '';
    $apelido = '';
    $designacao = '';
    $morada = '';
    $telefone = '';
    $codigo_postal = '';
    $cidade = '';
    $contribuinte = '';
    $pais = 165;

    if ($idEndereco == 0) {

        $nome = isset($_POST['m_nome']) ? $_POST['m_nome'] : '';
        $apelido = isset($_POST['m_apelido']) ? $_POST['m_apelido'] : '';
        // $designacao = isset($_POST['m_designacao']) ? $_POST['m_designacao'] : '';
        $morada = isset($_POST['m_morada']) ? $_POST['m_morada'] : '';
        $telefone = isset($_POST['m_telefone']) ? $_POST['m_telefone'] : '';
        $codigo_postal = isset($_POST['m_codigo_postal']) ? $_POST['m_codigo_postal'] : '';
        $cidade = isset($_POST['m_cidade']) ? $_POST['m_cidade'] : '';
        $contribuinte = isset($_POST['m_contribuinte']) ? $_POST['m_contribuinte'] : '';
        $pais = isset($_POST['m_pais']) ? $_POST['m_pais'] : 165;
		$pais = normalizar_pais_codigo_postal($pais, $codigo_postal);

        if (
            isset($_POST['m_nome']) && $_POST['m_nome'] != '' &&
            isset($_POST['m_apelido']) && $_POST['m_apelido'] != '' &&
            // isset($_POST['m_designacao']) && $_POST['m_designacao'] != '' &&
            isset($_POST['m_morada']) && $_POST['m_morada'] != '' &&
            isset($_POST['m_telefone']) && $_POST['m_telefone'] != '' &&
            isset($_POST['m_codigo_postal']) && $_POST['m_codigo_postal'] != '' &&
            isset($_POST['m_cidade']) && $_POST['m_cidade'] != '' &&
            //isset($_POST['m_contribuinte']) && $_POST['m_contribuinte'] != '' &&
            isset($_POST['m_pais']) && $_POST['m_pais'] > 0
        ) {
            $sql = "INSERT INTO clientes_enderecos(ID_Cliente, Nome, Apelido, Designacao, Morada, Codigo_Postal, Cidade, Pais, Telefone, Nif) VALUES ('{$dados['cli_id']}', '$nome', '$apelido', '$designacao', '$morada', '$codigo_postal', '$cidade', '$pais', '$telefone', '$contribuinte')";
            Runquery($db_link, $GLOBALS['DB_name'], $sql);

            $showForm = 2;
        } else {
            $showForm = 1;
        }
    } else {
        $rs = getEnderecos($dados['cli_id'], 1, $idEndereco);
        if (!$rs->EOF()) {

            $nome = isset($_POST['m_nome']) ? $_POST['m_nome'] : $rs->db_data['Nome'];
            $apelido = isset($_POST['m_apelido']) ? $_POST['m_apelido'] : $rs->db_data['Apelido'];
            $designacao = isset($_POST['m_designacao']) ? $_POST['m_designacao'] : $rs->db_data['Designacao'];
            $morada = isset($_POST['m_morada']) ? $_POST['m_morada'] : $rs->db_data['Morada'];
            $telefone = isset($_POST['m_telefone']) ? $_POST['m_telefone'] : $rs->db_data['Telefone'];
            $codigo_postal = isset($_POST['m_codigo_postal']) ? $_POST['m_codigo_postal'] : $rs->db_data['Codigo_Postal'];
            $cidade = isset($_POST['m_cidade']) ? $_POST['m_cidade'] : $rs->db_data['Cidade'];
            $contribuinte = isset($_POST['m_contribuinte']) ? $_POST['m_contribuinte'] : $rs->db_data['Nif'];
            $pais = isset($_POST['m_pais']) ? $_POST['m_pais'] : $rs->db_data['Pais'];
			$pais = normalizar_pais_codigo_postal($pais, $codigo_postal);

            if ($apagar == 1) {
                $titulo = 'APAGAR ENDEREÇO';
                $nomeBtn = 'APAGAR';
            } else {
                $titulo = 'EDITAR ENDEREÇO';
                $nomeBtn = 'ALTERAR';
            }

            if (
                isset($_POST['m_nome']) && $_POST['m_nome'] != '' &&
                isset($_POST['m_apelido']) && $_POST['m_apelido'] != '' &&
                //isset($_POST['m_designacao']) && $_POST['m_designacao'] != '' &&
                isset($_POST['m_morada']) && $_POST['m_morada'] != '' &&
                isset($_POST['m_telefone']) && $_POST['m_telefone'] != '' &&
                isset($_POST['m_codigo_postal']) && $_POST['m_codigo_postal'] != '' &&
                isset($_POST['m_cidade']) && $_POST['m_cidade'] != '' &&
                //isset($_POST['m_contribuinte']) && $_POST['m_contribuinte'] != '' &&
                isset($_POST['m_pais']) && $_POST['m_pais'] > 0
            ) {
                if ($apagar == 1) {
                    $sql = "DELETE FROM clientes_enderecos WHERE ID_Cliente='{$dados['cli_id']}' AND ID='$idEndereco'";
                    Runquery($db_link, $GLOBALS['DB_name'], $sql);
                    $showForm = 2;
                } else {

                    $sql = "UPDATE clientes_enderecos SET ID_Cliente='{$dados['cli_id']}', Nome='$nome', Apelido='$apelido', Nif='$contribuinte', Designacao='$designacao', Morada='$morada', Codigo_Postal='$codigo_postal', Cidade='$cidade', Pais='$pais', Telefone='$telefone' WHERE ID='$idEndereco'";
                    Runquery($db_link, $GLOBALS['DB_name'], $sql);

                    /*$rs3 = getEnderecos($dados['cli_id'], 1);

                    if ($res && $rs3->db_data['ID'] == $idEndereco) {
                        $sql = "UPDATE clientes SET Empresa='$designacao', Morada='$morada', Codigo_Postal='$codigo_postal', Cidade='$cidade', Pais='$pais', Telefone='$telefone' WHERE ID='{$dados['cli_id']}'";
                        Runquery($db_link, $GLOBALS['DB_name'], $sql);
                    }*/
                    $showForm = 2;
                }
            } else {
                $showForm = 1;
            }
        }
        $rs->db_close();
    }

    if ($showForm == 0)
	{
        $html .= '<div class="row">';
        $html .= '<div class="col-md-12">Endereço inexistente<br><br></div>';
        $html .= '<div class="col-md-12">';
        $html .= ' <div class="form-group text-center"><input type="button" value="&lt; VOLTAR" onclick="window.open(\'' . seo('pages.php?page_id=' . $GLOBALS['registo_page_id']) . '?show_carteira=1\',\'_self\')" class="button3"></div>';
        $html .= '</div>';
        $html .= '</div>';
    }
	elseif ($showForm == 1)
	{

        $html .= '<div class="subtitulo_d hidden">' . $titulo . '</div>';

        $html .= '<div class="row">';

        $html .= '<div class="col-md-6">';
        $html .= '<div class="form-group"><label for="m_nome">'.getLinguas('key_nome').' <span class="mandatory">*</span></label>';
        $html .= '<input type="text" class="form-control" id="m_nome" name="m_nome" value="' . $nome . '">';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-6">';
        $html .= '<div class="form-group"><label for="m_apelido">'.getLinguas('key_apelido').' <span class="mandatory">*</span></label>';
        $html .= '<input type="text" class="form-control" id="m_apelido" name="m_apelido" value="' . $apelido . '">';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-12 hidden">';
        $html .= '<div class="form-group"><label for="m_designacao">'.getLinguas('key_empresa').' <span class="mandatory">*</span></label>';
        $html .= '<input type="text" class="form-control" id="m_designacao" name="m_designacao" value="' . $designacao . '">';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-12">';
        $html .= '<div class="form-group"><label for="m_morada">'.getLinguas('key_morada').' <span class="mandatory">*</span></label>';
        $html .= '<input type="text"class="form-control" id="m_morada" name="m_morada" value="' . $morada . '">';
        $html .= '</div>';
        $html .= '</div>';



        $html .= '<div class="col-md-6">';
        $html .= '<div class="form-group"><label for="m_cidade">'.getLinguas('key_cidade').' <span class="mandatory">*</span></label>';
        $html .= '<input type="text" class="form-control" id="m_cidade" name="m_cidade" value="' . $cidade . '">';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-6"><label for="m_codigo_postal">'.getLinguas('key_codpos').' <span class="mandatory">*</span></label>';
        $html .= '<div class="form-group">';
        $html .= '<input type="text" class="form-control" id="m_codigo_postal" name="m_codigo_postal" value="' . $codigo_postal . '">';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-6">';
        $html .= '<div class="form-group"><label for="m_pais">'.getLinguas('key_pais').' <span class="mandatory">*</span></label>';
        $html .= '<select class="form-control" name="m_pais" id="m_pais" data-live-search="true">';
        $sql = "SELECT c.zone_id,czl.zone_name FROM country_zones AS c INNER JOIN country_zones_lang AS czl ON c.zone_id=czl.zone_id WHERE czl.zone_lang='{$GLOBALS['site_lang']}' AND c.zone_visible=1 ORDER BY czl.zone_name ASC";
        $rs_paises->db_open($db_link, $GLOBALS['DB_name'], $sql);
        while (!$rs_paises->EOF()) {
            $zone_name = $rs_paises->db_data['zone_name'];
            $zone_id = $rs_paises->db_data['zone_id'];
            $html .= '<option value="' . $zone_id . '" ';
            if ($pais == $zone_id) {
                $html .= 'selected="selected"';
            }
            $html .= '>' . $zone_name . '</option>';

            $rs_paises->db_next();
        }
        $rs_paises->db_close();
        $html .= '</select>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-6">';
        $html .= '<div class="form-group"><label for="m_contribuinte">'.getLinguas('key_nif').' <span class="mandatory"></span></label>';
        $html .= '<input type="text" class="form-control" id="m_contribuinte" name="m_contribuinte" value="' . $contribuinte . '">';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="col-md-12">';
        $html .= '<div class="form-group"><label for="m_telefone">'.getLinguas('key_tel').' <span class="mandatory">*</span></label>';
        $html .= '<input type="text" class="form-control" id="m_telefone" name="m_telefone" value="' . $telefone . '">';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';

		if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], 'admin/clientes/'))
		{

			$html .= ' <div class="form-group text-center"><input type="submit" value="' . $nomeBtn . '" class="button3"></div>';
			if(isset($_GET['show_carteira']))$html .= ' <div class="form-group text-center"><input type="button" value="VOLTAR À LISTAGEM DE MORADAS" class="btn btn-dotb" onclick="window.open(\'pagina.php?ID='.intval($_GET['ID']).'&tab=1\',\'_self\')"></div>';
		}
		else
		{

			$html .= ' <div class="form-group text-center"><input type="button" value="VOLTAR" onclick="window.open(\''.$action_back. '\',\'_self\')" class="button3" style="margin-right:5px"><input type="submit" value="' . $nomeBtn . '" class="button3"></div>';
		}


    } else {
       	if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], 'admin/clientes/')) $html .= '<script type="text/javascript">window.open(\'pagina.php?ID='.intval($_GET['ID']).'&tab=1\',\'_self\');</script>';
		else $html .= '<script type="text/javascript">window.open(\'' . seo('pages.php?page_id=' . $GLOBALS['registo_page_id']) . '?show_carteira=1\',\'_self\');</script>';
    }


    $html .= '</form>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

function showListLivroEnderecos($dados)
{
    //$dados = cliente_logado();

    $html = '<h3 class="text-left">Endereços</h3>';

    $rs = getEnderecos($dados['cli_id'], 2);
    if (!$rs->EOF())
	{
        $html .= '<ul class="list-enderecos">';
        while (!$rs->EOF())
		{

			$pais = country_name($rs->db_data['Pais']);

			// SE ESTIVER NO ADMIN
			if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], 'admin/clientes/'))
			{
				$html .= '<li style="border-bottom:#333 1px solid;margin-bottom:10px">';

				$html .= '<div style="float:left;padding:10px;width:50%;box-sizing:border-box;font-size:15px">';
				$html .= "{$rs->db_data['Nome']} {$rs->db_data['Apelido']}<br>{$rs->db_data['Morada']}<br>{$rs->db_data['Codigo_Postal']}, {$rs->db_data['Cidade']}<br>NIF: {$rs->db_data['Nif']}<br>TEL: {$rs->db_data['Telefone']}<br><br>";
				$html .= '</div>';
				$html .= '<div style="float:left;padding:10px;width:50%;box-sizing:border-box">';

				$html .= '<a href="pagina.php?ID='.intval($_GET['ID']).'&tab=1&show_carteira=1&id_endereco=' . $rs->db_data['ID'] . '" class="button3" style="color:#FFF;margin-right:2px">Editar</a>';
				$html .= '<a href="pagina.php?ID='.intval($_GET['ID']).'&tab=1&show_carteira=1&id_endereco=' . $rs->db_data['ID'] . '&apagar=1" class="button3" style="color:#FFF">Eliminar</a>';

				$html .= '</div><div style="clear:both"></div>';

				$html .= '</li>';
			}
			else
			{
				$html .= '<li style="border-bottom:#c0c0c0 1px solid;margin-bottom:10px">';
				$html .= '<div class="row">';
				$html .= '<div class="col-sm-7">';
				$html .= "{$rs->db_data['Nome']} {$rs->db_data['Apelido']}<br>{$rs->db_data['Morada']}<br>{$rs->db_data['Codigo_Postal']}, {$rs->db_data['Cidade']}<br>NIF: {$rs->db_data['Nif']}<br>TEL: {$rs->db_data['Telefone']}<br><br>";
				$html .= '</div>';
				$html .= '<div class="col-sm-5 text-right">';

				$html .= '<a href="' . seo('pages.php?page_id=' . $GLOBALS['registo_page_id']) . '?show_carteira=1&id_endereco=' . $rs->db_data['ID'] . '" class="button3" style="color:#FFF;margin-right:2px">Editar</a>';
				$html .= '<a href="' . seo('pages.php?page_id=' . $GLOBALS['registo_page_id']) . '?show_carteira=1&id_endereco=' . $rs->db_data['ID'] . '&apagar=1" class="button3" style="color:#FFF">Eliminar</a>';

				$html .= '</div>';
				$html .= '</div>';
				$html .= '</li>';
			}
            $rs->db_next();
        }
        $html .= '</ul>';
    }
    $rs->db_close();

	if(isset($_SERVER['REQUEST_URI']) && substr_count($_SERVER['REQUEST_URI'], 'admin/clientes/'))  $html .= '<div style="clear:both"></div><br>';

    return $html;
}


function personal_header()
{
	if($_GET['popup'])return '<div style="width:100%;height:5px"></div>';
	$logotipo =push_confs('LOGOTIPO_PRINCIPAL');
    ?>
	<h1 class="d-none"><?=$GLOBALS['site_title']?></h1>
        <!-- Start of Header -->
        <header class="header">
            <div class="header-top">
                <div class="container-fluid">
                     <div class="header-left mr-4">
                            <div class="dados-contacto mr-10" style="margin-top: -4rem;">
                                <span style="font-size:12px">
                                    <svg class="svg-inline--fa fa-truck fa-w-20" aria-hidden="true" focusable="false" data-prefix="fa" data-icon="truck" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512" data-fa-i2svg="" style="width: 15px;">
                                        <path fill="currentColor" d="M624 352h-16V243.9c0-12.7-5.1-24.9-14.1-33.9L494 110.1c-9-9-21.2-14.1-33.9-14.1H416V48c0-26.5-21.5-48-48-48H48C21.5 0 0 21.5 0 48v320c0 26.5 21.5 48 48 48h16c0 53 43 96 96 96s96-43 96-96h128c0 53 43 96 96 96s96-43 96-96h48c8.8 0 16-7.2 16-16v-32c0-8.8-7.2-16-16-16zM160 464c-26.5 0-48-21.5-48-48s21.5-48 48-48 48 21.5 48 48-21.5 48-48 48zm320 0c-26.5 0-48-21.5-48-48s21.5-48 48-48 48 21.5 48 48-21.5 48-48 48zm80-208H416V144h44.1l99.9 99.9V256z"></path>
                                    </svg>
                                    Portes grátis para Portugal a partir de <b>115€</b>. Açores e Madeira, portes sob consulta
                                </span>
                            </div>
                            <div  class="d-flex mr-10 mr-lg-6">
                            	<div>
                                	<img src="<?=$GLOBALS['site_http_url']?>layout/<?= PROJETO ?>/images/contactos.svg" style="width: 33px;height: 33px; margin-top: 15px; margin-right: 20px;"/>
                            	</div>
                            	<div>
	                                <div class="d-md-show font-size-normal"><a href="tel:+351919156956">+351 919156956</a></div>
	                                <div class="d-md-show">Chamada para rede móvel nacional</div>
	                                <div class="d-md-show font-size-normal"><a href="mailto:info@2repair.pt">info@2repair.pt</a></div>
                            	</div>
                            </div>
                            <div  class="d-flex mr-10 mr-lg-6">
                            	<div>
                                	<img src="<?=$GLOBALS['site_http_url']?>layout/<?= PROJETO ?>/images/horario.svg" style="width: 33px;height: 33px; margin: 9px; margin-right: 20px;"/>
                            	</div>
                            	<div>
	                                <div class="d-md-show font-size-normal">2ª a 6ª: 10h00 - 13h | 14h00 - 18h00</div>
	                                <div class="d-md-show font-size-normal">Sábado: Encerrado</div>
                            	</div>
                            </div>
                    </div> 
                    <div class="header-right pr-0">
                    	<? /*
                        <div class="dropdown">
                            <a href="#currency">USD</a>
                            <div class="dropdown-box">
                                <a href="#USD">USD</a>
                                <a href="#EUR">EUR</a>
                            </div>
                        </div> 
                         */?>
                        <div class="dropdown"><?=show_linguas_institucional()?></div>
                        <? /*
                        <!-- <span class="divider d-lg-show"></span> -->
                        <!-- <a href="blog.html" class="d-lg-show"><?=getLinguas('key_blog')?></a> -->
                        <!-- <a href="p5-registo-utilizador-pt?registar=2" class="d-lg-show"><?=getLinguas('key_vendor')?></a> -->
                        <a href="<?=seo('pages.php?page_id=8')?>" class="d-lg-show"><?=getLinguas('key_contactus')?></a>
                        */?>
                        <?php

                        	$dados_cliente=cliente_logado();
                        	if(!$dados_cliente) //Se nao estiver logado
							{?>
								<a href="<?=SITE_HTTP_URL?>ajax/ajax_login.php" class="d-lg-show login sign-in"><i class="w-icon-account mr-1"></i><?=getLinguas('key_signin')?></a>
		                        <span class="delimiter d-lg-show bg-">/</span>
		                        <a href="<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>?registar=1" class="ml-0"><?=getLinguas('key_registar')?></a><?
							}
							else
							{
								?><a href="<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>" title="<?=getLinguas('key_reserved_area')?>"><img style="width:15px;height:15px" src="layout/<?=PROJETO?>/images/login.svg"><br><?=getLinguas('key_reserved_area')?></a><span></span></a>
		                        <span class="delimiter d-lg-show bg-">/</span>
		                        <a href="<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>?logout=1" title="<?=getLinguas('key_logout')?>"><i class="fas fa-sign-out-alt" style="font-size:20px" aria-hidden="true"></i> <span></span></a>
								<?
							}
							
							$search_token = gerarCSFRToken(100, 'search_token');
                         ?>
                    </div>
                </div>
            </div>
            <!-- End of Header Top -->
            <div class="header-middle">
                <div class="container-fluid">
                    <div class="header-left mr-md-4">
                        <a href="#" class="mobile-menu-toggle  w-icon-hamburger"></a>
                        <a href="index.php" class="logo ml-lg-0"><img src="<?=$logotipo?>" alt="<?=$site_title?>" width="180" ></a>
                        <script>
                            function validarPesquisa() {
                                if ($.trim($("#search_query_top").val()) != "") return true;
                                else
                                {
                                    Apprise("O campo de pesquisa encontra-se vazio.");
                                    return false;
                                }
                            }
                            function validarPesquisaMobile() {
                                if ($.trim($("#search_query_top_mobile").val()) != "") return true;
                                else
                                {
                                    Apprise("O campo de pesquisa encontra-se vazio.");
                                    return false;
                                }
                            }
                        </script>                       
					   <form class="header-search hs-expanded hs-round d-none d-md-flex input-wrapper 1234" name="pesquisa" id="searchbox" action="<?php echo seo('pages.php?page_id='.$GLOBALS['pesquisa_page_id']) ?>" method="GET" onsubmit="return validarPesquisa()">
                        	<input type="hidden" name="token" value="<?php echo $search_token; ?>"/>
                            <div class="select-box">
                                <select id="category" name="category" class="pb-0">
                                    <option value=""><?=getLinguas('key_fileiras')?></option>
                                    <?
                                    	function familias_na_pesquisa()
                                    	{
											global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
											$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
											$rs=new Dataobj; 
											$rs2=new Dataobj;
											$sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
													WHERE pf.visivel=1 AND pf.Destaque=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
													ORDER BY pf.Ordem ASC';
											$rs->db_open($db_link,$DB_name,$sql);
											if(!$rs->EOF())
											{
												while(!$rs->EOF())
												{
													$IDb = $rs->db_data['ID'];
													$Cabecalho = $rs->db_data['Cabecalho'];													
													?><option value="<?=$IDb?>"><?=$Cabecalho?></option><?
													$rs->db_next();
												}
											}
											$rs->db_close();
                                    	}
                                    	familias_na_pesquisa();
                                    ?>
                                </select>
                            </div>
                            <div class="search-model-field">
                                <input type="text" class="form-control" id="search_query_top" name="pesquisa" placeholder="Pesquisar por modelo ou part number" aria-label="Pesquisar por modelo ou part number" aria-describedby="search-model-example" aria-controls="search_hinters" aria-expanded="false" onkeyup="showHintsSearch();" autocomplete="off" required />
                                <small id="search-model-example" class="search-model-example">Ex.: HP 15-P ou ASUS X555UA</small>
                            </div>
                            <button class="btn btn-search" onclick="$('#searchbox').submit()" type="submit"><i class="w-icon-search"></i>
                            </button>
                        	<div id="search_hinters" class="search_hinters"></div>
                        </form>
                    </div>
					
                    <div class="header-right ml-4">
                    	<?

                    		$tem_chat=1;
                    		$mostra_tel=0;
                    		$mostra_agendar_recolha=1;

                    		if($mostra_tel==1)
                    		{
	                    		?>
		                        <div class="header-call d-xs-show d-lg-flex align-items-center">
		                            <a href="tel:919156956" class="w-icon-call"></a>
		                            <div class="call-info d-lg-show">
                                        <? /*
		                                <h4 class="chat font-weight-normal font-size-md text-normal text-light mb-0">
		                                    <a href="mailto:#">Live Chat
		                                        <span class="ls-normal">or :</span>
		                                    </a>
		                                </h4>
                                        */ ?>
		                                <a href="tel:919156956" class="phone-number font-weight-bolder ls-50">919156956</a>
		                            </div>
		                        </div>
		                        <?
	                    	}

                    		if($mostra_agendar_recolha==1)
                    		{
	                    		?>
		                        <div class="header-call d-xs-show d-lg-flex align-items-center">
								    <div class="d-lg-show" style="display: flex; gap: 15px; align-items: center;">
								        <div onclick="window.location.href='<?=seo('https://www.2repair.pt/p5-registo-utilizador-pt?nova_reparacao=1')?>';"                                         
								             style="cursor: pointer; display: flex; align-items: center; gap: 8px;">
								              <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="white" viewBox="0 0 24 24">
									               <path d="M17 3h-3.18C13.4 1.84 12.3 1 11 1s-2.4.84-2.82 2H5c-1.1 0-2 .9-2 
									                        2v16c0 1.1.9 2 2 2h14c1.1 0 2-.9 
									                        2-2V5c0-1.1-.9-2-2-2zm-6-1c.55 0 1 .45 1 
									                        1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm6 
									                        18H7v-2h10v2zm0-4H7v-2h10v2zm0-4H7V10h10v2z"/>
									           </svg>
								            <span class="chat font-size-big font-weight-bolder text-normal text-white mb-0" style="font-size:14px !important;">
								                CRIAR/CONSULTAR<br>REPARAÇÃO
								            </span>
								        </div>
								        <?php if ($dados_cliente) { ?>
								        <div onclick="window.location.href='<?=seo('https://www.2repair.pt/p5-registo-utilizador-pt?show_reparacoes=1')?>';" 
								             style="cursor: pointer; display: flex; align-items: center; gap: 8px;">
								           <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="white" viewBox="0 0 24 24">
							                    <path d="M19 4h-1V2h-2v2H8V2H6v2H5C3.897 4 3 4.897 3 6v14c0 1.103.897 2 2 2h14c1.103 0 2-.897 2-2V6c0-1.103-.897-2-2-2zM5 20V9h14l.002 11H5z"/>
							                    <path d="M10 13l-2 2 4 4 8-8-2-2-6 6z"/>
							                </svg>
								            <span class="chat font-size-big font-weight-bolder text-normal text-white mb-0" style="font-size:14px !important;">
								                AGENDAR<br>RECOLHA
								            </span>
								        </div>
								        <?php } ?>

								    </div>
								</div>

		                        <?
	                    	}
                        
                        ?>

                        
                        <a class="compare label-down link whatsapp-icon" href="https://wa.me/919156956" target="_blank">
						    <img src="<?=$GLOBALS['site_http_url']?>layout/<?= PROJETO ?>/images/whatsapp_v.svg" alt="WhatsApp" class="whatsapp-img" />
						</a>

                        
                        <? /* <a class="compare label-down link d-xs-show" href="compare.html"><i class="w-icon-compare"></i></a> 
                        
                        <a class="wishlist label-down link d-xs-show" href="wishlist.html"><i class="w-icon-heart"></i></a> */ ?>
                        
                        <div class="dropdown cart-dropdown cart-offcanvas d-flex mr-0 mr-lg-2">
                            <div class="cart-overlay"></div>
                            <a href="#" class="cart-toggle label-down link"> <?php carrinho_apenas_icon(); ?></a>                            
                        </div>
                    </div>
                </div>
            </div>
            <!-- End of Header Middle -->
            <div class="header-bottom sticky-content fix-top sticky-header has-dropdown" style="display:none;">
                <div class="container-fluid">
                    <div class="inner-wrap">
                        <div class="header-left">     
                            
                                    
                            <nav class="main-nav ml-0">
                                <ul class="menu"><? cria_menu(1); ?></ul>
                            </nav>
                        </div>
                        <? /*
                        <div class="header-right pr-0">
                        	<?
                        		if($_GET['page_id'] == $GLOBALS['destaque_page_id']) $tipo_catalogo='destaque';
								elseif($_GET['page_id'] == $GLOBALS['outlet_page_id']) $tipo_catalogo='outlet';
								elseif($_GET['page_id'] == $GLOBALS['promocao_page_id']) $tipo_catalogo='promocao';
								elseif($_GET['page_id'] == $GLOBALS['novidade_page_id']) $tipo_catalogo='novidade';
								elseif($_GET['page_id'] == $GLOBALS['dodia_page_id']) $tipo_catalogo='dodia';

								$p_seo = seo('pages.php?page_id='.$GLOBALS['outlet_page_id']);
								$p_seo2 = seo('pages.php?page_id='.$GLOBALS['promocao_page_id']);
                        	?>
                             <a href="<?=$p_seo?>">
                                <i class="w-icon-lightning mt-0"></i>
                                <span>Oportunidades</span>
                            </a>
                            <a href="<?=$p_seo?>">
                                <i class="w-icon-sale"></i>
                                <span>Produtos em promoção</span>
                            </a>
                        </div> 
                        */ ?>
                    </div>
                   
                </div>
            </div>
            <?php /*
            <div class="header-bottom">
                <div class="container-fluid">
                    <div class="inner-wrap">
                        <ul class="menu horizontal-menu category-menu">
                           <?
                            function familias_no_menu_new(){
                                global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
                                $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
                                $rs=new Dataobj; 
                                $rs2=new Dataobj;
                                // $sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
                                //         WHERE pf.visivel=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
                                //         AND pf.ID_ORG=1
                                //         ORDER BY pf.Ordem ASC limit 0,20';

                                $sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
                                        WHERE pf.visivel=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
                                        ORDER BY pf.Ordem ASC limit 0,20';

                                $rs->db_open($db_link,$DB_name,$sql);
                                if(!$rs->EOF()){
                                    while(!$rs->EOF()){
                                        $IDb = $rs->db_data['ID'];
                                        $img_ext = $rs->db_data['img_ext'];
                                        $Cabecalho = $rs->db_data['Cabecalho'];
                                        $img_src = '';
                                        if(file_exists('files/products_families/'.$IDb.'_2.'.$img_ext) && $img_ext!='') $img_src = 'files/products_families/'.$IDb.'_2.'.$img_ext.'';

                                        //$p_seo = "#"; //seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);

                                        $p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);
                                        ?>
                                        <li class="">
                                            <a href="<?=$p_seo?>"><?=$Cabecalho?></a>
                                        </li>
                                        <?
                                        $rs->db_next();
                                    }
                                }
                                $rs->db_close();
                            }

                            // familias_no_menu_new();   
                            ?>

                            <nav class="main-nav ml-0" style="margin: 0 auto !important;">
                                <ul class="menu"><? cria_menu(245);?></ul>
                            </nav>
                        </ul>
                    </div>
                    <!-- End of Horizontal Menu -->
                </div>
            </div>
            */ ?>
            <div class="menu_header_bottom">
                <div class="container-fluid">
                    <nav class="main-nav ml-0" style="margin: 0 auto !important;">
                        <ul class="menu"><? cria_menu(245);?></ul>
                    </nav>
                </div>
            </div>
            <div class="menu_header_bottom2">
                <div class="container-fluid">
                    <nav class="main-nav ml-0" style="margin: 0 auto !important;">
                        <ul class="menu"><? cria_menu(289);?></ul>
                    </nav>
                </div>
            </div>
            <div class="mobile-search-wrapper d-block d-md-none p-3">
			    <form class="input-wrapper" name="pesquisa_mobile" id="searchbox_mobile" action="<?=seo('pages.php?page_id='.$GLOBALS['pesquisa_page_id'])?>" method="GET" onsubmit="return validarPesquisaMobile()">
			        <input type="hidden" name="token" value="<?=gerarCSFRToken(100, 'search_token'); ?>" />

			        <div class="select-box mb-2">
			            <select id="category_mobile" name="category" class="form-control">
			                <option value=""><?=getLinguas('key_fileiras')?></option>
			                <? familias_na_pesquisa(); ?>
			            </select>
			        </div>

			        <div class="search-model-field">
			            <input type="text" class="form-control mb-2" id="search_query_top_mobile" name="pesquisa" placeholder="Pesquisar por modelo ou part number" aria-label="Pesquisar por modelo ou part number" aria-describedby="search-model-example-mobile" aria-controls="search_hinters_mobile" aria-expanded="false" autocomplete="off" required />
			            <small id="search-model-example-mobile" class="search-model-example">Ex.: HP 15-P ou ASUS X555UA</small>
			            <div id="search_hinters_mobile" class="search_hinters" aria-live="polite"></div>
			        </div>

			        <button class="btn btn-primary w-100" type="submit" aria-label="Pesquisar">
			            <i class="w-icon-search"></i> <?=getLinguas('key_pesquisar')?>
			        </button>
			        
			    </form>
			</div>

            <br>
        </header><?
}
function show_categorias_destaque()
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj; 
	$rs2=new Dataobj;
	$sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
			WHERE pf.visivel=1 AND pf.Destaque2=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
			ORDER BY pf.Ordem ASC ';

	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		while(!$rs->EOF())
		{
			$IDb = $rs->db_data['ID'];
			$img_ext = $rs->db_data['img2_ext'];
			$Cabecalho = $rs->db_data['Cabecalho'];
			$img_src = '';
			if(file_exists('files/products_families/'.$IDb.'_2.'.$img_ext) && $img_ext!='') $img_src = 'files/products_families/'.$IDb.'_2.'.$img_ext.'';

			$p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);


			?>
			<div class="swiper-slide category category-ellipse">
                <figure class="category-media">
                    <a href="<?=$p_seo?>">
                        <img src="<?=$img_src?>" alt="<?=$Cabecalho?>" width="190" height="190" style="background-color: #C1C6CC;" />
                    </a>
                </figure>
                <div class="category-content">
                    <h4 class="category-name">
                        <a href="<?=$p_seo?>"><?=$Cabecalho?></a>
                    </h4>
                </div>
            </div>
			<?

			$rs->db_next();
		}
	}
	$rs->db_close();
}

function show_categorias_destaque2()
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj; 
	$rs2=new Dataobj;
	$sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
			WHERE pf.visivel=1 AND pf.Destaque2=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
			ORDER BY pf.Ordem ASC ';

	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		while(!$rs->EOF())
		{
			$IDb = $rs->db_data['ID'];
			$img_ext = $rs->db_data['img2_ext'];
			$Cabecalho = $rs->db_data['Cabecalho'];
			$img_src = '';
			if(file_exists('files/products_families/'.$IDb.'_2.'.$img_ext) && $img_ext!='') $img_src = 'files/products_families/'.$IDb.'_2.'.$img_ext.'';

			$p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);


			?>
            <div class="swiper-slide product-wrap">
                <div class="categoria_home">
                    <figure class="category-media">
                        <a href="<?=$p_seo?>">
                            <img src="<?=$img_src?>" alt="<?=$Cabecalho?>" width="190" height="190" style="background-color: #C1C6CC;display: block;width: 100%;height: auto;margin-left: auto;margin-right: auto;max-width: 125px;/*border-radius: 50%;*/overflow: hidden;border: 0px solid #fff;transition: box-shadow 0.1s,border-width 0.1s;" />
                        </a>
                    </figure>
                    <div class="category-content" style="text-align: center;">
                        <h4 class="category-name">
                            <a href="<?=$p_seo?>" style="color: inherit;"><?=$Cabecalho?></a>
                        </h4>
                    </div>
                </div>
            </div>
            <? /*
            <div class="col-md-1">
            <figure class="category-media">
                    <a href="<?=$p_seo?>">
                        <img src="<?=$img_src?>" alt="<?=$Cabecalho?>" width="190" height="190" style="background-color: #C1C6CC;display: block;width: 100%;height: auto;margin-left: auto;margin-right: auto;max-width: 125px;border-radius: 50%;overflow: hidden;border: 0px solid #fff;transition: box-shadow 0.1s,border-width 0.1s;" />
                    </a>
                </figure>
                <div class="category-content" style="text-align: center;">
                    <h4 class="category-name">
                        <a href="<?=$p_seo?>" style="color: inherit;"><?=$Cabecalho?></a>
                    </h4>
                </div>
            </div>			
			<?*/

			$rs->db_next();
		}
	}
	$rs->db_close();
}

function mostrar_todas_fileiras()
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj; 
	$rs2=new Dataobj;
	$sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
			WHERE pf.visivel=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
			AND pf.ID_ORG=1
			ORDER BY pf.Ordem ASC ';

	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		echo '<div class="titulo_d">'.getLinguas('key_vertodascategorias').'</div>';
		while(!$rs->EOF())
		{
			$IDb = $rs->db_data['ID'];
			$img_ext = $rs->db_data['img2_ext'];
			$Cabecalho = $rs->db_data['Cabecalho'];
			$img_src = '';
			if(file_exists('files/products_families/'.$IDb.'_2.'.$img_ext) && $img_ext!='') $img_src = 'files/products_families/'.$IDb.'_2.'.$img_ext.'';

			$p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);


			?>
			<div class="swiper-slide category category-ellipse" style="height:220px;max-width:150px;float:left;padding:10px">
                <figure class="category-media">
                    <a href="<?=$p_seo?>">
                        <img src="<?=$img_src?>" alt="<?=$Cabecalho?>"
                            width="190" height="190" style="background-color: #C1C6CC;" />
                    </a>
                </figure>
                <div class="category-content">
                    <h4 class="category-name">
                        <a href="<?=$p_seo?>"><?=$Cabecalho?></a>
                    </h4>
                </div>
            </div>
			<?

			$rs->db_next();
		}
	}
	$rs->db_close();
	echo '<div class="clear"></div>';
}
function personal_banner()
{
	?><section class="PC intro-section mb-6">
        <div 1636 class="swiper-container swiper-theme animation-slider" data-swiper-options="{
                'slidesPerView' : 1,
                'loop':true,
                'effect':'fade',
                'autoplay': {
                    'delay': 8000,
                    'disableOnInteraction': false
                }
            }">
            <div class="swiper-wrapper">
                <!-- End of .intro-slide3 -->
                <div class="swiper-slide banner banner-fixed intro-slide3">
                    <figure class="banner-media">
                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/demos/demo15/sliders/slide-4.jpg" alt="" width="1903" height="600" style="background-color: #DEE0DF;">
                    </figure>
                    <div class="banner-content y-50" style="padding-left:100px">
                        <h3 class="banner-title text-dark slide-animate" data-animation-options="{
                            'name': 'fadeInRightShorter',
                            'duration': '1s',
                            'delay': '.2s'
                            }">
                            Equipamentos<br>de alta qualidade
                        </h3>
                        <hr class="divider slide-animate"
                            data-animation-options="{'name': 'fadeInRightShorter', 'duration': '.5s', 'delay': '.5s'}">
                        <a href="p2-c-2-pequenos-domesticos-pt"
                            class="btn btn-dark btn-rounded btn-icon-right mb-1 slide-animate"
                            data-animation-options="{
                            'name': 'fadeInRightShorter',
                            'duration': '1s',
                            'delay': '.8s'
                            }">
                            LISTAR ARTIGOS
                            <i class="w-icon-long-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                    <!-- End of .intro-slide4 -->
                    <div class="swiper-slide banner banner-fixed intro-slide4">
                    <figure class="banner-media">
                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/demos/demo15/sliders/slide-5.jpg" alt="" width="1903" height="600" style="background-color: #DEE0DF;">
                    </figure>
                    <div class="banner-content y-50" style="padding-left:100px">
                        <h3 class="banner-title text-dark slide-animate" data-animation-options="{
                            'name': 'fadeInRightShorter',
                            'duration': '1s',
                            'delay': '.2s'
                            }">
                            Aproveite os nossos <br>portes grátis
                        </h3>
                        <hr class="divider slide-animate"
                            data-animation-options="{'name': 'fadeInRightShorter', 'duration': '.5s', 'delay': '.5s'}">
                        <a href="p2-c-2-pequenos-domesticos-pt"
                            class="btn btn-dark btn-rounded btn-icon-right mb-1 slide-animate"
                            data-animation-options="{
                            'name': 'fadeInRightShorter',
                            'duration': '1s',
                            'delay': '.8s'
                            }">
                            LISTAR ARTIGOS
                            <i class="w-icon-long-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <!-- End of .swiper-container -->
    </section>
    <!-- End of .intro-section -->
    <?
}
function personal_homepage()
{

    echo modulos(2);
    ?>

    <div class="row">
        <div class="col-md-3">
            <div class="card" style="padding: 2.5rem 0 2.4rem 0;display: block;width:100%; max-width: 350px;margin: 0 auto;text-align: center;border: none;">
                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/images/ICONES-2repair-01.svg" style="width: 100%;max-width: 50px;margin-right: 2rem;display: block;margin: 0 auto;margin-bottom:10px;"/>
                <span style="position: relative;display: block;text-align:center;font-weight: bold">Envios Rápidos</span>
                <span style="position: relative;display: block;">Entregas em 24/48H</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card" style="padding: 2.5rem 0 2.4rem 0;display: block;width:100%; max-width: 350px;margin: 0 auto;text-align: center;border: none;">
                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/images/ICONES-2repair-06.svg" style="width: 100%;max-width: 50px;margin-right: 2rem;display: block;margin: 0 auto;margin-bottom:10px;"/>
                <span style="position: relative;display: block;text-align:center;font-weight: bold">Pagamentos Seguros</span>
                <span style="position: relative;display: block;">Várias modalidades disponíveis</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card" style="padding: 2.5rem 0 2.4rem 0;display: block;width:100%; max-width: 350px;margin: 0 auto;text-align: center;border: none;">
                <a href="https://wa.me/919156956" target="_blank">
                    <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/images/ICONES-2repair-03.svg" style="width: 100%;max-width: 50px;margin-right: 2rem;display: block;margin: 0 auto;margin-bottom:10px;"/>
                    <span style="position: relative;display: block;text-align:center;font-weight: bold;color: #777777 !important;">Ajuda e Suporte</span>
                    <span style="position: relative;display: block;color: #777777 !importantx ;">Fale conosco!</span>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card" style="padding: 2.5rem 0 2.4rem 0;display: block;width:100%; max-width: 350px;margin: 0 auto;text-align: center;border: none;">
                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/images/ICONES-2repair-08.svg" style="width: 100%;max-width: 50px;margin-right: 2rem;display: block;margin: 0 auto;margin-bottom:10px;"/>
                <span style="position: relative;display: block;text-align:center;font-weight: bold">Devolução 14 dias</span>
                <span style="position: relative;display: block;">100% Confiança</span>
            </div>
        </div>
    </div>

    <div 1984 class="swiper-container swiper-theme category-banner-3cols pt-2 pb-10 swiper-container-initialized swiper-container-horizontal swiper-container-pointer-events" data-swiper-options="{
                'spaceBetween': 20,
                'slidesPerView': 1,
                'breakpoints': {
                    '576': {
                        'slidesPerView': 2
                    },
                    '992': {
                        'slidesPerView': 3
                    }
                }
            }">
        <div class="swiper-wrapper " style="transform: translate3d(0px, 0px, 0px);" id="swiper-wrapper-ba1324bba31ef306" aria-live="polite">
            <div class="swiper-slide banner banner-fixed category-banner br-sm swiper-slide-active" style="width: 465.5px; margin-right: 20px;" role="group" aria-label="1 / 3">
                <? echo modulos(10); ?>
            </div>
            <!-- End of Category Banner -->
            <div class="swiper-slide banner banner-fixed category-banner br-sm swiper-slide-next" style="width: 465.5px; margin-right: 20px;" role="group" aria-label="2 / 3">
                <? echo modulos(11); ?>
            </div>
            <!-- End of Category Banner -->
            <div class="swiper-slide banner banner-fixed category-banner br-sm" style="width: 465.5px; margin-right: 20px;" role="group" aria-label="3 / 3">
                <? echo modulos(12); ?>
            </div>
            <!-- End of Category Banner -->
        </div>
        <div class="swiper-pagination swiper-pagination-clickable swiper-pagination-bullets" style="display: block;">
            <span class="swiper-pagination-bullet swiper-pagination-bullet-active" tabindex="0" role="button" aria-label="Go to slide 1"></span>
            <span class="swiper-pagination-bullet" tabindex="0" role="button" aria-label="Go to slide 2"></span>
        </div>
        <span class="swiper-notification" aria-live="assertive" aria-atomic="true"></span>
    </div>

    <div class="container-fluid">
        <?php //show_media(8) ?>           
        <div class="top-categories-wrapper appear-animate" >
            <h2 class="title title-center pt-7 mb-7"><?=getLinguas('key_top_categorias')?></h2>
            <div class="pl-2 pr-2">
                <div 2022 class="swiper-container swiper-theme pb-1 mb-8 appear-animate" data-swiper-options="{
                'spaceBetween': 20,
                    'autoplay': {
                    'delay': 1500,
                    'disableOnInteraction': false
                    },
                'breakpoints': {
                    '0': {
                        'slidesPerView': 2
                    },
                    '768': {
                        'slidesPerView': 4
                    },
                    '992': {
                        'slidesPerView': 6
                    },
                    '1200': {
                        'slidesPerView': 6
                    }
                }
                }">
                    <div class="swiper-wrapper row cols-xl-8 cols-lg-6 cols-md-4 cols-2">
                    <?php show_Categorias_destaque2(); ?>
                </div>
                </div>
            </div>
        </div>
    </div>

    <?
    $f_json_destaque= $GLOBALS['f_json_destaque'];
    if(is_array($f_json_destaque) && !empty($f_json_destaque) && isset($f_json_destaque['Produtos']) && count($f_json_destaque['Produtos']) > 0)
    {
        ?><!-- destaques -->
        <div class="row banner-product-wrapper banner-product-wrapper2 appear-animate pb-1 mb-10">
            <div class="banner-product mb-4 mb-md-0" style="text-align:center;width:100%">
                <h2 class="title pt-3 mb-5 appear-animate"><?=getLinguas('key_produtos_destaque',$GLOBALS['site_lang'])?></h2>
            </div>
            <div class="product-wrapper col-xl-12 col-md-12">
                <div class="swiper-container swiper-theme" data-swiper-options="{
                            'spaceBetween':5,
                            'breakpoints':{
                                '0':{'slidesPerView':2},
                                '768':{'slidesPerView':3},
                                '992':{'slidesPerView':5},
                                '1200':{'slidesPerView':5}}
                            }">
                    <div class="swiper-wrapper row cols-xl-4 cols-lg-3 cols-2">
		                <?
		                    foreach($f_json_destaque as $produtos)
							{
								foreach($produtos as $prod)
								{
									echo '<div class="swiper-slide product-col">';
									show_blocos_destaque2($prod);
									echo '</div>';
								}
							}
		                ?>
		                </div>
                </div>
            </div>
        </div><!-- fim destaques -->
        <?
    }
    ?>
    
    <div class="category-banner-wrapper2 row cols-md-2 appear-animate">
        <div class="banner banner-1 banner-fixed br-sm mb-4">
            <? echo modulos(3); ?>
        </div>            
        <div class="banner banner-2 banner-fixed br-sm mb-4">
            <? echo modulos(4); ?>
        </div>
    </div>

    <?
    $f_json_promo= $GLOBALS['f_json_maisvendido'];
    if(is_array($f_json_promo) && !empty($f_json_promo) && isset($f_json_promo['Produtos']) && count($f_json_promo['Produtos']) > 0)
    {
        ?><!-- mais vendidos -->
        <div class="row banner-product-wrapper banner-product-wrapper2 appear-animate pb-1 mb-10">
            <div class="banner-product col-xl-3 col-md-4 mb-4 mb-md-0">
                <h2 class="title pt-3 mb-5 appear-animate"><?php echo getLinguas('key_produtos_mais_vendidos',$GLOBALS['site_lang'])?></h2>
            </div>
            <div class="product-wrapper col-xl-12 col-md-12">
                <div 2108 class="swiper-container swiper-theme" data-swiper-options="{
                'spaceBetween':50,
                'breakpoints':{
                    '0':{'slidesPerView':2},
                    '768':{'slidesPerView':4},
                    '992':{'slidesPerView':6},
                    '1200':{'slidesPerView':8}}}">
                    <div class="swiper-wrapper row cols-xl-4 cols-lg-3 cols-2">
                    <?php
                        foreach($f_json_promo as $produtos)
                        {
                            foreach($produtos as $prod)
                            {
                                echo '<div class="swiper-slide product-col">';
                                show_blocos_destaque3($prod);
                                echo '</div>';
                            }
                        }
                    ?>
                    </div>
                </div>
            </div>
        </div><!-- fim mais vendidos -->
        <?
    }
    ?>
    
    <div class="category-banner-wrapper3 row cols-md-2 pt-2 appear-animate">
        <div class="banner banner-1 banner-fixed br-sm mb-4">
            <div>
                <? echo modulos(7); ?>
            </div>
        </div>
        <div class="banner banner-2 banner-fixed br-sm mb-4">
            <div>
                <? echo modulos(8); ?>
            </div>
        </div>
    </div>

    <?php
    $f_json_novidades= $GLOBALS['f_json_novidades'];
    if(is_array($f_json_novidades) && !empty($f_json_novidades) && isset($f_json_novidades['Produtos']) && count($f_json_novidades['Produtos']) > 0)
    {
        ?>

        <!-- novidades -->
        <div class="row banner-product-wrapper banner-product-wrapper2 appear-animate pb-1 mb-10">
            <div class="banner-product mb-4 mb-md-0" style="text-align:center;width:100%">
                <h2 class="title pt-3 mb-5 appear-animate">Novidades</h2>
            </div>
            <div class="product-wrapper col-xl-12 col-md-12">
                <div class="swiper-container swiper-theme" data-swiper-options="{
                            'spaceBetween':5,
                            'breakpoints':{
                                '0':{'slidesPerView':2},
                                '768':{'slidesPerView':3},
                                '992':{'slidesPerView':5},
                                '1200':{'slidesPerView':5}}
                            }">
                    <div class="swiper-wrapper row cols-xl-4 cols-lg-3 cols-2">
		                <?
		                    foreach($f_json_novidades as $produtos)
							{
								foreach($produtos as $prod)
								{
									echo '<div class="swiper-slide product-col">';
									show_blocos_destaque2($prod);
									echo '</div>';
								}
							}
		                ?>
		                </div>
                </div>
            </div>
        </div><!-- fim novidades -->
        <?php
    }    
    ?>

    <div 2185 class="swiper-container swiper-theme post-wrapper mb-9 appear-animate" data-swiper-options="{
        'spaceBetween': 20,

        'breakpoints': {
            '0': {
                'slidesPerView': 1
            },
            '576': {
                'slidesPerView': 2
            },
            '768': {
                'slidesPerView': 3
            },
            '992': {
                'slidesPerView': 4
            }
            }
        }">
        <div class="swiper-wrapper row cols-lg-4 cols-md-3 cols-sm-2">
            <?php
                function show_blog($ID)
                {
                    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
                    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
                    $rs=new Dataobj; 
                    $rs2=new Dataobj;

                    $sql='SELECT news1.ID,news1.img_ext,news1.created_at,news1.Destaque,news1.ID_ORG,news1_lang.Cabecalho,news1_lang.Texto1 FROM news1 inner join news1_lang on news1_lang.ID_PAI=news1.ID WHERE Lang="'.$GLOBALS['site_lang'].'" AND Aproved=1 AND ID_ORG='.$ID.' AND  ((NOW() BETWEEN news1.Data_inicio AND news1.Data_fim) OR news1.permanente=1 ) order By Ordem ASC,news1.ID ASC';

                    $rs->db_open($db_link,$DB_name,$sql);
                    if(!$rs->EOF())
                    {
                        while(!$rs->EOF())
                        {
                            $IDb = $rs->db_data['ID'];
                            $img_ext = $rs->db_data['img_ext'];
                            $Cabecalho = $rs->db_data['Cabecalho'];
                            $Data_inicio = $rs->db_data['Data_inicio'];
                            $Data_fim = $rs->db_data['Data_fim'];
                            $img_src = '';

                            if(file_exists('files/news1/'.$IDb.'_1.'.$img_ext) && $img_ext!='') $img_src = 'files/news1/'.$IDb.'_1.'.$img_ext.'';
                            $p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);
                            ?>
                            <div class="swiper-slide post text-center">
                                <figure class="post-media br-sm">
                                    <a href="<?=$p_seo?>">
                                        <img src="<?=SITE_HTTP_URL?><?=$img_src?>" alt="Post" width="430" height="278" style="background-color:#A8A7A6">
                                    </a>
                                    <div class="post-calendar">
                                        <span class="post-day">30</span>
                                        <span class="post-month">JUN</span>
                                    </div>
                                </figure>
                                <div class="post-details">
                                    <h4 class="post-title"><a href="post-single.html"><?=$Cabecalho?></a>
                                    </h4>
                                    <a href="post-single.html" class="btn btn-link btn-dark btn-underline">Read More<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                            </div>
                            <?										
                            $rs->db_next();
                        }
                    }
                    $rs->db_close();
                }
                show_blog(1);
            ?>                        
        </div>
        <div class="swiper-pagination"></div>
    </div>

    <?php 
    echo modulos(13); 
}

function personal_footer_old()
{
	$logotipo =push_confs('LOGOTIPO_PRINCIPAL');
	$mostra_tel=0;?>
	<footer class="footer appear-animate" data-animation-options="{'name': 'fadeIn'}">
        <div class="container-fluid">
            <div class="footer-top">
                <div class="row">
                    <div class="col-md-3">
                        <div class="widget widget-about mt-0 mb-4">
                            <a href="index.php" class="logo-footer">
                                <img src="<?=$logotipo?>" alt="logo-footer" width="145" height="45" />
                            </a>
                            <div class="widget-body"><? if($mostra_tel==1){?>
                                <p class="widget-about-title text-default font-weight-normal">Got Question? Call us 24/7</p>
                                <a href="tel:18005707777" class="widget-about-call text-dark">1-800-570-7777</a><? }?>
                                <p class="widget-about-desc">
                                    Registre-se agora para obter vantagens e descontos..
                                </p>
                                <div class="social-icons social-icons-colored">
                                    <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                    <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                    <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                    <a href="#" class="social-icon social-youtube w-icon-youtube"></a>
                                    <a href="#" class="social-icon social-pinterest w-icon-pinterest"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-3">
                        <div class="widget">
                            <h3 class="widget-title">Company</h3>
                            <ul class="widget-body">
                                <li><a href="about-us.html">About Us</a></li>
                                <li><a href="#">Team Member</a></li>
                                <li><a href="#">Career</a></li>
                                <li><a href="contact-us.html">Contact Us</a></li>
                                <li><a href="#">Affilate</a></li>
                                <li><a href="#">Order History</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-3">
                        <div class="widget">
                            <h4 class="widget-title">My Account</h4>
                            <ul class="widget-body">
                                <li><a href="#">Track My Order</a></li>
                                <li><a href="cart.html">View Cart</a></li>
                                <li><a href="login.html">Sign In</a></li>
                                <li><a href="#">Help</a></li>
                                <li><a href="wishlist.html">My Wishlist</a></li>
                                <li><a href="#">Privacy Policy</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-3">
                        <div class="widget">
                            <h4 class="widget-title">Customer Service</h4>
                            <ul class="widget-body">
                                <li><a href="#">Payment Methods</a></li>
                                <li><a href="#">Money-back guarantee!</a></li>
                                <li><a href="#">Product Returns</a></li>
                                <li><a href="#">Support Center</a></li>
                                <li><a href="#">Shipping</a></li>
                                <li><a href="#">Term and Conditions</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="footer-newsletter col-xl-3 mb-4">
                        <h3 class="title text-capitalize font-weight-bold">Junte-se à nossa mailling list</h3>
                        <p>Seja o primeiro a receber novidades. Registe-se hoje na nossa mailling list</p>
                        <div class="mt-4 mt-lg-0 ">
                            <form action="#" method="get"
                                class="input-wrapper input-wrapper-inline input-wrapper-rounded d-flex">
                                <input type="email" class="form-control border-no mr-2 bg-white pl-3" name="email"
                                    id="email" placeholder="E-mail" required />
                                <button class="btn btn-primary btn-rounded mt-0" type="submit">Inscrever-se</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="footer-middle">
                	<?

                		function show_categorias_destaque_rodape()
						{
							global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
							$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
							$rs=new Dataobj; 
							$rs2=new Dataobj;
							$sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
									WHERE pf.visivel=1 AND pf.Destaque3=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"										
									ORDER BY pf.Ordem ASC ';

							$rs->db_open($db_link,$DB_name,$sql);
							if(!$rs->EOF())
							{
								while(!$rs->EOF())
								{
									$IDb = $rs->db_data['ID'];
									$img_ext = $rs->db_data['img2_ext'];
									$Cabecalho = $rs->db_data['Cabecalho'];
									$p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);
									?>
                					<div class="widget widget-category">
										<div class="category-box">
											<h6 class="category-name"><?=$Cabecalho?></h6>
											<? show_sub_categorias_destaque_rodape($IDb);?>
										</div>
                					</div>
									<?
									$rs->db_next();
								}
							}
							$rs->db_close();
						}
						function show_sub_categorias_destaque_rodape($IDb)
						{
							global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
							$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
							$rs=new Dataobj; 
							$rs2=new Dataobj;
							$sql = 'SELECT pf.*,Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
									WHERE pf.visivel=1 AND pf.Destaque3=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
									AND pf.ID_ORG='.$IDb.'
									ORDER BY pf.Ordem ASC ';

							$rs->db_open($db_link,$DB_name,$sql);
							if(!$rs->EOF())
							{
								while(!$rs->EOF())
								{
									$IDb = $rs->db_data['ID'];
									$Cabecalho = $rs->db_data['Cabecalho'];
									$p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);
									?>
									<a href="<?=$p_seo?>"><?=$Cabecalho?></a>
									<?
									$rs->db_next();
								}
							}
							$rs->db_close();
						}
						// show_categorias_destaque_rodape();
                	 ?>                        
            </div>
            <div class="footer-bottom">
                <div class="footer-left">
                    <p class="copyright">Copyright © 2024 2Repair. Todos os Direitos Reservados.</p>
                </div>
                <div class="footer-right">
                    <span class="payment-label mr-lg-8">Métodos de pagamento disponíveis</span>
                    <figure class="payment">
                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/payment.png" alt="payment" width="159" height="25" />
                    </figure>
                </div>
            </div>
        </div>
    </footer>
    <?
}


function personal_footer()
{
	$logotipo =push_confs('LOGOTIPO_PRINCIPAL');
	$mostra_tel=0;
    ?>
   <footer id="footer" class="footer footer-refresh appear-animate" data-animation-options="{'name': 'fadeIn'}">
        <div class="footer-newsletter-band">
            <div class="container-fluid">
               <div class="row footer-newsletter-row">
                    <div class="footer-newsletter">
                        <div class="row justify-content-center align-items-center">
                            <div class="col-xl-5 col-lg-6">
                                <div class="swiper-slide icon-box icon-box-side text-dark">
                                    <div class="icon-box-icon d-inline-flex">
                                        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
                                    </div>
                                    <div class="icon-box-content">
                                        <h4 class="icon-box-title text-uppercase font-weight-bolder">Subscreva a nossa newsletter</h4>
                                        <p>Receba novidades da 2Repair no seu email.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-7 col-lg-6 col-md-9 mt-4 mt-lg-0 ">
                                <form method="post" name="registo" onsubmit="return validar_newsletter()" action="p31-newsletter-pt" class="input-wrapper input-wrapper-inline input-wrapper-rounded d-flex">
                                    <input type="email" aria-label="Email para subscrever a newsletter" autocomplete="email" class="form-control border-no mr-2 bg-white pl-3" name="email" id="email" placeholder="E-mail" required />
                                    <button class="btn btn-primary btn-rounded mt-0" type="submit" >Inscrever-se <span aria-hidden="true">&rarr;</span></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-top">
            <div class="container-fluid">
                <div class="row footer-links-row">
                    <div class="col-md-5 footer-brand">
                        <div class="widget widget-about mt-0 mb-4">
                            <a href="index.php" class="logo-footer">
                                <img src="<?=$logotipo?>" alt="2Repair" width="145" height="45" />
                            </a>
                            <div class="widget-body">
                                <? if($mostra_tel==1){?>
                                    <p class="widget-about-title text-default font-weight-normal">Got Question? Call us 24/7</p>
                                    <a href="tel:18005707777" class="widget-about-call text-dark">1-800-570-7777</a>
                                <? }?>
                                <a href="p5-registo-utilizador-pt">
                                    <p class="widget-about-desc">Componentes e reparações para os seus equipamentos.</p>
                                </a>

                                <div class="footer-contacts"><a href="tel:+351919156956">+351 919156956</a><small>Chamada para rede móvel nacional</small><a href="mailto:info@2repair.pt">info@2repair.pt</a></div>
                                <div class="social-icons social-icons-colored">
                                    <a href="https://www.facebook.com/share/1AGKiGoVaQ/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer" aria-label="Facebook da 2Repair" class="social-icon social-facebook w-icon-facebook"></a>
                                    <?php /* Redes sociais ocultas no rodape:
                                    <a href="https://www.instagram.com/stagexito/" aria-label="Instagram da 2Repair" class="social-icon social-instagram w-icon-instagram"></a>
                                    <a href="https://www.linkedin.com/company/stagexito/about/" aria-label="LinkedIn da 2Repair" class="social-icon social-linkedin"><i class="fab fa-linkedin"></i></a>
                                    */ ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-5">
                        <details class="footer-block" open>
                            <summary class="widget-title">Informação</summary>
                            <ul class="toggle-footer">
                                <li><a href="pages.php?page_id=24">Sobre Nós</a></li>
                                <li><a href="pages.php?page_id=8">Contactos</a></li>
                                <li><a href="pages.php?page_id=37">Termos e condições</a></li>
                                <li><a href="pages.php?page_id=43">Politicas de Privacidade</a></li>
                                <? //<li><a href="pages.php?page_id=111">Termos de Confidencialidade</a></li> ?>
                                <li><a href="javascript:CookieConsent.show()">Definição de cookies</a></li>                                
                            </ul>
                        </details>
                    </div>
                    <div class="col-xl-2 col-md-5">
                        <details class="footer-block" open>
                            <summary class="widget-title">Apoio Cliente</summary>
                            <ul class="toggle-footer">
                                <li><a href="pages.php?page_id=149">Resolução de Litigios</a></li>
                                <? //<li><a href="pages.php?page_id=107">Métodos de pagamento</a></li>?>
                                <? //<li><a href="javascript:addToFavorites(this);">Adiciona aos favoritos</a></li>?>
                                <li><a href="pages.php?page_id=22">Trocas e Devoluções</a></li>
                                <li><a href="https://www.livroreclamacoes.pt/Inicio/" target="_blank">Livro de Reclamações</a></li>
                                <? //<li><a href="pages.php?page_id=152">Formulário de Exercício de Direitos</a></li> ?>
                                <li><a href="pages.php?page_id=155">Candidatura a Revendedor</a></li> 
                                <li><a href="pages.php?page_id=156"> Condições e Preçário de Envios</a></li> 
                            </ul>
                        </details>
                    </div>
                    <div class="col-xl-2 col-md-5">
                        <details class="footer-block" open>
                            <summary class="widget-title">Área do Cliente</summary>
                            <ul class="toggle-footer">
                                <li><a href="pages.php?page_id=5">Minha Conta</a></li>
                                <li><a href="pages.php?page_id=5&show_compras=1">Minhas encomendas</a></li>
                                <? //<li><a href="pages.php?page_id=5&show_wishlist=1">Lista de favoritos</a></li>?>
                                <li><a href="pages.php?page_id=31">Newsletter</a></li>                                
                            </ul>
                        </details>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container-fluid">
                <div class="footer-left">
                    <p class="copyright">Copyright © <?php echo date('Y'); ?> 2Repair. Todos os Direitos Reservados.<br>Desenvolvido por <a href="https://www.memogadget.com/" target="_blank" rel="noopener noreferrer">memogadget</a></p>
                </div>
                <div class="footer-right">
                    <? /*<span class="payment-label mr-lg-8">Métodos de pagamento disponíveis</span> */?>
                    <figure class="payment">
                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/pagamentosnew.png" alt="Meios de pagamento: transferência bancária, Multibanco, MB WAY, PayPal e contra reembolso" style="width: 100%;"/>
                    </figure>
                    <? /*
                    <ul>
                        <li style="display: inline-block;"><img src="<?=SITE_HTTP_URL?>/files/metodos_pagamento/2_1.png" style="width: 100%;max-width: 100px;"/></li>
                        <li style="display: inline-block;"><img src="<?=SITE_HTTP_URL?>/files/metodos_pagamento/17_1.png" style="width: 100%;max-width: 100px;"/></li>
                    </ul> */?>
                </div> 
            </div>
        </div>
    </footer>
    
    <?
}

function sub_rodape_home(){
    /*
    ?>
    <div id="sub_footer_home" class="row">
        <div class="container">
            <div class="col-md-4">
                <div class="row">
                    <span><i class='fas fa-truck-moving'></i> Entregas em 24/48 horas</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="row">
                    <span><i class='fa fa-shield'></i> Rápido processamento de encomendas</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="row">
                    <span><i class='fa fa-user-md'></i> Assistência pós-venda</span>
                </div>
            </div>
        </div>
    </div>
    <?php 
    */ 
}
function show_lojas()
{
	?>
	<!-- Start of Main -->
        <main class="main">
            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav">
                <div class="container">
                    <ul class="breadcrumb mb-6">
                        <li><a href="demo1.html">Home</a></li>
                        <li><a href="#">Vendor</a></li>
                        <li><a href="#">Dokan</a></li>
                        <li>Store Grid</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Pgae Contetn -->
            <div class="page-content mb-8">
                <div class="container">
                    <!-- Start of Vendor Toolbox -->
                    <div class="toolbox vendor-toolbox pb-0">
                        <div class="toolbox-left mb-4 mb-md-0">
                            <a href="#" class="btn btn-primary btn-outline btn-rounded btn-icon-left vendor-search-toggle "><i class="w-icon-category"></i>Filter</a>
                            <label class="d-block">Total Store Showing 6</label>
                        </div>
                        <div class="toolbox-right">
                            <div class="toolbox-item toolbox-sort select-box mb-0">
                                <label class="font-weight-normal">Sort by:</label>
                                <select name="orderby" class="form-control">
                                    <option value="default" selected="selected">Default</option>
                                    <option value="recent">Most Recent</option>
                                    <option value="popular">Most Popular</option>
                                </select>
                            </div>
                            <div class="toolbox-item toolbox-layout mb-0 d-flex">
                                <a href="vendor-dokan-store-grid.html" class="icon-mode-grid btn-layout active">
                                    <i class="w-icon-grid"></i>
                                </a>
                                <a href="vendor-dokan-store-list.html" class="icon-mode-list btn-layout">
                                    <i class="w-icon-list"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <!-- End of Vendor Toolbox -->
                    <div class="vendor-search-wrapper">
                        <form class="vendor-search-form">
                            <input type="email" class="form-control mr-4 bg-white" name="vendor" id="vendor"
                                placeholder="Search Vendors" />
                            <button class="btn btn-primary btn-rounded" type="submit">Apply</button>
                        </form>
                        <!-- End of Vendor Search Form -->
                    </div>
                    <div class="row cols-lg-3 cols-md-2 cols-sm-2 cols-1 mt-4">
                        <div class="store-wrap mb-4">
                            <div class="store store-grid">
                                <div class="store-header">
                                    <figure class="store-banner">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/1.jpg" alt="Vendor" 
                                            width="400" height="194" style="background-color: #40475E" />
                                    </figure>
                                </div>
                                <!-- End of Store Header -->
                                <div class="store-content">
                                    <h4 class="store-title">
                                        <a href="<?=seo('pages.php?page_id=141',141, 1)?>">Vendor 1</a>
                                        <label class="featured-label">Featured</label>
                                    </h4>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                            <span class="ratings" style="width: 100%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                    </div>
                                    <div class="store-address">
                                        Steven Street, El Carjon
                                        California, United States (US)
                                    </div>
                                    <ul class="seller-info-list list-style-none">
                                        <li class="store-phone">
                                            <a href="tel:1234567890"><i class="w-icon-phone"></i>1234567890</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- End of Store Content -->
                                <div class="store-footer">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/1.jpg" alt="Brand" width="80" height="80" />
                                    </figure>
                                    <a href="<?=seo('pages.php?page_id=141',141, 1)?>" class="btn btn-dark btn-link btn-underline btn-icon-right btn-visit">
                                        Visit Store<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                                <!-- End of Store Footer -->
                            </div>
                            <!-- End of Store -->
                        </div>
                        <div class="store-wrap mb-4">
                            <div class="store store-grid">
                                <div class="store-header">
                                    <figure class="store-banner">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/2.jpg" alt="Vendor" 
                                            width="400" height="194" style="background-color: #6C6C6C" />
                                    </figure>
                                </div>
                                <!-- End of Store Header -->
                                <div class="store-content">
                                    <h4 class="store-title">
                                        <a href="<?=seo('pages.php?page_id=141',141, 1)?>">Vendor 2</a>
                                    </h4>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                            <span class="ratings" style="width: 100%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                    </div>
                                    <div class="store-address">
                                        London, United Kingdom (UK)
                                    </div>
                                    <ul class="seller-info-list list-style-none">
                                        <li class="store-phone">
                                            <a href="tel:123456789"><i class="w-icon-phone"></i>123456789</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- End of Store Content -->
                                <div class="store-footer">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/2.jpg" alt="Brand" width="80" height="80" />
                                    </figure>
                                    <a href="<?=seo('pages.php?page_id=141',141, 1)?>" class="btn btn-dark btn-link btn-underline btn-icon-right btn-visit">Visit Store<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                                <!-- End of Store Footer -->
                            </div>
                            <!-- End of Store -->
                        </div>
                        <div class="store-wrap mb-4">
                            <div class="store store-grid">
                                <div class="store-header">
                                    <figure class="store-banner">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/3.jpg" alt="Vendor" 
                                            width="400" height="194" style="background-color: #A891BF" />
                                    </figure>
                                </div>
                                <!-- End of Store Header -->
                                <div class="store-content">
                                    <h4 class="store-title">
                                        <a href="<?=seo('pages.php?page_id=141',141, 1)?>">Vendor 3</a>
                                    </h4>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                            <span class="ratings" style="width: 100%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                    </div>
                                    <div class="store-address">
                                        Rio de Janeiro, Brazil
                                    </div>
                                    <ul class="seller-info-list list-style-none">
                                        <li class="store-phone">
                                          <a href="tel:1234567890"><i class="w-icon-phone"></i>1234567890</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- End of Store Content -->
                                <div class="store-footer">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/3.jpg" alt="Brand" width="80" height="80" />
                                    </figure>
                                    <a href="<?=seo('pages.php?page_id=141',141, 1)?>" class="btn btn-dark btn-link btn-underline btn-icon-right btn-visit">Visit Store<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                                <!-- End of Store Footer -->
                            </div>
                            <!-- End of Store -->
                        </div>
                        <div class="store-wrap mb-4">
                            <div class="store store-grid">
                                <div class="store-header">
                                    <figure class="store-banner">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/4.jpg" alt="Vendor" 
                                            width="400" height="194" style="background-color: #28292D" />
                                    </figure>
                                </div>
                                <!-- End of Store Header -->
                                <div class="store-content">
                                    <h4 class="store-title">
                                        <a href="<?=seo('pages.php?page_id=141',141, 1)?>">Vendor 4</a>
                                    </h4>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                            <span class="ratings" style="width: 100%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                    </div>
                                    <div class="store-address">
                                        Ontario, Canada
                                    </div>
                                    <ul class="seller-info-list list-style-none">
                                        <li class="store-phone">
                                            <a href="tel:123456789"><i class="w-icon-phone"></i>123456789</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- End of Store Content -->
                                <div class="store-footer">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/4.jpg" alt="Brand" width="80" height="80" />
                                    </figure>
                                    <a href="<?=seo('pages.php?page_id=141',141, 1)?>" class="btn btn-dark btn-link btn-underline btn-icon-right btn-visit">Visit Store<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                                <!-- End of Store Footer -->
                            </div>
                            <!-- End of Store -->
                        </div>
                        <div class="store-wrap mb-4">
                            <div class="store store-grid">
                                <div class="store-header">
                                    <figure class="store-banner">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/5.jpg" alt="Vendor" 
                                            width="400" height="194" style="background-color: #7E7D7B" />
                                    </figure>
                                </div>
                                <!-- End of Store Header -->
                                <div class="store-content">
                                    <h4 class="store-title">
                                        <a href="<?=seo('pages.php?page_id=141',141, 1)?>">Vendor 5</a>
                                        <label class="featured-label">Featured</label>
                                    </h4>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                            <span class="ratings" style="width: 100%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                    </div>
                                    <div class="store-address">
                                        Australia
                                    </div>
                                    <ul class="seller-info-list list-style-none">
                                        <li class="store-phone">
                                          <a href="tel:1234567890"><i class="w-icon-phone"></i>1234567890</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- End of Store Content -->
                                <div class="store-footer">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/5.jpg" alt="Brand" width="80" height="80" />
                                    </figure>
                                    <a href="<?=seo('pages.php?page_id=141',141, 1)?>" class="btn btn-dark btn-link btn-underline btn-icon-right btn-visit">Visit Store<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                                <!-- End of Store Footer -->
                            </div>
                            <!-- End of Store -->
                        </div>
                        <div class="store-wrap mb-4">
                            <div class="store store-grid">
                                <div class="store-header">
                                    <figure class="store-banner">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/6.jpg" alt="Vendor" 
                                            width="400" height="194" style="background-color: #5B5B62" />
                                    </figure>
                                </div>
                                <!-- End of Store Header -->
                                <div class="store-content">
                                    <h4 class="store-title">
                                        <a href="<?=seo('pages.php?page_id=141',141, 1)?>">Vendor 6</a>
                                    </h4>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                            <span class="ratings" style="width: 100%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                    </div>
                                    <div class="store-address">
                                        Germany
                                    </div>
                                    <ul class="seller-info-list list-style-none">
                                        <li class="store-phone">
                                            <a href="tel:123456789"><i class="w-icon-phone"></i>123456789</a>
                                        </li>
                                    </ul>
                                </div>
                                <!-- End of Store Content -->
                                <div class="store-footer">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/6.jpg" alt="Brand" width="80" height="80" />
                                    </figure>
                                    <a href="<?=seo('pages.php?page_id=141',141, 1)?>" class="btn btn-dark btn-link btn-underline btn-icon-right btn-visit">Visit Store<i class="w-icon-long-arrow-right"></i></a>
                                </div>
                                <!-- End of Store Footer -->
                            </div>
                            <!-- End of Store -->
                        </div>
                    </div>
                </div>
            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->
	<?
}

function show_loja()
{
	?>
	<!-- Start of Pgae Contetn -->
            <div class="page-content mb-8">
                <div class="container">
                    <div class="row gutter-lg">
                        <aside class="sidebar left-sidebar vendor-sidebar sticky-sidebar-wrapper sidebar-fixed">
                            <!-- Start of Sidebar Overlay -->
                            <div class="sidebar-overlay"></div>
                            <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
                            <a href="#" class="sidebar-toggle"><i class="fas fa-chevron-right"></i></a>
                            <div class="sidebar-content">
                                <div class="sticky-sidebar">
                                    <div class="widget widget-collapsible widget-categories">
                                        <h3 class="widget-title"><span>All Categories</span></h3>
                                        <ul class="widget-body filter-items search-ul">
                                            <li><a href="#">Clothing</a></li>
                                            <li><a href="#">Computers</a></li>
                                            <li><a href="#">Electronics</a></li>
                                            <li><a href="#">Fashion</a></li>
                                            <li><a href="#">Furniture</a></li>
                                            <li><a href="#">Games</a></li>
                                            <li><a href="#">Kitchen</a></li>
                                            <li><a href="#">Shoes</a></li>
                                            <li><a href="#">Sports</a></li>
                                        </ul>
                                    </div>
                                    <!-- End of Widget -->
                                    <div class="widget widget-collapsible widget-contact">
                                        <h3 class="widget-title"><span>Contact Vendor</span></h3>
                                        <div class="widget-body">
                                            <input type="text" class="form-control" name="name" id="name"
                                                placeholder="Your Name" />
                                            <input type="text" class="form-control" name="email" id="email_1"
                                                placeholder="you@example.com" />
                                            <textarea name="message" maxlength="1000" cols="25" rows="6"
                                                placeholder="Type your messsage..." class="form-control"
                                                required="required"></textarea>
                                            <a href="#" class="btn btn-dark btn-rounded">Send Message</a>
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                    <div class="widget widget-collapsible widget-time">
                                        <h3 class="widget-title"><span>Store Time</span></h3>
                                        <ul class="widget-body">
                                            <li><label>Sunday</label></li>
                                            <li><label>Monday</label></li>
                                            <li><label>Tuesday</label></li>
                                            <li><label>Wednesday</label></li>
                                            <li><label>Thursday</label></li>
                                            <li><label>Friday</label></li>
                                            <li><label>Saturday</label></li>
                                        </ul>
                                    </div>
                                    <!-- End of Widget -->
                                    <div class="widget widget-collapsible widget-products">
                                        <h3 class="widget-title"><span>Best Selling</span></h3>
                                        <div class="widget-body">
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/1.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">3D Television</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 80%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$220.00</div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/2-1.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Alarm Clock With Lamp</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 80%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">
                                                        <ins class="new-price">$30.00</ins><del
                                                            class="old-price">$60.00</del>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/3.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Apple Laptop</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 60%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$1,000.00</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                    <div class="widget widget-collapsible widget-products">
                                        <h3 class="widget-title"><span>Top Rated</span></h3>
                                        <div class="widget-body">
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/12.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Classic Simple Backpack</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$85.00</div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/13.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Smart Watch</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$90.00</div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/20.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Pencil Case</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$54.00</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                </div>
                            </div>
                        </aside>
                        <!-- End of Sidebar -->

                        <div class="main-content">
                            <div class="store store-banner mb-4">
                                <figure class="store-media">
                                    <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/dokan/1.jpg" alt="Vendor" width="930" height="446"
                                        style="background-color: #414960;" />
                                </figure>
                                <div class="store-content">
                                    <figure class="seller-brand">
                                        <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/vendor/brand/1.jpg" alt="Brand" width="80"
                                            height="80" />
                                    </figure>
                                    <h4 class="store-title">Vendor 1</h4>
                                    <ul class="seller-info-list list-style-none mb-6">
                                        <li class="store-address">
                                            <i class="w-icon-map-marker"></i>
                                            Steven Street, El Carjon
                                            California, United States (US)
                                        </li>
                                        <li class="store-phone">
                                            <a href="tel:1234567890">
                                                <i class="w-icon-phone"></i>
                                                1234567890
                                            </a>
                                        </li>
                                        <li class="store-rating">
                                            <i class="w-icon-star-full"></i>
                                            4.33 rating from 3 reviews
                                        </li>
                                        <li class="store-open">
                                            <i class="w-icon-cart"></i>
                                            Store Open
                                        </li>
                                    </ul>
                                    <div class="social-icons social-no-color border-thin">
                                        <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                        <a href="#" class="social-icon social-google w-icon-google"></a>
                                        <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                        <a href="#" class="social-icon social-pinterest w-icon-pinterest"></a>
                                        <a href="#" class="social-icon social-youtube w-icon-youtube"></a>
                                        <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                    </div>
                                </div>
                            </div>
                            <!-- End of Store Banner -->

                            <h2 class="title vendor-product-title mb-4"><a href="#">Products</a></h2>

                            <div class="product-wrapper row cols-md-3 cols-sm-2 cols-2">
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/1.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">3D Television</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(3 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $220.00 - $230.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/2-1.jpg" alt="Product" width="300"
                                                    height="338" />
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/2-2.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-countdown-container">
                                                <div class="product-countdown countdown-compact" data-until="2021, 9, 9"
                                                    data-format="DHMS" data-compact="false"
                                                    data-labels-short="Days, Hours, Mins, Secs">
                                                    00:00:00:00</div>
                                            </div>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Alarm Clock With Lamp</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(10 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    <ins class="new-price">$30.00</ins><del
                                                        class="old-price">$60.00</del>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/3.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Apple Laptop</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 80%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(5 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $1,000.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/4.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Attachable Charge Alarm</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 60%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(7 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $15.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/5.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Best Travel Bag</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 80%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(4 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $83.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/6.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Black Stunt Motor</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(12 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $374.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/7-1.jpg" alt="Product" width="300"
                                                    height="338" />
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/7-2.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Blue Sky Trunk</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(9 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $85.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/8.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Bodycare Smooth Powder</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 60%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(4 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $25.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/9.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Bright Green IPhone</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 80%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(4 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $950.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/10.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Cavin Fashion Suede Handbag</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 80%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(4 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $163.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/11-1.jpg" alt="Product" width="300"
                                                    height="338" />
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/11-2.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Charming Design Watch</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(10 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $30.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/images/shop/12.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-vertical">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                        </figure>
                                        <div class="product-details">
                                            <h3 class="product-name">
                                                <a href="product-default.html">Classic Simple Backpack</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(9 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $85.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- End of Main Content -->
                    </div>
                </div>
            </div>
            <!-- End of Page Content -->
	<?
}



function contact_us()
{
	?>
	<div class="titulo_d">Contact us</div>
	<!-- Start of PageContent -->
    <div class="page-content contact-us">
        <div class="container">
            <section class="content-title-section mb-10">
                <h3 class="title title-center mb-3">Contact
                    Information
                </h3>
                <p class="text-center">Lorem ipsum dolor sit amet,
                    consectetur
                    adipiscing elit, sed do eiusmod tempor incididunt ut</p>
            </section>
            <!-- End of Contact Title Section -->
	<section class="contact-information-section mb-10">
        <div 3601 class=" swiper-container swiper-theme " data-swiper-options="{
            'spaceBetween': 20,
            'slidesPerView': 1,
            'breakpoints': {
                '480': {
                    'slidesPerView': 2
                },
                '768': {
                    'slidesPerView': 3
                },
                '992': {
                    'slidesPerView': 4
                }
            }
        }">
            <div class="swiper-wrapper row cols-xl-4 cols-md-3 cols-sm-2 cols-1">
                <div class="swiper-slide icon-box text-center icon-box-primary">
                    <span class="icon-box-icon icon-email">
                        <i class="w-icon-envelop-closed"></i>
                    </span>
                    <div class="icon-box-content">
                        <h4 class="icon-box-title">E-mail Address</h4>
                        <p>mail@example.com</p>
                    </div>
                </div>
                <div class="swiper-slide icon-box text-center icon-box-primary">
                    <span class="icon-box-icon icon-headphone">
                        <i class="w-icon-headphone"></i>
                    </span>
                    <div class="icon-box-content">
                        <h4 class="icon-box-title">Phone Number</h4>
                        <p>(123) 456-7890 / (123) 456-9870</p>
                    </div>
                </div>
                <div class="swiper-slide icon-box text-center icon-box-primary">
                    <span class="icon-box-icon icon-map-marker">
                        <i class="w-icon-map-marker"></i>
                    </span>
                    <div class="icon-box-content">
                        <h4 class="icon-box-title">Address</h4>
                        <p>Lawrence, NY 11345, USA</p>
                    </div>
                </div>
                <div class="swiper-slide icon-box text-center icon-box-primary">
                    <span class="icon-box-icon icon-fax">
                        <i class="w-icon-fax"></i>
                    </span>
                    <div class="icon-box-content">
                        <h4 class="icon-box-title">Fax</h4>
                        <p>1-800-570-7777</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
	<!-- End of Contact Information section -->

    <hr class="divider mb-10 pb-1">

    <section class="contact-section">
        <div class="row gutter-lg pb-3">
            <div class="col-lg-6 mb-8">
                <h4 class="title mb-3">People usually ask these</h4>
                <div class="accordion accordion-bg accordion-gutter-md accordion-border">
                    <div class="card">
                        <div class="card-header">
                            <a href="#collapse1" class="collapse">How can I cancel my order?</a>
                        </div>
                        <div id="collapse1" class="card-body expanded">
                            <p class="mb-0">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod temp orincid 
                                idunt ut labore et dolore magna aliqua. Venenatis tellus in metus vulp utate eu sceler 
                                isque felis. Vel pretium.
                            </p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <a href="#collapse2" class="expand">Why is my registration delayed?</a>
                        </div>
                        <div id="collapse2" class="card-body collapsed">
                            <p class="mb-0">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod temp orincid 
                                idunt ut labore et dolore magna aliqua. Venenatis tellus in metus vulp utate eu sceler 
                                isque felis. Vel pretium.
                            </p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <a href="#collapse3" class="expand">What do I need to buy products?</a>
                        </div>
                        <div id="collapse3" class="card-body collapsed">
                            <p class="mb-0">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod temp orincid 
                                idunt ut labore et dolore magna aliqua. Venenatis tellus in metus vulp utate eu sceler 
                                isque felis. Vel pretium.
                            </p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <a href="#collapse4" class="expand">How can I track an order?</a>
                        </div>
                        <div id="collapse4" class="card-body collapsed">
                            <p class="mb-0">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod temp orincid 
                                idunt ut labore et dolore magna aliqua. Venenatis tellus in metus vulp utate eu sceler 
                                isque felis. Vel pretium.
                            </p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <a href="#collapse5" class="expand">How can I get money back?</a>
                        </div>
                        <div id="collapse5" class="card-body collapsed">
                            <p class="mb-0">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod
                                temp orincid idunt ut labore et dolore magna aliqua. Venenatis tellus in
                                metus vulp utate eu sceler isque felis. Vel pretium.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-8">
                <h4 class="title mb-3">Send Us a Message</h4>
                <form class="form contact-us-form" action="#" method="post">
                    <div class="form-group">
                        <label for="username">Your Name</label>
                        <input type="text" id="username" name="username"
                            class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="email_1">Your Email</label>
                        <input type="email" id="email_1" name="email_1"
                            class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="message">Your Message</label>
                        <textarea id="message" name="message" cols="30" rows="5"
                            class="form-control"></textarea>
                    </div>
                    <button type="submit" class="btn btn-dark btn-rounded">Send Now</button>
                </form>
            </div>
        </div>
    </section>
    <!-- End of Contact Section -->

</div>
</div>
</body>

    <?
}




                            


function cria_menu($ID=0,$sub_menu=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj; 
	$rs2=new Dataobj;

	$sql='SELECT menus_links.ID, menus_links.TipoMenu,  menus_links.catalogo_id,  menus_links.class,  menus_links.video, menus_links.img_ext, menus_links.novajanela, menus_links.URL_Link, menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE ID_ORG="'.$ID.'" AND Visivel=1 AND menus_links_lang.Lang="'.$GLOBALS['site_lang'].'" ORDER BY Ordem ASC';

    // echo '<pre>'.$sql.'</pre><br>';
	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		if($sub_menu==1)echo '<ul>';
		while(!$rs->EOF())
		{
			$IDb = $rs->db_data['ID'];
			$URL_Nome = $rs->db_data['URL_Nome2'];
			$url_link = $rs->db_data['URL_Link'];
            $TipoMenu = $rs->db_data['TipoMenu'];
            $img_ext=$rs->db_data['img_ext'];
            $catalogo_id=$rs->db_data['catalogo_id'];

            if($TipoMenu == 'familias') $p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1);
            else $p_seo = $url_link;

			?>
			<li style="display: flex;">

                <?php
                if($img_ext && file_exists($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext)){
                    ?><img style="width:100%;max-width:40px;height: 40px;margin: 10px 5px 0 0;" src="files/menus/<?= $IDb ?>_1.<?= $img_ext ?>" title="<?= htmlspecialchars($URL_Nome) ?>" alt="" /><?php
                }
                ?>
                <a href="<?=$p_seo?>"><?= $URL_Nome ?> </a>
                
            	<? cria_menu($IDb,1); ?>
        	</li>
			<?
			$rs->db_next();
		}
		if($sub_menu==1)echo '</ul>';
	}
	$rs->db_close();
}


function cria_menu_mobile($ID=0,$sub_menu=0)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj; 
	$rs2=new Dataobj;

	$sql='SELECT menus_links.ID, menus_links.TipoMenu,  menus_links.catalogo_id,  menus_links.class,  menus_links.video, menus_links.img_ext, menus_links.novajanela, menus_links.URL_Link, menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE ID_ORG="'.$ID.'" AND Visivel=1 AND menus_links_lang.Lang="'.$GLOBALS['site_lang'].'" ORDER BY Ordem ASC';

	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		if($sub_menu==1)echo '<ul>';
		while(!$rs->EOF())
		{
			$IDb = $rs->db_data['ID'];
			$URL_Nome = $rs->db_data['URL_Nome2'];
			$url_link = $rs->db_data['URL_Link'];

			//$p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);

			?>
			<li class="has-submenu_new">
				<a href="javascript:;" target="_self" onclick="window.location.href='<?=$url_link?>'"><?=$URL_Nome?></a>
            	<? cria_menu_mobile($IDb,1); ?>
        	</li>
			<?
			$rs->db_next();
		}

        $dados_cliente=cliente_logado();
        if(!$dados_cliente) //Se nao estiver logado
        {   ?>
                <!-- <li><a href="<?=SITE_HTTP_URL?>ajax/ajax_login.php" class="d-lg-show login sign-in"><i class="w-icon-account mr-1"></i>Login</a></li></li> -->
                <li><a href="javascript:;" target="_self" onclick="window.location.href='<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>'" class="ml-0">Login</a></li>
                <li><a href="javascript:;" target="_self" onclick="window.location.href='<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>'" class="ml-0"><?=getLinguas('key_registar')?></a></li>
            <?
        }
        else
        {
            ?>
                <li><a href="javascript:;" target="_self" onclick="window.location.href='<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>'" title="<?=getLinguas('key_reserved_area')?>">Minha Conta</a><span></span></a></li>
                <li><a href="javascript:;" target="_self" onclick="window.location.href='<?=seo('pages.php?page_id='.$GLOBALS['registo_page_id'])?>?logout=1'" title="<?=getLinguas('key_logout')?>"><i class="fas fa-sign-out-alt" style="font-size:20px" aria-hidden="true"></i> <span>Logout</span></a></li>
            <?
        }
        // if($dados_cliente){
        //     echo '<li><a href="pages.php?page_id=5">Minha Conta</a></li>';
        //     echo '<li><a href="pages.php?page_id=5?logout=1">Logout</a></li>';
        // }
        // else{
        //     echo '<li><a href="pages.php?page_id=5">Login</a></li>';
        // }
		if($sub_menu==1)echo '</ul>';
	}
	$rs->db_close();
}



function pag_c($c=0){
    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj; 

    $sql = 'select pf.ID, pfl.Cabecalho, pf.img_ext as img_ext from products_families pf inner join products_families_lang pfl on pf.ID=pfl.ID_PAI where ID_ORG ='.$c;
	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
        ?>
        <div class="row fams">
        <?php
        while(!$rs->EOF())
		{
            $id         = $rs->db_data["ID"];
            $cabecalho  = $rs->db_data["Cabecalho"];
            $img    = $rs->db_data['img_ext'];
            
            $p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$id, $id, 1);
			?>
            <div class="col-md-4">
                <div class="fam_card">
                    <?php
                    if($img && file_exists($site_shell_url.'files/products_families/'.$id.'_1.'.$img)){
                        ?><img style="width:100%;max-width:40px;height: 40px;margin: 10px 5px 0 0;" src="files/products_families/<?= $id ?>_1.<?= $img ?>"/><?php
                    }
                    ?>
                    <a href="<?=$p_seo?>"><h4><?php echo stripslashes($cabecalho) ?></h4></a>
                </div>
            </div>
			<?
			$rs->db_next();
		}
        ?>
        </div>
        <?php
	}
	$rs->db_close();
}

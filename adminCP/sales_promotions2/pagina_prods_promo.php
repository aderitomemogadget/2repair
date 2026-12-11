<?php
require_once "settings.inc.php";
if($task=="apagar"){$task_button = write_lang('key_apagar_este_registo','Apagar este Registo');$task_form="apaga";}
elseif($task=="duplicar"){$task_button = write_lang('key_duplicar_este_registo','Duplicar este Registo');$task_form="duplicar";}
elseif($_GET[TBID]==0){$task_button = write_lang('key_gravar_novo_registo','Gravar Novo Registo');$task_form="insere";}
else {$task_button = write_lang('key_gravar_alteracoes','Gravar alterações');$task_form="altera";}

global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
$db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
$obj=new DataObj;


require_once "../layout/header.inc.php";
require_once "../layout/body.inc.php";
?>
<div class="center" style="position:relative" id="wp">
	<table class="t3" align="center" border="0" cellpadding="0" cellspacing="0">
	<tr>
		<td valign="top" align="left">
			<?php include "../layout/menus.inc.php"; ?>
			<div class="panel panel-inverse overflow-hidden m-b-12">
		        <div class="panel-heading">
		            <h4 style="color:#fff">PROMOÇÕES</h4>
		        </div>
		    </div>
			<table class="titulo_janela" width="100%" height="30px" cellspacing="0" cellpadding="5" border="0">
			<tr>
				<td valign="middle"><a href="list.php" class="branco"> &#60; Voltar para a lista de <?php echo MODULO.'</a>'; if(isset($DESIGNACAO) && $DESIGNACAO) echo ' - '.$DESIGNACAO;?> </td>
			</tr>
			</table>
			<table class="new_quadros" style="background:#FFF" width="100%" border=0 cellspacing=0 cellpadding="0" align="center">
			<tr>
				<td align="left" valign="top" class="preto" style="background:#FFF">
					<div class="wraper" id="wraper">
						
						<div class="clearboth"></div>
						<form name="formpromocoes" method="post" action="" enctype="multipart/form-data">
							<input type="hidden" name="DATACRIACAO" value="<?php echo (isset($DATACRIACAO) && $DATACRIACAO!='0000-00-00') ? $DATACRIACAO : date('Y-m-d')?>" />
							<input type="hidden" name="DATAALTERACAO" value="<?php echo (isset($DATACRIACAO) && $DATACRIACAO!='0000-00-00') ? date('Y-m-d') : '0000-00-00'?>" />
							<input type="hidden" name="user" value="<?php echo $user_sp.'['.date('YmdHis').'/'.$GLOBALS['admin_user'].'/'.$GLOBALS['admin_id'].']'?>" />
							<input type="hidden" name="m_lang" value="<?php echo $GLOBALS['admin_lang'];?>" />
							<input type="hidden" name="<?php echo TBID?>" value="<?php echo $promo_id;?>" />
							<input type="hidden" name="ctab" id="ctab" value="<?php echo (isset($_GET['tab']) && $_GET['tab'] > 0) ? $_GET['tab'] : '1';?>" />
							<input type="hidden" name="ctab2" id="ctab2" value="<?php echo (isset($_GET['tab2']) && $_GET['tab2'] > 0) ? $_GET['tab2'] : '1';?>" />
							<input type="hidden" name="ctab3" id="ctab3" value="<?php echo (isset($_GET['tab3']) && $_GET['tab3'] > 0) ? $_GET['tab3'] : '1';?>" />
							<input type="hidden" name="slashes" value="'" />
							<div class="tabtop-open3" id="tab1">
                                <table class="titulo_janela" width="100%" cellpadding="10" cellspacing="0" border="0">	
                                    <tr>
                                        <td style="color: #fff;padding: 5px;">ID</td>
                                        <td style="color: #fff;padding: 5px;">REF</td>
                                        <td style="color: #fff;padding: 5px;">MARCA</td>
                                        <td style="color: #fff;padding: 5px;">FAMILIA</td>
                                        <td style="color: #fff;padding: 5px;">DESIGNAÇÃO</td>
                                    </tr>
                                    <?php
                                        $rs = new DataObj;
                                        $sql = 'SELECT p.ID as ID, p.REF as REF, l.Cabecalho as DESIGNACAO, b.Nome as MARCA, f.Cabecalho as FAMILIA
                                                FROM products p
                                                INNER JOIN sales_promotions_products s ON s.PROD_ID=p.ID
                                                INNER JOIN products_lang l ON l.ID_PAI=p.ID
                                                INNER JOIN products_families_lang f ON f.ID_PAI=s.FAMILIAX
                                                INNER JOIN brands_lang b on b.ID=s.MARCAX
                                                WHERE s.promo_id= '.$_GET['prod_promo'].' AND DESCONTO = '.$_GET['Desconto'].' AND MARCAX = '.$_GET['sel_marca'].' AND FAMILIAX = '.$_GET['m_familia'];

                                        // echo '<pre>'.$sql.'</pre>';
                                        $rs->db_open($db_link, $DB_name, $sql);
                                        if(!$rs->EOF()){                                            
                                            while(!$rs->EOF()){
                                                ?>
                                                <tr height="30" bgcolor="#fff" onmouseover="this.style.backgroundColor='#DBE7F1'" onmouseout="this.style.backgroundColor='#fff'" style="background-color:#fff;">
                                                    <td><? echo '<a style="color: #000;" href="https://www.2repair.pt/adminCP/products/products.php?ID='.$rs->db_data['ID'].'" target="_blank">'.$rs->db_data['ID'].'</a>'; ?></td>
                                                    <td><? echo $rs->db_data['REF']; ?></td>
                                                    <td><? echo $rs->db_data['MARCA']; ?></td>
                                                    <td><? echo $rs->db_data['FAMILIA']; ?></td>
                                                    <td><? echo $rs->db_data['DESIGNACAO']; ?></td>
                                                </tr>
                                                <?php
                                                $rs->db_next();
                                            }
                                        }
                                        $rs->db_close();
                                    ?>
                                </table>
                            </div>
						</form>
					</div>
					<?php //show_page_buttons();?>
				</td>
			</tr>
			</table>
		</td>
		<td width="10px">&nbsp;</td>
		<td valign="top" width="200"><?php //show_fast_tools();?></td>
	</tr>
	</table>
	<img src="../images/bsh.png" width="100%" height="30px">
</div>
<?php require_once "../layout/bottom.inc.php";?>
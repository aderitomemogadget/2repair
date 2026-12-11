<?
	include "settings.inc.php";
	if($task=='apagar'){$task_button=write_lang('key_apagar_este_registo','Apagar este Registo');$task_form='apaga';}
	elseif($task=='duplicar'){$task_button=write_lang('key_duplicar_este_registo','Duplicar este Registo');$task_form='duplicar';}
	elseif($ID==0){$task_button=write_lang('key_gravar_novo_registo','Gravar Novo Registo');$task_form='insere';}
	else {$task_button=write_lang('key_gravar_alteracoes','Gravar alterações');$task_form='altera';}

	$D=getdate();
	$D2=getdate();
	$C="";$T="";$I1="";$I2="";$ordem="0";
	if($ID!=0)
	{
		if($ID!=0)
		{
			global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
			$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
			$rs=new DataObj;$rs2=new DataObj;
			$sql="Select * from reparacoes WHERE ID=$ID";
			$db_res=$rs->db_open($db_link,$DB_name,$sql);
			if($rs)
			{
				$IDb=$rs->db_data['ID'];
				$ID_Cliente=$rs->db_data['ID_Cliente'];
				$Marca=$rs->db_data['Marca'];
				$Modelo=$rs->db_data['Modelo'];
				$NumeroSerie=$rs->db_data['NumeroSerie'];
				$TipoEquipamento=$rs->db_data['TipoEquipamento'];
				$Referencia=$rs->db_data['Referencia'];
				$DescricaoAvaria=$rs->db_data['DescricaoAvaria'];
				$EstadoGeralEquipamento=$rs->db_data['EstadoGeralEquipamento'];
				$Acessorios=$rs->db_data['Acessorios'];
				$ObservacoesInternas=$rs->db_data['ObservacoesInternas'];
				$Observacoes=$rs->db_data['Observacoes'];
				$Estado=$rs->db_data['Estado'];
				$created_at=$rs->db_data['created_at'];
				$updated_at=$rs->db_data['updated_at'];
			}
			$rs->db_close(1);
		}
	}
	include "../layout/header.inc.php";
	include "../layout/body.inc.php";
?>
<div class="center">
	<form name="form" method="post" action="pagina_trata.php?prev=0&ID=<? echo $ID?>&ID_ORG=<? echo $ID_ORG?>&task_form=<? echo $task_form?>&dump=<? echo uniqID("")?>">
		<input type="hidden" name="slashes" value="'" />
		<input type="hidden" name="ID" value="<? echo $ID?>" />
    	<table class="t3" align="center" border=0 cellpadding=0 cellspacing=0>
        <tr>
            <td valign="top" align="left"><? include "../layout/menus.inc.php"; ?>
            	<div class="panel panel-inverse overflow-hidden m-b-12">
			        <div class="panel-heading">
			            <h4 style="color:#fff">REPARAÇÕES</h4>
			        </div>
			    </div>
                <table class="new_quadros" width="100%" border=0 cellspacing=0 cellpadding="0" align="center">
                <tr>
                    <td valign="top">
                    	<table width="100%" border=0 cellpadding="10" cellspacing=0 bgcolor="F6F6F6" class="border1">
                        <tr>
                            <td valign="top">

                                <table width="100%" border=0 cellspacing=0 cellpadding="2">
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_cliente','Cliente')?>:</td>
                                    <td align="left" valign="top"><? show_clientes($ID_Cliente,"clientes","ID_Cliente");?></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_marca','Marca')?>:</td>
                                    <td align="left" valign="top"><input class="form-control" name="Marca" maxlength="255" value="<? echo $Marca;?>"></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_modelo','Modelo')?>:</td>
                                    <td align="left" valign="top"><input class="form-control" name="Modelo" maxlength="255" value="<? echo $Modelo;?>"></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_numeroserie','Número de Série')?>:</td>
                                    <td align="left" valign="top"><input class="form-control" name="NumeroSerie" maxlength="255" value="<? echo $NumeroSerie;?>"></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_tipoequipamento','Tipo de Equipamento')?>:</td>
                                    <td align="left" valign="top"><input class="form-control" name="TipoEquipamento" maxlength="255" value="<? echo $TipoEquipamento;?>"></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_referencia','Referência')?>:</td>
                                    <td align="left" valign="top"><input class="form-control" name="Referencia" maxlength="255" value="<? echo $Referencia;?>"></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_decricaoavaria','Descrição da Avaria')?>:</td>
                                    <td align="left" valign="top"><textarea name="DescricaoAvaria" style="width:100%;height:100px"><?php echo $DescricaoAvaria;?></textarea></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_estadogeralequipamento','Estado Geral do Equipamento')?>:</td>
                                    <td align="left" valign="top"><textarea name="EstadoGeralEquipamento" style="width:100%;height:100px"><?php echo $EstadoGeralEquipamento;?></textarea></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_acessorios','Acessórios')?>:</td>
                                    <td align="left" valign="top"><textarea name="Acessorios" style="width:100%;height:100px"><?php echo $Acessorios;?></textarea></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_observacoes','Observações')?>:</td>
                                    <td align="left" valign="top"><textarea name="Observacoes" style="width:100%;height:100px"><?php echo $Observacoes;?></textarea></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_observacoesinternas','Observações Internas')?>:</td>
                                    <td align="left" valign="top"><textarea name="ObservacoesInternas" style="width:100%;height:100px" placeholder="Campo não visível para o cliente"><?php echo $ObservacoesInternas;?></textarea></td>
                                </tr>
                                <tr>
                                    <td class="preto" align="left" width="120"><? echo write_lang('key_estado','Estado')?>:</td>
                                    <td align="left" valign="top">
                                    	<select name="Estado" id="Estado" style="width:100%" class="form-control">
											<option value="1" <?=($Estado == 1 ? 'selected="selected"' : '')?>>Pendente</option>
											<option value="2" <?=($Estado == 2 ? 'selected="selected"' : '')?>>Em reparação</option>
											<option value="3" <?=($Estado == 3 ? 'selected="selected"' : '')?>>Concluída</option>
											<option value="4" <?=($Estado == 4 ? 'selected="selected"' : '')?>>Stand by</option>
											<option value="5" <?=($Estado == 5 ? 'selected="selected"' : '')?>>Cancelada</option>
                                    </td>
                                </tr>
                                </table>

                           </td>
                       </tr>
                       </table>
                	</td>
				</tr>
                </table><? show_page_buttons();?>
            </td>
            <td width="10px">&nbsp;</td>
			<td valign="top" width="200"><? show_fast_tools();?><br /></td>
		</tr>
		</table>
    </form>
</div>
<? 	include "../layout/bottom.inc.php";?>
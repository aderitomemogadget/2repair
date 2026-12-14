<?php
	include "settings.inc.php";
	
	if(isset($_POST['slashes']))
	{		
		$result = submeteDados();
		$res = $result['resultado'];
		$id_acao = $result['id_acao'];

		$acao = $result['acao']=='insere' ? 1 : 2;
		
		if(isset($_POST[TBID]) && $_POST[TBID] > 0 || $id_acao > 0) $retorno = 'pagina.php?'.TBID.'='.((isset($id_acao) && $id_acao > 0) ? $id_acao : $_POST[TBID]).'&tab='.preg_replace("/[^0-9]/","",$_POST['tab_a']);
		else $retorno = 'list.php';
	
		
		if($res)
		{ 
			// if($res == 'Não é possivel finalizar RMA sem devolver equipamento de empréstimo!'){
			if($res != 1){
				show_box_ERROR($acao, $retorno);
				?>
				<br>
				<table class="new_quadros" width="325px" cellspacing="0" cellpadding="4" border="0" align="center">
					<tr> 
						<td valign="top">
							<table width="300" cellspacing="0" cellpadding="0" border="0" align="center">
								<tr>
									<td class="preto" align="center">
										<br><br>
										<b>Não é possivel finalizar RMA sem devolver equipamento de empréstimo!</b>			
										<br><br>
									</td>
								</tr>
							</table>
						</td>
					</tr>
				</table>	
				<?php
			}
			else{				
				show_box_RMA_OK($acao, $retorno);
				
				?><br>
				<table class="new_quadros" width="325px" cellspacing="0" cellpadding="4" border="0" align="center">
				<tr> 
				<td valign="top">
				<table width="300" cellspacing="0" cellpadding="0" border="0" align="center">
				<tr>
				<td class="preto" align="center">
				<b>IMPRIMIR</b>			
				<br><br>
				
				<?php 
				// echo 'm_estado: '.$_POST['m_estado'];
				
				if($_POST['m_estado'] == 15 || $_POST['m_estado'] == 16 || $_POST['m_estado'] == 17 ||$_POST['m_estado'] == 18 || $_POST['m_estado'] == 10 || $_POST['m_estado'] == 11 || $_POST['m_estado'] == 12 ||$_POST['m_estado'] == 13 || $_POST['m_estado'] == 14){
					?>
					<input class="botao" name="button" style="height:30px; width:100px;" value=" IMPRIMIR 1 FOLHA " onclick="window.open('../gera_pdf5.php?idtracking=<?php echo $id_acao;?>&tipo=2&d=<?php echo date('YmdHis')?>&n_folhas=1','_blank')" type="button">
					<input class="botao" name="button" style="height:30px; width:100px;" value=" IMPRIMIR 2 FOLHAS " onclick="window.open('../gera_pdf5.php?idtracking=<?php echo $id_acao;?>&tipo=2&d=<?php echo date('YmdHis')?>&n_folhas=2','_blank')" type="button">
					<?php 
				}else{
					?>
					<input class="botao" name="button" style="height:30px; width:100px;" value=" IMPRIMIR 1 FOLHA " onclick="window.open('../gera_pdf5.php?idtracking=<?php echo $id_acao;?>&tipo=1&d=<?php echo date('YmdHis')?>&n_folhas=1','_blank')" type="button">
					<input class="botao" name="button" style="height:30px; width:100px;" value=" IMPRIMIR 2 FOLHAS " onclick="window.open('../gera_pdf5.php?idtracking=<?php echo $id_acao;?>&tipo=1&d=<?php echo date('YmdHis')?>&n_folhas=2','_blank')" type="button">
					<?php 
				}
				?>
				
				</td></tr></table>
				</td></tr></table>
				<?php
			}
		}
		else show_box_ERROR($acao, $retorno);
	}
	else show_box_ERROR(4,$retorno);
	
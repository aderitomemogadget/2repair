<?php

	$IDb2=intval($_GET['ID2']);
	$IDb=intval($_GET['ID']);
	include "settings.inc.php";

	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang,$Suppliers_nomes;
	$rs=new Dataobj;
	$rs2=new Dataobj;
?>
<div style="border:solid 1px #000">
	<div style="width: 100%;background-color: #000;color:#fff;padding:5px">HISTORICO DE VARIAÇÃO DE STOCK (últimos 100)</div>

	<div style="padding:0">
		<div style="background-color: #fff">

			<div style="position:absolute;right:18px;top:3px;z-index:4;cursor:pointer;color:#fff;font-size: 16px" onclick="close_prod('#prod_<?=$IDb2?>')"><i class="far fa-times-circle"></i></div>

			<div style="display:flex;background-color:#f6f6f6;padding:15px">

				<div >
						<div style="width:100%;float:left">
							<div style="background-color:#fffccc;padding:5px;width:150px;float:left;border:solid 1px #ccc">Enc. ID</div>
							<div style="background-color:#fffccc;padding:5px;width:100px;float:left;border:solid 1px #ccc">Cliente ID</div>
							<div style="background-color:#fffccc;padding:5px;width:50px;float:left;border:solid 1px #ccc">Qtd</div>
						</div>
						<?php

							$sql="Select * from reserva_stocks WHERE ID_Produto = $IDb2 order BY ID DESC limit 0,100";
							$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
							$rs2->db_open($db_link, $DB_name, $sql);
							$i=0;
							while(!$rs2->EOF())
							{
								$ENC_ID=$rs2->db_data['ID_PAI'];
								$ID_Cliente=$rs2->db_data['ID_Cliente'];
								$Qtd=$rs2->db_data['Qtd'];
								
								echo '<div style="width:100%;float:left">
									<div style="padding:5px;width:150px;float:left;border:solid 1px #ccc"><a href="../encomendas/pagina.php?ID='.$ENC_ID.'" target="_new">'.$ENC_ID.'&nbsp;</a></div>
									<div style="padding:5px;width:100px;float:left;border:solid 1px #ccc">'.$ID_Cliente.'&nbsp;</div>
									<div style="padding:5px;width:50px;float:left;border:solid 1px #ccc">'.$Qtd.'&nbsp;</div>
									</div>';

								$i++;

								$rs2->db_next();
							}
							$rs2->db_close();

						?>

				</div>
			</div>

		</div>
	</div>
</div>
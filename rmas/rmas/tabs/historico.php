<table width="100%" border=0 cellpadding="10" cellspacing=0 bgcolor="#F6F6F6" class="border1">
<tr>
<td valign="top">
	<table width="100%" cellpadding="5" cellspacing="0" border="1"
		   style="background-color: #FFF; color: black;">
		<thead>
		<th>Utilizador</th>
		<th>Estado</th>
		<th>Data Hora</th>
		</thead>
		<tbody>
		<?php
        require_once dirname(__DIR__, 3).'/core/rma_orcamentos.php';
        $historicoRmaId = (int)$ID;
		$rs3->db_open($db_link,$DB_name,"SELECT rl.*,u.Nome FROM rmas_logs rl LEFT JOIN logins u ON (u.ID=rl.login_id) WHERE rl.rma_id=$historicoRmaId ORDER BY rl.criado DESC, rl.ID DESC");
		if ($rs3->EOF()) {
			?>
			<tr>
				<td colspan="3" align="center">Não existem registos</td>
			</tr>
			<?php
		} else {
			while (!$rs3->EOF()) {
                $eventoCliente = rma_orcamento_evento_cliente($rs3->db_data);
				?>
				<tr>
					<td><?php echo htmlspecialchars($eventoCliente ? $eventoCliente['cliente'] : ($rs3->db_data['Nome'] ?: 'Utilizador indisponível'), ENT_QUOTES, 'UTF-8'); ?></td>
					<td>
						<?php
                            if ($eventoCliente) echo htmlspecialchars($eventoCliente['acao'], ENT_QUOTES, 'UTF-8');
							elseif(isset($GLOBALS['estados_rmas']))
							{							
								$estados_rmas = estado_encomenda_rmas($rs3->db_data['estado'], 'pt');
			
								echo htmlspecialchars($estados_rmas['titulo'], ENT_QUOTES, 'UTF-8');
							}
						?>
					</td>
					<td align="center"><?php echo htmlspecialchars($rs3->db_data['criado'], ENT_QUOTES, 'UTF-8'); ?></td>
				</tr>
				<?php
				$rs3->db_next();
			}
		}
		?>
		</tbody>
	</table>
</td>
</tr>
</table>

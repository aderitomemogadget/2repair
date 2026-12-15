<?php
global $admin_id,$admin_user,$site_http_url,$ss_id;
$mens = Bottom_count_msgs("",$ss_id);

if($GLOBALS['admin_lang'] == 'en') $txt_lingua_on = 'A trabalhar na língua Inglês';
elseif($GLOBALS['admin_lang'] == 'es') $txt_lingua_on = 'A trabalhar na língua Espanhol';
elseif($GLOBALS['admin_lang'] == 'fr') $txt_lingua_on = 'A trabalhar na língua Francês';
else $txt_lingua_on = 'A trabalhar na língua Português';

global $admin_id;
$dados = getDadosAdministrador($admin_id);
if($dados['Nome'] != '') $admin_user = $dados['Nome'];


?>
<div class="topo rma-toolbar" role="banner">
	<div class="admint1">
		<?php if (isset($dados['Permissoes'][8]) && $dados['Permissoes'][8] == 1) pesquisa_RMAS(); ?>
		<div class="rma-account-actions" role="navigation" aria-label="Conta">
			<?php if (isset($dados['Permissoes'][4]) && $dados['Permissoes'][4] == 1): ?>
				<a title="<?=htmlspecialchars(write_lang('key_mensagens_internas','Mensagens Internas'), ENT_QUOTES, 'UTF-8')?>" href="<?=$site_http_url?>rmas/messages/index.php">
					Mensagens<?php if ($mens): ?> <span class="rma-unread"><?=intval($mens)?></span><?php endif; ?>
				</a>
			<?php endif; ?>
			<?php if (isset($dados['Permissoes'][1]) && $dados['Permissoes'][1] == 1): ?>
				<a title="<?=htmlspecialchars(write_lang('key_lista_de_utilizadores','Lista de Utilizadores'), ENT_QUOTES, 'UTF-8')?>" href="<?=$site_http_url?>rmas/users/list.php">Utilizadores</a>
			<?php endif; ?>
			<span class="rma-signed-in">
				<?=htmlspecialchars(write_lang('key_bem_vindo','Bem-vindo'), ENT_QUOTES, 'UTF-8')?>
				<strong><?=htmlspecialchars((string)($dados['Nome'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?></strong>
			</span>
			<a class="rma-sign-out" title="<?=htmlspecialchars(write_lang('key_logout','Logout'), ENT_QUOTES, 'UTF-8')?>" href="<?=$site_http_url?>rmas/logout.php">Sair</a>
		</div>
	</div>
</div>
<?php
function pesquisa_RMAS()
{
	global $site_http_url;
	if (substr_count($_SERVER['REQUEST_URI'], '_trata.php')) return;
	?>
	<form class="rma-quick-search" role="search" action="<?=$site_http_url?>rmas/rmas/list.php" method="get">
		<input id="rma-top-search" type="text" name="top_search" aria-label="Pesquisa global de assistências"
			placeholder="Pesquisar RMA, cliente ou equipamento…"
			value="<?=htmlspecialchars(is_string($_GET['top_search'] ?? null) ? $_GET['top_search'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?>" />
		<button type="submit">Pesquisar</button>
	</form>
	<?php
}

function Bottom_count_msgs($folder,$user_id)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang,$admin_id;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;
    $total=0;
	$sql="SELECT count(*) as total FROM mensagens WHERE ID_Cliente =$admin_id AND was_read=0 ";
	$hRes=$rs->db_open($db_link,$DB_name,$sql);
	if(!$hRes)	echo db_error($db_link);
	else $total=$rs->db_data["total"];
	$rs->db_close();
	return $total;
}?>
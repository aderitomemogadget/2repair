<?php
include __DIR__.'/settings.inc.php'; // Sessao autenticada e permissao 9 (encomendas).
require_once dirname(dirname(__DIR__)).'/core/webservices/moloni/integration.php';
date_default_timezone_set('Europe/Lisbon');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
function moloni_bo_h($value) { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
$message=''; $error=''; $lookup=array(); $jobs=array(); $installed=false; $connected=false; $config=array();
$endpoint='companies/getAll';
$preview=null; $previewId=0;
if(empty($_SESSION['moloni_csrf'])) {
    $strong=false; $bytes=openssl_random_pseudo_bytes(32,$strong);
    if(!$bytes || !$strong) die('Nao foi possivel iniciar a sessao Moloni.');
    $_SESSION['moloni_csrf']=bin2hex($bytes);
}
try {
    $config=moloni_2repair_config();
    $store=new Moloni2RepairStore;
    $installed=$store->installed();
    $api=new Moloni2RepairClient($config,$store);
    // Mostrar a autorizacao guardada mesmo quando uma validacao posterior falha.
    $connected=$installed && $api->connected();
    if(isset($_GET['code']) || isset($_GET['error'])) {
        $state=isset($_GET['state'])?(string)$_GET['state']:'';
        if(empty($_SESSION['moloni_oauth_state']) || empty($_SESSION['moloni_oauth_time']) || time()-$_SESSION['moloni_oauth_time']>600 || !hash_equals($_SESSION['moloni_oauth_state'],$state)) throw new Moloni2RepairException('Autorizacao expirada ou estado invalido. Repetir a ligacao.');
        unset($_SESSION['moloni_oauth_state'],$_SESSION['moloni_oauth_time']);
        if(isset($_GET['error'])) throw new Moloni2RepairException('A autorizacao Moloni foi recusada.');
        if(!$installed) throw new Moloni2RepairException('Instalar primeiro as tabelas.');
        $store->lock();
        try { $api->authorize((string)$_GET['code']); }
        catch(Exception $e) { $store->unlock(); throw $e; }
        $store->unlock();
        header('Location: moloni.php?connected=1'); exit();
    }
    if($_SERVER['REQUEST_METHOD']==='POST') {
        if(empty($_POST['csrf']) || !hash_equals($_SESSION['moloni_csrf'],(string)$_POST['csrf'])) throw new Moloni2RepairException('Sessao expirada. Recarregar a pagina.');
        $action=isset($_POST['action'])?(string)$_POST['action']:'';
        if($action==='install') { $store->install(); $installed=true; $message='Tabelas instaladas. Os dados existentes foram preservados.'; }
        elseif(!$installed) throw new Moloni2RepairException('Instalar primeiro as tabelas.');
        elseif($action==='connect') {
            if(empty($config['developer_id']) || empty($config['client_secret']) || parse_url($config['redirect_uri'],PHP_URL_SCHEME)!=='https') throw new Moloni2RepairException('Preencher os acessos e o endereco de retorno em conf/moloni.local.php.');
            $_SESSION['moloni_oauth_state']=bin2hex(openssl_random_pseudo_bytes(32));
            $_SESSION['moloni_oauth_time']=time();
            header('Location: '.$api->authorizationUrl($_SESSION['moloni_oauth_state'])); exit();
        } elseif($action==='retry') {
            $id=isset($_POST['order_id'])?(int)$_POST['order_id']:0;
            $store->lock();
            try {
                $job=$store->job($id);
                if(!$job || (int)$job['document_id']>0 || !in_array($job['status'],array('review','retry','uncertain','sending'),true)) throw new Moloni2RepairException('Este registo nao pode ser repetido.');
                // Um envio incerto continua incerto: o worker so pesquisa e nunca repete o POST.
                $status=in_array($job['status'],array('sending','uncertain'),true)?'uncertain':'retry';
                $store->updateJob($id,array('status'=>$status,'attempts'=>0,'last_error'=>'','next_attempt'=>null));
            } catch(Exception $e) { $store->unlock(); throw $e; }
            $store->unlock(); $message='Registo preparado para nova verificacao na proxima execucao do cron.';
        } elseif($action==='preview') {
            $previewId=isset($_POST['preview_order_id'])?(int)$_POST['preview_order_id']:0;
            $store->lock();
            try {
                $exporter=new Moloni2RepairExporter($config,$store,$api);
                $preview=$exporter->preview($previewId);
                $_SESSION['moloni_test_preview']=array('id'=>$previewId,'time'=>time(),'hash'=>$preview['snapshot_hash']);
            } finally { $store->unlock(); }
        } elseif($action==='manual_test') {
            $previewId=isset($_POST['preview_order_id'])?(int)$_POST['preview_order_id']:0;
            $approved=isset($_SESSION['moloni_test_preview'])?$_SESSION['moloni_test_preview']:array();
            if (empty($_POST['confirm_test']) || $_POST['confirm_test']!=='1' || empty($approved['id']) || $approved['id']!==$previewId || time()-$approved['time']>600) throw new Moloni2RepairException('Validar novamente a encomenda e confirmar a criacao do rascunho de teste.');
            $exporter=new Moloni2RepairExporter($config,$store,$api);
            $testJob=$exporter->manualTest($previewId,$approved['hash']);
            if ($testJob['status']!=='done') throw new Moloni2RepairException($testJob['last_error']);
            unset($_SESSION['moloni_test_preview']);
            $message='Rascunho de teste criado/confirmado no Moloni: documento #'.(int)$testJob['document_id'].', referencia '.$testJob['reference'].'. O pagamento da encomenda foi mantido.';
        } elseif($action==='lookup') {
            $allowed=array('companies/getAll','documentSets/getAll','taxes/getAll','paymentMethods/getAll','maturityDates/getAll','measurementUnits/getAll','productCategories/getAll','countries/getAll');
            $endpoint=isset($_POST['endpoint'])?(string)$_POST['endpoint']:'';
            if(!in_array($endpoint,$allowed,true)) throw new Moloni2RepairException('Consulta nao permitida.');
            $store->lock();
            try { $raw=$api->request($endpoint,array('qty'=>50,'offset'=>0)); }
            catch(Exception $e) { $store->unlock(); throw $e; }
            $store->unlock();
            // Mostrar apenas identificadores e designacoes, nunca a resposta completa da API.
            $lookup=moloni_2repair_lookup_rows($endpoint,$raw);
        }
    }
    if($installed) {
        $connected=$api->connected();
    }
} catch(Exception $e) { $error=$e->getMessage(); }
// Recarregar acompanhamento mesmo que a criacao/validacao tenha falhado.
$page=isset($_GET['p'])?max(1,(int)$_GET['p']):1;
if($installed) {
    try { $jobs=$store->rows('SELECT * FROM moloni_2repair_jobs ORDER BY order_id DESC LIMIT 25 OFFSET '.(($page-1)*25)); }
    catch(Exception $e) { if(!$error)$error=$e->getMessage(); }
}
include '../layout/header.inc.php';
include '../layout/body.inc.php';
?>
<style>
.moloni-panel{max-width:1250px;margin:28px auto;padding:28px;background:#fff;border:1px solid #dce5ed;border-radius:12px;color:#273442;font-size:14px;line-height:1.55}.moloni-panel h1{font-size:26px;margin:0 0 12px}.moloni-panel h2{font-size:20px;margin:26px 0 14px}.moloni-panel .moloni-notice{position:static;float:none;display:block;width:auto;box-sizing:border-box;padding:14px;background:#eef6fc;margin:16px 0;border-radius:6px}.moloni-panel .moloni-notice-error{background:#fff0ed}.moloni-panel button,.moloni-panel select{font-size:14px}.moloni-panel form{display:inline-block;margin:5px 8px 5px 0}.moloni-panel button,.moloni-panel .link{padding:10px 16px;border:0;border-radius:5px;background:#0088dd;color:white;cursor:pointer}.moloni-panel button:hover{background:#273442}.moloni-panel table{width:100%;border-collapse:collapse}.moloni-panel th,.moloni-panel td{padding:12px;border-bottom:1px solid #e4ebf1;text-align:left;vertical-align:top}.moloni-panel .scroll{overflow:auto}.moloni-panel code{white-space:normal}.moloni-panel small{display:block;color:#657588}
</style>
<main class="moloni-panel">
<p><a href="list.php">&larr; Encomendas</a></p>
<h1>Integra&ccedil;&atilde;o Moloni</h1>
<p>Notas de encomenda em rascunho ap&oacute;s confirma&ccedil;&atilde;o do pagamento. O processamento &eacute; executado pela tarefa agendada.</p>
<?php if($error){?><div class="moloni-notice moloni-notice-error"><?php echo moloni_bo_h($error);?></div><?php } ?>
<?php if($message || isset($_GET['connected'])){?><div class="moloni-notice"><?php echo moloni_bo_h($message?$message:'Conta autorizada. Conferir empresa e configuracoes antes de ativar.');?></div><?php } ?>
<div class="moloni-notice">
<strong>Envio: <?php echo !empty($config['enabled'])?'ativado na configura&ccedil;&atilde;o':'desligado';?></strong>
<small>Tabelas: <?php echo $installed?'instaladas':'por instalar';?> &middot; Conta: <?php echo $connected?'autoriza&ccedil;&atilde;o guardada':'por autorizar';?></small>
<?php if($config){foreach(moloni_2repair_errors($config) as $issue){?><div><?php echo moloni_bo_h($issue);?></div><?php }} ?>
</div>
<?php if(!$installed){?><form method="post"><input type="hidden" name="csrf" value="<?php echo moloni_bo_h($_SESSION['moloni_csrf']);?>"><button name="action" value="install">Instalar tabelas da integra&ccedil;&atilde;o</button></form><?php }else{ ?>
<form method="post"><input type="hidden" name="csrf" value="<?php echo moloni_bo_h($_SESSION['moloni_csrf']);?>"><button name="action" value="connect">Autorizar / voltar a ligar ao Moloni</button></form>
<form method="post"><input type="hidden" name="csrf" value="<?php echo moloni_bo_h($_SESSION['moloni_csrf']);?>"><input type="hidden" name="action" value="lookup"><select name="endpoint"><option value="companies/getAll" <?php if($endpoint==='companies/getAll') echo 'selected'; ?>>Empresas</option><option value="countries/getAll" <?php if($endpoint==='countries/getAll') echo 'selected'; ?>>Pa&iacute;ses</option><option value="documentSets/getAll" <?php if($endpoint==='documentSets/getAll') echo 'selected'; ?>>S&eacute;ries</option><option value="taxes/getAll" <?php if($endpoint==='taxes/getAll') echo 'selected'; ?>>Impostos</option><option value="paymentMethods/getAll" <?php if($endpoint==='paymentMethods/getAll') echo 'selected'; ?>>Pagamentos</option><option value="maturityDates/getAll" <?php if($endpoint==='maturityDates/getAll') echo 'selected'; ?>>Prazos de pagamento</option><option value="measurementUnits/getAll" <?php if($endpoint==='measurementUnits/getAll') echo 'selected'; ?>>Unidades</option><option value="productCategories/getAll" <?php if($endpoint==='productCategories/getAll') echo 'selected'; ?>>Fam&iacute;lias de artigos</option></select> <button>Consultar IDs Moloni</button></form>
<?php } ?>
<?php if($lookup){?><h2>Identificadores para configura&ccedil;&atilde;o</h2><table><tr><th>ID</th><th>Designa&ccedil;&atilde;o</th><th>Tipo</th><th>Valor</th></tr><?php foreach($lookup as $row){?><tr><?php foreach($row as $value){?><td><?php echo moloni_bo_h($value);?></td><?php }?></tr><?php }?></table><?php } ?>
<?php if($installed){ ?>
<h2>Validar uma encomenda sem enviar</h2>
<p>Confere dados, totais e correspond&ecirc;ncias de artigos. Permite encomendas por pagar e envio desligado; n&atilde;o cria documentos nem altera o pagamento.</p>
<form method="post"><input type="hidden" name="csrf" value="<?php echo moloni_bo_h($_SESSION['moloni_csrf']); ?>"><input type="hidden" name="action" value="preview"><label for="preview_order_id">N.&ordm; da encomenda</label> <input id="preview_order_id" name="preview_order_id" type="number" min="1" value="<?php echo $previewId?(int)$previewId:''; ?>" required> <button>Validar sem enviar</button></form>
<?php if($preview){ ?><div class="moloni-notice">Encomenda #<?php echo (int)$preview['order_id']; ?> validada: <?php echo number_format($preview['total'],2,',','.'); ?> &euro;. Pagamento: <?php echo $preview['paid']?'confirmado':'por pagar'; ?>. Nenhum documento criado.</div>
<table><tr><th>Refer&ecirc;ncia</th><th>ID artigo Moloni</th><th>Quantidade</th><th>Total com IVA</th></tr><?php foreach($preview['lines'] as $line){ ?><tr><td><?php echo moloni_bo_h($line['reference']); ?></td><td><?php echo (int)$line['product_id']; ?></td><td><?php echo moloni_bo_h($line['qty']); ?></td><td><?php echo number_format($line['total'],2,',','.'); ?> &euro;</td></tr><?php } ?></table>
<?php if(empty($config['enabled']) && $config['document_type']==='purchaseOrder' && (int)$config['document_status']===0){ ?>
<form method="post"><input type="hidden" name="csrf" value="<?php echo moloni_bo_h($_SESSION['moloni_csrf']); ?>"><input type="hidden" name="action" value="manual_test"><input type="hidden" name="preview_order_id" value="<?php echo (int)$preview['order_id']; ?>">
<p>Cria no Moloni uma Nota de Encomenda em rascunho identificada como TESTE. Pode criar a ficha de cliente se ainda n&atilde;o existir. Mant&eacute;m o pagamento e o envio autom&aacute;tico desligado.</p>
<label><input type="checkbox" name="confirm_test" value="1" required> Confirmo criar o rascunho de teste da encomenda #<?php echo (int)$preview['order_id']; ?>, no total de <?php echo number_format($preview['total'],2,',','.'); ?> &euro;.</label> <button>Criar rascunho de teste no Moloni</button></form>
<?php } } } ?>
<h2>Acompanhamento das encomendas</h2>
<div class="scroll"><table><thead><tr><th>Encomenda</th><th>Estado</th><th>Documento Moloni</th><th>Tentativas</th><th>Informa&ccedil;&atilde;o</th><th>A&ccedil;&atilde;o</th></tr></thead><tbody>
<?php $labels=array('pending'=>'Pendente','retry'=>'A repetir','sending'=>'A aguardar confirma&ccedil;&atilde;o','uncertain'=>'Envio por confirmar','review'=>'Requer confer&ecirc;ncia','done'=>'Integrada'); foreach($jobs as $job){?>
<tr><td><a href="edita.php?ID=<?php echo (int)$job['order_id'];?>"><?php echo (int)$job['order_id'];?></a></td><td><?php echo isset($labels[$job['status']])?$labels[$job['status']]:moloni_bo_h($job['status']);?></td><td><?php echo (int)$job['document_id']?(int)$job['document_id']:'&mdash;';?><small><?php echo moloni_bo_h($job['reference']);?></small></td><td><?php echo (int)$job['attempts'];?></td><td><?php echo moloni_bo_h($job['last_error']);?><small><?php echo moloni_bo_h($job['updated_at']);?></small></td><td><?php if(!$job['document_id'] && $job['status']!=='done'){?><form method="post"><input type="hidden" name="csrf" value="<?php echo moloni_bo_h($_SESSION['moloni_csrf']);?>"><input type="hidden" name="order_id" value="<?php echo (int)$job['order_id'];?>"><button name="action" value="retry">Verificar novamente</button></form><?php }?></td></tr>
<?php } if(!$jobs){?><tr><td colspan="6">Ainda n&atilde;o existem encomendas processadas. Conferir configura&ccedil;&atilde;o, autoriza&ccedil;&atilde;o e tarefa agendada.</td></tr><?php } ?>
</tbody></table></div>
<?php if($installed){?><p><?php if($page>1){?><a href="?p=<?php echo $page-1;?>">Anterior</a> &middot; <?php }?><a href="?p=<?php echo $page+1;?>">Seguinte</a></p><?php } ?>
<p><small>Um envio sem confirma&ccedil;&atilde;o &eacute; pesquisado no Moloni antes de qualquer outra a&ccedil;&atilde;o. N&atilde;o repetir documentos manualmente sem conferir a refer&ecirc;ncia.</small></p>
</main>
<?php include '../layout/bottom.inc.php'; ?>

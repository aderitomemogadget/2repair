<?php
include __DIR__.'/settings.inc.php';
require_once dirname(dirname(__DIR__)).'/core/expedicoes.php';
date_default_timezone_set('Europe/Lisbon');
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
$error='';$message='';$installed=false;$order=null;$jobs=array();$events=array();$config=expedicoes_config();
if(empty($_SESSION['shipping_csrf'])){$strong=false;$b=openssl_random_pseudo_bytes(32,$strong);if(!$b||!$strong)die('Nao foi possivel iniciar sessao de expedicoes.');$_SESSION['shipping_csrf']=bin2hex($b);}
$orderId=isset($_GET['order_id'])?(int)$_GET['order_id']:0;
try{
    $s=new ExpedicoesStore;$installed=$s->installed();
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(empty($_POST['csrf'])||!hash_equals($_SESSION['shipping_csrf'],(string)$_POST['csrf']))throw new ExpedicaoException('Sessao expirada. Recarregar a pagina.');
        $action=isset($_POST['action'])?(string)$_POST['action']:'';
        $orderId=isset($_POST['order_id'])?(int)$_POST['order_id']:0;
        if($action==='install'){$s->install();$installed=true;$message='Tabelas instaladas. API e emails mantem-se desligados na configuracao inicial.';}
        elseif(!$installed)throw new ExpedicaoException('Instalar primeiro as tabelas.');
        else{
            $s->lock();
            try{
                if($action==='tracking'){
                    $o=$s->order($orderId);
                    expedicao_guardar_tracking($orderId,isset($_POST['tracking'])?$_POST['tracking']:'');
                    $j=$s->job($orderId);
                    if($j)$s->updateJob($orderId,'manual','Numero confirmado manualmente no BO.',$j['remote_id'],trim($_POST['tracking']));
                    $s->enqueueNotice($s->order($orderId),$config);
                    $message='Tracking guardado nos dois campos. O aviso aguarda a confirmacao de expedicao e a ativacao dos emails.';
                }elseif($action==='prepare'){
                    $o=$s->order($orderId);$p=isset($_POST['parcels'])?(int)$_POST['parcels']:0;$kg=isset($_POST['weight'])?(float)str_replace(',','.',$_POST['weight']):0;
                    if($p<1||$p>999||$kg<=0||$kg>10000)throw new ExpedicaoException('Volumes ou peso invalidos.');
                    // Validar os dados locais antes de agendar; nenhum pedido externo no BO.
                    $api=new Nacex2RepairClient($config);
                    $api->payload($o,array('reference'=>'2REPAIR-ENC-'.$orderId,'parcels'=>$p,'weight'=>$kg));
                    $s->queueShipment($o,$p,$kg);$message='Pedido preparado. So sera transmitido quando API e contrato estiverem configurados e o cron executar.';
                }elseif($action==='shipped'){
                    $o=$s->order($orderId);$i=expedicao_info($o,$config);
                    if(empty($_POST['handoff']))throw new ExpedicaoException('Confirmar a entrega da mercadoria a transportadora.');
                    if($i['tracking']===''||$i['conflict']||in_array($i['carrier'],array('unknown','pickup'),true))throw new ExpedicaoException('Guardar primeiro um numero de envio e transportadora validos.');
                    if(in_array((string)$o['Estado'],array('','-1','17','19','20','21','22','23','24','25','26'),true)||!empty($o['Anulada']))throw new ExpedicaoException('Esta encomenda nao pode ser marcada como expedida.');
                    $s->execute("UPDATE encomendas SET Estado='16',Data_expedicao=NOW() WHERE ID=".$orderId);
                    $s->enqueueNotice($s->order($orderId),$config);$message='Expedicao confirmada. Aviso preparado; envio de emails '.($config['emails_enabled']?'ativo.':'desligado.');
                }elseif($action==='retry_notice'){
                    $key=isset($_POST['event_key'])?(string)$_POST['event_key']:'';
                    $e=$s->one('SELECT * FROM shipping_2repair_outbox WHERE event_key='.$s->quote($key));
                    if(!$e||!in_array($e['status'],array('failed','review'),true))throw new ExpedicaoException('Este aviso nao pode ser repetido automaticamente.');
                    $s->noticeStatus($key,'pending',0);$message='Aviso preparado para nova tentativa quando o envio estiver ativo.';
                }else throw new ExpedicaoException('Acao nao reconhecida.');
            }catch(Exception $e){$s->unlock();throw $e;}
            $s->unlock();
        }
    }
    if($orderId>0)$order=$s->order($orderId);
    if($installed){
        $jobs=$s->rows('SELECT * FROM shipping_2repair_jobs ORDER BY updated_at DESC LIMIT 30');
        $events=$s->rows('SELECT * FROM shipping_2repair_outbox ORDER BY created_at DESC LIMIT 30');
    }
}catch(Exception $e){$error=$e->getMessage();}
$api=new Nacex2RepairClient($config);$issues=$api->errors();
include '../layout/header.inc.php';include '../layout/body.inc.php';
function shipping_label($status){$labels=array('pending'=>'Pendente','sending'=>'Envio por confirmar','confirmed'=>'Confirmada pela NACEX','created'=>'Criada na NACEX','manual'=>'Tracking manual','uncertain'=>'Requer confirmacao','review'=>'Requer conferencia','failed'=>'Envio falhou','sent'=>'Email enviado');return isset($labels[$status])?$labels[$status]:$status;}
function shipping_csrf(){echo '<input type="hidden" name="csrf" value="'.expedicao_h($_SESSION['shipping_csrf']).'">';}
?>
<style>
.shipping-panel{max-width:1250px;margin:28px auto;background:#fff;padding:30px;border-radius:12px;color:#273442;font-size:14px;line-height:1.55}.shipping-panel h1{font-size:27px}.shipping-panel h2{font-size:20px;margin:26px 0 16px}.shipping-panel .shipping-note{padding:16px;margin:18px 0;background:#eef6fc;border-radius:7px;position:static;float:none}.shipping-panel .shipping-error{background:#fff0ed}.shipping-panel form{margin:12px 0}.shipping-panel label{display:inline-block;margin:8px 14px 8px 0}.shipping-panel input,.shipping-panel button{padding:9px 12px;font-size:14px;border:1px solid #ccd9e5;border-radius:5px}.shipping-panel button{background:#0088dd;color:white;border:0;cursor:pointer}.shipping-panel button:hover{background:#273442}.shipping-panel table{width:100%;border-collapse:collapse}.shipping-panel th,.shipping-panel td{text-align:left;padding:12px;border-bottom:1px solid #e1e9f0;vertical-align:top}.shipping-panel .shipping-scroll{overflow:auto}.shipping-panel small{display:block;color:#637587}
</style>
<main class="shipping-panel">
<a href="list.php">&larr; Encomendas</a><h1>NACEX / Tracking / Avisos</h1>
<p>Prepare a expedi&ccedil;&atilde;o, confirme o n&uacute;mero de envio e acompanhe os avisos ao cliente.</p>
<?php if($error){?><div class="shipping-note shipping-error"><?php echo expedicao_h($error);?></div><?php } ?>
<?php if($message){?><div class="shipping-note"><?php echo expedicao_h($message);?></div><?php } ?>
<div class="shipping-note"><strong>Emails: <?php echo $config['emails_enabled']?'ATIVOS':'DESLIGADOS — sem tentativas SMTP';?></strong><small>API NACEX: <?php echo $config['api_enabled']?'ativada na configura&ccedil;&atilde;o':'desligada';?>. Tabelas: <?php echo $installed?'instaladas':'por instalar';?>.</small><?php foreach($issues as $issue){?><div><?php echo expedicao_h($issue);?></div><?php }?></div>
<?php if(!$installed){?><form method="post"><?php shipping_csrf();?><button name="action" value="install">Instalar tabelas de expedi&ccedil;&otilde;es e avisos</button></form><?php } ?>
<form method="get"><label>Encomenda <input type="number" name="order_id" min="1" value="<?php echo $orderId?$orderId:'';?>" required></label><button>Abrir encomenda</button></form>
<?php if($order){$info=expedicao_info($order,$config);?><h2>Encomenda #<?php echo (int)$order['ID'];?></h2><p><?php echo expedicao_tracking_html($order,$config);?></p><?php if($installed){?>
<form method="post"><?php shipping_csrf();?><input type="hidden" name="order_id" value="<?php echo (int)$order['ID'];?>"><label>N&uacute;mero de envio <input name="tracking" maxlength="100" value="<?php echo expedicao_h($info['tracking']);?>" required></label><button name="action" value="tracking">Guardar tracking manual</button><small>Use o n&uacute;mero confirmado pela transportadora. Ambos os campos do site ficam alinhados.</small></form>
<?php if($info['carrier']==='nacex'){?><form method="post"><?php shipping_csrf();?><input type="hidden" name="order_id" value="<?php echo (int)$order['ID'];?>"><label>Volumes <input name="parcels" type="number" min="1" max="999" required></label><label>Peso total (kg) <input name="weight" type="number" min="0.001" step="0.001" required></label><button name="action" value="prepare">Preparar cria&ccedil;&atilde;o NACEX</button><small>A cria&ccedil;&atilde;o exige credenciais, servi&ccedil;o contratado e formato de resposta confirmados. N&atilde;o comunica que a mercadoria j&aacute; foi entregue ao transportador.</small></form><?php } ?>
<form method="post"><?php shipping_csrf();?><input type="hidden" name="order_id" value="<?php echo (int)$order['ID'];?>"><label><input type="checkbox" name="handoff" value="1" required> Confirmo que a encomenda foi entregue &agrave; transportadora.</label><button name="action" value="shipped">Confirmar expedi&ccedil;&atilde;o e preparar aviso</button></form>
<?php }} ?>
<h2>Pedidos NACEX</h2><div class="shipping-scroll"><table><tr><th>Encomenda</th><th>Estado</th><th>N&uacute;mero</th><th>Informa&ccedil;&atilde;o</th></tr><?php foreach($jobs as $j){?><tr><td><a href="?order_id=<?php echo (int)$j['order_id'];?>"><?php echo (int)$j['order_id'];?></a></td><td><?php echo expedicao_h(shipping_label($j['status']));?></td><td><?php echo expedicao_h($j['tracking']);?></td><td><?php echo expedicao_h($j['last_error']);?><small><?php echo expedicao_h($j['reference']);?></small></td></tr><?php }if(!$jobs){?><tr><td colspan="4">Sem pedidos NACEX preparados.</td></tr><?php }?></table></div>
<h2>Avisos de expedi&ccedil;&atilde;o</h2><p>Com os emails desligados, os avisos permanecem pendentes. N&atilde;o s&atilde;o marcados como enviados.</p><div class="shipping-scroll"><table><tr><th>Encomenda</th><th>Transportadora / Tracking</th><th>Estado</th><th>Tentativas</th><th>Informa&ccedil;&atilde;o</th><th>A&ccedil;&atilde;o</th></tr><?php foreach($events as $e){?><tr><td><a href="?order_id=<?php echo (int)$e['order_id'];?>"><?php echo (int)$e['order_id'];?></a></td><td><?php echo expedicao_h(strtoupper($e['carrier']).' / '.$e['tracking']);?></td><td><?php echo expedicao_h(shipping_label($e['status']));?></td><td><?php echo (int)$e['attempts'];?></td><td><?php echo expedicao_h($e['last_error']);?></td><td><?php if(in_array($e['status'],array('failed','review'),true)){?><form method="post"><?php shipping_csrf();?><input type="hidden" name="event_key" value="<?php echo expedicao_h($e['event_key']);?>"><button name="action" value="retry_notice">Preparar nova tentativa</button></form><?php }?></td></tr><?php }if(!$events){?><tr><td colspan="6">Ainda n&atilde;o existem avisos preparados.</td></tr><?php }?></table></div>
<p><small>Pedidos ou emails sem confirma&ccedil;&atilde;o n&atilde;o s&atilde;o repetidos automaticamente. Conferir com a ag&ecirc;ncia/servidor antes de qualquer reenvio.</small></p>
</main>
<?php include '../layout/bottom.inc.php'; ?>

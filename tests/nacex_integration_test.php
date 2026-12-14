<?php
if(PHP_SAPI!=='cli')exit();
error_reporting(E_ALL);
require dirname(__DIR__).'/core/expedicoes.php';
function shipping_assert($ok,$msg){if(!$ok)throw new Exception($msg);}
$c=require dirname(__DIR__).'/core/webservices/nacex/config.example.php';
$o=array('ID'=>100,'Metodo_envio'=>10,'Tracking_code'=>'','IDGuia'=>'1234/5678','Estado'=>'16','Anulada'=>0,
    'Encomenda_Paga'=>1,'TotalDocComIva'=>49.90,'enc_Nome'=>'Nome','enc_Apelido'=>'Teste','enc_Email'=>'teste@example.invalid',
    'enc_Nome_ent'=>'Nome','enc_Apelido_ent'=>'Teste','enc_Morada_ent'=>'Rua de teste 1','enc_Codigo_Postal_ent'=>'4465-741',
    'enc_Pais_ent'=>165,'enc_Cidade_ent'=>'Cidade','enc_Telefone_ent'=>'220000000');
$i=expedicao_info($o,$c);shipping_assert($i['tracking']==='1234/5678'&&$i['carrier']==='nacex','Fallback da guia antiga e transportadora real');
$html=expedicao_tracking_html($o,$c);shipping_assert(strpos($html,'nacex.com')!==false&&strpos($html,'GLS')===false,'NACEX nao pode abrir GLS');
$o['Metodo_envio']=12;shipping_assert(strpos(expedicao_tracking_html($o,$c),'ctt.pt')!==false,'CTT escolhido pelo metodo de envio');
$o['Metodo_envio']=14;shipping_assert(strpos(expedicao_tracking_html($o,$c),'Levantamento')!==false,'Levantamento sem tracking');
$o['Metodo_envio']=10;$o['Tracking_code']='OUTRO';shipping_assert(expedicao_info($o,$c)['conflict'],'Detetar campos divergentes');
shipping_assert(strpos(expedicao_tracking_html($o,$c),'href=')===false,'Nao publicar tracking contraditorio');
$o['Tracking_code']='';$o['IDGuia']='<script>alert(1)</script>';shipping_assert(strpos(expedicao_tracking_html($o,$c),'<script>')===false,'Escapar conteudo do numero de envio');
$o['IDGuia']='1234/5678';

class ShippingMemoryStore {
    public $orders=array();public $jobs=array();public $notices=array();public $failSave=false;
    public function order($id){return $this->orders[$id];}
    public function updateJob($id,$status,$error='',$remote='',$tracking=''){$this->jobs[$id]=array_replace($this->jobs[$id],array('status'=>$status,'remote_id'=>$remote,'tracking'=>$tracking,'last_error'=>$error));}
    public function saveTracking($id,$tracking){if($this->failSave){$this->failSave=false;throw new ExpedicaoException('Falha simulada');}$this->orders[$id]['Tracking_code']=$tracking;$this->orders[$id]['IDGuia']=$tracking;}
    public function noticeStatus($key,$status,$attempts,$error=''){$this->notices[$key]=array('status'=>$status,'attempts'=>$attempts,'error'=>$error);}
}
$s=new ShippingMemoryStore;$s->orders[100]=$o;
$calls=0;$mailer=function($to,$subject,$body)use(&$calls){$calls++;shipping_assert(strpos($body,'NACEX')!==false&&strpos($body,'1234/5678')!==false,'Aviso inclui transportadora e numero');return true;};
$event=array('event_key'=>'event','order_id'=>100,'carrier'=>'nacex','tracking'=>'1234/5678','status'=>'pending','attempts'=>0);
$api=new Nacex2RepairClient($c,function(){throw new Exception('Nao deve chamar API desligada');});
$w=new ExpedicoesWorker($c,$s,$api,$mailer);
shipping_assert(!$w->notice($event)&&$calls===0&&!$s->notices,'Emails desligados nao chamam SMTP nem contam tentativas');
$c['emails_enabled']=true;$w=new ExpedicoesWorker($c,$s,$api,$mailer);
shipping_assert($w->notice($event)&&$calls===1&&$s->notices['event']['status']==='sent','Enviar e marcar so apos sucesso');
$event['status']='sent';shipping_assert(!$w->notice($event)&&$calls===1,'Nao repetir evento enviado');
$event['status']='pending';$s->orders[100]['Estado']='19';
shipping_assert(!$w->notice($event)&&$calls===1&&$s->notices['event']['status']==='review','Cancelar aviso de encomenda anulada');
$s->orders[100]=$o;$w=new ExpedicoesWorker($c,$s,$api,function(){return false;});
shipping_assert(!$w->notice($event)&&$s->notices['event']['status']==='failed','SMTP falha: guardar para repetir');
$event['attempts']=4;$w->notice($event);shipping_assert($s->notices['event']['status']==='review','Limitar tentativas');

// Contrato ficticio explicito: nao representa posicoes reais da resposta NACEX.
$c['api_enabled']=true;$c['contract_confirmed']=true;$c['username']='test';$c['password']='secret';$c['agency']='1234';$c['customer']='5678';
$c['success_prefix']='TEST_OK';$c['response_map']=array('remote_id'=>1,'tracking'=>2);
$c['sender']=array('name'=>'2repair','address'=>'Rua origem 1','country'=>'PT','zip'=>'4465-741','city'=>'Cidade','phone'=>'220000000');
$c['services'][10]=array('service'=>'TEST','package'=>'TEST','payment'=>'TEST','cod'=>false);
$o['Estado']='10';$o['IDGuia']='';$o['Tracking_code']='';$s->orders[100]=$o;
$job=array('order_id'=>100,'reference'=>'2REPAIR-ENC-100','parcels'=>1,'weight'=>1.25,'status'=>'pending','remote_id'=>'','tracking'=>'');$s->jobs[100]=$job;
$apiCalls=0;$transport=function($method,$data)use(&$apiCalls){$apiCalls++;shipping_assert(strpos($data,'ref_cli=2REPAIR-ENC-100')!==false,'Referencia correlacionada');return 'TEST_OK|remote-1|1234/5678';};
$api=new Nacex2RepairClient($c,$transport);$w=new ExpedicoesWorker($c,$s,$api);
shipping_assert($w->shipment($job)&&$apiCalls===1&&$s->jobs[100]['status']==='created','Criar uma expedicao');
shipping_assert($s->orders[100]['IDGuia']==='1234/5678'&&$s->orders[100]['Tracking_code']==='1234/5678','Unificar ambos os campos');
shipping_assert(!$w->shipment($s->jobs[100])&&$apiCalls===1,'Nao duplicar expedicao');
$s->orders[100]=$o;$s->jobs[100]=$job;$s->failSave=true;
shipping_assert(!$w->shipment($job)&&$s->jobs[100]['status']==='uncertain','Falha local depois de receber confirmacao');
$beforeCalls=$apiCalls;shipping_assert($w->recover($s->jobs[100])&&$apiCalls===$beforeCalls,'Recuperar tracking sem pedir nova expedicao');
$s->orders[100]=$o;$s->jobs[100]=$job;
$api=new Nacex2RepairClient($c,function(){throw new ExpedicaoIncerta('Timeout simulado');});$w=new ExpedicoesWorker($c,$s,$api);
shipping_assert(!$w->shipment($job)&&$s->jobs[100]['status']==='uncertain','Timeout exige conferencia');
shipping_assert(!$w->shipment($s->jobs[100]),'Nao repetir POST incerto');
$c['contract_confirmed']=false;$s->jobs[100]=$job;$api=new Nacex2RepairClient($c,function(){throw new Exception('Contrato nao confirmado nao pode comunicar');});$w=new ExpedicoesWorker($c,$s,$api);
shipping_assert(!$w->shipment($job)&&$s->jobs[100]['status']==='pending','Bloquear ligacao sem contrato');
echo "OK: transportadoras, fallback, conflitos, HTML, emails desligados, fila, falhas SMTP, contrato, duplicados e recuperacao.\n";

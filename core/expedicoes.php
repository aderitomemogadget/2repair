<?php
if(isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__) exit();
class ExpedicaoException extends Exception {}
class ExpedicaoIncerta extends ExpedicaoException {}
function expedicoes_config()
{
    $c=require __DIR__.'/webservices/nacex/config.example.php';
    $file=dirname(__DIR__).'/conf/expedicoes.local.php';
    if(is_file($file)) {
        $local=require $file;
        if(!is_array($local)) throw new ExpedicaoException('Configuracao de expedicoes invalida.');
        $c=array_replace($c,$local);
    }
    return $c;
}
function expedicoes_emails_ativos() { $c=expedicoes_config();return !empty($c['emails_enabled']); }
function expedicao_h($s) {return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function expedicao_codigo($s)
{
    $s=trim((string)$s);
    return in_array(strtolower($s),array('','n/a','n/d','na','0'),true)?'':$s;
}
function expedicao_info($order,$config=null)
{
    $c=$config===null?expedicoes_config():$config;
    $id=isset($order['Metodo_envio'])?(int)$order['Metodo_envio']:0;
    $carrier=isset($c['carriers'][$id])?$c['carriers'][$id]:'unknown';
    $a=expedicao_codigo(isset($order['Tracking_code'])?$order['Tracking_code']:'');
    $b=expedicao_codigo(isset($order['IDGuia'])?$order['IDGuia']:'');
    $code=$a!==''?$a:$b;
    $url=isset($c['tracking_urls'][$carrier])?$c['tracking_urls'][$carrier]:'';
    $url=str_replace('{tracking}',rawurlencode($code),$url);
    if(parse_url($url,PHP_URL_SCHEME)!=='https' || parse_url($url,PHP_URL_USER)) $url='';
    return array('carrier'=>$carrier,'name'=>$carrier==='unknown'?'Transportadora':strtoupper($carrier),
        'tracking'=>$code,'url'=>$code!==''?$url:'','conflict'=>$a!==''&&$b!==''&&$a!==$b);
}
function expedicao_tracking_html($order,$config=null)
{
    $i=expedicao_info($order,$config);
    if($i['carrier']==='pickup') return 'Levantamento na loja.';
    if($i['conflict']) return 'Dados de acompanhamento em confirma&ccedil;&atilde;o. Contacte-nos para obter o n&uacute;mero correto.';
    if($i['tracking']==='') return 'Ainda n&atilde;o temos c&oacute;digo de acompanhamento dispon&iacute;vel.';
    $html='<strong>'.expedicao_h($i['name']).' &middot; '.expedicao_h($i['tracking']).'</strong>';
    if($i['url']!=='') $html.='<br><a href="'.expedicao_h($i['url']).'" target="_blank" rel="noopener noreferrer">Acompanhar envio</a>';
    return $html;
}
function expedicao_guardar_tracking($id,$code)
{
    $code=expedicao_codigo($code);
    if((int)$id<=0 || $code==='' || strlen($code)>100 || preg_match('/[\x00-\x1f]/',$code)) throw new ExpedicaoException('Numero de envio invalido.');
    $s=new ExpedicoesStore;
    $s->execute('UPDATE encomendas SET Tracking_code='.$s->quote($code).',IDGuia='.$s->quote($code).' WHERE ID='.(int)$id);
    return true;
}
function expedicao_registar_estado($id,$estado)
{
    if((int)$estado!==16)return;
    try{
        $s=new ExpedicoesStore;
        $s->execute("UPDATE encomendas SET Data_expedicao=NOW() WHERE ID=".(int)$id." AND (Data_expedicao IS NULL OR Data_expedicao='0000-00-00 00:00:00')");
        if($s->installed())$s->enqueueNotice($s->order($id),expedicoes_config());
    }catch(Exception $e){error_log('[2repair expedicoes] Aviso por preparar para encomenda '.(int)$id.'. Conferir instalacao no BO.');}
}
function expedicao_legacy_aviso($id)
{
    $s=new ExpedicoesStore;$o=$s->order((int)$id);
    if((string)$o['Estado']!=='16')return false;
    if(!$s->installed())$GLOBALS['expedicao_aviso_bo']='Instalar as tabelas em NACEX / Tracking / Avisos antes de preparar o aviso.';
    elseif($s->enqueueNotice($o,expedicoes_config()))$GLOBALS['expedicao_aviso_bo']='Aviso de expedicao preparado na fila. O envio respeita o bloqueio de emails.';
    else $GLOBALS['expedicao_aviso_bo']='Guardar primeiro transportadora e tracking validos em NACEX / Tracking / Avisos.';
    return true;
}

class ExpedicoesStore
{
    private $link;private $db;
    public function __construct(){ $this->link=db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);$this->db=$GLOBALS['DB_name']; }
    public function quote($v){return $v===''?"''":'CONVERT(0x'.bin2hex((string)$v).' USING utf8)';}
    public function execute($sql)
    {
        $old=isset($GLOBALS['admin_id'])?$GLOBALS['admin_id']:0;$GLOBALS['admin_id']=0;
        try{$ok=Runquery($this->link,$this->db,$sql);}catch(Exception $e){$GLOBALS['admin_id']=$old;throw new ExpedicaoException('Falha ao guardar dados de expedicao.');}
        $GLOBALS['admin_id']=$old;if(!$ok)throw new ExpedicaoException('Falha ao guardar dados de expedicao.');
    }
    public function rows($sql)
    {
        $rs=new DataObj;if(!$rs->db_open($this->link,$this->db,$sql))throw new ExpedicaoException('Falha ao consultar expedicoes. Conferir instalacao das tabelas.');
        $out=array();while(!$rs->EOF()){$out[]=$rs->db_data;$rs->db_next();}$rs->db_close();return $out;
    }
    public function one($sql){$r=$this->rows($sql);return isset($r[0])?$r[0]:null;}
    public function installed()
    {
        $r=$this->one("SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('shipping_2repair_meta','shipping_2repair_jobs','shipping_2repair_outbox')");
        return $r && (int)$r['n']===3;
    }
    public function install()
    {
        $this->execute("CREATE TABLE IF NOT EXISTS shipping_2repair_meta (name varchar(40) NOT NULL,value varchar(100) NOT NULL,PRIMARY KEY(name)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->execute("CREATE TABLE IF NOT EXISTS shipping_2repair_jobs (order_id int NOT NULL,reference varchar(60) NOT NULL,status varchar(20) NOT NULL,remote_id varchar(100) NOT NULL DEFAULT '',tracking varchar(100) NOT NULL DEFAULT '',parcels int NOT NULL,weight decimal(10,3) NOT NULL,last_error varchar(500) NOT NULL DEFAULT '',created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY(order_id),UNIQUE KEY(reference)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->execute("CREATE TABLE IF NOT EXISTS shipping_2repair_outbox (event_key char(40) NOT NULL,order_id int NOT NULL,carrier varchar(20) NOT NULL,tracking varchar(100) NOT NULL,status varchar(20) NOT NULL DEFAULT 'pending',attempts int NOT NULL DEFAULT 0,next_attempt datetime DEFAULT NULL,last_error varchar(500) NOT NULL DEFAULT '',created_at datetime NOT NULL,sent_at datetime DEFAULT NULL,PRIMARY KEY(event_key),KEY queue_status(status,next_attempt),KEY order_id(order_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        // A instalacao nao recupera automaticamente todo o historico de expedicoes.
        $this->execute("INSERT IGNORE INTO shipping_2repair_meta (name,value) VALUES ('notifications_from',NOW())");
    }
    public function lock()
    {
        $r=$this->one('SELECT GET_LOCK('.$this->quote('shipping_2repair_'.sha1($this->db)).',0) AS n');
        if(!$r || (int)$r['n']!==1)throw new ExpedicaoException('Ja existe um processamento de expedicoes em curso.');
    }
    public function unlock(){$this->one('SELECT RELEASE_LOCK('.$this->quote('shipping_2repair_'.sha1($this->db)).') AS n');}
    public function order($id){$r=$this->one('SELECT * FROM encomendas WHERE ID='.(int)$id);if(!$r)throw new ExpedicaoException('Encomenda nao encontrada.');return $r;}
    public function job($id){return $this->one('SELECT * FROM shipping_2repair_jobs WHERE order_id='.(int)$id);}
    public function queueShipment($order,$parcels,$weight)
    {
        if($this->job($order['ID']))throw new ExpedicaoException('Ja existe um pedido NACEX para esta encomenda. Conferir o registo existente.');
        $i=expedicao_info($order);
        if($i['tracking']!=='')throw new ExpedicaoException('A encomenda ja tem um numero de envio.');
        $this->execute('INSERT INTO shipping_2repair_jobs (order_id,reference,status,parcels,weight,created_at,updated_at) VALUES ('.(int)$order['ID'].','.$this->quote('2REPAIR-ENC-'.(int)$order['ID']).",'pending',".(int)$parcels.','.$this->quote($weight).',NOW(),NOW())');
    }
    public function updateJob($id,$status,$error='',$remote='',$tracking='')
    {
        $this->execute('UPDATE shipping_2repair_jobs SET status='.$this->quote($status).',last_error='.$this->quote(substr($error,0,500)).',remote_id='.$this->quote($remote).',tracking='.$this->quote($tracking).',updated_at=NOW() WHERE order_id='.(int)$id);
    }
    public function saveTracking($id,$tracking)
    {
        $this->execute('UPDATE encomendas SET Tracking_code='.$this->quote($tracking).',IDGuia='.$this->quote($tracking).' WHERE ID='.(int)$id);
    }
    public function enqueueNotice($order,$config)
    {
        $i=expedicao_info($order,$config);
        if((string)$order['Estado']!=='16' || !empty($order['Anulada']) || $i['tracking']==='' || $i['conflict'] || in_array($i['carrier'],array('unknown','pickup'),true))return false;
        $key=sha1($order['ID'].'|'.$i['carrier'].'|'.$i['tracking']);
        $this->execute('INSERT IGNORE INTO shipping_2repair_outbox (event_key,order_id,carrier,tracking,created_at) VALUES ('.$this->quote($key).','.(int)$order['ID'].','.$this->quote($i['carrier']).','.$this->quote($i['tracking']).',NOW())');return true;
    }
    public function discoverNotices($config)
    {
        $r=$this->one("SELECT value FROM shipping_2repair_meta WHERE name='notifications_from'");if(!$r)return;
        $orders=$this->rows("SELECT * FROM encomendas WHERE Estado='16' AND Anulada=0 AND Data_expedicao>=".$this->quote($r['value'])." AND (Tracking_code<>'' OR IDGuia<>'')");
        foreach($orders as $o)$this->enqueueNotice($o,$config);
    }
    public function noticeStatus($key,$status,$attempts,$error='')
    {
        $this->execute('UPDATE shipping_2repair_outbox SET status='.$this->quote($status).',attempts='.(int)$attempts.',last_error='.$this->quote(substr($error,0,500)).",next_attempt=DATE_ADD(NOW(),INTERVAL 15 MINUTE)".($status==='sent'?',sent_at=NOW()':'').' WHERE event_key='.$this->quote($key));
    }
}

class Nacex2RepairClient
{
    private $c;private $transport;
    public function __construct($c,$transport=null){$this->c=$c;$this->transport=$transport;}
    public function errors()
    {
        $out=array();if(empty($this->c['api_enabled']))$out[]='API NACEX desligada.';
        if(empty($this->c['contract_confirmed']))$out[]='Confirmar contrato tecnico do webservice com a agencia.';
        foreach(array('username','password','agency','customer','success_prefix') as $k)if($this->c[$k]==='')$out[]='Preencher '.$k.'.';
        foreach(array('remote_id','tracking') as $k)if(!isset($this->c['response_map'][$k]) || !is_int($this->c['response_map'][$k]) || $this->c['response_map'][$k]<0)$out[]='Confirmar response_map: '.$k.'.';
        return $out;
    }
    public function payload($o,$job)
    {
        $method=(int)$o['Metodo_envio'];
        if(!isset($this->c['services'][$method]))throw new ExpedicaoException('Metodo de envio sem servico NACEX configurado.');
        $service=$this->c['services'][$method];
        if(in_array((string)$o['Estado'],array('','-1','16','17','19','20','21','22','23','24','25','26'),true) || !empty($o['Anulada']))throw new ExpedicaoException('Estado da encomenda nao permite criar uma expedicao.');
        if(empty($o['Encomenda_Paga']) && empty($service['cod']))throw new ExpedicaoException('Aguardar confirmacao do pagamento.');
        foreach(array('service','package','payment') as $key)if(!isset($service[$key])||(string)$service[$key]==='')throw new ExpedicaoException('Configurar o servico NACEX contratado: '.$key.'.');
        if((int)$job['parcels']<1 || (float)$job['weight']<=0)throw new ExpedicaoException('Indicar volumes e peso reais.');
        $country=(int)$o['enc_Pais_ent'];
        if(!isset($this->c['country_map'][$country]))throw new ExpedicaoException('Pais de entrega nao configurado na NACEX.');
        $v=array('agency'=>$this->c['agency'],'customer'=>$this->c['customer'],'reference'=>$job['reference'],
            'service'=>$service['service'],'package'=>$service['package'],'payment'=>$service['payment'],
            'parcels'=>(string)(int)$job['parcels'],'weight'=>number_format((float)$job['weight'],3,'.',''),
            'name'=>trim($o['enc_Nome_ent'].' '.$o['enc_Apelido_ent']),'address'=>$o['enc_Morada_ent'],
            'country'=>$this->c['country_map'][$country],'zip'=>$o['enc_Codigo_Postal_ent'],
            'city'=>$o['enc_Cidade_ent'],'phone'=>$o['enc_Telefone_ent']);
        foreach($this->c['sender'] as $k=>$value)$v['sender_'.$k]=$value;
        foreach(array('name','address','zip','city','phone','sender_name','sender_address','sender_zip','sender_city','sender_phone') as $key)if(trim($v[$key])==='')throw new ExpedicaoException('Dados de expedicao incompletos: '.$key.'.');
        if(!empty($service['cod']))$v['cod']=number_format((float)$o['TotalDocComIva'],2,'.','');
        $data=array();foreach($v as $k=>$value){if(empty($this->c['field_map'][$k]))throw new ExpedicaoException('Campo webservice por confirmar: '.$k.'.');$data[$this->c['field_map'][$k]]=$value;}
        return $data;
    }
    public function create($payload)
    {
        $errors=$this->errors();if($errors)throw new ExpedicaoException(implode(' ',$errors));
        $parts=array();foreach($payload as $key=>$v){if(!preg_match('/^[a-zA-Z0-9_]+$/',$key)||preg_match('/[|\x00-\x1f]/',(string)$v))throw new ExpedicaoException('Caracteres nao permitidos pelo contrato do webservice.');$parts[]=$key.'='.$v;}
        $data=implode('|',$parts);
        if($this->c['request_charset']!=='UTF-8'){$data=iconv('UTF-8',$this->c['request_charset'],$data);if($data===false)throw new ExpedicaoException('Nao foi possivel codificar os dados NACEX.');}
        if($this->transport)$raw=call_user_func($this->transport,$this->c['create_method'],$data);
        else{
            if($this->c['endpoint']!=='https://pda.nacex.com/nacex_ws/ws')throw new ExpedicaoException('Endpoint NACEX nao autorizado. Confirmar com a agencia.');
            if(!function_exists('curl_init'))throw new ExpedicaoException('Extensao cURL em falta.');
            $url=$this->c['endpoint'].'?'.http_build_query(array('method'=>$this->c['create_method'],'user'=>$this->c['username'],'pass'=>$this->c['password'],'data'=>$data));
            $ch=curl_init($url);curl_setopt_array($ch,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>45,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2));
            $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_errno($ch);curl_close($ch);
            if($err || $raw===false || $status!==200)throw new ExpedicaoIncerta('NACEX sem confirmacao. Conferir na agencia antes de repetir.');
        }
        if(!is_string($raw)||strlen($raw)>1024*1024)throw new ExpedicaoIncerta('Resposta NACEX inesperada.');
        $r=explode('|',trim($raw));
        if($r[0]==='ERROR')throw new ExpedicaoException('A NACEX recusou o pedido. Conferir configuracao/dados com a agencia.');
        $map=$this->c['response_map'];
        if($r[0]!==$this->c['success_prefix'] || empty($r[$map['remote_id']]) || empty($r[$map['tracking']]))throw new ExpedicaoIncerta('Resposta NACEX nao corresponde ao contrato configurado. Nao repetir automaticamente.');
        $tracking=trim($r[$map['tracking']]);$remote=trim($r[$map['remote_id']]);
        if(!preg_match('#^[a-zA-Z0-9/_.-]{1,100}$#',$tracking) || strlen($remote)>100)throw new ExpedicaoIncerta('Numero devolvido pela NACEX nao reconhecido.');
        return array('remote_id'=>$remote,'tracking'=>$tracking);
    }
}

class ExpedicoesWorker
{
    private $c;private $s;private $api;private $mailer;
    public function __construct($c,$s,$api,$mailer=null){$this->c=$c;$this->s=$s;$this->api=$api;$this->mailer=$mailer;}
    public function shipment($job)
    {
        $id=(int)$job['order_id'];
        if($job['status']!=='pending')return false;
        if($this->api->errors())return false;
        $sending=false;$remote='';$tracking='';
        try{
            $o=$this->s->order($id);$i=expedicao_info($o,$this->c);
            if($i['tracking']!=='')throw new ExpedicaoException('Tracking ja preenchido. Conferir antes de criar outra expedicao.');
            $payload=$this->api->payload($o,$job);
            $this->s->updateJob($id,'sending');$sending=true;
            $r=$this->api->create($payload);$remote=$r['remote_id'];$tracking=$r['tracking'];
            // Guardar confirmacao antes de atualizar os campos da encomenda; permite recuperar falha local.
            $this->s->updateJob($id,'confirmed','',$remote,$tracking);
            $latest=$this->s->order($id);$i=expedicao_info($latest,$this->c);
            if($i['conflict']||($i['tracking']!==''&&$i['tracking']!==$tracking)||!empty($latest['Anulada'])||in_array((string)$latest['Estado'],array('19','20','21','22','23','24','25','26'),true))throw new ExpedicaoIncerta('Encomenda alterada durante a comunicacao. Conferir a expedicao confirmada pela NACEX.');
            $this->s->saveTracking($id,$tracking);
            $this->s->updateJob($id,'created','',$remote,$tracking);return true;
        }catch(Exception $e){$this->s->updateJob($id,$sending?'uncertain':'review',$e->getMessage(),$remote,$tracking);return false;}
    }
    public function recover($job)
    {
        if(!in_array($job['status'],array('confirmed','uncertain'),true)||$job['remote_id']===''||$job['tracking']==='')return false;
        $o=$this->s->order($job['order_id']);$i=expedicao_info($o,$this->c);
        if(!empty($o['Anulada'])||in_array((string)$o['Estado'],array('19','20','21','22','23','24','25','26'),true))return false;
        if($i['conflict']||($i['tracking']!==''&&$i['tracking']!==$job['tracking']))return false;
        $this->s->saveTracking($job['order_id'],$job['tracking']);
        $this->s->updateJob($job['order_id'],'created','',$job['remote_id'],$job['tracking']);return true;
    }
    public function notice($event)
    {
        if(empty($this->c['emails_enabled']))return false; // Nao tenta SMTP nem incrementa tentativas.
        if(!in_array($event['status'],array('pending','failed'),true))return false;
        $o=$this->s->order($event['order_id']);$i=expedicao_info($o,$this->c);
        if((string)$o['Estado']!=='16' || !empty($o['Anulada']) || $i['conflict'] || $i['tracking']!==$event['tracking'] || $i['carrier']!==$event['carrier']){
            $this->s->noticeStatus($event['event_key'],'review',(int)$event['attempts'],'Dados de envio alterados. Conferir aviso.');return false;
        }
        $to=trim($o['enc_Email']);
        if(!filter_var($to,FILTER_VALIDATE_EMAIL)){$this->s->noticeStatus($event['event_key'],'review',(int)$event['attempts'],'Email do cliente invalido.');return false;}
        $attempt=(int)$event['attempts']+1;
        $body='<p>Ol&aacute; '.expedicao_h(trim($o['enc_Nome'].' '.$o['enc_Apelido'])).',</p><p>A sua encomenda <strong>#'.(int)$o['ID'].'</strong> foi expedida pela <strong>'.expedicao_h($i['name']).'</strong>.</p><p>'.expedicao_tracking_html($o,$this->c).'</p><p>Se o acompanhamento ainda n&atilde;o apresentar movimentos, volte a consultar mais tarde.</p><p>Obrigado,<br>2repair</p>';
        $this->s->noticeStatus($event['event_key'],'sending',$attempt);
        try{
            $ok=$this->mailer?call_user_func($this->mailer,$to,'Encomenda #'.(int)$o['ID'].' expedida — '.$i['name'],$body):send_email($to,'Encomenda #'.(int)$o['ID'].' expedida — '.$i['name'],$body);
            if(!$ok){$this->s->noticeStatus($event['event_key'],$attempt>=(int)$this->c['max_attempts']?'review':'failed',$attempt,'SMTP nao confirmou o envio.');return false;}
            $this->s->noticeStatus($event['event_key'],'sent',$attempt);return true;
        }catch(Exception $e){$this->s->noticeStatus($event['event_key'],'uncertain',$attempt,'Envio sem confirmacao local. Conferir antes de repetir.');return false;}
    }
}

<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit();}
date_default_timezone_set('Europe/Lisbon');
$path=dirname(dirname(__DIR__)).'/';
require_once $path.'core_files.php';
require_once $path.'expedicoes.php';
try{
    $s=new ExpedicoesStore;$c=expedicoes_config();
    if(in_array('--install',$argv,true)){$s->install();echo "Tabelas de expedicoes instaladas; emails e API mantem a configuracao atual.\n";exit(0);}
    if(!$s->installed())throw new ExpedicaoException('Instalar primeiro as tabelas no BO NACEX / Tracking / Avisos.');
    $api=new Nacex2RepairClient($c);
    if(in_array('--check',$argv,true)){echo 'Emails: '.($c['emails_enabled']?'ATIVOS':'DESLIGADOS')."\n".implode("\n",$api->errors())."\n";exit(0);}
    if(!in_array('--run',$argv,true))throw new ExpedicaoException('Usar --install, --check ou --run.');
    $s->lock();
    try{
        $w=new ExpedicoesWorker($c,$s,$api);
        $limit=max(1,min(30,(int)$c['batch_size']));
        $jobs=$s->rows("SELECT * FROM shipping_2repair_jobs WHERE status='pending' OR (status IN ('confirmed','uncertain') AND remote_id<>'' AND tracking<>'') ORDER BY created_at ASC LIMIT ".$limit);
        foreach($jobs as $j){if($j['status']==='pending')$w->shipment($j);else $w->recover($j);}
        $s->discoverNotices($c);
        if(!empty($c['emails_enabled'])){
            $events=$s->rows("SELECT * FROM shipping_2repair_outbox WHERE status IN ('pending','failed') AND attempts<".max(1,(int)$c['max_attempts'])." AND (next_attempt IS NULL OR next_attempt<=NOW()) ORDER BY created_at ASC LIMIT ".$limit);
            foreach($events as $e)$w->notice($e);
        }
    }catch(Exception $e){$s->unlock();throw $e;}
    $s->unlock();echo "Processamento concluido. Emails: ".($c['emails_enabled']?'ativos':'desligados').".\n";
}catch(Exception $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}

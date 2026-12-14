<?php
// Apenas CLI. Nao executar os scripts legados api*.php.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
date_default_timezone_set('Europe/Lisbon');
$path=dirname(dirname(__DIR__)).'/';
require_once $path.'core_files.php';
require_once __DIR__.'/integration.php';
try {
    $store=new Moloni2RepairStore;
    $config=moloni_2repair_config();
    if(in_array('--install',$argv,true)) {
        $store->install();
        echo "Tabelas Moloni 2repair instaladas. Dados existentes preservados.\n";
        exit(0);
    }
    if(!$store->installed()) throw new Moloni2RepairException('Executar primeiro runner.php --install.');
    if(in_array('--check',$argv,true)) {
        $errors=moloni_2repair_errors($config);
        $client=new Moloni2RepairClient($config,$store);
        if(!$client->connected()) $errors[]='Autorizar conta Moloni no BO.';
        if(!$config['enabled']) $errors[]='Integracao desligada (enabled=false).';
        echo $errors?implode("\n",$errors)."\n":"Configuracao local completa. Validacao da API ocorre no processamento.\n";
        exit($errors?1:0);
    }
    if(!in_array('--run',$argv,true)) throw new Moloni2RepairException('Usar --install, --check ou --run.');
    $api=new Moloni2RepairClient($config,$store);
    $exporter=new Moloni2RepairExporter($config,$store,$api);
    echo json_encode($exporter->run())."\n";
    if(!empty($config['download_invoice_pdf'])) {
        $store->lock();
        try {
            $jobs=$store->rows("SELECT j.* FROM moloni_2repair_jobs j INNER JOIN encomendas e ON e.ID=j.order_id
                WHERE j.status='done' AND j.document_id>0 AND j.document_type IN ('invoices','invoiceReceipts')
                AND (e.enc_Fatura='' OR e.enc_Fatura IS NULL) AND (j.next_attempt IS NULL OR j.next_attempt<=NOW())
                ORDER BY j.updated_at ASC LIMIT 5");
            foreach($jobs as $job) {
                try {
                    $exporter->syncInvoice($job);
                    $store->updateJob($job['order_id'],array('last_error'=>'','next_attempt'=>null));
                } catch(Exception $e) {
                    $store->updateJob($job['order_id'],array('last_error'=>substr($e->getMessage(),0,500),'next_attempt'=>date('Y-m-d H:i:s',time()+3600)));
                }
            }
        } catch(Exception $e) { $store->unlock(); throw $e; }
        $store->unlock();
    }
} catch(Exception $e) {
    // As mensagens do adaptador nao incluem passwords, tokens ou o payload da encomenda.
    fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
}

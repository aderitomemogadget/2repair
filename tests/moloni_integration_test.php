<?php
if(PHP_SAPI!=='cli') exit();
date_default_timezone_set('Europe/Lisbon');
error_reporting(E_ALL);
require dirname(__DIR__).'/core/webservices/moloni/integration.php';
function verify($condition,$message) { if(!$condition) throw new Exception($message); }
function rejects($fn,$message) { try{$fn();}catch(Exception $e){return;} throw new Exception($message); }

$fieldErrors=moloni_2repair_response_errors(array('1 name','3 email','2 language_id 1 0'));
verify(count($fieldErrors)===3 && strpos($fieldErrors[0],'name: campo obrigatorio')===0,'Interpretar lista de erros Moloni HTTP 200');
$verboseErrors=moloni_2repair_response_errors(array(array('code'=>'4 vat','description'=>'SECRET_EMAIL_AND_TOKEN')));
verify(count($verboseErrors)===1 && strpos($verboseErrors[0],'vat: valor ja existente')===0 && strpos(implode(' ',$verboseErrors),'SECRET')===false,'Erros verbosos sem exposicao de valores');
verify(moloni_2repair_response_errors(array('valid'=>1,'customer_id'=>20))===array(),'Sucesso nao e erro');
verify(moloni_2repair_response_errors(array(array('tax_id'=>4,'name'=>'IVA','value'=>23)))===array(),'Listagens validas nao sao erros');
verify(moloni_2repair_response_errors(array(array('product_id'=>4,'name'=>'1 Artigo','code'=>'2 campo')))===array(),'Dados reais nao sao interpretados como erros');

foreach (array('taxes/getAll'=>'tax_id','documentSets/getAll'=>'document_set_id',
    'paymentMethods/getAll'=>'payment_method_id','maturityDates/getAll'=>'maturity_date_id',
    'measurementUnits/getAll'=>'unit_id','productCategories/getAll'=>'category_id','countries/getAll'=>'country_id') as $lookupEndpoint=>$lookupField) {
    $lookupRows=moloni_2repair_lookup_rows($lookupEndpoint,array(array('company_id'=>207489,$lookupField=>123,'name'=>'Teste','value'=>23,'secret'=>'private')));
    verify($lookupRows[0]['id']===123,'Consulta deve usar ID do recurso, nao company_id: '.$lookupEndpoint);
    verify(!isset($lookupRows[0]['secret']),'Consulta nao expoe campos adicionais');
}
$companyRows=moloni_2repair_lookup_rows('companies/getAll',array(array('company_id'=>207489,'name'=>'2Repair')));
verify($companyRows[0]['id']===207489,'Consulta empresas conserva company_id');
verify(moloni_2repair_lookup_rows('taxes/getAll',array(array('company_id'=>207489)))===array(),'Sem tax_id nao apresentar ID da empresa');

class MoloniTestStore
{
    public $orders=array(); public $jobs=array(); public $entities=array(); public $metadata=array();
    public $locked=false; public $failDoneOnce=false;
    public function lock(){if($this->locked)throw new Moloni2RepairException('locked');$this->locked=true;}
    public function unlock(){$this->locked=false;}
    public function discover($c){}
    public function pending($limit,$attempts){return array_values($this->jobs);}
    public function job($id){return isset($this->jobs[$id])?$this->jobs[$id]:null;}
    public function registerTest($id,$c){
        $this->jobs[$id]=array('order_id'=>$id,'company_id'=>$c['company_id'],'document_set_id'=>$c['document_set_id'],
            'document_type'=>'purchaseOrder','reference'=>'2REPAIR-TESTE-ENC-'.$id,'status'=>'pending','attempts'=>0,'document_id'=>0,'last_error'=>'');
        return $this->jobs[$id];
    }
    public function order($id){return $this->orders[$id];}
    public function meta($key,$value=null){if($value!==null)$this->metadata[$key]=$value;return isset($this->metadata[$key])?$this->metadata[$key]:null;}
    public function entity($company,$kind,$key,$id=null){$k=$company.':'.$kind.':'.$key;if($id!==null)$this->entities[$k]=$id;return isset($this->entities[$k])?$this->entities[$k]:0;}
    public function updateJob($id,$fields){
        if($this->failDoneOnce && isset($fields['status']) && $fields['status']==='done'){$this->failDoneOnce=false;throw new Moloni2RepairException('Falha simulada de gravacao');}
        $this->jobs[$id]=array_replace($this->jobs[$id],$fields);
    }
    public function attachInvoice($id,$name){$this->orders[$id]['enc_Fatura']=$name;}
}
class MoloniTestApi
{
    public $calls=array();public $documents=array();public $payloads=array();public $customers=array();public $productPayloads=array();public $existingCustomer=null;public $existingCustomers=array();
    public $timeoutAfterInsert=false;public $timeoutWithoutInsert=false;public $wrongCompany=false;public $missingProducts=false;
    public function request($endpoint,$data=array()){
        $this->calls[]=$endpoint;
        if($endpoint==='companies/getAll')return array(array('company_id'=>7,'vat'=>$this->wrongCompany?'000000000':'509953026'));
        if($endpoint==='documents/getAll')return array_values(array_filter($this->documents,function($d)use($data){return $d['your_reference']===$data['your_reference'];}));
        if($endpoint==='customers/getByNumber')return array();
        if($endpoint==='customers/getByVat')return $this->existingCustomers?$this->existingCustomers:($this->existingCustomer?array($this->existingCustomer):array());
        if($endpoint==='customers/insert'){
            if($this->existingCustomer && $this->existingCustomer['vat']===$data['vat']) throw new Moloni2RepairRejected('Moloni recusou customers/insert: vat: valor ja existente (codigo 4).');
            foreach(array('salesman_id','payment_day','discount','credit_limit','delivery_method_id') as $field){
                if(!array_key_exists($field,$data) || !is_numeric($data[$field]))throw new Moloni2RepairRejected('Campo numerico em falta: '.$field);
            }
            $this->customers[]=$data;return array('valid'=>1,'customer_id'=>20+count($this->customers));
        }
        if($endpoint==='products/getByReference')return $this->missingProducts?array():array('reference'=>$data['reference'],'product_id'=>30);
        if($endpoint==='products/getOne')return array('product_id'=>$data['product_id']);
        if($endpoint==='products/insert'){$this->productPayloads[]=$data;return array('valid'=>1,'product_id'=>31);}
        if($endpoint==='purchaseOrder/insert'){
            $this->payloads[]=$data;
            if($this->timeoutWithoutInsert)throw new Moloni2RepairUncertain('timeout');
            $total=0;
            foreach($data['products'] as $p)$total+=$p['price']*$p['qty']*(1-$p['discount']/100)*(1+$p['taxes'][0]['value']/100);
            $id=90+count($this->documents);
            $this->documents[]=array('document_id'=>$id,'your_reference'=>$data['your_reference'],'document_set_id'=>$data['document_set_id'],'net_value'=>round($total,2),'document_type'=>array('saft_code'=>'NE'));
            if($this->timeoutAfterInsert)throw new Moloni2RepairUncertain('timeout');
            return array('valid'=>1,'document_id'=>$id);
        }
        throw new Exception('Endpoint inesperado: '.$endpoint);
    }
}
function fixture(){
    $c=require dirname(__DIR__).'/core/webservices/moloni/config.example.php';
    $c=array_replace($c,array('enabled'=>true,'developer_id'=>'test','client_secret'=>'test-secret','company_id'=>7,
        'start_from'=>'2026-12-14 00:00:00','document_set_id'=>8,'maturity_date_id'=>9,
        'payment_method_map'=>array(17=>10),'tax_map'=>array('23'=>11),'shipping_product_id'=>12));
    $o=array('ID'=>100,'Encomenda_Paga'=>1,'Anulada'=>0,'Estado'=>'8','TotalDocComIva'=>50.43,
        'MOEDA'=>'EUR','Metodo_pagamento'=>17,'Portes'=>6.15,'IvaPortes'=>'23','Taxas'=>0,'TaxasSemIva'=>0,
        'enc_Nif'=>'509953026','enc_Pais'=>'165','enc_Empresa'=>'2repair','enc_Nome'=>'Nome','enc_Apelido'=>'Teste',
        'enc_Morada'=>'Rua Teste 1','enc_Codigo_Postal'=>'4465741','enc_Cidade'=>'Cidade','enc_Localidade'=>'',
        'enc_Email'=>'teste@example.invalid','enc_Telefone'=>'','enc_Fatura'=>'',
        'lines'=>array(array('ID_Produto'=>10,'Ref'=>'AD1','Nome'=>'Artigo','Qtd'=>2,'Valor'=>24.60,'IVA_taxa'=>23,'Perc_Desconto'=>10,'Ecotax'=>0)));
    $j=array('order_id'=>100,'company_id'=>7,'document_set_id'=>8,'document_type'=>'purchaseOrder',
        'reference'=>'2REPAIR-ENC-100','status'=>'pending','attempts'=>0,'document_id'=>0,'last_error'=>'');
    $s=new MoloniTestStore;$s->orders[100]=$o;$s->jobs[100]=$j;$a=new MoloniTestApi;
    return array($c,$s,$a,new Moloni2RepairExporter($c,$s,$a));
}

list($c,$s,$a,$x)=fixture();
$c['enabled']=false;$c['start_from']='';$s->orders[100]['Encomenda_Paga']=0;
$x=new Moloni2RepairExporter($c,$s,$a);$before=serialize($s);
$preview=$x->preview(100);
verify(!$preview['paid'] && $preview['total']===50.43 && $preview['lines'][0]['product_id']===30,'Validar por pagar com envio desligado');
verify(serialize($s)===$before && !$a->payloads && !$a->customers && !$a->productPayloads,'Previa nao altera encomendas, entidades ou jobs');
foreach($a->calls as $call)verify(strpos($call,'/insert')===false,'Previa nao cria dados no Moloni');
foreach(array('','0') as $initialState) {
    $s->orders[100]['Estado']=$initialState;$beforeInitial=serialize($s);
    $initialPreview=$x->preview(100);
    verify(!$initialPreview['paid'] && serialize($s)===$beforeInitial,'Validar estado inicial registado sem alterar pagamento/estado');
    rejects(function()use($x,$s){$x->prepare($s->orders[100]);},'Preparacao para envio continua a recusar encomenda por pagar');
}
$a->missingProducts=true;rejects(function()use($x){$x->preview(100);},'Previa bloqueia referencia inexistente');
$s->orders[100]['enc_Nif']='200154445';$a->calls=array();
rejects(function()use($x){$x->preview(100);},'Previa rejeita NIF invalido');verify(!$a->calls,'NIF verificado antes da API');
$s->orders[100]['Anulada']=1;
rejects(function()use($x){$x->preview(100);},'Previa rejeita anuladas');

// Teste manual isolado: nao marca pagamento e nunca fecha/emite documentos fiscais.
list($c,$s,$a,$x)=fixture();$c['enabled']=false;$c['start_from']='';
$s->orders[100]['Encomenda_Paga']=0;$s->orders[100]['Estado']='';$s->jobs=array();
$otherJob=array('order_id'=>999,'status'=>'pending');$s->jobs[999]=$otherJob;
$originalOrder=$s->orders[100];$hash=hash('sha256',serialize($originalOrder));
$x=new Moloni2RepairExporter($c,$s,$a);$testJob=$x->manualTest(100,$hash);
verify($testJob['status']==='done' && count($a->payloads)===1,'Teste cria um rascunho');
verify($a->payloads[0]['status']===0 && strpos($a->payloads[0]['notes'],'TESTE')!==false && $a->payloads[0]['your_reference']==='2REPAIR-TESTE-ENC-100','Documento de teste identificado');
verify($s->orders[100]===$originalOrder && $s->jobs[999]===$otherJob,'Teste mantem pagamento, encomenda e outros envios');
$x->manualTest(100,$hash);verify(count($a->payloads)===1,'Repeticao manual recupera o mesmo documento');
rejects(function()use($x){$x->manualTest(100,str_repeat('0',64));},'Bloquear encomenda alterada desde validacao');
verify(!$s->locked,'Bloqueio libertado apos falha');
list($c,$s,$a,$x)=fixture();$c['enabled']=false;$c['document_type']='invoices';$x=new Moloni2RepairExporter($c,$s,$a);
rejects(function()use($x){$x->manualTest(100,'hash');},'Teste nunca cria faturas');verify(!$a->calls,'Recusar antes da API');
list($c,$s,$a,$x)=fixture();$c['enabled']=false;$x=new Moloni2RepairExporter($c,$s,$a);
$hash=hash('sha256',serialize($s->orders[100]));
rejects(function()use($x,$hash){$x->manualTest(100,$hash);},'Teste nao substitui registo normal');verify(!$a->payloads,'Nao criar segundo documento');
list($c,$s,$a,$x)=fixture();$c['enabled']=false;$s->jobs=array();$a->timeoutAfterInsert=true;
$x=new Moloni2RepairExporter($c,$s,$a);$hash=hash('sha256',serialize($s->orders[100]));
$x->manualTest(100,$hash);verify($s->jobs[100]['status']==='uncertain','Teste incerto e persistido');
$x->manualTest(100,$hash);verify(count($a->payloads)===1 && $s->jobs[100]['status']==='done','Recuperar teste incerto sem duplicar');

list($c,$s,$a,$x)=fixture();
verify(!moloni_2repair_errors($c),'Configuracao valida');
$result=$x->run();
verify($result['done']===1 && !$s->locked,'Processamento e libertacao de lock');
$p=$a->payloads[0];
verify($p['status']===0 && $p['your_reference']==='2REPAIR-ENC-100','Documento rascunho associado a encomenda');
verify($p['products'][0]['price']===20.0 && $p['products'][0]['discount']===10.0 && $p['products'][0]['qty']===2.0,'Preco unitario sem IVA, desconto percentual e quantidade');
verify($p['products'][1]['product_id']===12 && $p['products'][1]['price']===5.0,'Portes separados com IVA');
verify($a->customers[0]['zip_code']==='4465-741' && $a->customers[0]['country_id']===1,'Pais real do site e codigo postal');
foreach(array('salesman_id','payment_day','discount','credit_limit','delivery_method_id') as $field)verify(isset($a->customers[0][$field]) && (float)$a->customers[0][$field]===0.0,'Enviar zero numerico explicito em '.$field);
verify($s->jobs[100]['document_id']===90,'Associacao persistida');
$x->process($s->jobs[100]);
verify(count($a->payloads)===1,'Repeticao nao duplica documento');

list($c,$s,$a,$x)=fixture();$s->orders[100]['TotalDocComIva']=100;
verify($x->process($s->jobs[100])==='review' && !in_array('customers/insert',$a->calls,true),'Totais inconsistentes bloqueiam antes de criar entidades');
list($c,$s,$a,$x)=fixture();$s->orders[100]['lines'][0]['IVA_taxa']=0;
verify($x->process($s->jobs[100])==='review','IVA zero exige configuracao explicita');
list($c,$s,$a,$x)=fixture();$s->orders[100]['Encomenda_Paga']=0;
verify($x->process($s->jobs[100])==='review' && !$a->calls,'Nao exportar encomenda nao paga');
foreach(array('','-1','19','20','21','23','24','25','26') as $state){
    $o=$s->orders[100];$o['Encomenda_Paga']=1;$o['Estado']=$state;
    verify(!Moloni2RepairExporter::eligible($o),'Nao exportar cancelada/devolvida/rascunho '.$state);
}
list($c,$s,$a,$x)=fixture();$a->wrongCompany=true;
rejects(function()use($x){$x->run();},'Empresa errada deve ser recusada');verify(!$s->locked && !$a->payloads,'Empresa errada nao cria documentos');
list($c,$s,$a,$x)=fixture();$c['enabled']=false;$x=new Moloni2RepairExporter($c,$s,$a);
rejects(function()use($x){$x->run();},'Envio desligado');verify(!$a->calls,'Desligado nao chama API');

// Timeout depois de criar: recuperar pelo identificador externo sem repetir o POST.
list($c,$s,$a,$x)=fixture();$a->timeoutAfterInsert=true;
verify($x->process($s->jobs[100])==='retry' && $s->jobs[100]['status']==='uncertain','Marcar envio incerto');
verify($x->process($s->jobs[100])==='done' && count($a->payloads)===1,'Reconciliar documento criado apesar do timeout');
// Timeout sem documento visivel: nunca assumir que o POST falhou.
list($c,$s,$a,$x)=fixture();$a->timeoutWithoutInsert=true;
$x->process($s->jobs[100]);$x->process($s->jobs[100]);
verify(count($a->payloads)===1 && $s->jobs[100]['status']==='uncertain','Envio incerto nao cria um segundo documento');
for($i=0;$i<6;$i++)$x->process($s->jobs[100]);
verify(count($a->payloads)===1 && $s->jobs[100]['status']==='uncertain','Tentativas esgotadas nao podem perder o estado incerto');
// Falha local depois do POST tem o mesmo tratamento.
list($c,$s,$a,$x)=fixture();$s->failDoneOnce=true;
$x->process($s->jobs[100]);
verify($s->jobs[100]['status']==='uncertain','Falha de gravacao depois de criar deve reconciliar');
$x->process($s->jobs[100]);verify(count($a->payloads)===1 && $s->jobs[100]['status']==='done','Recuperar falha de gravacao');

list($c,$s,$a,$x)=fixture();$s->orders[100]['enc_Nif']='';$x->process($s->jobs[100]);
verify($a->customers[0]['vat']==='999999990','Consumidor final sem NIF');
$customerA=$a->customers[0]['number'];
$s->orders[101]=$s->orders[100];$s->orders[101]['ID']=101;$s->orders[101]['enc_Nome']='Outra pessoa';$s->orders[101]['enc_Empresa']='';
$s->jobs[101]=array_replace($s->jobs[100],array('order_id'=>101,'status'=>'pending','document_id'=>0,'reference'=>'2REPAIR-ENC-101'));
$x->process($s->jobs[101]);verify($a->customers[1]['number']!==$customerA,'Consumidores finais diferentes nao partilham dados');
verify(Moloni2RepairExporter::validPtVat('509953026') && !Moloni2RepairExporter::validPtVat('123456780'),'Validacao de NIF');
list($c,$s,$a,$x)=fixture();
$a->existingCustomer=array('customer_id'=>123,'vat'=>'509953026','country_id'=>1,'name'=>'2repair','address'=>'Rua Teste 1','zip_code'=>'4465-741','city'=>'Cidade');
$x->process($s->jobs[100]);
verify(!$a->customers && $a->payloads[0]['customer_id']===123,'Reutilizar cliente com NIF e faturacao coincidentes');
// Regressao encomenda 708: NIF existente com nome/morada diferentes nao permite novo insert.
foreach(array('509953026','PT509953026') as $remoteVat) {
    list($c,$s,$a,$x)=fixture();
    $a->existingCustomer=array('customer_id'=>123,'vat'=>$remoteVat,'country_id'=>1,'name'=>'Nome antigo','address'=>'Outra morada','zip_code'=>'1000-001','city'=>'Outra cidade');
    $original=$a->existingCustomer;
    verify($x->process($s->jobs[100])==='done','NIF existente com dados diferentes deve integrar');
    verify(!$a->customers && !in_array('customers/insert',$a->calls,true) && $a->payloads[0]['customer_id']===123,'Associar cliente existente sem tentar duplicar NIF');
    verify($a->existingCustomer===$original,'Nao sobrescrever a ficha existente');
    $x->process($s->jobs[100]);
    verify(count($a->payloads)===1,'Repeticao do envio nao duplica documento');
}
list($c,$s,$a,$x)=fixture();
$a->existingCustomer=array('customer_id'=>123,'vat'=>'509953026','country_id'=>2);
verify($x->process($s->jobs[100])==='review' && !$a->payloads && !$a->customers,'NIF com pais diferente exige conferencia sem novo cliente');
list($c,$s,$a,$x)=fixture();
$a->existingCustomers=array(
    array('customer_id'=>123,'vat'=>'509953026','country_id'=>1,'name'=>'Outro nome'),
    array('customer_id'=>124,'vat'=>'509953026','country_id'=>1,'name'=>'Outro nome 2')
);
verify($x->process($s->jobs[100])==='review' && !$a->payloads && !$a->customers,'NIF ambiguo nao escolhe primeira ficha nem duplica');
list($c,$s,$a,$x)=fixture();
$a->existingCustomers=array(
    array('customer_id'=>123,'vat'=>'509953026','country_id'=>1,'name'=>'Outro nome'),
    array('customer_id'=>124,'vat'=>'509953026','country_id'=>1,'name'=>'2repair','address'=>'Rua Teste 1','zip_code'=>'4465-741','city'=>'Cidade')
);
verify($x->process($s->jobs[100])==='done' && $a->payloads[0]['customer_id']===124,'Desambiguar por faturacao quando existe uma correspondencia exata');
list($c,$s,$a,$x)=fixture();
$a->existingCustomer=array('customer_id'=>123,'vat'=>'1509953026','country_id'=>1);
verify($x->process($s->jobs[100])==='done' && count($a->customers)===1 && $a->payloads[0]['customer_id']!==123,'Ignorar correspondencia parcial do NIF');
list($c,$s,$a,$x)=fixture();$a->missingProducts=true;$c['create_products']=true;$c['category_id']=4;$c['unit_id']=5;
$s->orders[100]['enc_Pais_ent']='232';$s->orders[100]['enc_Morada_ent']='Rua de entrega';$s->orders[100]['enc_Codigo_Postal_ent']='9500001';$s->orders[100]['enc_Cidade_ent']='Cidade';
$x=new Moloni2RepairExporter($c,$s,$a);$x->process($s->jobs[100]);
verify($a->productPayloads[0]['has_stock']===0 && $a->productPayloads[0]['stock']===0,'Criacao de artigos nao sincroniza stock');
verify($a->payloads[0]['delivery_destination_country']===1 && $a->payloads[0]['delivery_destination_zip_code']==='9500-001','Mapear morada de entrega dos Acores');
list($c,$s,$a,$x)=fixture();$a->documents[]=array('document_id'=>1,'document_set_id'=>8,'your_reference'=>'2REPAIR-ENC-100','net_value'=>1,'document_type'=>array('saft_code'=>'NE'));
verify($x->process($s->jobs[100])==='review' && !$a->payloads,'Documento existente com total diferente nao pode ser duplicado');

$reflection=new ReflectionClass('Moloni2RepairStore');$rawStore=$reflection->newInstanceWithoutConstructor();
verify($rawStore->quote("a' OR 1=1 --") === 'CONVERT(0x'.bin2hex("a' OR 1=1 --").' USING utf8)','Literais SQL independentes dos escapes antigos');

// Regressao da deteccao inicial: SHOW TABLES LIKE nao aceita CONVERT(...).
class MoloniInstallationTestStore extends Moloni2RepairStore {
    public $count=0;
    public $query='';
    public function __construct() {}
    public function one($sql) {
        $this->query=$sql;
        return array('installed_tables'=>$this->count);
    }
}
$installation=new MoloniInstallationTestStore;
verify(!$installation->installed(),'Sem tabelas deve permitir instalar');
verify(strpos($installation->query,'SELECT COUNT(*) AS installed_tables FROM information_schema.tables')===0,'Consultar metadados com SELECT');
verify(strpos($installation->query,'table_schema=DATABASE()')!==false,'Consultar apenas a BD atual');
foreach(array('moloni_2repair_meta','moloni_2repair_jobs','moloni_2repair_entities') as $table) {
    verify(strpos($installation->query,bin2hex($table))!==false,'Conferir todas as tabelas da integracao');
}
$installation->count=2;verify(!$installation->installed(),'Instalacao parcial permite completar instalacao');
$installation->count=3;verify($installation->installed(),'Tres tabelas indicam instalacao completa');

// Renovacao OAuth com transporte ficticio; nenhum pedido real.
$s=new MoloniTestStore;$c=fixture();$c=$c[0];
$s->meta('oauth:'.sha1($c['developer_id']),array('refresh_token'=>'old-refresh','access_token'=>'old-access','expires_at'=>0));
$grants=0;
$transport=function($endpoint,$data,$grant)use(&$grants){
    if($grant){$grants++;verify($data['grant_type']==='refresh_token','Usar refresh token');return array('access_token'=>'new-access','refresh_token'=>'new-refresh','expires_in'=>3600);}
    verify($data['access_token']==='new-access','Usar novo token');return array();
};
$api=new Moloni2RepairClient($c,$s,$transport);$api->request('companies/getAll');$api->request('companies/getAll');
verify($grants===1,'Renovar uma vez e persistir token');
verify($s->meta('oauth:'.sha1($c['developer_id']))['refresh_token']==='new-refresh','Persistir refresh token rodado');

echo "OK: configuracao, pagamento, totais, IVA, portes, pais, consumidores finais, OAuth, duplicados, timeouts e falhas locais.\n";

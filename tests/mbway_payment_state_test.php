<?php
require dirname(__DIR__).'/external_api/pagamentos/pgm_mb_ifthen/mbway/payment_state.php';
function mbcheck($ok,$msg) {if (!$ok) throw new Exception($msg);}
function reply($code,$id='REQ-1') {return '<Envelope><Result><IdPedido>'.$id.'</IdPedido><Estado>'.$code.'</Estado></Result></Envelope>';}
mbcheck(ifthen_mbway_result('<s:Envelope xmlns:s="urn:soap"><s:Body><r xmlns="urn:ifthen"><IdPedido>REQ-1</IdPedido> <Estado>000</Estado></r></s:Body></s:Envelope>','REQ-1')===8,'Resposta SOAP com namespaces e espacos');
class MemoryMbwayStore {
    public $data=array('ID'=>17,'Estado'=>5,'Encomenda_Paga'=>0,'Anulada'=>0);
    public $log=array('ID'=>90,'Estado'=>0,'Erros'=>'<IdPedido>REQ-1</IdPedido>');
    public $reserves=array(501=>array('Qtd'=>2,'Qtd2'=>0),502=>array('Qtd'=>1,'Qtd2'=>0));
    public $busy=false,$beforeApply=null,$writes=0;
    function lock($id) {if ($this->busy) return false;$this->busy=true;return true;}
    function unlock($id) {$this->busy=false;}
    function order($id) {return $this->data;}
    function latest($id) {return $this->log;}
    function products($id,$activeOnly=true) {return array_keys(array_filter($this->reserves,function($row) use ($activeOnly) {return !$activeOnly || $row['Qtd']>0;}));}
    function finish($id,$state) {if ($this->log['Estado']===0) $this->log['Estado']=$state;}
    function apply($id,$state,$request) {
        if ($this->beforeApply) {($this->beforeApply)($this);$this->beforeApply=null;}
        if ($this->data['Encomenda_Paga']===1) return 0;
        $this->writes++;$this->data['Estado']=$state;
        if ($state===8) $this->data['Encomenda_Paga']=1;
        else foreach ($this->reserves as &$reserve) {if ($reserve['Qtd']>0) {$reserve['Qtd2']=$reserve['Qtd'];$reserve['Qtd']=0;}}
        return 1;
    }
}
foreach (array('020'=>23,'100'=>26) as $code=>$state) {
    $store=new MemoryMbwayStore;
    $result=ifthen_mbway_apply_result($store,17,90,'REQ-1',reply($code));
    mbcheck($store->data['Estado']===$state && $store->data['Encomenda_Paga']===0,'Estado correto na falha');
    mbcheck($store->reserves[501]===array('Qtd'=>0,'Qtd2'=>2),'Liberta reserva preservando quantidade');
    mbcheck($result['products']===array(501,502) && !$result['notify'],'Atualiza todos os produtos sem email de sucesso');
    $again=ifthen_mbway_apply_result($store,17,90,'REQ-1',reply($code));
    mbcheck($store->writes===1 && $store->reserves[501]['Qtd2']===2,'Resposta repetida nao liberta duas vezes nem apaga Qtd2');
}
$store=new MemoryMbwayStore;
$paid=ifthen_mbway_apply_result($store,17,90,'REQ-1',reply('000'));
mbcheck($paid['status']===13 && $paid['notify'] && $store->data['Estado']===8,'Sucesso em estado 8 e protocolo 13');
mbcheck($store->reserves[501]['Qtd']===2,'Sucesso mantem desconto existente');
foreach (array('020','100','000') as $code) {
    $late=ifthen_mbway_apply_result($store,17,90,'REQ-1',reply($code));
    mbcheck($late['status']===13 && !$late['notify'] && $store->writes===1 && $store->data['Estado']===8,'Resposta tardia nao altera encomenda paga nem repete email');
}
// Pagamento confirmado por outro percurso entre a leitura e a escrita.
$store=new MemoryMbwayStore;
$store->beforeApply=function($db) {$db->data['Encomenda_Paga']=1;$db->data['Estado']=16;};
$race=ifthen_mbway_apply_result($store,17,90,'REQ-1',reply('020'));
mbcheck($race['status']===13 && $store->data['Estado']===16 && $store->reserves[501]['Qtd']===2,'Condicao de pagamento na escrita protege concorrencia');
$store=new MemoryMbwayStore;$store->busy=true;
mbcheck(ifthen_mbway_apply_result($store,17,90,'REQ-1',reply('100'))['status']===-1 && $store->writes===0,'Segundo processador nao entra com lock ocupado');
foreach (array(reply('000','OUTRO'),'<invalid>',reply('901'),'', '<!DOCTYPE x><x/>') as $invalid) {
    $store=new MemoryMbwayStore;
    $result=ifthen_mbway_apply_result($store,17,90,'REQ-1',$invalid);
    mbcheck($result['status']===0 && $store->writes===0 && !$store->busy,'Resposta desconhecida ou de outro pedido nao altera dados');
}
$store=new MemoryMbwayStore;$store->log['ID']=91;
mbcheck(ifthen_mbway_apply_result($store,17,90,'REQ-1',reply('100'))['status']===-1 && $store->writes===0,'Tentativa antiga ignorada');
$store=new MemoryMbwayStore;$store->data['Estado']=23;$store->reserves[501]=array('Qtd'=>0,'Qtd2'=>2);
ifthen_mbway_apply_result($store,17,90,'REQ-1',reply('000'));
mbcheck($store->writes===0 && $store->data['Encomenda_Paga']===0 && $store->log['Estado']===99,'Sucesso apos cancelamento nao reativa encomenda sem reserva');
// Verificar tambem as instrucoes reais: a protecao deve estar no SQL, nao so na leitura.
class SqlMbwayStore extends IfthenMbwayStore {
    public $sql;
    function __construct() {}
    function execute($sql) {$this->sql=$sql;return 0;}
    function reservationSnapshot($id) {return array(362=>'2',363=>'1.5');}
}
$sqlStore=new SqlMbwayStore;
$sqlStore->apply(17,23,'REQ-1');
mbcheck(strpos($sqlStore->sql,'LEFT JOIN reserva_stocks')!==false && strpos($sqlStore->sql,'encomendas.Encomenda_Paga=0')!==false,'Estado e reservas atualizados numa instrucao condicional');
mbcheck(strpos($sqlStore->sql,'WHEN 362 THEN 2 WHEN 363 THEN 1.5')!==false,'Quantidades preservadas sem depender da ordem das atribuicoes MySQL');
$sqlStore->apply(17,8,'REQ-1');
mbcheck(strpos($sqlStore->sql,'AND Encomenda_Paga=0')!==false,'Sucesso repetido nao repete transicao');
foreach (array('mbway_cron.php','mbway_status.php') as $file) {
    $code=file_get_contents(dirname(__DIR__).'/external_api/pagamentos/pgm_mb_ifthen/mbway/'.$file);
    mbcheck(strpos($code,'ifthen_mbway_process(')!==false && strpos($code,'UPDATE encomendas')===false,'Ambos os percursos usam a mesma regra');
}
$created='<RespostaPedido xmlns="https://www.ifthenpay.com/"><IdPedido>REQ-1</IdPedido><Estado>000</Estado><DataHora>17-12-2026 14:57:39</DataHora><MsgDescricao>Operacao MBWAY inicializada com sucesso.</MsgDescricao></RespostaPedido>';
$timestamp=(new DateTimeImmutable('2026-12-17 14:57:39',new DateTimeZone('Europe/Lisbon')))->getTimestamp();
// Formato real observado: 123 no Pedido; 000 apenas no resultado da consulta.
$notFound='<soap:Envelope xmlns:soap="urn:soap"><soap:Body><EstadoPedidosResponse xmlns="https://www.ifthenpay.com/"><EstadoPedidosResult><EstadoPedidos><Pedido><IdPedido>REQ-1</IdPedido><Estado>123</Estado><MsgDescricao>Operacao financeira nao encontrada</MsgDescricao></Pedido></EstadoPedidos><Estado>000</Estado><MsgDescricao>Operacao concluida com sucesso.</MsgDescricao></EstadoPedidosResult></EstadoPedidosResponse></soap:Body></soap:Envelope>';
mbcheck(ifthen_mbway_result($notFound,'REQ-1',$created,$timestamp+359)===null,'123 durante prazo/margem nao liberta stock');
mbcheck(ifthen_mbway_result($notFound,'REQ-1',$created,$timestamp+360)===null,'123 isolado nunca confirma expiracao, mesmo apos o prazo');
foreach (array('',str_replace('REQ-1','OTHER',$created),str_replace('<Estado>000</Estado>','<Estado>111</Estado>',$created),str_replace('17-12-2026','32-12-2026',$created)) as $invalidCreation) {
    mbcheck(ifthen_mbway_result($notFound,'REQ-1',$invalidCreation,$timestamp+3600)===null,'Sem evidencia de criacao valida nao expira');
}
$failedQuery=str_replace('</EstadoPedidos><Estado>000</Estado>','</EstadoPedidos><Estado>999</Estado>',$notFound);
mbcheck(ifthen_mbway_result($failedQuery,'REQ-1',$created,$timestamp+3600)===null,'Falha de consulta nao expira');
$latinCreation=iconv('UTF-8','Windows-1252','<?xml version="1.0" encoding="UTF-8"?>'.str_replace('Operacao','Operação',$created));
$latinResponse=iconv('UTF-8','Windows-1252','<?xml version="1.0" encoding="UTF-8"?>'.str_replace('Operacao','Operação',$notFound));
mbcheck(ifthen_mbway_result($latinResponse,'REQ-1',$latinCreation,$timestamp+3600)===null,'XML legado com 123 permanece pendente depois de normalizado');
mbcheck(ifthen_mbway_result($latinResponse,'REQ-1',$latinCreation,$timestamp+120)===null,'Normalizacao de caracteres nao dispensa prazo');
$expiryReply=str_replace('<Estado>123</Estado>','<Estado>101</Estado>',$notFound);
$store=new MemoryMbwayStore;$store->log['Erros']=$created;
$expired=ifthen_mbway_apply_result($store,17,90,'REQ-1',$expiryReply,$timestamp+360);
mbcheck($store->data['Estado']===24 && $store->reserves[501]===array('Qtd'=>0,'Qtd2'=>2) && $store->log['Estado']===2 && $expired['status']===2,'Expiracao altera estado, liberta stock e termina consulta');
ifthen_mbway_apply_result($store,17,90,'REQ-1',$expiryReply,$timestamp+420);
mbcheck($store->writes===1 && $store->reserves[501]['Qtd2']===2,'Expiracao repetida e idempotente');
$expiryReply=str_replace('<Estado>123</Estado>','<Estado>101</Estado>',$notFound);
$store=new MemoryMbwayStore;$store->log['Erros']=$created;$store->data['Encomenda_Paga']=1;$store->data['Estado']=16;
$lateExpiry=ifthen_mbway_apply_result($store,17,90,'REQ-1',$expiryReply,$timestamp+3600);
mbcheck($lateExpiry['status']===13 && $store->data['Estado']===16 && $store->reserves[501]['Qtd']===2 && $store->writes===0,'Expiracao tardia nunca altera encomenda paga');
$store=new MemoryMbwayStore;$store->log['Erros']=$created;$store->data['Estado']=24;
$store->reserves=array(501=>array('Qtd'=>0,'Qtd2'=>2));
$recovered=ifthen_mbway_apply_result($store,17,90,'REQ-1',$expiryReply);
mbcheck($recovered['status']===2 && $store->log['Estado']===2 && $store->writes===0 && $store->reserves[501]['Qtd2']===2 && $recovered['products']===array(501),'Fecha log pendente apos expiracao ja aplicada sem voltar a alterar stock');
// Regressao do adaptador: ROW_COUNT() nao pode ser consultado depois de db_open.
function Runquery($link,$db,$sql) {$GLOBALS['db_affected_rows']=3;return true;}
class AffectedMbwayStore extends IfthenMbwayStore {
    function __construct() {}
    function row($sql) {throw new Exception('Consulta adicional perderia o numero de linhas alteradas');}
}
$GLOBALS['DB_name']='test';
mbcheck((new AffectedMbwayStore)->execute('UPDATE test SET value=1')===3,'Le contagem do UPDATE antes de outra consulta');
echo "OK: MB WAY sucesso, falhas, reservas, respostas tardias/repetidas, concorrencia e pedido correto.\n";

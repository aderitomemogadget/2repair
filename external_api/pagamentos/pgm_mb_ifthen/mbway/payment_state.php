<?php
require_once __DIR__.'/response_compat.php';

function ifthen_mbway_xml($xml)
{
    $document=simplexml_load_string($xml,'SimpleXMLElement',LIBXML_NONET);
    if ($document!==false || preg_match('//u',$xml)===1) return $document;
    // Respostas antigas guardadas em latin1 podem declarar UTF-8. Normalizar
    // apenas bytes invalidos; IDs, estados e estrutura XML permanecem intactos.
    if (function_exists('iconv')) {
        $converted=iconv('Windows-1252','UTF-8',$xml);
        if ($converted!==false) {
            $converted=preg_replace('/(<\?xml\b[^?]*encoding\s*=\s*)["\x27][^"\x27]+["\x27]/i','$1"UTF-8"',$converted,1);
            return simplexml_load_string($converted,'SimpleXMLElement',LIBXML_NONET);
        }
    }
    return false;
}

// Apenas respostas do pedido consultado; respostas desconhecidas ficam pendentes.
function ifthen_mbway_result($xml, $requestId)
{
    $GLOBALS['ifthen_mbway_diagnostic']='resposta vazia, desconhecida ou pedido sem correspondencia';
    if (!is_string($xml) || $xml === '' || stripos($xml,'<!DOCTYPE') !== false) return null;
    $previous=libxml_use_internal_errors(true);
    try {
        $document=ifthen_mbway_xml($xml);
        if ($document === false) {$GLOBALS['ifthen_mbway_diagnostic']='XML de consulta invalido';return null;}
        $queryState=$document->xpath('//*[local-name()="EstadoPedidosResult"]/*[local-name()="Estado"]');
        if (count($queryState)>0 && (count($queryState)!==1 || trim((string)$queryState[0])!=='000')) return null;
        $matches=$document->xpath('//*[local-name()="IdPedido"]');
        foreach ($matches as $id) {
            if (trim((string)$id) !== (string)$requestId) continue;
            $parent=$id->xpath('..');
            $codes=$parent[0]->xpath('./*[local-name()="Estado"]');
            if (count($codes)!==1) return null;
            $code=trim((string)$codes[0]);
            // 101 confirma expiracao; 123 (nao encontrada) permanece pendente.
            $GLOBALS['ifthen_mbway_diagnostic']='codigo_do_pedido='.$code;
            return array('000'=>8,'020'=>23,'100'=>26,'101'=>24)[$code] ?? null;
        }
        return null;
    } finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
}

class IfthenMbwayStore
{
    private $link;
    public function __construct() {
        $this->link=db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
    }
    public function row($sql) {
        $rs=new DataObj;
        if (!$rs->db_open($this->link,$GLOBALS['DB_name'],$sql)) throw new RuntimeException('Falha ao consultar MB WAY.');
        $row=$rs->EOF() ? null : $rs->db_data;$rs->db_close();return $row;
    }
    public function execute($sql) {
        if (!Runquery($this->link,$GLOBALS['DB_name'],$sql)) throw new RuntimeException('Falha ao atualizar MB WAY.');
        // db_open seleciona/configura a BD antes da consulta e pode substituir
        // ROW_COUNT(). Ler o resultado do UPDATE sem emitir outra instrucao.
        if ($this->link instanceof mysqli) return mysqli_affected_rows($this->link);
        return (int)($GLOBALS['db_affected_rows'] ?? 0);
    }
    public function lock($id) {
        return (int)$this->row("SELECT GET_LOCK('2repair-mbway-".(int)$id."',5) AS acquired")['acquired']===1;
    }
    public function unlock($id) {$this->row("SELECT RELEASE_LOCK('2repair-mbway-".(int)$id."') AS released");}
    public function order($id) {return $this->row('SELECT ID,Estado,Encomenda_Paga,Anulada FROM encomendas WHERE ID='.(int)$id);}
    public function latest($id) {return $this->row('SELECT ID,Estado,Erros FROM ifthen_mbway_logs WHERE ID_Encomenda='.(int)$id.' ORDER BY ID DESC LIMIT 1');}
    public function products($id,$activeOnly=true) {
        $rs=new DataObj;$ids=array();
        if (!$rs->db_open($this->link,$GLOBALS['DB_name'],'SELECT DISTINCT ID_Produto FROM reserva_stocks WHERE ID_PAI='.(int)$id.($activeOnly ? ' AND Qtd > 0' : ''))) throw new RuntimeException('Falha ao consultar reservas MB WAY.');
        while (!$rs->EOF()) {$ids[]=(int)$rs->db_data['ID_Produto'];$rs->db_next();}
        $rs->db_close();return $ids;
    }
    public function reservationSnapshot($id) {
        $rs=new DataObj;$quantities=array();
        if (!$rs->db_open($this->link,$GLOBALS['DB_name'],'SELECT ID,Qtd FROM reserva_stocks WHERE ID_PAI='.(int)$id.' AND Qtd > 0')) throw new RuntimeException('Falha ao ler quantidades MB WAY.');
        while (!$rs->EOF()) {
            $quantity=(string)$rs->db_data['Qtd'];
            if (!preg_match('/^\d+(?:\.\d+)?$/D',$quantity)) throw new RuntimeException('Quantidade de reserva invalida.');
            $quantities[(int)$rs->db_data['ID']]=$quantity;$rs->db_next();
        }
        $rs->db_close();return $quantities;
    }
    public function apply($id,$state,$requestId) {
        // Uma instrucao com condicao de pagamento na propria escrita. A reserva
        // e o estado nao sao alterados se outro callback ja confirmou pagamento.
        $id=(int)$id;$state=(int)$state;
        $transaction="'".addslashes($requestId)."'";
        if ($state===8) {
            return $this->execute('UPDATE encomendas SET Estado=8,Encomenda_Paga=1,Transaction_Code='.$transaction.' WHERE ID='.$id.' AND Encomenda_Paga=0 AND COALESCE(Anulada,0)=0 AND COALESCE(Estado,0) NOT IN (19,22,23,24,25,26)');
        }
        // Em UPDATE com varias tabelas, a ordem das atribuicoes nao e garantida.
        // Guardar as quantidades explicitamente evita ler Qtd depois de a zerar.
        $previous='reserva_stocks.Qtd2';
        $snapshot=$this->reservationSnapshot($id);
        if ($snapshot) {
            $previous='CASE reserva_stocks.ID';
            foreach ($snapshot as $reserveId=>$quantity) $previous.=' WHEN '.(int)$reserveId.' THEN '.$quantity;
            $previous.=' ELSE reserva_stocks.Qtd2 END';
        }
        return $this->execute('UPDATE encomendas LEFT JOIN reserva_stocks ON reserva_stocks.ID_PAI=encomendas.ID SET reserva_stocks.Qtd2='.$previous.',reserva_stocks.Qtd=0,encomendas.Estado='.$state.',encomendas.Encomenda_Paga=0,encomendas.Transaction_Code='.$transaction.' WHERE encomendas.ID='.$id.' AND encomendas.Encomenda_Paga=0 AND COALESCE(encomendas.Anulada,0)=0 AND COALESCE(encomendas.Estado,0) NOT IN (16,17,18,19,20,21,22,23,24,25,26)');
    }
    public function finish($logId,$state) {
        $this->execute('UPDATE ifthen_mbway_logs SET Estado='.(int)$state.' WHERE ID='.(int)$logId.' AND Estado=0');
    }
}

// Browser: 13=paid, 1=cancelled, 2=expired, 3=error.
function ifthen_mbway_apply_result($store,$orderId,$logId,$requestId,$response,$now=null)
{
    $result=array('status'=>-1,'notify'=>false,'products'=>array());
    $orderId=(int)$orderId;$logId=(int)$logId;
    if ($orderId<=0 || $logId<=0 || !is_string($requestId) || !preg_match('/^[a-z0-9._:-]{1,128}$/iD',$requestId)) return $result;
    if (!$store->lock($orderId)) return $result;
    try {
        $order=$store->order($orderId);
        if (!$order) return $result;
        if ((int)$order['Encomenda_Paga']===1) {$store->finish($logId,8);$result['status']=13;return $result;}
        $latest=$store->latest($orderId);
        // Ignorar respostas de tentativas anteriores e reconsultas ja concluidas.
        if (!$latest || (int)$latest['ID']!==$logId || ifthen_mbway_pedido_id($latest['Erros'])!==$requestId) return $result;
        if ((int)$latest['Estado']!==0) {
            $result['status']=array(1=>1,2=>2,3=>3)[(int)$latest['Estado']] ?? -1;return $result;
        }
        $state=ifthen_mbway_result($response,$requestId);
        if ($state===null) {$result['status']=0;return $result;}
        $cancelled=in_array((int)$order['Estado'],array(19,22,23,24,25,26),true) || (int)$order['Anulada']===1;
        if ($cancelled) {
            // Recuperar uma execucao anterior que ja concluiu encomenda e
            // reservas, mas nao conseguiu fechar o registo de pagamento.
            if ($state!==8 && (int)$order['Estado']===$state && !$store->products($orderId)) {
                $result['status']=array(23=>1,24=>2,26=>3)[$state];
                $store->finish($logId,$result['status']);
                $result['products']=$store->products($orderId,false);
                return $result;
            }
            // Um sucesso apos libertacao exige conferencia, nao reativa stock.
            if ($state===8) {
                $store->finish($logId,99);
                error_log('MB WAY: pagamento apos cancelamento requer conferencia; encomenda '.$orderId);
            }
            return $result;
        }
        $products=$state===8 ? array() : $store->products($orderId);
        $changed=$store->apply($orderId,$state,$requestId);
        $current=$store->order($orderId);
        if ($current && (int)$current['Encomenda_Paga']===1) {
            $result['status']=13;
            if ($state===8 && $changed>0) {$store->finish($logId,8);$result['notify']=true;}
            return $result;
        }
        if ($changed>0) {
            $result['status']=array(23=>1,24=>2,26=>3)[$state];
            $result['products']=$products;
            $store->finish($logId,$result['status']);
        }
        return $result;
    } finally {$store->unlock($orderId);}
}

function ifthen_mbway_process($orderId,$logId,$requestId,$response)
{
    try {
        $result=ifthen_mbway_apply_result(new IfthenMbwayStore,$orderId,$logId,$requestId,$response);
        if ($result['status']===0 && PHP_SAPI==='cli') fwrite(STDERR,'MB WAY: encomenda '.(int)$orderId.' pendente; '.($GLOBALS['ifthen_mbway_diagnostic'] ?? 'resposta nao reconhecida').PHP_EOL);
        foreach ($result['products'] as $id) {
            unset($GLOBALS['produtos_pagina'][$id]);
            try {get_produtc_info($id,'',1,0,$GLOBALS['site_lang'],1);}
            catch (Throwable $cacheError) {error_log('MB WAY: falha ao atualizar cache do produto '.$id);}
        }
        if ($result['notify']) {
            try {enviarEmailCliente((int)$orderId,'',8);}
            catch (Throwable $mailError) {error_log('MB WAY: pagamento confirmado, falha no email da encomenda '.(int)$orderId);}
        }
        return $result['status'];
    } catch (Throwable $error) {
        $message='MB WAY: falha no processamento da encomenda '.(int)$orderId.'; '.$error->getMessage();
        if (PHP_SAPI==='cli') fwrite(STDERR,$message.PHP_EOL);
        else error_log($message);
        return -1;
    }
}

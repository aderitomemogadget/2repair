<?php
require dirname(__DIR__).'/external_api/pagamentos/pgm_mb_ifthenv2/payment_state.php';
function mbassert($condition, $message) { if (!$condition) throw new RuntimeException($message); }
class MemoryMultibancoStore
{
    public $data = array('ID'=>703,'Estado'=>5,'Encomenda_Paga'=>0,'Anulada'=>0,'TotalDocComIva'=>'13.9000','Transaction_Code'=>'','method_ok'=>1,'stock_ok'=>1);
    public $reserves = array(array('Qtd'=>1,'Qtd2'=>0));
    public $busy=false, $writes=0, $beforePay=null, $fail=false;
    public function lock($id) { if ($this->busy) return false; $this->busy=true; return true; }
    public function unlock($id) { $this->busy=false; }
    public function order($id) { return $this->data; }
    public function pay($id,$cents,$requestId) {
        if ($this->fail) throw new RuntimeException('Simulated DB failure');
        if ($this->beforePay) { ($this->beforePay)($this); $this->beforePay=null; }
        $r=$this->data;
        if ($r['Encomenda_Paga'] || $r['Anulada'] || !$r['stock_ok'] || !$r['method_ok'] || in_array($r['Estado'],array(18,19,20,21,22,23,24,25,26),true) || ifthen_mb_cents($r['TotalDocComIva'],true)!==$cents) return 0;
        $this->writes++;
        $this->data['Encomenda_Paga']=1;
        if (!in_array($r['Estado'],array(10,14,15,16,17),true)) $this->data['Estado']=3;
        $this->data['Transaction_Code']=$requestId;
        return 1;
    }
}
function notifyMb($store,$amount='13.90',$request='REQ-703') { return ifthen_mb_apply_payment($store,703,$amount,$request); }
foreach (array('13.9','13.90','013.90') as $amount) mbassert(ifthen_mb_cents($amount)===1390,'Centimos exatos');
foreach (array(null,array('13.90'),13.9,'','0','-13.90','13,90','13.901','1e2',' 13.90','13.90x','99999999999.00') as $amount) mbassert(ifthen_mb_cents($amount)===null,'Rejeita valor invalido sem arredondar');
mbassert(ifthen_mb_cents('13.9000',true)===1390 && ifthen_mb_cents('13.9001',true)===null,'Precisao da BD sem arredondamento');
$s=new MemoryMultibancoStore; $original=$s->reserves;
mbassert(notifyMb($s)==='paid' && $s->data['Estado']===3 && $s->data['Encomenda_Paga']===1,'Confirma pagamento no estado 3');
mbassert($s->reserves===$original,'Mantem a reserva e nao desconta stock novamente');
mbassert(notifyMb($s)==='duplicate' && $s->writes===1,'Repeticao nao volta a atualizar nem notificar');
mbassert(notifyMb($s,'13.90','ANOTHER-PAYMENT')==='manual_review' && $s->writes===1,'Outro identificador numa encomenda paga exige conferencia');
$s->data['Estado']=16;
mbassert(notifyMb($s)==='duplicate' && $s->data['Estado']===16,'Repeticao nao regride envio');
foreach (array('13.89','13.91') as $amount) {
    $s=new MemoryMultibancoStore;
    mbassert(notifyMb($s,$amount)==='amount_mismatch' && $s->writes===0 && !$s->busy,'Valor diferente nao confirma');
}
foreach (array(18,19,20,21,22,23,24,25,26) as $state) {
    $s=new MemoryMultibancoStore; $s->data['Estado']=$state; $s->data['stock_ok']=0;
    $s->reserves=array(array('Qtd'=>0,'Qtd2'=>1)); $before=$s->reserves;
    mbassert(notifyMb($s)==='manual_review' && $s->writes===0 && $s->reserves===$before && !$s->busy,'Pagamento apos cancelamento/devolucao exige conferencia');
}
foreach (array('Anulada'=>1,'stock_ok'=>0,'method_ok'=>0) as $field=>$value) {
    $s=new MemoryMultibancoStore; $s->data[$field]=$value;
    mbassert(in_array(notifyMb($s),array('manual_review','wrong_method'),true) && $s->writes===0,'Nao confirma anulada, reserva perdida ou outro metodo');
}
$s=new MemoryMultibancoStore; $s->data['Estado']=16;
mbassert(notifyMb($s)==='paid' && $s->data['Estado']===16,'Pagamento recebido apos envio preserva estado logistico');
foreach (array('cancel','paid','stock','amount','method') as $race) {
    $s=new MemoryMultibancoStore;
    $s->beforePay=function($s) use ($race) {
        if ($race==='cancel') { $s->data['Estado']=19; $s->data['stock_ok']=0; $s->reserves=array(array('Qtd'=>0,'Qtd2'=>1)); }
        if ($race==='paid') { $s->data['Estado']=16; $s->data['Encomenda_Paga']=1; }
        if ($race==='stock') $s->data['stock_ok']=0;
        if ($race==='amount') $s->data['TotalDocComIva']='14.00';
        if ($race==='method') $s->data['method_ok']=0;
    };
    mbassert(notifyMb($s)===($race==='paid'?'duplicate':'manual_review') && $s->writes===0,'Alteracao concorrente bloqueia escrita indevida: '.$race);
}
$s=new MemoryMultibancoStore; $s->busy=true;
mbassert(notifyMb($s)==='busy' && $s->writes===0,'Segundo callback aguarda/nova tentativa sem escrever');
$s=new MemoryMultibancoStore; $s->data=null;
mbassert(notifyMb($s)==='not_found' && !$s->busy,'Encomenda ausente ou fora dos 14 dias nao muda');
foreach (array(null,array('x'),"bad'",'') as $request) {
    $s=new MemoryMultibancoStore;
    mbassert(notifyMb($s,'13.90',$request)==='invalid' && !$s->busy,'Pedido malformado nao acede a escrita');
}
$s=new MemoryMultibancoStore; $s->fail=true;
try {notifyMb($s); throw new LogicException('Expected DB failure');} catch (RuntimeException $e) {mbassert(!$s->busy && $s->writes===0,'Liberta lock na excecao');}

// Exercitar o adaptador real: os guardas pertencem ao UPDATE, nao so ao PHP.
function Runquery($link,$name,$sql) {$GLOBALS['mb_sql']=$sql;$GLOBALS['db_affected_rows']=1;return true;}
class CapturingMultibancoStore extends IfthenMultibancoStore {
    public $query;
    public function __construct() {}
    public function row($sql) {$this->query=$sql;return array('acquired'=>1);}
}
$GLOBALS['DB_name']='test';
$s=new CapturingMultibancoStore;
mbassert($s->pay(703,1390,'REQ-703')===1,'Le affected rows imediatamente apos UPDATE');
$sql=$GLOBALS['mb_sql'];
foreach (array('Encomenda_Paga=0','COALESCE(Anulada,0)=0','NOT IN (18,19,20,21,22,23,24,25,26)',"TotalDocComIva='13.90'",'INTERVAL 2 WEEK','mp.Tipo=4','SUM(rs.Qtd)','SUM(ep2.Qtd)','CASE WHEN Estado IN (10,14,15,16,17)') as $guard) mbassert(strpos($sql,$guard)!==false,'Guarda real na escrita: '.$guard);
mbassert(strpos($sql,'UPDATE reserva_stocks')===false && strpos($sql,'obj_stock')===false,'Sem reposicao nem segundo desconto de stock');
$s->order(703); mbassert(strpos($s->query,'INTERVAL 2 WEEK')!==false,'Filtro de 14 dias preservado na consulta');
$callback=file_get_contents(dirname(__DIR__).'/external_api/pagamentos/pgm_mb_ifthenv2/callback.php');
mbassert(substr_count($callback,'enviarEmailCliente(')===1 && strpos($callback,"if (\$result === 'paid')")!==false,'Email apenas no primeiro pagamento confirmado');
mbassert(strpos($callback,'__DIR__')!==false && strpos($callback,'manual_review')!==false,'Conferencia manual com registo persistente');
echo "Multibanco payment state tests passed.\n";

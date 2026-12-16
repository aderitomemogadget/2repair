<?php
if (PHP_SAPI !== 'cli') exit();
require_once dirname(__DIR__).'/core/rma_orcamentos.php';
function exigir_orcamento($ok, $msg) { if (!$ok) throw new Exception($msg); }
function recusar_orcamento($fn) { try { $fn(); } catch (RuntimeException $e) { return; } throw new Exception('Pedido devia ser recusado'); }
class OrcamentoMemoryStore
{
    public $assistencias = array(20223=>array('ID'=>20223,'ID_Cliente'=>90,'ID_SITE'=>444,'m_estado'=>3));
    public $reparacoes = array(444=>array('ID'=>444,'ID_Cliente'=>90,'Estado'=>3));
    public $logs = array(); public $falhaLog = false; public $semTransacoes = false; public $snapshot; public $inicios = 0;
    public function begin() {
        if ($this->semTransacoes) throw new RuntimeException('InnoDB necessario');
        $this->inicios++;$this->snapshot = serialize(array($this->assistencias,$this->reparacoes,$this->logs));
    }
    public function rma($id, $byRepair = false) {
        $found = array_filter($this->assistencias, function($r)use($id,$byRepair){ return $r[$byRepair?'ID_SITE':'ID']===$id; });
        if (count($found)!==1) throw new RuntimeException('Associacao invalida');
        return reset($found);
    }
    public function repair($id) {
        if (!$id) return null;
        if (!isset($this->reparacoes[$id])) throw new RuntimeException('Reparacao inexistente');
        return $this->reparacoes[$id];
    }
    public function save($rma, $repair, $estado, $criado, $evento) {
        $this->assistencias[$rma['ID']]['m_estado'] = $estado;
        if ($repair) $this->reparacoes[$repair['ID']]['Estado'] = $estado;
        if ($this->falhaLog) throw new RuntimeException('Falha simulada no log');
        $this->logs[] = array('rma_id'=>$rma['ID'],'login_id'=>0,'estado'=>$estado,'criado'=>$criado,'POST'=>json_encode($evento));
    }
    public function commit() {}
    public function rollback() { list($this->assistencias,$this->reparacoes,$this->logs) = unserialize($this->snapshot); }
}
$cliente = array('cli_id'=>90,'Nome'=>'Ana','Apelido'=>'Teste');
foreach (array('aceitar'=>7,'recusar'=>8) as $decisao=>$estado) {
    $s = new OrcamentoMemoryStore;
    exigir_orcamento(rma_orcamento_decidir($s,$cliente,20223,$decisao), 'Decisao guardada');
    exigir_orcamento($s->assistencias[20223]['m_estado']===$estado && $s->reparacoes[444]['Estado']===$estado, 'Ambos os estados atualizados');
    exigir_orcamento(count($s->logs)===1 && $s->logs[0]['rma_id']===20223 && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',$s->logs[0]['criado']), 'Log com RMA e data/hora');
    $event = json_decode($s->logs[0]['POST'],true);
    exigir_orcamento($event['cliente_id']===90 && $event['cliente_nome']==='Ana Teste' && $event['decisao']===$decisao, 'Identidade e decisao no evento');
    exigir_orcamento(!rma_orcamento_decidir($s,$cliente,20223,$decisao) && count($s->logs)===1, 'Clique repetido nao duplica');
    recusar_orcamento(function()use($s,$cliente,$decisao){ rma_orcamento_decidir($s,$cliente,20223,$decisao==='aceitar'?'recusar':'aceitar'); });
    exigir_orcamento(count($s->logs)===1, 'Decisao contraria nao altera resposta anterior');
}
$s = new OrcamentoMemoryStore;$s->falhaLog=true;$before=serialize(array($s->assistencias,$s->reparacoes,$s->logs));
recusar_orcamento(function()use($s,$cliente){ rma_orcamento_decidir($s,$cliente,20223,'aceitar'); });
exigir_orcamento(serialize(array($s->assistencias,$s->reparacoes,$s->logs))===$before, 'Falha de log reverte estados');
$s = new OrcamentoMemoryStore;
recusar_orcamento(function()use($s){ rma_orcamento_decidir($s,false,20223,'aceitar'); });
exigir_orcamento($s->inicios===0, 'Sem sessao nao acede aos dados');
recusar_orcamento(function()use($s,$cliente){ rma_orcamento_decidir($s,$cliente,array(20223),'aceitar'); });
recusar_orcamento(function()use($s,$cliente){ rma_orcamento_decidir($s,array_replace($cliente,array('cli_id'=>91)),20223,'aceitar'); });
exigir_orcamento(!$s->logs && $s->assistencias[20223]['m_estado']===3, 'Outro cliente nao altera o RMA');
$s->assistencias[20223]['m_estado']=1;
recusar_orcamento(function()use($s,$cliente){ rma_orcamento_decidir($s,$cliente,20223,'aceitar'); });
exigir_orcamento(!$s->logs, 'Apenas orcamentos a aguardar resposta');
$s = new OrcamentoMemoryStore;
exigir_orcamento(rma_orcamento_decidir($s,$cliente,444,'recusar','reparacao') && $s->logs[0]['rma_id']===20223, 'Resolver ID_SITE sem confundir IDs');
$s = new OrcamentoMemoryStore;$s->assistencias[20223]['ID_Cliente']=0;
exigir_orcamento(rma_orcamento_decidir($s,$cliente,20223,'aceitar'), 'Validar titular atraves da reparacao associada');
$s = new OrcamentoMemoryStore;$s->assistencias[20223]['ID_SITE']=0;
exigir_orcamento(rma_orcamento_decidir($s,$cliente,20223,'aceitar') && $s->reparacoes[444]['Estado']===3, 'RMA sem ID_SITE nao altera outra reparacao');
$s = new OrcamentoMemoryStore;$s->semTransacoes=true;
recusar_orcamento(function()use($s,$cliente){ rma_orcamento_decidir($s,$cliente,20223,'aceitar'); });
exigir_orcamento(!$s->logs && $s->assistencias[20223]['m_estado']===3, 'Tabelas sem transacoes nao permitem gravacao parcial');

// Renderizacao real do historico: inclui clientes e preserva utilizadores internos.
class HistoricoFakeRows {
    public $db_data; public $rows; public $pos=0;
    public function db_open($link,$db,$sql) {
        exigir_orcamento(strpos($sql,'LEFT JOIN logins')!==false,'Historico inclui atores sem login interno');
        $this->rows=array(
            array('login_id'=>0,'POST'=>json_encode(array('evento'=>'orcamento_cliente','cliente_id'=>90,'cliente_nome'=>'Ana <Teste>','decisao'=>'aceitar')),'criado'=>'2026-12-16 12:34:56','estado'=>7,'Nome'=>null),
            array('login_id'=>0,'POST'=>json_encode(array('evento'=>'orcamento_cliente','cliente_id'=>90,'cliente_nome'=>'Ana Teste','decisao'=>'recusar')),'criado'=>'2026-12-16 12:30:00','estado'=>8,'Nome'=>null),
            array('login_id'=>2,'POST'=>'{}','criado'=>'2026-12-16 12:00:00','estado'=>3,'Nome'=>'Tecnico')
        );$this->db_data=$this->rows[0];return true;
    }
    public function EOF() {return $this->pos>=count($this->rows);}
    public function db_next() {$this->pos++;$this->db_data=$this->rows[$this->pos]??null;}
}
function estado_encomenda_rmas($estado,$lang) { return array('titulo'=>'Aguardar resposta'); }
$rs3=new HistoricoFakeRows;$db_link=null;$DB_name='test';$ID=20223;$GLOBALS['estados_rmas']=array(1);
ob_start();include dirname(__DIR__).'/rmas/rmas/tabs/historico.php';$html=ob_get_clean();
foreach (array('Cliente — Ana &lt;Teste&gt;','Orçamento aceite pelo cliente','Orçamento recusado pelo cliente','2026-12-16 12:34:56','Tecnico','Aguardar resposta') as $text) {
    exigir_orcamento(strpos($html,$text)!==false,'Historico deve mostrar '.$text);
}
exigir_orcamento(rma_orcamento_evento_cliente(array('login_id'=>2,'POST'=>$rs3->rows[0]['POST']))===null,'Metadados de admin nao sao eventos de cliente');
echo "OK: aceitar/recusar, identidade, data/hora, titularidade, repeticao, rollback e historico.\n";

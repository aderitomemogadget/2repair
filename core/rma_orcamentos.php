<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) exit();

class RmaOrcamentoStore
{
    private $link;
    public function __construct() {
        $this->link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    }
    private function execute($sql) {
        if (Runquery($this->link, $GLOBALS['DB_name'], $sql) === false) throw new RuntimeException('Nao foi possivel guardar a decisao. Tente novamente ou contacte a assistencia.');
    }
    private function rows($sql) {
        $rs = new DataObj;
        if (!$rs->db_open($this->link, $GLOBALS['DB_name'], $sql)) throw new RuntimeException('Nao foi possivel consultar a assistencia.');
        $rows = array();
        while (!$rs->EOF()) { $rows[] = $rs->db_data; $rs->db_next(); }
        $rs->db_close();
        return $rows;
    }
    private function literal($value) { return 'CONVERT(0x'.bin2hex($value).' USING utf8)'; }
    public function begin() {
        // Sem transacoes, uma falha poderia guardar a decisao sem guardar o historico.
        $tables = $this->rows("SELECT TABLE_NAME, ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('rmas','rmas_logs','reparacoes')");
        if (count($tables) !== 3) throw new RuntimeException('Configuracao do historico incompleta. Contacte a assistencia.');
        foreach ($tables as $table) {
            if (strtoupper($table['ENGINE']) !== 'INNODB') throw new RuntimeException('A decisao nao foi alterada. A assistencia deve preparar as tabelas rmas, rmas_logs e reparacoes para transacoes InnoDB.');
        }
        $this->execute('START TRANSACTION');
    }
    public function rma($id, $byRepair = false) {
        $rows = $this->rows('SELECT ID, ID_Cliente, ID_SITE, m_estado FROM rmas WHERE '.($byRepair ? 'ID_SITE=' : 'ID=').(int)$id.' FOR UPDATE');
        if (count($rows) !== 1) throw new RuntimeException('Assistencia nao encontrada ou com associacao ambigua. Contacte a assistencia.');
        return $rows[0];
    }
    public function repair($id) {
        if (!$id) return null;
        $rows = $this->rows('SELECT ID, ID_Cliente, Estado FROM reparacoes WHERE ID='.(int)$id.' FOR UPDATE');
        if (count($rows) !== 1) throw new RuntimeException('Reparacao associada nao encontrada. Contacte a assistencia.');
        return $rows[0];
    }
    public function save($rma, $repair, $estado, $criado, $evento) {
        $this->execute('UPDATE rmas SET m_estado='.(int)$estado.', DataUpdate='.$this->literal($criado).' WHERE ID='.(int)$rma['ID']);
        if ($repair) $this->execute('UPDATE reparacoes SET Estado='.(int)$estado.' WHERE ID='.(int)$repair['ID']);
        // O ator cliente e guardado como evento; nao e um login interno do backoffice.
        $this->execute('INSERT INTO rmas_logs (rma_id, login_id, estado, criado, POST) VALUES ('.(int)$rma['ID'].',0,'.(int)$estado.','.$this->literal($criado).','.$this->literal(json_encode($evento, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)).')');
    }
    public function commit() { $this->execute('COMMIT'); }
    public function rollback() { $this->execute('ROLLBACK'); }
}

function rma_orcamento_decidir($store, $cliente, $id, $decisao, $tipo = 'rma')
{
    if (!is_array($cliente) || empty($cliente['cli_id'])) throw new RuntimeException('Inicie sessao para responder ao orcamento.');
    if (!is_int($id) || $id <= 0 || !in_array($tipo, array('rma','reparacao'), true)
        || !in_array($decisao, array('aceitar','recusar'), true)) throw new RuntimeException('Pedido de orcamento invalido.');
    $store->begin();
    try {
        $rma = $store->rma($id, $tipo === 'reparacao');
        $repair = $store->repair((int)$rma['ID_SITE']);
        $owner = (int)$rma['ID_Cliente'];
        if (!$owner && $repair) $owner = (int)$repair['ID_Cliente'];
        if ($owner !== (int)$cliente['cli_id'] || ($repair && (int)$repair['ID_Cliente'] !== (int)$cliente['cli_id'])) {
            throw new RuntimeException('Nao tem permissao para responder a este orcamento.');
        }
        $estado = $decisao === 'aceitar' ? 7 : 8;
        if ((int)$rma['m_estado'] === $estado) { $store->commit(); return false; }
        if ((int)$rma['m_estado'] !== 3) throw new RuntimeException('Este orcamento ja nao esta a aguardar resposta. Atualize a pagina.');
        $criado = (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d H:i:s');
        $evento = array('evento'=>'orcamento_cliente','cliente_id'=>(int)$cliente['cli_id'],
            'cliente_nome'=>trim(($cliente['Nome'] ?? '').' '.($cliente['Apelido'] ?? '')),
            'decisao'=>$decisao,'estado_anterior'=>3,'estado'=>$estado);
        $store->save($rma, $repair, $estado, $criado, $evento);
        $store->commit();
        return true;
    } catch (Throwable $e) { $store->rollback(); throw $e; }
}

function rma_orcamento_evento_cliente($row)
{
    if ((int)($row['login_id'] ?? -1) !== 0 || !is_string($row['POST'] ?? null)) return null;
    $event = json_decode($row['POST'], true);
    if (!is_array($event) || ($event['evento'] ?? '') !== 'orcamento_cliente' || empty($event['cliente_id'])
        || !in_array($event['decisao'] ?? '', array('aceitar','recusar'), true)) return null;
    return array('cliente'=>'Cliente — '.(trim($event['cliente_nome'] ?? '') ?: '#'.(int)$event['cliente_id']),
        'acao'=>$event['decisao'] === 'aceitar' ? 'Orçamento aceite pelo cliente' : 'Orçamento recusado pelo cliente');
}

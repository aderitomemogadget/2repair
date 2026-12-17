<?php
// Valores monetarios em centimos, sem comparacoes de virgula flutuante.
function ifthen_mb_cents($value, $database = false)
{
    if (!is_string($value) || !preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,4}))?$/D', $value, $m)) return null;
    $fraction = $m[2] ?? '';
    if ((!$database && strlen($fraction) > 2) || trim(substr($fraction, 2), '0') !== '') return null;
    $cents = (int)$m[1] * 100 + (int)str_pad(substr($fraction, 0, 2), 2, '0');
    return $cents > 0 ? $cents : null;
}

class IfthenMultibancoStore
{
    private $link;
    public function __construct()
    {
        $this->link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    }
    public function row($sql)
    {
        $rs = new DataObj;
        if (!$rs->db_open($this->link, $GLOBALS['DB_name'], $sql)) throw new RuntimeException('Falha ao consultar Multibanco.');
        $row = $rs->EOF() ? null : $rs->db_data;
        $rs->db_close();
        return $row;
    }
    public function lock($id)
    {
        $row = $this->row("SELECT GET_LOCK('2repair-multibanco-".(int)$id."',5) AS acquired");
        return $row && (int)$row['acquired'] === 1;
    }
    public function unlock($id)
    {
        $this->row("SELECT RELEASE_LOCK('2repair-multibanco-".(int)$id."') AS released");
    }
    public function stockCondition()
    {
        // Cada linha de produto fisico tem de continuar coberta pela reserva.
        // Nao recriar reservas libertadas, nem descontar o stock base novamente.
        return "NOT EXISTS (SELECT 1 FROM encomendas_produtos ep WHERE ep.ID_PAI=encomendas.ID AND ep.ID_Produto>0 AND ep.Qtd>0 AND COALESCE(ep.Apagar,0)=0 AND COALESCE(ep.voucher_id,0)=0 AND COALESCE((SELECT SUM(rs.Qtd) FROM reserva_stocks rs WHERE rs.ID_PAI=encomendas.ID AND rs.ID_Produto=ep.ID_Produto AND rs.Qtd>0),0) < (SELECT SUM(ep2.Qtd) FROM encomendas_produtos ep2 WHERE ep2.ID_PAI=encomendas.ID AND ep2.ID_Produto=ep.ID_Produto AND ep2.Qtd>0 AND COALESCE(ep2.Apagar,0)=0 AND COALESCE(ep2.voucher_id,0)=0))";
    }
    public function order($id)
    {
        // Manter, por agora, o filtro de 14 dias do callback existente.
        return $this->row('SELECT ID,Estado,Encomenda_Paga,Anulada,TotalDocComIva,Transaction_Code,('.$this->stockCondition().') AS stock_ok,EXISTS(SELECT 1 FROM metodos_pagamento mp WHERE mp.ID=encomendas.Metodo_pagamento AND mp.Tipo=4) AS method_ok FROM encomendas WHERE ID='.(int)$id.' AND Data_Criacao > NOW() - INTERVAL 2 WEEK');
    }
    public function pay($id, $cents, $requestId)
    {
        $amount = intdiv($cents, 100).'.'.str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
        // Os mesmos guardas na escrita protegem tambem contra uma alteracao
        // concorrente feita no BO, que nao participa no GET_LOCK do callback.
        $sql = 'UPDATE encomendas SET Encomenda_Paga=1,Estado=CASE WHEN Estado IN (10,14,15,16,17) THEN Estado ELSE 3 END,Transaction_Code=\''.addslashes($requestId).'\' WHERE ID='.(int)$id.
            ' AND Encomenda_Paga=0 AND COALESCE(Anulada,0)=0 AND COALESCE(Estado,0) NOT IN (18,19,20,21,22,23,24,25,26)'.
            " AND TotalDocComIva='".$amount."' AND Data_Criacao > NOW() - INTERVAL 2 WEEK".
            ' AND EXISTS(SELECT 1 FROM metodos_pagamento mp WHERE mp.ID=encomendas.Metodo_pagamento AND mp.Tipo=4) AND '.$this->stockCondition();
        if (!Runquery($this->link, $GLOBALS['DB_name'], $sql)) throw new RuntimeException('Falha ao confirmar Multibanco.');
        // Ler imediatamente: outra consulta pode substituir ROW_COUNT().
        return $this->link instanceof mysqli ? mysqli_affected_rows($this->link) : (int)($GLOBALS['db_affected_rows'] ?? 0);
    }
}

function ifthen_mb_apply_payment($store, $id, $amount, $requestId)
{
    $cents = ifthen_mb_cents($amount);
    if ($cents === null || !is_string($requestId) || !preg_match('/^[a-zA-Z0-9._:-]{1,128}$/D', $requestId)) return 'invalid';
    if (!$store->lock($id)) return 'busy';
    try {
        $order = $store->order($id);
        if (!$order) return 'not_found';
        if (ifthen_mb_cents((string)$order['TotalDocComIva'], true) !== $cents) return 'amount_mismatch';
        if ((int)$order['method_ok'] !== 1) return 'wrong_method';
        if ((int)$order['Anulada'] === 1 || in_array((int)$order['Estado'], array(18,19,20,21,22,23,24,25,26), true)) return 'manual_review';
        // Nao fazer regredir uma encomenda paga, enviada ou entregue.
        if ((int)$order['Encomenda_Paga'] === 1) {
            // Um segundo identificador pode representar um segundo pagamento.
            // Preservar a encomenda e deixar esse recebimento para conferencia.
            if (!empty($order['Transaction_Code']) && (string)$order['Transaction_Code'] !== $requestId) return 'manual_review';
            return (int)$order['stock_ok'] === 1 ? 'duplicate' : 'manual_review';
        }
        if ((int)$order['stock_ok'] !== 1) return 'manual_review';
        if ($store->pay($id, $cents, $requestId) === 1) return 'paid';
        // Uma alteracao concorrente impediu a escrita. Reavaliar sem a forcar.
        $current = $store->order($id);
        if ($current && (int)$current['Encomenda_Paga'] === 1 && (int)$current['Anulada'] === 0 && !in_array((int)$current['Estado'], array(18,19,20,21,22,23,24,25,26), true) && (int)$current['stock_ok'] === 1 && (int)$current['method_ok'] === 1 && ifthen_mb_cents((string)$current['TotalDocComIva'], true) === $cents) return 'duplicate';
        return 'manual_review';
    } finally {
        $store->unlock($id);
    }
}

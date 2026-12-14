<?php
// Teste isolado: nao carrega configuracao nem estabelece ligacoes a bases de dados.
if (PHP_SAPI !== 'cli') exit();
ini_set('short_open_tag', '1');
error_reporting(E_ALL);

$source = file_get_contents(dirname(__DIR__).'/core/loja.php');
$tokens = token_get_all($source);
$wanted = array('get_stock', 'update_encomendas_paga', 'update_encomendas_nao_paga', 'atualizar_pagamento_estado_encomenda');
foreach ($tokens as $i => $token) {
    if (!is_array($token) || $token[0] !== T_FUNCTION) continue;
    $j = $i + 1;
    while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++;
    if (!is_array($tokens[$j]) || !in_array($tokens[$j][1], $wanted, true)) continue;
    $code = '';
    $depth = 0;
    $opened = false;
    for ($j = $i; $j < count($tokens); $j++) {
        $part = $tokens[$j];
        $code .= is_array($part) ? $part[1] : $part;
        if ($part === '{') { $opened = true; $depth++; }
        if ($part === '}' && --$depth === 0 && $opened) break;
    }
    eval($code);
}
foreach ($wanted as $name) {
    if (!function_exists($name)) throw new Exception('Funcao nao encontrada: '.$name);
}

$DB_host = $DB_user = $DB_pass = $DB_name = '';
$site_lang = 'pt';
$produtos_pagina = $products = $reservations = $paid = $refreshed = array();
$failRelease = false;
function db_opendb_conection($host, $user, $pass) { return null; }
function get_produtc_info($id, $obj, $images, $family, $lang, $generate) {
    global $refreshed;
    $refreshed[] = $id;
}
class DataObj {
    public $db_data;
    private $rows = array();
    private $pos = 0;
    public function db_open($link, $name, $sql) {
        global $products, $reservations;
        $this->rows = array();
        $this->pos = 0;
        if (preg_match('/SELECT obj_stock .*obj_type_id=(\d+)$/', $sql, $m)) {
            if (isset($products[$m[1]])) $this->rows[] = array('obj_stock' => $products[$m[1]]['stock']);
        } elseif (preg_match('/SELECT COALESCE\(SUM\(Qtd\),0\) AS Qtd .*ID_Produto=(\d+) AND Qtd > 0$/', $sql, $m)) {
            $sum = 0;
            foreach ($reservations as $row) {
                if ($row['ID_Produto'] == $m[1] && $row['Qtd'] > 0) $sum += $row['Qtd'];
            }
            $this->rows[] = array('Qtd' => $sum);
        } elseif (preg_match('/SELECT DISTINCT ID_Produto .*ID_PAI=(\d+) AND Qtd > 0$/', $sql, $m)) {
            $ids = array();
            foreach ($reservations as $row) {
                if ($row['ID_PAI'] == $m[1] && $row['Qtd'] > 0) $ids[$row['ID_Produto']] = true;
            }
            foreach ($ids as $id => $unused) $this->rows[] = array('ID_Produto' => $id);
        } elseif (preg_match('/SELECT Pagamento_recebido FROM encomendas_estados WHERE ID=(\d+)$/', $sql, $m)) {
            // Mapeamento confirmado no dump atual: MB WAY e levantamento sao pagamentos recebidos.
            $this->rows[] = array('Pagamento_recebido' => in_array((int)$m[1], array(3,4,7,8,10,15,17,21), true) ? 1 : 0);
        } else throw new Exception('SELECT inesperado: '.$sql);
        $this->load();
        return true;
    }
    private function load() { $this->db_data = isset($this->rows[$this->pos]) ? $this->rows[$this->pos] : array(); }
    public function EOF() { return $this->pos >= count($this->rows); }
    public function db_next() { $this->pos++; $this->load(); }
    public function db_close() {}
}
function Runquery($link, $name, $sql) {
    global $reservations, $paid, $failRelease;
    if (preg_match('/^\s*INSERT INTO\s+reserva_stocks\s*\((.*?)\)\s*VALUES\s*\((.*?)\)\s*$/s', $sql, $m)) {
        $columns = array_map('trim', explode(',', $m[1]));
        $values = array_map('trim', str_getcsv(trim($m[2]), ',', '"'));
        $row = array_combine($columns, $values);
        $row['Qtd2'] = 0;
        $reservations[] = $row;
    } elseif (preg_match('/^UPDATE encomendas SET Encomenda_Paga = ([01]) WHERE ID = (\d+)$/', $sql, $m)) {
        $paid[$m[2]] = (int)$m[1];
    } elseif (preg_match('/^UPDATE reserva_stocks SET Qtd2 = Qtd, Qtd = 0 WHERE ID_PAI=(\d+) AND Qtd > 0$/', $sql, $m)) {
        if ($failRelease) return false;
        foreach ($reservations as &$row) {
            if ($row['ID_PAI'] == $m[1] && $row['Qtd'] > 0) {
                $row['Qtd2'] = $row['Qtd'];
                $row['Qtd'] = 0;
            }
        }
        unset($row);
    } else throw new Exception('Escrita inesperada: '.$sql);
    return true;
}
function check($condition, $message) {
    if (!$condition) throw new Exception($message);
}

// Executar o bloco real de insercao do checkout, sem executar pagamentos ou emails.
$a = strpos($source, '//if($info[\'prod_precos\'][\'Sync\']=="1")');
$b = strpos($source, '// vamos verificar se existe uma imagem', $a);
check($a !== false && $b !== false, 'Bloco do checkout nao encontrado');
$checkout = substr($source, $a, $b - $a);
function checkout_test($order, $product, $quantity) {
    global $checkout, $products;
    $new_id = $order;
    $prod_id = $product;
    $qtd = $quantity;
    $dados_cliente = array('cli_id' => 1);
    $info = array('prod_precos' => array('Sync' => $products[$product]['sync']));
    $arr_prom = array('p_desconto' => 0);
    $modelo = $txt_opcoes = $EAN = '';
    $valorciva = $Valor_sem_iva = $v_qtd = $Valor_custo_sem_iva = $IVA_valor = $IVA_taxa = $Peso = 0;
    $db_link = null;
    eval($checkout);
}

foreach (array(0, 1) as $sync) {
    $products = array(10 => array('stock' => 1, 'sync' => $sync));
    $reservations = $paid = array();
    check(get_stock(10) == 1, 'O carrinho nao deve descontar stock');
    checkout_test(100, 10, 1);
    check(get_stock(10) == 0, 'Checkout deve descontar a ultima unidade');
    for ($i = 0; $i < 3; $i++) {
        check(update_encomendas_paga(100), 'Falha ao confirmar encomenda');
        check(get_stock(10) == 0, 'Pago/Enviado/Entregue nao pode repor nem duplicar a baixa');
    }
    check($products[10]['stock'] == 1 && $products[10]['sync'] === $sync, 'Stock base e Sync devem permanecer intactos');
    check(update_encomendas_nao_paga(100) && get_stock(10) == 1, 'Cancelamento deve libertar stock');
    check(update_encomendas_nao_paga(100) && get_stock(10) == 1, 'Cancelamento repetido nao pode duplicar reposicao');
    check($reservations[0]['Qtd2'] == 1, 'Cancelamento repetido deve preservar Qtd2');
}

$products = array(10 => array('stock' => 5, 'sync' => 0), 20 => array('stock' => 3, 'sync' => 1));
$reservations = $paid = $refreshed = array();
checkout_test(100, 10, 2);
checkout_test(101, 10, 1);
checkout_test(100, 20, 2);
check(get_stock(10) == 2 && get_stock(20) == 1, 'Somar quantidades de todas as encomendas');
update_encomendas_paga(100);
update_encomendas_paga(101);
check(get_stock(10) == 2 && get_stock(20) == 1, 'Encomenda com varios produtos');
// Simular importacao com stock base igual e, depois, com reposicao de unidades.
$products[10]['stock'] = 5;
check(get_stock(10) == 2, 'Importacao do mesmo stock nao pode apagar vendas');
$products[10]['stock'] = 8;
check(get_stock(10) == 5, 'Novo stock base deve manter as vendas descontadas');
$produtos_pagina = array(10 => 1, 20 => 1);
update_encomendas_nao_paga(100);
check(get_stock(10) == 7 && get_stock(20) == 3, 'Cancelar apenas as linhas da encomenda indicada');
check($refreshed === array(10, 20) && !isset($produtos_pagina[10], $produtos_pagina[20]), 'Recarregar todos os produtos libertados');

$failRelease = true;
check(update_encomendas_nao_paga(101) === false, 'Propagar falha de libertacao');
check(get_stock(10) == 7 && $paid[101] === 1, 'Falha nao pode libertar stock nem marcar nao paga');
$failRelease = false;
check(update_encomendas_paga(0) === false && update_encomendas_nao_paga(-1) === false, 'Rejeitar IDs invalidos');
$products = array(10 => array('stock' => 1, 'sync' => 0));
$reservations = $paid = array();
checkout_test(102, 10, 1);
foreach (array(8,15,16,17) as $state) {
    check(atualizar_pagamento_estado_encomenda(102, $state), 'Atualizar estado '.$state);
    check(get_stock(10) == 0 && $paid[102] === 1, 'Estado pago/levantamento/envio nao liberta stock');
}
check(atualizar_pagamento_estado_encomenda(102, 19) && get_stock(10) == 1, 'Cancelamento real liberta stock');
$paid[103] = 0;
check(atualizar_pagamento_estado_encomenda(103, 16) && $paid[103] === 0, 'Envio nao equivale a pagamento confirmado');
check(atualizar_pagamento_estado_encomenda(103, 5) && $paid[103] === 0, 'Aguardar pagamento nao confirma pagamento');
echo "OK: checkout, Sync 0/1, estados reais do BO, cancelamentos, varias encomendas/produtos, importacao e falhas.\n";

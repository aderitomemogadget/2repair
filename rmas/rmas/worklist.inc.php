<?php
// As assistências guardam o código funcional f_estado, não o ID de rmas_estados.
function rmaWorkGroup($code)
{
    return match ((string)$code) {
        '0','1','7','8' => 'todo',  // Entrada, em reparação ou decisão de orçamento recebida.
        '2','3' => 'wait',
        '4','6' => 'ready',
        '5' => 'done',
        default => 'review'
    };
}

function rmaWorkEsc($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rmaWorkload()
{
    global $DB_host,$DB_user,$DB_pass,$DB_name,$and_loja;
    static $result;
    if (isset($result)) return $result;
    $link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $input = [];
    foreach (['top_search','f_tracking','f_nrserie','f_tipoequip','f_estado','f_origem','f_emp','f_cli',
              'f_tlm','f_data1','f_data2','f_pago','f_local','f_estados2'] as $name) {
        $raw = $_GET[$name] ?? '';
        if (is_string($raw) && trim($raw) !== '') $input[$name] = trim($raw);
    }
    $literal = static function ($value) use ($link) {
        return $link instanceof PDO ? $link->quote($value) : "'" . mysqli_real_escape_string($link, $value) . "'";
    };
    $match = static function ($columns, $value) use ($literal) {
        $pattern = $literal('%'.$value.'%');
        return '('.implode(' OR ',array_map(static fn($field) => $field.' LIKE '.$pattern, $columns)).')';
    };
    $identity = static function($value) {
        return preg_match('/^(?:2R)?0*(\d+)$/iD', $value, $m) ? (int)$m[1] : -1;
    };
    $where = ['1=1 '.($and_loja ?? '')];
    if (isset($input['top_search'])) {
        $term = $input['top_search'];
        $where[] = '(ID='.$identity($term).' OR '.$match(['m_tracking','m_referencia','m_nserie','m_marca','m_modelo','m_imei',
            'm_novo_imei','cliente_empresa','cliente_telefone1','cliente_telefone2','cliente_username',
            "CONCAT_WS(' ',cliente_nome,cliente_apelido)", "CONCAT_WS(' ',cliente_nome,cliente_sobrenome,cliente_apelido)",
            "CONCAT_WS(' ',m_marca,m_modelo)"],$term).')';
    }
    if (isset($input['f_tracking'])) $where[] = 'ID='.$identity($input['f_tracking']);
    if (isset($input['f_estado'])) {
        $status=$input['f_estado'];
        if ($status === '-1') $where[] = '(m_estado IS NULL OR m_estado<>5)';
        elseif (preg_match('/^-[1-9]0$/D',$status)) $where[] = 'm_estado='.(int)(-(int)$status/10-1);
        elseif (ctype_digit($status)) $where[] = 'm_estado='.(int)$status;
    }
    foreach (['f_origem'=>'m_origem','f_pago'=>'m_pago','f_local'=>'sel_local'] as $key=>$column) {
        if (isset($input[$key])) $where[] = $column.'='.$literal($input[$key]);
    }
    if (isset($input['f_nrserie'])) $where[] = $match(['m_nserie','m_marca','m_modelo'],$input['f_nrserie']);
    if (isset($input['f_tipoequip'])) {
        $terms = [];
        foreach (explode(';',$input['f_tipoequip']) as $imei) {
            if (trim($imei)!=='') $terms[] = $match(['m_imei','m_novo_imei'],trim($imei));
        }
        if ($terms) $where[] = '('.implode(' OR ',$terms).')';
    }
    if (isset($input['f_emp'])) $where[] = $match(['cliente_empresa'],$input['f_emp']);
    if (isset($input['f_cli'])) {
        foreach (preg_split('/\s+/',$input['f_cli'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $where[] = $match(['cliente_nome','cliente_sobrenome','cliente_apelido'],$word);
        }
    }
    if (isset($input['f_tlm'])) $where[] = $match(['cliente_telefone1','cliente_telefone2','cliente_username'],$input['f_tlm']);
    $from = $input['f_data1'] ?? '';
    $to = $input['f_data2'] ?? '';
    if ($from!=='' || $to!=='') {
        $low = $literal($from ?: '1000-01-01');
        $high = $literal($to ?: $from);
        $where[] = "((DATE(DataFinalizado) BETWEEN $low AND $high) OR (DATE(DataInsert) BETWEEN $low AND $high))";
    }

    $repeat = "EXISTS (SELECT 1 FROM rmas earlier WHERE earlier.ID<>rmas.ID ".($and_loja ?? '')."
        AND ((rmas.m_imei NOT IN ('','0') AND rmas.m_imei IN (earlier.m_imei,earlier.m_novo_imei))
          OR (rmas.m_novo_imei NOT IN ('','0') AND rmas.m_novo_imei IN (earlier.m_imei,earlier.m_novo_imei))))";
    $ageFilter = $input['f_estados2'] ?? '';
    if ($ageFilter==='1') $where[] = 'DataInsert > NOW() - INTERVAL 7 DAY';
    if ($ageFilter==='2') $where[] = 'DataInsert <= NOW() - INTERVAL 7 DAY';
    if ($ageFilter==='3') $where[] = $repeat;

    $labels = ['all'=>'Todas','todo'=>'Por tratar','wait'=>'Em espera','ready'=>'Para entrega','done'=>'Tratadas','review'=>'A verificar'];
    $active = is_string($_GET['fila'] ?? null) && isset($labels[$_GET['fila']]) ? $_GET['fila'] : 'all';
    $counts = array_fill_keys(array_keys($labels),0);
    $scope = implode(' AND ',$where);
    $summary = new DataObj;
    $summary->db_open($link,$DB_name,"SELECT m_estado, COUNT(*) AS quantity FROM rmas WHERE ".$scope." GROUP BY m_estado");
    while (!$summary->EOF()) {
        $n=(int)$summary->db_data['quantity'];
        $counts[rmaWorkGroup($summary->db_data['m_estado'])]+=$n;
        $counts['all']+=$n;
        $summary->db_next();
    }
    $summary->db_close();
    if ($active !== 'all') {
        $states = array_filter(range(0,8),static fn($value)=>rmaWorkGroup($value)===$active);
        $scope .= $active==='review' ? " AND (m_estado IS NULL OR m_estado NOT IN (0,1,2,3,4,5,6,7,8))" :
            " AND m_estado IN (".implode(',',$states).")";
    }
    return $result = compact('labels','counts','active','scope','input','repeat');
}

function rmaWorkHeader()
{
    $work = rmaWorkload();
    $input = $work['input'];
    echo '<nav class="work-queues" aria-label="Filtrar assistências">';
    foreach ($work['labels'] as $key=>$label) {
        $current = $key === $work['active'];
        if ($key==='review' && !$current && !$work['counts'][$key]) continue;
        $query = http_build_query(['fila'=>$key] + $input, '', '&', PHP_QUERY_RFC3986);
        echo '<a href="list.php?'.rmaWorkEsc($query).'" data-queue="'.$key.'"'.($current ? ' aria-current="page"' : '').'><span>'.$label.'</span><strong>'.$work['counts'][$key].'</strong></a>';
    }
    echo '</nav>';
    // O separador de relatorios nao apresenta o seletor da pesquisa normal.
    if (($_GET['tab'] ?? '') === '2') echo '<input type="hidden" name="fila" value="'.rmaWorkEsc($work['active']).'">';
    echo '<div class="work-search"><input type="search" name="top_search" id="work-search-field" value="'.rmaWorkEsc($input['top_search'] ?? '').'" placeholder="Pesquisar nesta lista…" aria-label="Pesquisar assistências"><button type="submit">Pesquisar</button>';
    if ($input) echo '<a class="work-clear" href="list.php?fila='.$work['active'].'">Limpar</a>';
    echo '</div>';
}

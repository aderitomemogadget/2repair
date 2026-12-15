<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) exit;

function popup_html($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function popup_defaults() {
    return array('id'=>0, 'title'=>'', 'body'=>'', 'image'=>'', 'starts_at'=>'', 'ends_at'=>'', 'visible'=>0, 'audience'=>'all', 'presentation'=>'standard', 'display_frequency'=>'once_session', 'test_mode'=>0, 'test_user_id'=>0, 'test_user_email'=>'');
}

function popup_now() {
    return new DateTime('now', new DateTimeZone('Europe/Lisbon'));
}

function popup_date($value) {
    if (!is_string($value)) return false;
    $value = str_replace('T', ' ', trim($value));
    $date = DateTime::createFromFormat('!Y-m-d H:i', $value, new DateTimeZone('Europe/Lisbon'));
    return $date && $date->format('Y-m-d H:i') === $value ? $date : false;
}

function popup_validate($post) {
    $data = popup_defaults();
    foreach (array('title', 'body', 'starts_at', 'ends_at', 'audience', 'test_user_email') as $key) {
        $data[$key] = isset($post[$key]) && is_string($post[$key]) ? trim($post[$key]) : '';
    }
    $data['visible'] = isset($post['visible']) && $post['visible'] === '1' ? 1 : 0;
    foreach (array('presentation', 'display_frequency') as $key) {
        if (isset($post[$key])) $data[$key] = is_string($post[$key]) ? $post[$key] : '';
    }
    $errors = array();
    if (!in_array($data['presentation'], array('standard', 'image_left', 'image_right'), true)) $errors[]='Seleciona uma apresentação válida.';
    if (!in_array($data['display_frequency'], array('always', 'once_session'), true)) $errors[]='Seleciona uma frequência de visualização válida.';
    $data['test_mode'] = isset($post['test_mode']) && $post['test_mode'] === '1' ? 1 : 0;
    if (($data['test_mode'] || $data['test_user_email'] !== '') && !filter_var($data['test_user_email'], FILTER_VALIDATE_EMAIL)) $errors[]='Indica o email da conta de cliente que vai testar o popup.';
    $length = function_exists('mb_strlen') ? mb_strlen($data['title'], 'UTF-8') : strlen($data['title']);
    if ($data['title'] === '' || $length > 180) $errors[] = 'Indica um título com até 180 caracteres.';
    if (strlen($data['body']) > 60000) $errors[] = 'O texto é demasiado longo.';
    if (!in_array($data['audience'], array('all', 'logged_in'), true)) $errors[] = 'Seleciona um público válido.';
    $start = popup_date($data['starts_at']);
    $end = popup_date($data['ends_at']);
    if (!$start || !$end) $errors[] = 'Preenche início e fim com uma data e hora válidas.';
    elseif ($end <= $start) $errors[] = 'O fim deve ser posterior ao início.';
    if ($start) $data['starts_at'] = $start->format('Y-m-d H:i:s');
    if ($end) $data['ends_at'] = $end->format('Y-m-d H:i:s');
    return array($data, $errors);
}

function popup_status($data, $now = null) {
    if (!empty($data['test_mode'])) return 'Modo teste';
    if (empty($data['visible'])) return 'Oculto';
    if ($now === null) $now = popup_now();
    $current = $now->format('Y-m-d H:i:s');
    if ($current < $data['starts_at']) return 'Agendado';
    if ($current >= $data['ends_at']) return 'Expirado';
    return 'Dentro do período';
}

// Literais hexadecimais evitam interpolar texto SQL e funcionam nos motores legados.
function popup_sql($value) {
    return $value === '' ? "''" : "X'".bin2hex($value)."'";
}

function popup_db() {
    return db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
}

function popup_rows($sql) {
    $rs = new DataObj;
    if (!$rs->db_open(popup_db(), $GLOBALS['DB_name'], $sql)) {
        throw new RuntimeException('Não foi possível consultar os popups. Confirma que a tabela site_popups foi criada.');
    }
    $rows = array();
    while (!$rs->EOF()) {
        $rows[] = $rs->db_data;
        $rs->db_next();
    }
    $rs->db_close();
    return $rows;
}

function popup_find($id) {
    $rows = popup_rows('SELECT * FROM site_popups WHERE id='.(int)$id.' LIMIT 1');
    if (!$rows) throw new RuntimeException('Popup não encontrado.');
    $data = array_merge(popup_defaults(), $rows[0]);
    if (!empty($data['test_user_id'])) {
        $users=popup_rows('SELECT Email FROM clientes WHERE ID='.(int)$data['test_user_id'].' LIMIT 1');
        if ($users) $data['test_user_email']=$users[0]['Email'];
    }
    return $data;
}

function popup_test_user($email) {
    $users=popup_rows('SELECT ID FROM clientes WHERE Ativo=1 AND Email='.popup_sql($email).' LIMIT 2');
    if (count($users)!==1) throw new RuntimeException('O email de teste deve identificar uma única conta de cliente ativa no site.');
    return (int)$users[0]['ID'];
}

function popup_image_url($image) {
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/D', $image)) return '';
    return $GLOBALS['site_http_url'].'files/popups/'.$image;
}

function popup_upload($file) {
    if (!isset($file['error']) || is_array($file['error'])) throw new RuntimeException('Upload inválido.');
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Não foi possível receber a imagem. Verifica o limite de upload do servidor.');
    if ($file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('A imagem deve ter até 5 MB.');
    $info = @getimagesize($file['tmp_name']);
    $types = array('image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp');
    if (!$info || !isset($types[$info['mime']]) || $info[0] > 6000 || $info[1] > 6000) {
        throw new RuntimeException('Usa uma imagem JPG, PNG ou WebP, com dimensões até 6000 × 6000.');
    }
    $random = function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16, $strong);
    if ($random === false || (isset($strong) && !$strong)) throw new RuntimeException('Não foi possível preparar a imagem.');
    $name = bin2hex($random).'.'.$types[$info['mime']];
    $dir = dirname(dirname(__DIR__)).'/files/popups';
    if (!is_dir($dir) || !is_writable($dir)) throw new RuntimeException('A pasta files/popups deve existir e permitir escrita pelo servidor.');
    if (!move_uploaded_file($file['tmp_name'], $dir.'/'.$name)) throw new RuntimeException('Não foi possível guardar a imagem.');
    return $name;
}

function popup_save($id, $data) {
    $assignments = array();
    foreach (array('title', 'body', 'image', 'starts_at', 'ends_at', 'audience', 'presentation', 'display_frequency') as $key) {
        $assignments[] = '`'.$key.'`='.popup_sql($data[$key]);
    }
    $assignments[] = 'visible='.(int)$data['visible'];
    $assignments[] = 'test_mode='.(int)$data['test_mode'];
    $assignments[] = 'test_user_id='.(int)$data['test_user_id'];
    $assignments[] = 'updated_at='.popup_sql(popup_now()->format('Y-m-d H:i:s'));
    $assignments[] = 'updated_by='.(int)$_SESSION['ss_admin_id'];
    if ($id) $sql = 'UPDATE site_popups SET '.implode(',', $assignments).' WHERE id='.(int)$id;
    else {
        $assignments[] = 'created_at='.popup_sql(popup_now()->format('Y-m-d H:i:s'));
        $assignments[] = 'created_by='.(int)$_SESSION['ss_admin_id'];
        $sql = 'INSERT INTO site_popups SET '.implode(',', $assignments);
    }
    if (!Runquery(popup_db(), $GLOBALS['DB_name'], $sql)) throw new RuntimeException('Não foi possível gravar o popup.');
}

function popup_layout_start($title) {
    global $site_title;
    include __DIR__.'/../layout/header.inc.php';
    include __DIR__.'/../layout/body.inc.php';
    echo '<link rel="stylesheet" href="'.$GLOBALS['site_http_url'].'adminCP/popups/popups.css?v=4">';
    echo '<div class="popup-admin"><h1>'.popup_html($title).'</h1>';
    echo '<p class="popup-note">Avisos e promoções da homepage · Datas e horas de Lisboa.</p>';
}

function popup_layout_end() {
    echo '</div>';
    include __DIR__.'/../layout/bottom.inc.php';
}

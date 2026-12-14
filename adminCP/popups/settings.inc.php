<?php
$path = '../../core/';
require_once $path.'core_files.php';
require_once $path.'admin_globals.php';
require_once __DIR__.'/funcoes.inc.php';

if (!seguranca_admin_autenticado()) {
    header('Location: ../index.php');
    exit;
}
$popup_admin = getDadosAdministrador((int)$_SESSION['ss_admin_id']);
if (empty($popup_admin['Permissoes'][10])) {
    http_response_code(403);
    exit('Sem permissões para gerir conteúdos.');
}


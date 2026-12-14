<?php
// Resposta personalizada: nunca incluir dados de teste no HTML/cache da homepage.
ob_start();
$path=dirname(__DIR__).'/core/';
require_once $path.'core_files.php';
require_once $path.'site_popups.php';
ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); header('Allow: GET'); echo '{"popup":null}';exit; }
// Apenas credenciais da sessao: parametros enviados pelo browser nao escolhem a conta.
$GLOBALS['cli_id']=isset($_SESSION['ss_cli_id']) ? (int)$_SESSION['ss_cli_id'] : 0;
$GLOBALS['cli_token']=isset($_SESSION['ss_cli_token']) ? $_SESSION['ss_cli_token'] : '';
$client=cliente_logado();
$clientId=$client && isset($client['cli_id']) ? (int)$client['cli_id'] : 0;
$popup=site_popups_current($clientId);
echo json_encode(array('popup'=>$popup),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);

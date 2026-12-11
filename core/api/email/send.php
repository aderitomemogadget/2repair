<?php
// Endpoint legado exclusivo da linha de comandos; o site envia agora diretamente.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
$raiz = dirname(dirname(dirname(__DIR__)));
$diretorio = realpath($raiz.'/files/tmp');
$ficheiro = isset($argv[1]) ? realpath($argv[1]) : false;
if (!$diretorio || !$ficheiro || dirname($ficheiro) !== $diretorio
    || strpos(basename($ficheiro), 'email_') !== 0 || !is_file($ficheiro)) {
    error_log('[2repair SMTP] Ficheiro de email legado invalido.');
    exit(1);
}
require_once $raiz.'/conf/conf.php';
require_once $raiz.'/core/email.php';
email_smtp_configuracao();
$handle = fopen($ficheiro, 'rb');
if (!$handle || !flock($handle, LOCK_EX | LOCK_NB)) exit(1);
$string = stream_get_contents($handle);
$post = PHP_VERSION_ID >= 70000 ? @unserialize($string, array('allowed_classes' => false)) : @unserialize($string);
if (!is_array($post) || !isset($post['Email'], $post['Subject'], $post['Body'])
    || !is_string($post['Email']) || !is_string($post['Subject']) || !is_string($post['Body'])) {
    email_registar_erro('Conteudo de email legado invalido.');
    fclose($handle);
    exit(1);
}
$enviado = send_email($post['Email'], $post['Subject'], $post['Body']);
if ($enviado) unlink($ficheiro);
flock($handle, LOCK_UN);
fclose($handle);
exit($enviado ? 0 : 1);

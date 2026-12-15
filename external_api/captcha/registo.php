<?php
require_once dirname(__DIR__, 2).'/core/registo_captcha.php';
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
    http_response_code(503);
    exit();
}
try {
    $imagem = registo_captcha_imagem(isset($_GET['id']) ? $_GET['id'] : null);
    session_write_close();
    if ($imagem === false) {
        http_response_code(400);
        exit();
    }
    header('Content-Type: image/png');
    imagepng($imagem);
    imagedestroy($imagem);
} catch (Throwable $e) {
    http_response_code(503);
    error_log('2repair: nao foi possivel gerar o CAPTCHA de registo.');
}

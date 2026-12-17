<?php
// A chave pertence a um formulario e a uma sessao autenticada do backoffice.
// Mantemos o ID logo apos o INSERT, mesmo que uma etapa posterior falhe.
function product_submission_issue()
{
    if (session_status() !== PHP_SESSION_ACTIVE) throw new RuntimeException('Sessao indisponivel.');
    foreach (($_SESSION['product_submissions'] ?? array()) as $key => $entry) {
        if ($entry['created'] < time() - 86400) unset($_SESSION['product_submissions'][$key]);
    }
    $key = bin2hex(random_bytes(24));
    $_SESSION['product_submissions'][$key] = array('created'=>time(), 'started'=>false, 'product_id'=>0);
    return $key;
}

function product_submission_begin($key)
{
    if (session_status() !== PHP_SESSION_ACTIVE || !is_string($key) ||
        !preg_match('/^[a-f0-9]{48}$/D', $key) ||
        !isset($_SESSION['product_submissions'][$key])) {
        throw new RuntimeException('Formulario expirado. Abra novamente a pagina de criacao do produto.');
    }
    $entry = $_SESSION['product_submissions'][$key];
    if ($entry['product_id'] > 0) return (int)$entry['product_id'];
    if ($entry['started']) throw new RuntimeException('Este envio ja foi iniciado. Verifique a lista de produtos antes de tentar novamente.');
    if ($entry['created'] < time() - 86400) throw new RuntimeException('Formulario expirado. Abra novamente a pagina de criacao do produto.');
    $_SESSION['product_submissions'][$key]['started'] = true;
    $GLOBALS['product_submission_key'] = $key;
    return 0;
}

function product_submission_record($productId)
{
    $key = $GLOBALS['product_submission_key'] ?? '';
    if ($productId > 0 && isset($_SESSION['product_submissions'][$key])) {
        $_SESSION['product_submissions'][$key]['product_id'] = (int)$productId;
    }
}

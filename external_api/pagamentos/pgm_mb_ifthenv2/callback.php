<?php
$path = dirname(__FILE__) . '/../../../core/';
require_once $path . 'core_files.php';
require_once __DIR__.'/payment_state.php';

$chave = $_GET['chave'] ?? null;

if (is_string($chave) && $chave === 'i4rotcini05zgswq2gltgs2t8dyftbpssmzee5o0pfbdnz3jjo')
{
    $orderId = $_GET['orderId'] ?? null;
    if (!is_string($orderId) || !ctype_digit($orderId)) {
        http_response_code(400);
        return;
    }
    $orderNumber = (int) $orderId;
    if ($orderNumber < 1 || (string) $orderNumber !== ltrim($orderId, '0')) {
        http_response_code(400);
        return;
    }

    $amount = $_GET['amount'] ?? null;
    $requestId = $_GET['requestId'] ?? null;
    try {
        $result = ifthen_mb_apply_payment(new IfthenMultibancoStore, $orderNumber, $amount, $requestId);
        // Registar o resultado e o pedido para conferir pagamentos recebidos
        // apos cancelamento. Nao guardar chaves nem dados da sessao no log.
        ifthen_mb_callback_log($orderNumber, $amount, $requestId, $result);
        if ($result === 'paid') {
            // Apenas a execucao que alterou a encomenda envia a confirmacao.
            // Uma falha de email nao deve desfazer um pagamento confirmado.
            try { enviarEmailCliente($orderNumber, '', 3); }
            catch (Throwable $e) { error_log('Multibanco: falha no email da encomenda '.$orderNumber); }
        }
        if (in_array($result, array('paid', 'duplicate', 'manual_review'), true)) {
            // Pagamento recebido e registado. Casos para conferencia nao
            // reativam encomendas nem reservam stock automaticamente.
            http_response_code(200);
        } elseif ($result === 'busy') http_response_code(503);
        elseif ($result === 'not_found') http_response_code(404);
        else http_response_code(400);
    } catch (Throwable $e) {
        error_log('Multibanco: falha ao processar encomenda '.$orderNumber.' ('.get_class($e).').');
        http_response_code(500);
    }

}
else http_response_code(400);



function ifthen_mb_callback_log($orderId, $amount, $requestId, $result)
{
    $entry = array('time'=>date('c'), 'orderId'=>$orderId, 'amount'=>is_string($amount) ? substr($amount,0,32) : null, 'requestId'=>is_string($requestId) ? substr($requestId,0,128) : null, 'result'=>$result);
    $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;
    $written = file_put_contents(__DIR__.'/logs/multibanco_'.date('Y_m_d').'.log', $line, FILE_APPEND | LOCK_EX);
    if ($written === false) throw new RuntimeException('Falha ao registar notificacao Multibanco.');
    if ($result === 'manual_review') error_log('Multibanco: pagamento requer conferencia manual; encomenda '.$orderId.' pedido '.$entry['requestId']);
}

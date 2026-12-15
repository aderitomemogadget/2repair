<?php
$path = dirname(dirname(__DIR__)).'/core/';
require_once $path.'core_files.php';
require_once $path.'admin_globals.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
$config = email_smtp_configuracao();
$emails_automaticos = expedicoes_emails_ativos();
$resultado = '';
$erro = '';
$diagnostico = array();
$destinatario = 'joao.carvalho@memogadget.com';

function email_teste_diagnosticar($config, $porta_teste = null, $seguranca_teste = null)
{
    $linhas = array('PHP: '.PHP_VERSION, 'OpenSSL: '.(extension_loaded('openssl') ? 'disponivel' : 'indisponivel'));
    if (!preg_match('/^(?:(ssl|tls):\/\/)?([a-zA-Z0-9.-]+|\[[a-fA-F0-9:]+\])(?::([0-9]+))?$/', $config['host'], $host)) {
        $linhas[] = 'Diagnostico requer um unico servidor SMTP valido.';
        return $linhas;
    }
    $servidor = $host[2];
    $porta = $porta_teste !== null ? (int)$porta_teste : (!empty($host[3]) ? (int)$host[3] : (int)$config['port']);
    $seguranca = $seguranca_teste !== null ? $seguranca_teste : (!empty($host[1]) ? $host[1] : $config['secure']);
    $peer = trim($servidor, '[]');
    $avisos = array();
    $socket = false;
    set_error_handler(function ($numero, $mensagem) use (&$avisos) {
        $avisos[] = $mensagem;
        return true;
    });
    try {
        $ipv4 = gethostbynamel($peer);
        $linhas[] = 'DNS IPv4: '.($ipv4 ? implode(', ', $ipv4) : 'sem resposta IPv4');
        if (function_exists('dns_get_record') && defined('DNS_AAAA') && !filter_var($peer, FILTER_VALIDATE_IP)) {
            $ipv6 = dns_get_record($peer, DNS_AAAA);
            $enderecos = array();
            if (is_array($ipv6)) foreach ($ipv6 as $registo) {
                if (!empty($registo['ipv6'])) $enderecos[] = $registo['ipv6'];
            }
            $linhas[] = 'DNS IPv6: '.($enderecos ? implode(', ', $enderecos) : 'sem registos AAAA');
        }
        $contexto = stream_context_create(array('ssl' => array(
            'verify_peer' => true, 'verify_peer_name' => true,
            'peer_name' => $peer, 'SNI_enabled' => true
        )));
        $avisos = array();
        $inicio = microtime(true);
        $socket = stream_socket_client('tcp://'.$servidor.':'.$porta, $numero, $mensagem, 5, STREAM_CLIENT_CONNECT, $contexto);
        if (!$socket) {
            $linhas[] = 'TCP: FALHOU para '.$servidor.':'.$porta.' (erro '.$numero.': '.$mensagem.').';
            if ($avisos) $linhas[] = implode(' | ', $avisos);
            $linhas[] = 'A ligacao falhou antes de TLS e autenticacao: ainda nao foi possivel testar a palavra-passe SMTP.';
            $linhas[] = 'Pedir ao alojamento que verifique a saida TCP deste servidor para '.$peer.':'.$porta.', a firewall e o servidor/relay SMTP autorizado.';
            return $linhas;
        }
        stream_set_timeout($socket, 5);
        $linhas[] = 'TCP: OK em '.round(microtime(true) - $inicio, 2).' segundos; destino '.stream_socket_get_name($socket, true).'.';
        if ($seguranca !== '' && !extension_loaded('openssl')) {
            $linhas[] = 'TLS: impossivel sem a extensao OpenSSL.';
            return $linhas;
        }
        // Na porta SMTPS, negociar TLS antes de esperar pelo banner SMTP.
        if ($seguranca === 'ssl') {
            $avisos = array();
            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                $linhas[] = 'TLS: FALHOU. '.($avisos ? implode(' | ', $avisos) : 'Sem resposta ou negociacao recusada.');
                return $linhas;
            }
            $linhas[] = 'TLS: OK, certificado e nome do servidor verificados.';
        }
        $banner = '';
        $banner_completo = false;
        for ($i = 0; $i < 20; $i++) {
            $linha = fgets($socket, 512);
            if ($linha === false) break;
            $banner .= $linha;
            if (isset($linha[3]) && $linha[3] === ' ') {
                $banner_completo = true;
                break;
            }
        }
        if (!$banner_completo || substr($banner, 0, 3) !== '220') {
            $linhas[] = 'SMTP: sem banner 220 valido. '.($banner === '' ? 'Sem resposta ou ligacao fechada.' : trim($banner));
            return $linhas;
        }
        $linhas[] = 'SMTP: '.trim($banner);
        if ($seguranca === 'tls') {
            fwrite($socket, "EHLO 2repair.pt\r\n");
            $resposta = '';
            for ($i = 0; $i < 20; $i++) {
                $linha = fgets($socket, 512);
                if ($linha === false) break;
                $resposta .= $linha;
                if (isset($linha[3]) && $linha[3] === ' ') break;
            }
            if (!preg_match('/^250[ -]STARTTLS\b/im', $resposta)) {
                $linhas[] = 'STARTTLS: o servidor nao anunciou suporte na resposta EHLO.';
                return $linhas;
            }
            fwrite($socket, "STARTTLS\r\n");
            $resposta = fgets($socket, 512);
            if ($resposta === false || substr($resposta, 0, 3) !== '220') {
                $linhas[] = 'STARTTLS: negociacao recusada pelo servidor.';
                return $linhas;
            }
            $avisos = array();
            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                $linhas[] = 'TLS: FALHOU. '.($avisos ? implode(' | ', $avisos) : 'Sem resposta ou negociacao recusada.');
                return $linhas;
            }
            $linhas[] = 'STARTTLS: OK, certificado e nome do servidor verificados.';
        }
        $linhas[] = 'Diagnostico terminado sem autenticar nem enviar emails.';
        return $linhas;
    } finally {
        if (is_resource($socket)) fclose($socket);
        restore_error_handler();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['seguranca_token']) ? $_POST['seguranca_token'] : null;
    if (!seguranca_validar_token('email_teste', $token)) {
        http_response_code(403);
        $erro = 'Pedido invalido. Atualize a pagina antes de testar novamente.';
    } else {
        if (isset($_POST['acao']) && $_POST['acao'] === 'diagnosticar') {
            foreach (array(465 => 'ssl', 587 => 'tls') as $porta_teste => $seguranca_teste) {
                $diagnostico[] = '=== Porta '.$porta_teste.' ('.($seguranca_teste === 'ssl' ? 'SSL' : 'STARTTLS').') ===';
                $diagnostico = array_merge($diagnostico, email_teste_diagnosticar($config, $porta_teste, $seguranca_teste));
                $diagnostico[] = '';
            }
        } elseif (!isset($_POST['acao']) || $_POST['acao'] !== 'enviar') {
            $erro = 'Acao invalida.';
        } elseif (email_smtp_enviar($destinatario, 'Teste de email 2repair', '<p>Teste de envio SMTP do site 2repair.pt.</p>')) {
            $resultado = 'O servidor SMTP aceitou o email de teste. Confirme a rececao na caixa de entrada e no spam.';
        } else {
            $erro = 'O email nao foi enviado. '.(isset($GLOBALS['email_ultimo_erro']) ? $GLOBALS['email_ultimo_erro'] : 'Consulte o error_log do PHP.');
        }
        unset($_SESSION['seguranca_tokens']['email_teste']);
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Teste de email 2repair</title></head>
<body>
<h1>Teste de email 2repair</h1>
<p>Este teste utiliza a mesma funcao SMTP do site e a configuracao de conf/conf.php.</p>
<p>Emails automaticos do site: <strong><?php echo $emails_automaticos ? 'ativos' : 'suspensos'; ?></strong>.
O botao envia apenas um teste para o destinatario indicado, sem alterar este estado.</p>
<p>Servidor: <?php echo htmlspecialchars($config['host'], ENT_QUOTES, 'UTF-8'); ?>;
porta: <?php echo (int)$config['port']; ?>;
seguranca: <?php echo htmlspecialchars($config['secure'], ENT_QUOTES, 'UTF-8'); ?>.</p>
<p>Destinatario: <?php echo htmlspecialchars($destinatario, ENT_QUOTES, 'UTF-8'); ?></p>
<?php if ($resultado !== '') { ?><p role="status"><?php echo htmlspecialchars($resultado, ENT_QUOTES, 'UTF-8'); ?></p><?php } ?>
<?php if ($erro !== '') { ?><p role="alert"><?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?></p><?php } ?>
<?php if ($diagnostico) { ?><pre><?php echo htmlspecialchars(implode("\n", $diagnostico), ENT_QUOTES, 'UTF-8'); ?></pre><?php } ?>
<form method="post">
    <input type="hidden" name="seguranca_token" value="<?php echo seguranca_token('email_teste'); ?>">
    <button type="submit" name="acao" value="enviar">Enviar email de teste</button>
    <button type="submit" name="acao" value="diagnosticar">Diagnosticar portas 465 e 587 (sem enviar email)</button>
</form>
</body>
</html>

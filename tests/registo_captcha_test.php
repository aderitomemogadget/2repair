<?php
if (PHP_SAPI !== 'cli') exit();
require_once dirname(__DIR__).'/core/registo_captcha.php';
function captcha_exigir($ok, $mensagem) { if (!$ok) throw new Exception($mensagem); }
function captcha_preencher($id) {
    $_SESSION['registo_captcha'][$id]['hash'] = hash('sha256', $id.':ABC789');
}
$_SESSION = array();
$id = registo_captcha_criar();
captcha_exigir(!registo_captcha_validar($id, 'ABC789'), 'Sem imagem nao deve aceitar respostas');
$id = registo_captcha_criar();
captcha_preencher($id);
captcha_exigir(registo_captcha_validar($id, ' abc789 '), 'Codigo correto, ignorando caixa e espacos');
captcha_exigir(!registo_captcha_validar($id, 'ABC789'), 'Nao reutilizar desafio consumido');
$id = registo_captcha_criar();
captcha_preencher($id);
captcha_exigir(!registo_captcha_validar($id, 'ABC788'), 'Recusar codigo errado');
captcha_exigir(!registo_captcha_validar($id, 'ABC789'), 'Resposta errada tambem consome desafio');
$id = registo_captcha_criar();
captcha_preencher($id);
$_SESSION['registo_captcha'][$id]['inicio'] = time() - 601;
captcha_exigir(!registo_captcha_validar($id, 'ABC789'), 'Recusar desafio expirado');
captcha_exigir(!registo_captcha_validar(array(), 'ABC789'), 'Recusar ID em array');
captcha_exigir(!registo_captcha_validar(str_repeat('f', 32), 'ABC789'), 'Recusar desafio de outra sessao');
$a = registo_captcha_criar();
$b = registo_captcha_criar();
captcha_preencher($a);
captcha_preencher($b);
captcha_exigir(registo_captcha_validar($a, 'ABC789') && registo_captcha_validar($b, 'ABC789'), 'Formularios independentes');
for ($i = 0; $i < 9; $i++) registo_captcha_criar();
captcha_exigir(count($_SESSION['registo_captcha']) === 5, 'Limitar desafios por sessao');
captcha_exigir(registo_captcha_imagem('../conf/conf.php') === false, 'Recusar ID invalido');
if (extension_loaded('gd')) {
    $id = registo_captcha_criar();
    $imagem = registo_captcha_imagem($id);
    captcha_exigir($imagem !== false && imagesx($imagem) === 260 && imagesy($imagem) === 80, 'Gerar imagem');
    ob_start(); imagepng($imagem); $png = ob_get_clean(); imagedestroy($imagem);
    captcha_exigir(substr($png, 0, 8) === "\x89PNG\r\n\x1a\n", 'Imagem PNG valida');
    $hash = $_SESSION['registo_captcha'][$id]['hash'];
    captcha_exigir(strlen($hash) === 64, 'Guardar apenas hash da resposta');
    $imagem = registo_captcha_imagem($id); imagedestroy($imagem);
    captcha_exigir($_SESSION['registo_captcha'][$id]['hash'] !== $hash, 'Renovar imagem invalida codigo anterior');
    $_SESSION['registo_captcha'][$id]['imagens'] = 30;
    captcha_exigir(registo_captcha_imagem($id) === false, 'Limitar renovacoes');
} else {
    $id = registo_captcha_criar();
    captcha_exigir(registo_captcha_imagem($id) === false, 'Sem GD nao contornar validacao');
}
echo "OK: CAPTCHA obrigatorio, respostas, expiracao, consumo unico, sessoes e imagens.\n";

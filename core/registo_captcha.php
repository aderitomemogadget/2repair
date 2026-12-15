<?php
// CAPTCHA do registo: desafios separados por formulario, validos durante dez minutos.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) exit();

function registo_captcha_criar()
{
    $desafios = isset($_SESSION['registo_captcha']) && is_array($_SESSION['registo_captcha']) ? $_SESSION['registo_captcha'] : array();
    foreach ($desafios as $id => $desafio) {
        if (time() - $desafio['inicio'] > 600) unset($desafios[$id]);
    }
    while (count($desafios) >= 5) array_shift($desafios);
    $id = bin2hex(random_bytes(16));
    $desafios[$id] = array('inicio' => time(), 'hash' => '', 'imagens' => 0);
    $_SESSION['registo_captcha'] = $desafios;
    return $id;
}

function registo_captcha_validar($id, $resposta)
{
    if (!is_string($id) || !preg_match('/\A[a-f0-9]{32}\z/', $id)) return false;
    $desafio = isset($_SESSION['registo_captcha'][$id]) ? $_SESSION['registo_captcha'][$id] : null;
    // Cada submissao consome o desafio, mesmo quando a resposta esta errada.
    unset($_SESSION['registo_captcha'][$id]);
    if (!$desafio || time() - $desafio['inicio'] > 600 || !is_string($resposta)) return false;
    $resposta = strtoupper(trim($resposta));
    return preg_match('/\A[A-Z2-9]{6}\z/', $resposta) === 1 && $desafio['hash'] !== ''
        && hash_equals($desafio['hash'], hash('sha256', $id.':'.$resposta));
}

function registo_captcha_imagem($id)
{
    if (!is_string($id) || !preg_match('/\A[a-f0-9]{32}\z/', $id)
        || empty($_SESSION['registo_captcha'][$id]) || !function_exists('imagecreatetruecolor')) return false;
    $desafio = $_SESSION['registo_captcha'][$id];
    if (time() - $desafio['inicio'] > 600 || $desafio['imagens'] >= 30) return false;
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $codigo = '';
    for ($i = 0; $i < 6; $i++) $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    $imagem = imagecreatetruecolor(260, 80);
    imagefill($imagem, 0, 0, imagecolorallocate($imagem, 246, 250, 253));
    $ruido = imagecolorallocate($imagem, 183, 207, 220);
    for ($i = 0; $i < 12; $i++) imageline($imagem, random_int(0, 259), random_int(0, 79), random_int(0, 259), random_int(0, 79), $ruido);
    $texto = imagecolorallocate($imagem, 25, 65, 95);
    $fonte = dirname(__DIR__).'/external_api/captcha/AHGBold.ttf';
    for ($i = 0; $i < 6; $i++) {
        if (function_exists('imagettftext') && is_readable($fonte)) {
            imagettftext($imagem, 27, random_int(-12, 12), 17 + $i * 39, 53 + random_int(-4, 4), $texto, $fonte, $codigo[$i]);
        } else {
            $letra = imagecreatetruecolor(18, 24);
            imagefill($letra, 0, 0, imagecolorallocate($letra, 246, 250, 253));
            imagestring($letra, 5, 4, 4, $codigo[$i], imagecolorallocate($letra, 25, 65, 95));
            imagecopyresized($imagem, $letra, 14 + $i * 39, 16, 0, 0, 36, 48, 18, 24);
            imagedestroy($letra);
        }
    }
    $_SESSION['registo_captcha'][$id]['hash'] = hash('sha256', $id.':'.$codigo);
    $_SESSION['registo_captcha'][$id]['imagens']++;
    return $imagem;
}

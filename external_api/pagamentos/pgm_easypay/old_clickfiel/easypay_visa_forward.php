<?php

$path = dirname(__FILE__) . '/../../core/';
include $path . 'core_files.php';

/**
  [e] => 59126
  [r] => 506000263 //referencia
  [v] => 27.23  // valor
  [s] => ok    //status
  [k] => 591265060002631581442027903719
  [t_key] =>
  /* */
/**
  $e = $_GET['e'];
  $r = $_GET['r'];
  $v = $_GET['v'];
  $s = $_GET['s'];
  $k = $_GET['k'];
  /* */
$valor = $_GET['v'];
$status = $_GET['s']; //ok, err,
$transaction = $_GET['e'] + $_GET['r'];
$token = $_GET['k'];
$lang = $GLOBALS['site_lang'];

$file = dirname(__FILE__) . '/../files/pencomendas_' . date('Y_m_d_h_') . uniqid('') . '.txt';
$invoke = file_get_contents('php://input');
file_put_contents($file, $invoke);
echo '<pre>';
print_r($_GET);

$success = array('pt' => 'Seu pagamento foi recebido com successo',
    'es' => 'Su pago fue recibido con éxito');

$erro = array('pt' => 'Ocorreou um erro no processo de seu pago',
    'es' => 'Hubo um erro en al procesar su pago');

$msg = array('ok' => $success, 'err' => $erro);

$from_ep = array('valor' => $_GET['v'],
    'status' => $_GET['s'],
    'transaction' => $_GET['e'] + $_GET['r'],
    'token' => $_GET['k']
);


$url = SITE_HTTP_URL . seo('pages.php?page_id=38');


$_SESSION['status'] = $msg[$from_ep['status']][$lang];


header("location: " . $url);
?>
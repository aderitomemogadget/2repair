<?php
$path = dirname(__FILE__) . '/../../../core/';
require_once $path . 'core_files.php';
$teste = 0;

$mbwaykey = 'HDH-960469';
$chaveAntiPhishing = 'i4rotcini05zgswq2gltgs2t8dyftbpssmzee5o0pfbdnz3jjokcne5v';

$BASE_URL = 'https://ifthenpay.com';
$ENDPOINT_SANDBOX = $BASE_URL . '/api/multibanco/reference/sandbox';
$ENDPOINT_PRODUCTION = $BASE_URL . '/api/multibanco/reference/init';

if ($teste == 1)
{
    $url = $ENDPOINT_SANDBOX;
}
else
{
    $url = $ENDPOINT_PRODUCTION;
}
$MEDIA_TYPE = 'application/json';

function setPedido($url, $mbwaykey, $referencia, $valor, $id_enc)
{
    $data = array(
        'mbKey' => $mbwaykey,
        'orderId' => $referencia,
        'amount' => $valor,
        'description' => $referencia,
        'url' => '',
        'clientCode' => '',
        'clientName' => '',
        'clientEmail' => '',
        'clientUsername' => '',
        'clientPhone' => '',
        'expiryDays' => 0
    );

    $curl = curl_init($url);
    if ($curl === false) {
        rendermb(false, $id_enc);
        return;
    }
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    $headers = array("Content-Type: application/json");
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    $result = curl_exec($curl);
    unset($curl);
    rendermb($result, $id_enc);
}


function rendermb($res, $id_enc)
{
    $result = is_string($res) ? json_decode($res) : null;
    if (!is_object($result) || !isset($result->Status)) {
        echo 'Resposta do prestador de pagamento indisponivel.';
        return;
    }
    //print_r($result);

    if ($result->Status == '0')
    {
        if (!isset($result->Entity, $result->Reference, $result->Amount) || !is_scalar($result->Entity) || !is_scalar($result->Reference) || !is_numeric($result->Amount)) {
            echo 'Resposta do prestador de pagamento incompleta.';
            return;
        }

        change_encomendas($result->Entity, $result->Reference, $id_enc);

        // apenas esconde o formulário
        echo '<script type="text/javascript">
                    document.getElementsByTagName("form")[0].style.display = "none";
                </script>';

        $msg = '<div>
                    <table style="width: auto;min-width: 280px;max-width: 320px;padding: 5px;font-size: 11px;color: #374953;border: 1px solid #dddddd; margin-top: 10px;">
                    <tbody>
                    <tr>
                    <td style="padding: 5px;" colspan="2">
                    <div align="center"><img style=" height: 50px;" src="https://ifthenpay.com/images/tarifarios/mb-logo.png" alt="mbway"></div>
                    </td></tr>
                    <tr>
                    <td align="left" style=" padding:10px; padding-top:10px; font-weight:bold; text-align:left">Entidade:</td>
                    <td align="left" style=" padding:10px; padding-top:10px; text-align:left">' . $result->Entity . '</td>
                    </tr>
                    <tr>
                    <td align="left" style=" padding:10px; padding-top:10px; font-weight:bold; text-align:left">Referencia:</td>
                    <td align="left" style=" padding:10px; padding-top:10px; text-align:left">' . $result->Reference . '</td>
                    </tr>
                    <tr>
                    <td align="left" style="padding:10px; padding-bottom:15px; padding-top:10px; font-weight:bold; text-align:left">Valor:</td>
                    <td style="padding:10px; padding-bottom:15px; padding-top:10px; text-align:left">' . number_format($result->Amount, 2) . ' EUR</td>
                    </tr>
                    
                    <tr>
                    <td align="left" style="padding:10px; padding-bottom:15px; padding-top:10px; font-weight:bold; text-align:left">Data Limite de Pagamento:</td>
                    <td style="padding:10px; padding-bottom:15px; padding-top:10px; text-align:left">' . ($result->ExpiryDate ?? '') . ' </td>
                    </tr>
                    
                    
                    <tr><td style="font-size: x-small; padding:0; border: 0px; text-align:center;" colspan="2"><br>Processado por <a href="https://www.ifthenpay.com" target="_blanck">Ifthenpay</a>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </div>';
        echo $msg;
        $db_link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
        $sql = 'UPDATE encomendas SET enc_pagamento_dados="' . addslashes($msg) . '" WHERE ID = ' . $id_enc;
        Runquery($db_link, $GLOBALS['DB_name'], $sql);


    }
    else
    {
        print_r($result);
        echo 'Ocorreu um erro: ' . ($result->MsgDescricao ?? '') . '. <br/>Não foi possível concluir o pagamento.';
    }
}

function change_encomendas($entidade, $refgen, $id_enc)
{
    $db_link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $sql = "UPDATE encomendas SET Ent_atm='" . $entidade . "',Ref_atm='" . $refgen . "' WHERE ID='" . $id_enc . "'";
    $res = Runquery($db_link, $GLOBALS['DB_name'], $sql);

}


$id_enc = $_GET['id_enc'] ?? null;
if ((is_string($id_enc) || is_int($id_enc)) && ctype_digit((string) $id_enc) && $id_enc > 0) {
    $db_link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs = new DataObj;
    $sql_all = "SELECT TotalDocComIva FROM encomendas WHERE encomendas.ID='" . $id_enc . "'";
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql_all);
    if (!$rs->EOF())
    {
        $valor = $rs->db_data['TotalDocComIva'];
    }
    //    $valor = "0.20";
    $rs->db_close();
    if (!isset($valor) || !is_numeric($valor)) {
        http_response_code(400);
        return;
    }
    setPedido($url, $mbwaykey, $id_enc, $valor, $id_enc);
}

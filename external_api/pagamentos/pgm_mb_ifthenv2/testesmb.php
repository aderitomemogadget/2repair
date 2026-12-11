<?php

class MbWay
{
    // webservice MBWay
    private $mbwayApi = 'https://ifthenpay.com/api/multibanco/reference/sandbox/';

    private $BASE_URL = 'https://ifthenpay.com';
    private $ENDPOINT_SANDBOX = 'api/multibanco/reference/sandbox';
    private $ENDPOINT_PRODUCTION = 'api/multibanco/reference/init';
    private $MEDIA_TYPE = 'application/json';


    // A sua Mbway key fornecida pela ifthepay
    private $mbwaykey = 'MNK-918896';
    // chave anti-phishing definida
    private $chaveAntiPhishing = 'K7nbos0B8KFEuXxWZgfduj06aIB83g0z';
    //  no caso desta API terá de ter sempre o valor constante “03”
    private $canal = '03';
    // se pretende que o formato devolvido seja em JSON
    private $json;
    //  id gerado automaticamente (SetPedido/SetPedidoJSON), poderá ser guardado para consulta posterior do estado do pedido
    private $idsPagamento;
    //  Identificador do pagamento a definir pelo cliente (ex. número da fatura, encomenda, etc…); Máximo 25 caracteres.
    private $referencia;
    private $telemovel;
    // tipo de pagamento, que poderá ser guardado na base de dados para identificar o tipo de pagamento.
    private $paymentType = 'ifthenpaymbway';

    // método para construir a query para os métodos SetPedido/SetPedidoJSON
    private function buildQuery(array $config)
    {
        return http_build_query($config);
    }

    // método para obter o id de pagamento
    public function getIdPedido()
    {
        return $this->idsPagamento;
    }

    // método para efectuar o envio de pedidos de pagamentos MBWay
    public function setPedido($json, $referencia, $valor, $telemovel, $email)
    {
        $this->json = $json;
        $this->referencia = $referencia;
        $this->telemovel = $telemovel;

        $data = array(
            'mbKey' => $this->mbwaykey,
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


        $url =  $this->BASE_URL.'/'.$this->ENDPOINT_PRODUCTION;

        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

        $headers = array(

            "Content-Type: application/json"
        );
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        // curl_setopt($curl, CURLOPT_HEADER, true);

        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
        $result = curl_exec($curl);

        // $info = curl_getinfo($curl);
        // print_r($info);
        curl_close($curl);

        // die();
        // $retorno = json_decode($result);
        //echo $retorno."<br>";
        /*  echo "<pre>";
          print_r($retorno);
          echo "</pre>";
        */
        $this->rendermb($result);
    }


    private function render($result)
    {
        if ($result->Estado == '000') {
            // apenas esconde o formulário
            echo '<script type="text/javascript">
                    document.getElementsByTagName("form")[0].style.display = "none";
                </script>';

            echo '<div><table style="width: auto;min-width: 280px;max-width: 320px;padding: 5px;font-size: 11px;color: #374953;border: 1px solid #dddddd; margin-top: 10px;"><tbody><tr><td style="padding: 5px;" colspan="2"><div align="left"><img src="https://ifthenpay.com/img/mbway.png" alt="mbway"></div></td></tr><tr><td align="left" style=" padding:10px; font-weight:bold; text-align:left">Telem&oacute;vel:</td><td align="left" style=" padding:10px; text-align:left">' . $this->telemovel . '</td></tr><tr><td align="left" style=" padding:10px; padding-top:10px; font-weight:bold; text-align:left">Encomenda:</td><td align="left" style=" padding:10px; padding-top:10px; text-align:left">#' . $this->referencia . '</td></tr><tr><td align="left" style="padding:10px; padding-bottom:15px; padding-top:10px; font-weight:bold; text-align:left">Valor:</td><td style="padding:10px; padding-bottom:15px; padding-top:10px; text-align:left">' . number_format($this->json ? $result->Valor : (string)$result->Valor, 2) . ' EUR</td></tr><tr><td style="font-size: x-small; padding:0; border: 0px; text-align:center;" colspan="2">Por favor verifique na App MBWAY e proceda ao pagamento da sua encomenda. <br>Processado por <a href="https://www.ifthenpay.com" target="_blanck">Ifthenpay</a></td></tr></tbody></table></div>';
        } else {
            echo 'Ocorreu um erro: ' . $result->MsgDescricao . '. <br/>Não foi possível concluir o pagamento.';
        }
    }

    private function rendermb($res)
    {
        $result = json_decode($res);
        //print_r($result);

        if ($result->Status == '0') {
            // apenas esconde o formulário
            echo '<script type="text/javascript">
                    document.getElementsByTagName("form")[0].style.display = "none";
                </script>';

            echo '<div>
<table style="width: auto;min-width: 280px;max-width: 320px;padding: 5px;font-size: 11px;color: #374953;border: 1px solid #dddddd; margin-top: 10px;">
<tbody>
<tr>
<td style="padding: 5px;" colspan="2">
<div align="left"><img src="https://ifthenpay.com/images/tarifarios/mb-logo.png" alt="mbway"></div>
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
<td style="padding:10px; padding-bottom:15px; padding-top:10px; text-align:left">' . $result->ExpiryDate . ' </td>
</tr>


<tr><td style="font-size: x-small; padding:0; border: 0px; text-align:center;" colspan="2">Por favor verifique na App MBWAY e proceda ao pagamento da sua encomenda. <br>Processado por <a href="https://www.ifthenpay.com" target="_blanck">Ifthenpay</a>
</td>
</tr>
</tbody>
</table>
</div>';
        } else {
            echo 'Ocorreu um erro: ' . $result->MsgDescricao . '. <br/>Não foi possível concluir o pagamento.';
        }
    }

    // método para o callback
    public function callback(array $http_get)
    {
        //chave=[CHAVE_ANTI_PHISHING]&referencia=[REFERENCIA]&idpedido=[ID_TRANSACAO]&valor=[VALOR]&estado=[ESTADO]
        $chave_ap_ext = $http_get['chave'];
        $idpedido = $http_get['idpedido'];
        $order_id = $http_get['referencia'];
        $valor = $http_get['valor'];
        $estado = $http_get['estado'];
        $orderTotal = '5.00'; // simula o valor da encomenda, este valor noemalmente é retirado da base de dados.

        //verifica se a chave anti-phishing devolvida pela ifthen corresponde � chave definida e se o pagamento é do tipo mbway
        if ($this->chaveAntiPhishing === $chave_ap_ext && $this->paymentType == 'ifthenpaymbway') {
            // esconder formulário e tabela do resultado do método setPedido
            echo '<script type="text/javascript">
                    document.getElementsByTagName("table")[0].style.display = "none";
                    document.getElementsByTagName("form")[0].style.display = "none";
                </script>';
            // verifica se o valor no callback corresponde ao valor da encomenda
            if ($valor === $orderTotal) {
                echo "Encomenda PAGA";
                http_response_code(200);
            } else {
                echo "Valor inválido";
                http_response_code(200);
            }
        } else {
            echo "Chave inválida";
            http_response_code(200);
        }
        exit();
    }
}


$mbway = new MbWay();
$a = $mbway->setPedido(true, "ref 123", "0.20", "3132659", "teste@teste.com");

print_r($a);
//$estadoPedido = $mbway->getEstadoPedido(true, $mbway->getIdPedido());

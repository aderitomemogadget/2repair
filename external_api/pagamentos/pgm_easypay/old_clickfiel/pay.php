<?php
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);

//$EasyPayAccountId = '8a025947-b32b-4a8d-8080-209d0e68a340';
//$EasyPayApiKey = '0f674df2-b1e9-40ef-8eea-395ec24a9043';


/*
 * url_forward
 * $_GET['e'] = ENTITY of the transaction the client is paying.
 * $_GET['r'] = REFERENCE of the transaction the client is paying.
 * $_GET['v'] = Value that the client is paying.
 * $_GET['k'] = Authorization key.
 * $_GET['s'] = Status of authorization. - Available values: ok ( authorized ) or err ( not authorized )
 * $_GET['t_key'] = Your order identification.
 */


/**
 * Classe de criação de Pagamentos EasyPay
 */
class EasyPay2 {

    public function __construct($accountId, $apiKey, $sandbox = 0) {
        $this->accountId = $accountId;
        $this->apiKey = $apiKey;
        if ($sandbox != 1) {
            $this->url = "https://api.prod.easypay.pt/2.0";
        } else {
            $this->url = "https://api.test.easypay.pt/2.0";
        }
    }
    function SinglePay($nome = '', $email = '', $fone = '', $nif = '', $valor = 0.00, $idOrder) {
        
        $body = array(
            "expiration_time" => date('Y-m-d H:i', mktime() + 172800),
            "currency" => "EUR",
            "customer" => array(
                "name" => $this->trataTxt($nome),
                "email" => "$email",
                "phone" => "$fone",
                "fiscal_number" => "$nif",
            ),
            'key' => $idOrder, //número de identificação (order)
            "value" => floatval($valor),
            "type" => "sale",
            "method" => "cc",
            "capture" => array(
                "descriptive" => "ClickFiel",
                "transaction_key" => "Pedido n. $idOrder",
                "capture_date" => date('Y-m-d'),
                "account" => array(
                    "id" => $this->accountId,
                )
            )
        );
        
        return $this->sendReq('POST', $body, '/single');
    }

    function getPay($id){
        $url='/single/'.$id;
        return $this->sendReq('GET','',$url);
    }
    
    
    function listPay($id = '', $page = '') {
        $options = array();
        if ($id != '') {
            $options[] = 'key=' . $id;
        }
        if ($page > 0) {
            $options[] = 'page=' . $page;
        }

        $url = '/single?' . implode('&', $options);
        return $this->sendReq('GET', '', $url);
    }

    function getCheckout($id) {
        $url = '/checkout/' . $id;
        return $this->sendReq('GET', '', $url);
    }
    
    function trataTxt($var) {
 
	$var = strtolower($var);
	
	$var = ereg_replace("[áàâãª]","a",$var);	
	$var = ereg_replace("[éèê]","e",$var);	
	$var = ereg_replace("[óòôõº]","o",$var);	
	$var = ereg_replace("[úùû]","u",$var);	
	$var = str_replace("ç","c",$var);
	
	return $var;
}

    /**
     * Cria um Checkout
     * @array type method type array('mb','cc','mbw')
     * @string type idOrder
     * @array type client array('nome','email','id','phone_indicative','phone','nif')
     * @float type value
     */
    function createCheckout($method = 'mb', $idOrder, $client = array(), $value, $descriptionOrder) {

        $body = array(
            'customer' => Array(
                'name' => $client['nome'],
                'email' => $client['email'],
                'phone' => $client['fone'],
                'phone_indicative' => '+351',
                'fiscal_number' => $client['nif'],
                'key' => $client['id'],
                'language' => 'PT'
            ),
            'type' => Array('single', 'frequent'),
            'payment' => Array
                (
                'type' => 'sale',
                'capture' => Array
                    (
                    'descriptive' => $descriptionOrder,
                    'transaction_key' => $idOrder,
                    'capture_date' => date('Y-m-d'),
                    'account' => Array
                        (
                        'id' => $this->accountId
                    )
                ),
                'expiration_time' => date('Y-m-d H:i', mktime() + 172800),
                'currency' => 'EUR',
                'key' => $idOrder,
                'frequency' => '1D',
                'max_captures' => 10,
                'start_time' => date('Y-m-d H:i', mktime(date('h')+9,0,0,date('m'),date('d'),date('Y'))),
                
                'retries' => 2,
                'methods' => Array
                    (
                    'mb', 'cc', 'mbw'
                )
            ),
            'order' => Array
                (
                'key' => $idOrder,
                'value' => $value
            )
        );
        
        return $this->sendReq('POST', $body, '/checkout');
    }
   

    function sendReq($type = 'GET', $json, $url) {
        
        $json = ($json != '') ? json_encode($json) : '';
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->url . $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_POST => 1,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $type,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => array(
                'accept: application/json',
                'AccountId: ' . $this->accountId,
                'ApiKey: ' . $this->apiKey,
                'Content-Type: application/json'
            ),
        ));

       $response = curl_exec($curl);


//        echo $this->accountId.'<br>';
//        echo $this->apiKey;
        
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($httpCode == 200 || $httpCode == 201) {
            $x = json_decode($response, true);
            return $x;
        } else {
            return false;
        }
    }

}

//$idOrder = 'T' . date('ymdhis');
//$easyPay = new EasyPay2($EasyPayAccountId, $EasyPayApiKey, 1);
//$sgpay=$easyPay->SinglePay('Fernando Camacho', 'fernando.camacho@memogadget.com', '989391972', '1234567', 17.50, $idOrder);
//
//if($sgpay['method']['url']!=''){
//    header('location: '.$sgpay['method']['url']);
//}
//die();
////print_r($easyPay->listPay($idOrder));
////print_r($easyPay->getCheckout('52f5621b-a91f-4e01-8628-5be3562ad4cf'));
//
//
//
//
//$client['nome'] = 'Fernando Camacho';
//$client['email'] = 'fernando.camacho@memogadget.com';
//$client['phone_indicative'] = '+55';
//$client['fone'] = '11989391972';
//$client['nif'] = '123456';
//$client['id'] = '123456';
//
//$checkout=$easyPay->createCheckout('mb', $idOrder, $client, 17.20,'teste de order');
//print_r($checkout);
//print_r($easyPay->getCheckout($checkout['id']));

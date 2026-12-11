<?php
require_once('./api/Easypay.php');


error_reporting(E_ALL,~E_NOTICE);
		ini_set('display_errors',1);
		ini_set('display_startup_errors',1);
		error_reporting(-1);


//conta para visa:
$user = 'CLICKF180621';
$cin='998256548';
$entity='11683';
$AccountId='7885de09-5880-426d-819b-0ad8419950e5';
$key='f61f136f-6ff7-4e37-9520-9f64e3cf7a07';
$code='4706ac3f4fea56e0ffd59090c39fef45';//acesso por codigo em vez de ip
$conta_pagamentos='998256548';
$url="https://api.prod.easypay.pt/2.0/single";

$sandbox=1;

if($sandbox==1)
{
	// https://backoffice.test.easypay.pt/login
	// E-mail: vendas@clickfiel.pt
	// Password: 1INMzV
	// https://www.clickfiel.pt/pgm_easypay_visa/easypay_get_status.php
	// https://www.clickfiel.pt/pgm_easypay_visa/easypay.php
	$url="https://api.test.easypay.pt/2.0/single";

	$chaveId='2adfb747-68fc-4b73-921f-5ab366720e2f';//CHAVE ID
	$key='6a838c45-41d3-422e-8d73-4c36c08eb087';      //CHAVE
	$code='cefb4ce57d4d23f2d21c188e465721b5';//acesso por codigo em vez de ip
	$conta_pagamentos='215900049'; // OU CIN


	$user='VENDAS280721';
	$entity='10111';
	$cin='215900049';



	$ENTIDADE='10111';
	$CONTA_PAGAMENTOS='215900049';
	$AccountId='393d33cd-19ce-4805-b37f-1d5080d11c2f';

}


/*


https://www.clickfiel.pt/pagamentos/easypay/detalhe.php
https://www.clickfiel.pt/pagamentos/easypay/forward.php
https://www.clickfiel.pt/pagamentos/easypay/notificar.php

Entidade: 11683

*/
$valor=$tvalue = 1200;
$o_name = 'Adérito Fernandes';
$o_email = 'aderito@memogadget.com';
$o_mobile = '914931936';
$o_nif = '510007082';
$id_enc=1;




/*$url.="?ep_cin=$cin";
$url.="&ep_user=$user";
$url.="&ep_entity=$entity";
$url.="&ep_ref_type=auto";
$url.="&ep_type=moto";
$url.="&ep_currency=EUR";
$url.="&ep_country=PT";
$url.="&ep_language=PT";
$url.="&t_value=$valor";
$url.="&t_key=$id_enc";//An identifier of the order corresponding to this payment request.
$url.="&o_name=".urlencode($o_name);//Your client name. It will be automatically filled on Credit Card gateway.
$url.="&o_mobile=$o_mobile";//Your client mobile or phone number. It will be automatically filled on Credit Card gateway.
$url.="&o_email=".urlencode($o_email);//Your client email. It will be automatically filled on Credit Card gateway.
$url.="&s_code=$code";
//Additional parameters only for Direct debit frequent payments
$url.="&ep_rec=yes";//Must be always yes
$url.="&ep_rec_url=http://www.clickfiel.pt";

echo $url."<br><br>";
$url='http://test.easypay.pt/_s/api_easypay_01BG.php?ep_cin=215900049&ep_user=VENDAS280721&ep_entity=10111&s_code=cefb4ce57d4d23f2d21c188e465721b5&ep_ref_type=auto&ep_type=moto&ep_country=PT&ep_language=pt&t_value=100&o_obs=pt&';
$xmlString=file_get_contents($url);


$xml = simplexml_load_string($xmlString, "SimpleXMLElement", LIBXML_NOCDATA);
$json = json_encode($xml);
$array = json_decode($json,TRUE);
echo '<pre>';
print_r($array);

die();
*/





//$ep_data = easypaydata(10);

$headers = Array(
	"AccountId" => $AccountId,
	"ApiKey" => $code,
    'Content-Type: application/json'
);

$body=Array(
			    "type" => "sale",
			    "currency" => "EUR",
			    "value" => floatval($tvalue),
			    "capture" => Array(
				        		   "transaction_key" => strval($id_enc),
				        		   "descriptive"=> strval($id_enc),
				        		   "capture_date" => date("Y-m-d"),
				        		   "account" => array(
				        		   		"id" => $CONTA_PAGAMENTOS
				        		   	)
				    			   ),
				"customer" => Array(
				        		   "name" => $o_name,
				        		   "email" => $o_email,
				        		   "phone" => $o_telefone,
				        		   "fiscal_number" => $o_nif,
				        		   "language" => strtoupper($GLOBALS['site_lang'])
				    			   ),
				"key" => strval($id_enc),
			    "method" => "cc"
			);

try {
	$curlOpts = Array(
	    CURLOPT_URL => $url,
	    CURLOPT_RETURNTRANSFER => true,
	    CURLOPT_POST => 1,
	    CURLOPT_TIMEOUT => 60,
	    CURLOPT_POSTFIELDS => json_encode($body),
	    CURLOPT_HTTPHEADER => $headers
	);

	$curl = curl_init();
	curl_setopt_array($curl, $curlOpts);
	$response_body = curl_exec($curl);
	curl_close($curl);
	$response = json_decode($response_body, true);
}
catch( Exception $e )
{
	$response = false;
}
echo '<pre>';


echo '<b>Pedido</b><BR><BR>';
var_dump($curlOpts);
echo '<HR><b>Resposta</b><BR><BR>';
var_dump($response_body);

/*
window.location.replace("<?php echo $response['method']['url'];?>");

//echo "<script>window.open('".$array['ep_link']."','_top');</script>";

<div runat="server" id="ep_box" style="margin:0 auto; text-align:center; border: 1px solid #ddd; border-radius: 5px; width: 210px; min-height: 70px; padding:10px;" >
		<img src="http://store.easyp.eu/img/easypay_logo_nobrands-01.png" style="height:40px; margin-bottom: 10px;" title="Se quer pagar uma referência multibanco utilize a easypay" alt="Se quer pagar uma referência multibanco utilize a easypay" />
		<div style="margin-top: 10px; width: 190px; float: left; padding: 10px; border: 1px solid #ccc; border-radius: 5px; background-color:#eee" >
			<a href="<?php echo $reference['ep_link'] ?>">
				<img src="http://store.easyp.eu/img/visa_mc_bw-01.png" />
				<div style="margin-top: 20px;padding: 5px; padding-top: 10px; clear: both;" >
					<span style="color: #0088cc; text-decoration: none;">Aguarde, está a ser redireccionado</span>
				</div>
			</a>
		</div>
	</div>

	<hr>
*/

	die();
?>

	<a href="https://www.easypay.pt/pt/pay/start/pagar_visa"><img src="https://store.easyp.eu/img/easypay_logo_nobrands-01.png" border="0"></a>
	<script language="javascript" type="text/javascript">
var epay_u=pagar_visa;
var epay_l=pt;
var type=donate;
var size=0;
var n=""; /* nome */
var e=""; /* email */
var t=""; /* contacto */
var d=""; /* descricao */
var v="234"; /* valor */
</script>
<script type="text/javascript" language="javascript" src="https://www.easypay.pt/js/don.js"></script>
<?php
//2b500dd8-1381-4fe0-9b88-086ebd02d383
$path = dirname(__FILE__) . '/../../core/';
	include $path . 'core_files.php';

	//75f2e2c7-7bb7-4d7c-a9cd-6c0c070140f6
	//75f2e2c7-7bb7-4d7c-a9cd-6c0c070140f6
$json = '
{
	"id": "f61f136f-6ff7-4e37-9520-9f64e3cf7a07",
	"value": "60.67",
	"currency": "EUR",
	"key": "",
	"expiration_time": "",
	"method": "CC",
	"customer": {
		"id": "e7f7d449-f603-4434-ae65-1e920cdf021f",
		"name": "Adérito Fernandes",
		"email": "lojas@memogadget.com",
		"phone": "",
		"phone_indicative": "",
		"fiscal_number": "0",
		"key": ""
	},
	"account": {
		"id": "8f523ca1-c320-4207-b1d0-5df83437f25e"
	},
	"transaction": {
		"id": "8bf990aa-1822-49bb-a1de-d3b0d3e6c64a",
		"key": "99",
		"type": "capture",
		"date": "2020-02-24 17:41:14",
		"transfer_date": "",
		"document_number": "MARIAJ2901200293440120200224174114",
		"values": {
			"requested": "60.67",
			"paid": "60.67",
			"fixed_fee": "0",
			"variable_fee": "0",
			"tax": "0",
			"transfer": "0"
		}
	}
}';
$ep_data = easypaydata(MP_TP_CC_EASYPAY);
/**
echo $json;
$jsond = json_decode($json);
echo '<pre>';
print_r($jsond);
echo '</pre>';

echo '<pre>';
print_r($ep_data);
echo '</pre>';

/**/
$headers = ["AccountId: ".$ep_data['ep_account_id'],
	            "ApiKey: ".$ep_data['ep_api_key'],
                 "Content-Type: application/json"];

	            $data = json_decode($json);
/**/
echo '<pre>';
print_r($data);
echo '</pre>';

$data->transaction->key;
/**/
$body=Array('id'=>trim($data->id));
	$url = $ep_data['ep_url']."single/".trim($data->id);


 try {
				$curlOpts = [
				    CURLOPT_URL => $url,
				    CURLOPT_RETURNTRANSFER => true,
				    CURLOPT_POST => 1,
				    CURLOPT_TIMEOUT => 60,
				     CURLOPT_CUSTOMREQUEST => "GET",
				    //CURLOPT_POSTFIELDS => json_encode($this->body),
				    CURLOPT_POSTFIELDS => json_encode($body),
				    // CURLOPT_HTTPHEADER => $this->headers
				    CURLOPT_HTTPHEADER => $headers
				];

				$curl = curl_init();
				curl_setopt_array($curl, $curlOpts);
				$response_body = curl_exec($curl);
				curl_close($curl);
				$response = json_decode($response_body, true);
				echo '<br>tryed<br>';

		} catch( Exception $e ) {
			$response = false;
			echo '<br>error<br>';
		}

//$res = json_encode($response);
echo 'response <br>';
echo '<pre>';
print_r($response);
echo '</pre>';

?>
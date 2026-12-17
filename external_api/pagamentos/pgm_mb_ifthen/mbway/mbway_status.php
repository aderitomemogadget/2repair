<?php
	/*CREATE TABLE `ifthen_mbway_logs` (
	  `ID` int(11) NOT NULL AUTO_INCREMENT,
	  `ID_Encomenda` int(11) NOT NULL,
	  `Data` datetime NOT NULL,
	  `Json` longblob NOT NULL,
	  `Estado` varchar(100) NOT NULL,
	  `Erros` longblob,
	  PRIMARY KEY (`ID`)
	) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1;*/

	$path =  dirname( __FILE__ ) . '/../../../../core/';
	include $path.'core_files.php';
require_once __DIR__ . '/payment_state.php';

	$GLOBALS['MB_WAY_KEY'] = 'UMY-329405';

    function request($MbWayKey='', $canal='03', $idspagamento='')
    {
	$response = '';
    	if (!is_null($MbWayKey) && !is_null($canal) && !is_null($idspagamento))
		{
			$soapUrl = 'https://www.ifthenpay.com/mbwayws/IfthenPayMBW.asmx';

			$xml_post_string = '<?xml version="1.0" encoding="utf-8"?>
			<soap:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
			  <soap:Body>
			    <EstadoPedidos xmlns="https://www.ifthenpay.com/">
			      <MbWayKey>'.$MbWayKey.'</MbWayKey>
			      <canal>'.$canal.'</canal>
			      <idspagamento>
			      	<string>'.$idspagamento.'</string>
			      </idspagamento>
			    </EstadoPedidos>
			  </soap:Body>
			</soap:Envelope>';
	        $headers = array(
                "Host: www.ifthenpay.com",
                "Content-type: text/xml;charset=\"utf-8\"",
                "Accept: text/xml",
                "Cache-Control: no-cache",
                "Pragma: no-cache",
                "SOAPAction: https://www.ifthenpay.com/EstadoPedidos",
                "Content-length: " . strlen($xml_post_string),
            );

            //SOAPAction: your op URL
            $url = $soapUrl;
            // PHP cURL for http connection with auth
            $ch = curl_init();
            if ($ch === false) return '';
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $xml_post_string);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            $response = curl_exec($ch);
            if(curl_errno($ch)) {
		        return curl_error($ch);
		    }
		    unset($ch);
		}
		return is_string($response) ? $response : '';
	}


	$id_enc = (int)($_GET['id_enc'] ?? 0);
	if ($id_enc <= 0) die('0');
	$Estado=-1;
	$db_link=db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
	$rs=new DataObj;
	$rs->db_open($db_link,$GLOBALS['DB_name'],'SELECT * FROM ifthen_mbway_logs WHERE ID_Encomenda='.$id_enc.' ORDER BY ID DESC LIMIT 1');
	if (!$rs->EOF()) {
		$log=$rs->db_data;
		$requestId=ifthen_mbway_pedido_id($log['Erros']);
		$response='';
		if ((int)$log['Estado']===0 && $requestId!=='') {
			$response=request($GLOBALS['MB_WAY_KEY'],'03',$requestId);
			Runquery($db_link,$GLOBALS['DB_name'],"UPDATE ifthen_mbway_logs SET Erros2='".addslashes($response)."' WHERE ID=".(int)$log['ID']);
		}
		$Estado=ifthen_mbway_process($id_enc,(int)$log['ID'],$requestId,$response);
	}
	$rs->db_close();
	echo $Estado;
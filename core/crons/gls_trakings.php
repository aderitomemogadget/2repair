<?php  


    $path = dirname( __FILE__ ) . '/../../core/';
    require_once $path . 'core_files.php';
    /*
     Documentação: https://api.dymtransportes.pt/api/docs
     URL Seguimento Público: https://dymtransportes.pt/tracking?tracking=
    */
     
     $client_id='6';
     $client_secret='uDXXoPYBeiB9iIg3GBD3Js3ZuH7PnBnpZmgEW43y';
     $username='info@2repair.pt';
     $password='2repair#24';

    global $DB_host,$DB_user,$DB_pass,$DB_name;
    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs = new DataObj;    


     //autenticate:
    $url='https://api.dymtransportes.pt/oauth/token';
    $pedido = array(
        "grant_type" => "password",
        "client_id" => $client_id,
        "client_secret" => $client_secret,
        "username" => $username,
        "password" => $password
    );
    $data_string = json_encode($pedido);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_ENCODING, "");
    curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
    //curl_setopt($ch, CURLOPT_HTTPHEADER, $data_header);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER,
                          array(
                              'Content-Type:application/json',
                              'Content-Length: ' . strlen($data_string)
                          )
                        );

    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_VERBOSE, true);
    
    $responseData = curl_exec($ch);
    if(curl_errno($ch)) {
        echo curl_error($ch);
    }
    curl_close($ch);

    //var_dump($responseData);

    $dados_obtidos=json_decode($responseData,true);
    $token_type = $dados_obtidos['token_type'];
    $access_token = $dados_obtidos['access_token'];

    //die();

    echo '<hr>A LER AS ENCOMENDAS DOS ULTIMOS 20 DIAS <br>';

    $dia=5;
    while($dia>0)
    {
        $data_ant=date('Y-m-d',strtotime('-'.$dia.' days'));

        echo $url = "https://api.dymtransportes.pt/v1/shipments/list?date=$data_ant";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_ENCODING, "");
        curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST,'GET');
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER,
                              array(
                                  "Authorization: $token_type $access_token",
                                  'Content-Type:application/json'
                              )
                            );
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_VERBOSE, true);
        $responseData = curl_exec($ch);
        if(curl_errno($ch)) {
            echo curl_error($ch);
        }
        curl_close($ch);
        
        echo '<pre>';
        print_r($responseData);

        $responses = json_decode($responseData);

        foreach ($responses as $index => $response) 
        {
            // code...
            // print_r($response);
            // print_r($response->recipient_attn);
            $reference = $response->reference;
            $tracking_code = $response->tracking_code;
            //$reference = 'DEZQNMLWD';

            if($reference != '')
            {
                $sql ="SELECT ID FROM encomendas WHERE Referencia= '$reference'";
                $rs->db_open($db_link,$DB_name,$sql);
                if(!$rs->EOF())
                {
                    $encomenda_id = $rs->db_data['ID'];

                    $sql="UPDATE encomendas SET Tracking_code='$tracking_code' WHERE ID=$encomenda_id AND Referencia='$reference'";
                    echo $sql.'<br>';
                    Runquery($db_link,$DB_name,$sql);
                }
                $rs->db_close();
            }


            // die();
        }
        $dia--;
    }


    // echo '</pre>';

?>
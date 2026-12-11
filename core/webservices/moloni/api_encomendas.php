<?php
	error_reporting(E_ALL);
	ini_set('display_errors',1);

	$includes_path="/home/clickfiel/public_html/includes/";
	include $includes_path."includes.inc.php";

	ini_set("register_globals","1");
	ini_set("max_execution_time","60000");
	ini_set("max_input_time","60000");
	ini_set("memory_limit","1024M");
	ini_set("post_max_size","8M");
	ini_set("upload_max_filesize","8M");
	ini_set("upload_max_filesize","8M");
	ini_set("display_errors","on");

	$company_id='';



	//------------------------------------------------------------------------------------
	echo "Step 1: Ler da BD os dados<br>\n";

	//Step 1: Ler da BD os dados
	global $erp_Server,$erp_UserName,$erp_db_password,$erp_DBName;
	$hConn = OpenConnection($erp_Server,$erp_UserName,$erp_db_password);
	$rs = new clsRecordset();
	$rs2 = new clsRecordset();
	$sql = 'SELECT * FROM moloni_config';
	$rs->Open($hConn,$erp_DBName,$sql);
	if (!$rs->EOF())
	{
	    $your_developer_id=$rs->aFields["developer_id"];
		$your_client_secret_code=$rs->aFields["client_secret"];
		$your_callback_url=$rs->aFields["callback_url"];
		$authorization_code=$rs->aFields["authorization_code"];
		$access_token=$rs->aFields["access_token"];
		$refresh_token=$rs->aFields["refresh_token"];

		$username=$rs->aFields["username"];
		$password=$rs->aFields["password"];
	}
	$rs->close();
	//------------------------------------------------------------------------------------

	echo "Step 2: Verificar se o token ainda é valido<br>\n";

	//Step 2: Verificar se o token ainda é valido
	$res = getAllCompanies($access_token);
	$res_txt = json_decode($res, true);
	if(!isset($res_txt['error']))
	{
		//Sucesso
		foreach ($res_txt as $empresas)
		{
			if($empresas['vat']=='570668839')
			{
				$company_id=$empresas['company_id'];
				break;
			}
		}

	}
	else
	{
		if($res_txt['error_description']=='Invalid access token.')
		{
			echo '1 Vou tentar gerar novo token a partir do refresh token<br>';
			echo "\n";
			//Vou tentar gerar novo token a partir do refresh token:
			$res = get_new_token($your_developer_id,$your_client_secret_code,$refresh_token);
			$res_txt = json_decode($res, true);
			//print_r($res_txt);
			if($res_txt['access_token'] != '')
			{
				$access_token=$res_txt['access_token'];
				$sql = "UPDATE moloni_config set access_token='$access_token' WHERE developer_id = '$your_developer_id'";
				ExecQuery($hConn,$erp_DBName,$sql);
			}
			else
			{
				//2 vou obter novo refresh token e novo token
				echo '2 vou obter novo refresh token e novo token<br>';
				echo "\n";

				$res = get_new_refreshtoken($your_developer_id,$your_client_secret_code,$username,$password);
				$res_txt = json_decode($res, true);

				$access_token=$res_txt['access_token'];
				$expires_in=$res_txt['expires_in'];
				$token_type=$res_txt['token_type'];
				$refresh_token=$res_txt['refresh_token'];

				$sql = "UPDATE moloni_config set access_token='$access_token',refresh_token='$refresh_token' WHERE developer_id = '$your_developer_id'";
				ExecQuery($hConn,$erp_DBName,$sql);
			}
		}
	}


	if($company_id != '')
	{
		echo '2 - vamos agora atualizar encomendas<br>';
		echo "\n";
		atualiza_todas_encomendas($company_id,$access_token);
	}

	//----------------------------------------------------------

	die("*******");

	function atualiza_todas_encomendas($company_id,$access_token)
	{
		global $erp_Server,$erp_UserName,$erp_db_password,$erp_DBName;
		$hConn = OpenConnection($erp_Server,$erp_UserName,$erp_db_password);
		$rs = new clsRecordset();
		$rs2 = new clsRecordset();
		$rs3 = new clsRecordset();

		$data_ant=date('Y-m-d H:i:s',strtotime('-5 days'));//estava 45 mudei para 65
		echo $sql = "SELECT * FROM `encomendas` WHERE Data_emissao > '$data_ant' AND TipoDoc = 'ENC' AND `Estado`='5' AND ID_Moloni=0";//em processamento
		echo "\n";

		//$sql = "SELECT * FROM `encomendas` WHERE Data_emissao > '$data_ant' AND TipoDoc = 'ENC' AND ID_Moloni=0";//em processamento
		//echo $sql = "SELECT * FROM `encomendas` WHERE Data_emissao > '$data_ant' AND TipoDoc = 'ENC'  AND ID_Moloni=0 AND ID = '14848'";//em processamento
		$rs->Open($hConn,$erp_DBName,$sql);

		if(!$rs->EOF())
		{
			//-------------------------------------------------------
			$maturity_date_id=0;
			$res = getAllMaturityDates($access_token,$company_id);
			$MaturityDates = json_decode($res, true);
			if(!isset($MaturityDates['error']))
			{
				//Sucesso
				foreach ($MaturityDates as $MaturityDate)
				{
					if($MaturityDate['name']=='Pronto Pagamento')
					{
						$maturity_date_id=$MaturityDate['maturity_date_id'];
						break;
					}
				}
			}
			//-------------------------------------------------------
			$payment_method_id=0;
			$res = getAllpaymentMethods($access_token,$company_id);
			$paymentMethods = json_decode($res, true);
			if(!isset($paymentMethods['error']))
			{
				//Sucesso
				foreach ($paymentMethods as $paymentMethod)
				{
					if($paymentMethod['name']=='Multibanco')
					{
						$payment_method_id=$paymentMethod['payment_method_id'];
						break;
					}
				}
			}
			//-------------------------------------------------------
			$country_id=0;
			$res = getAllcountries($access_token,$company_id);
			$countries = json_decode($res, true);
			if(!isset($countries['error']))
			{
				//Sucesso
				foreach ($countries as $countrie)
				{
					if($countrie['name']=='Portugal')
					{
						$country_id=$countrie['country_id'];
						break;
					}
				}
			}
			//-------------------------------------------------------
			$language_id=1;
			$salesman_id=1;
			$payment_day=1;
			//-------------------------------------------------------

			while(!$rs->EOF())
			{
				$IDb=$rs->aFields["ID"];
				$ID_Moloni=$rs->aFields["ID_Moloni"];
				$N_Contribuinte=$rs->aFields["N_Contribuinte"];
				$Data_emissao=$rs->aFields["Data_emissao"];
				
				$Des_Social=utf8_encode($rs->aFields["Des_Social"]);
				$Morada=utf8_encode($rs->aFields["Morada"]);
				$Localidade=utf8_encode($rs->aFields["Localidade"]);
				$Cod_Pos1=utf8_encode($rs->aFields["Cod_Pos1"]);
				$Cod_Pos2=utf8_encode($rs->aFields["Cod_Pos2"]);
				$Tel=$rs->aFields["telefone"];
				$Email=$rs->aFields["email"];

				$Portes=$rs->aFields["Portes"];
				$PortesSemIva=$rs->aFields["PortesSemIva"];

				


				$res = cliente_get_id($access_token,$company_id,$N_Contribuinte);
				$res_txt = json_decode($res, true);

				if(!isset($res_txt['error']))
				{
					foreach ($res_txt as $client)
					{
						if($client['vat']==$N_Contribuinte)
						{
							$cliente_moloni_id = $client['customer_id'];
							break;
						}
					}
				}
				if(!$cliente_moloni_id && $N_Contribuinte != '')
				{
					//Vamos criar o cliente
					$my_values = array(
						'company_id' => $company_id,
						'vat' => $N_Contribuinte,
						'number' => $N_Contribuinte,
						'name' => $Des_Social,
						'salesman_id' => $salesman_id,
						'payment_day' => $payment_day,
						'language_id' => $language_id,
						'address' => $Morada,
						'zip_code' => $Cod_Pos1.'-'.$Cod_Pos2,
						'city' => $Localidade,
						'country_id' => $country_id,
						'email' => $Email,
						'phone' => $Tel,
						'maturity_date_id' => $maturity_date_id,
						'payment_method_id' => $payment_method_id,
						'discount' => 0,
						'credit_limit' => 0,
						'delivery_method_id' => 1
					);
					$res = cliente_insert($access_token,$my_values);
					$res_txt = json_decode($res, true);
					print_r($res_txt);
					die("no proximo minuto importa a encomenda");
				}

				echo "cliente_moloni_id=".$cliente_moloni_id;
				echo "\n";
				//Se nao existir, deve criar o cliente.
				//Se nao tiver N_Contribuinte deve criar como consumidor final

				$taxes = array(
							'tax_id' => '2415009',
							'value' => $taxe_price,
							'order' => '1',
							'cumulative' => '0'
						);
				$products = array();

				$n=1;
				$t=0;
				echo $sql = "SELECT * FROM `encomendas_linhas` WHERE Ref<>'' AND ID_ORG = '$IDb'";
				echo "\n";
				$rs2->Open($hConn,$erp_DBName,$sql);
				while(!$rs2->EOF())
				{
					$IDb2=$rs2->aFields["ID"];
					echo $Ref=trim($rs2->aFields["Ref"]);
					echo "\n";
					$Designacao=utf8_encode($rs2->aFields["Designacao"]);
					$Qtd=$rs2->aFields["Qtd"];
					$Preco=$rs2->aFields["Preco"];
					$TotalSemIva=$rs2->aFields["TotalSemIva"];
					$ValorDesconto=$rs2->aFields["ValorDesconto"];


					$sql = "SELECT * FROM `produtos_1` WHERE Ref= '$Ref'";
					echo $sql."\n";
					$rs3->Open($hConn,$erp_DBName,$sql);
					if(!$rs3->EOF())
					{
						$produto_moloni_id=$rs3->aFields["ID_Moloni"];
					}
					$rs3->close();

					/*$res = produto_get_id($access_token,$company_id,$Ref);
					$res_txt = json_decode($res, true);

					$produto_moloni_id=0;
					if(!isset($res_txt['error']))
					{
						foreach ($res_txt as $prod)
						{
							if($prod['reference']==$Ref)
							{
								$produto_moloni_id = $prod['product_id'];
								break;
							}
						}
					}*/
					echo $produto_moloni_id."\n";

					if(!$produto_moloni_id)
					{
						criar_produto($Ref,$company_id,$access_token);
						die("produto $Ref ainda nao existe no moloni");
					}

					$produto = array(
								'product_id' => $produto_moloni_id,
								'name' => $Designacao,
								'summary' => '',
								'qty' => $Qtd,
								'price' => $TotalSemIva,
								'discount' => $ValorDesconto,
								'deduction_id' => 0,
								'order' => $n,
								'exemption_reason' => '',
								'taxes' => array($taxes)
							);
					$n++;

					$products[$t]=$produto;
					$t++;
					$rs2->next();
				}
				$rs2->close();

				if($PortesSemIva>0)
				{
					$produto = array(
						'product_id' => '130938452',
						'name' => 'Portes',
						'summary' => '',
						'qty' => 1,
						'price' => $PortesSemIva,
						'discount' => 0,
						'deduction_id' => 0,
						'order' => $n,
						'exemption_reason' => '',
						'taxes' => array($taxes)
					);
					$products[$t]=$produto;
				}

				$document_set_id=508064;//tipo de documento

				/*
				{"terminal_id":0,"lastmodified":"2022-12-21T14:14:48+0000","lastmodifiedby":"Carlos Leit\u00e3o","document_id":537820150,"company_id":214779,"document_type_id":28,"customer_id":60579184,"supplier_id":0,"salesman_id":0,"document_set_id":508064,"document_set_name":"M","number":-1,"date":"2022-12-21T00:00:00+0000","expiration_date":"2023-01-20T00:00:00+0000","maturity_date_days":null,"maturity_date_id":1364544,"maturity_date_name":"30 Dias","your_reference":"","our_reference":"","entity_number":"9999","entity_name":"Consumidor Final","entity_vat":"999999990","entity_address":"Desconhecido","entity_city":"Desconhecido","entity_zip_code":"0000-000","entity_country":"Portugal","entity_country_id":1,"financial_discount":0,"gross_value":219.43,"comercial_discount_value":0,"financial_discount_value":0,"taxes_value":50.47,"deduction_value":0,"net_value":269.9,"reconciled_value":0,"status":0,"transport_code":"","transport_code_set_by":0,"global_guide":0,"exchange_currency_id":0,"exchange_total_value":0,"exchange_rate":0,"document_type":{"document_type_id":28,"saft_code":"NE"},"document_set":{"document_set_id":508064,"name":"M"},"associated_documents":[],"reverse_associated_documents":[],"document_calc_method":{"document_id":537820150,"calc_method_id":2}},
				*/

				$Data_emissao=date("Y-m-d");
				if($cliente_moloni_id)
				{
					$my_values = array(
						'company_id' => $company_id,
						'date' => $Data_emissao.'T00:00:00',//2022-12-14T00:00:00+0000
						'expiration_date' => $Data_emissao.'T00:00:00',//2022-12-14T00:00:00+0000
						'maturity_date_id' => $maturity_date_id,
						'document_set_id' => $document_set_id,
						'customer_id' => $cliente_moloni_id,
						//'alternate_address_id' => $reference,
						'your_reference' => 'ENC'.$IDb,
						'financial_discount' => 0,
						'salesman_id' => 0,
						'salesman_commission' => 0,
						'special_discount' => 0,
						'products' => $products,

						'exchange_currency_id' => 0,
						'exchange_rate' =>  0,
						'delivery_method_id' =>  0,
						'delivery_datetime' =>  0,
						'delivery_departure_address' =>  0,
						'delivery_departure_city' =>  0,
						'delivery_departure_zip_code' =>  0,
						'delivery_departure_country' =>  0,
						'delivery_destination_address' =>  0,
						'delivery_destination_city' =>  0,
						'delivery_destination_zip_code' =>  0,
						'delivery_destination_country' =>  0,
						'vehicle_id' =>  0,
						'vehicle_name' => '',
						'vehicle_number_plate' => '',
						'notes' => '',
						'status' => 1
					);

					$res = invoice_insert($access_token,$my_values);
					$res_txt = json_decode($res, true);
					if($res_txt['valid']==1)
					{
						$sql = "UPDATE `encomendas` SET ID_Moloni ='".$res_txt['document_id']."'  WHERE `ID` = '$IDb'";
						ExecQuery($hConn,$erp_DBName,$sql);
					}
					print_r($my_values);
					print_r($res);

					echo "<hr>";
				}
				die("a inserir uma encomenda de cada vez");



				$rs->next();
			}
		}
		$rs->close();
	}

	function criar_produto($Ref,$company_id,$access_token)
	{
		global $erp_Server,$erp_UserName,$erp_db_password,$erp_DBName;
		$hConn = OpenConnection($erp_Server,$erp_UserName,$erp_db_password);
		$rs = new clsRecordset();
		$rs2 = new clsRecordset();
		$sql = "SELECT * FROM `produtos_1` WHERE `Ref`='$Ref'";

		echo "A CRIAR PRODUTO\n";

		echo $sql."\n";

		$rs->Open($hConn,$erp_DBName,$sql);
		if(!$rs->EOF())
		{
			$IDb=$rs->aFields["ID"];
			$ID_ORG=$rs->aFields["ID_ORG"];
			$ID_Moloni=$rs->aFields["ID_Moloni"];
			$reference=$rs->aFields["Ref"];
			$stock=$rs->aFields["Disponibilidade"];

			$category_id=0;

			$Preco_SiteComIva=$rs->aFields["Preco_SiteComIva"];
			$Preco_Site=$rs->aFields["Preco_Site"];


			$taxe_price=$Preco_SiteComIva-$Preco_Site;
			$price=$Preco_Site;

			//----------------------------------------------
			$sql = "SELECT ID_Moloni FROM `produtos_1_familias` WHERE `ID` = '$ID_ORG' ";
			$rs2->Open($hConn,$erp_DBName,$sql);
			if(!$rs2->EOF())
			{
		    	$category_id=$rs2->aFields["ID_Moloni"];
		    }
		    $rs2->close();
			//----------------------------------------------

	    	if($ID_Moloni==0 && $category_id > 0)
	    	{
	    		//Ainda nao tem id, entao vamos integrar
			    $sql = "SELECT * FROM `produtos_1_linguas` WHERE `ID_PAI` = '$IDb' AND `Lang` = 'pt' ";
				$rs2->Open($hConn,$erp_DBName,$sql);
				if(!$rs2->EOF())
				{
			    	$name=utf8_encode($rs2->aFields["Cabecalho"]);


					$type=1;/* O campo type aceita três valores, com o seguinte significado:  1: Produto;2: Serviço; 3: Outros */
					$ean='';
					$unit_id='11408';
					//$has_stock='M';
					$at_product_category='M';
					/* 
					M: mercadorias;
					P: matérias-primas, subsidiárias e de consumo;
					A: produtos acabados e intermédios;
					S: subprodutos, desperdícios e refugos;
					T: produtos e trabalhos em curso.
					*/

					//Pode enviar o parâmetro warehouse_id para definir um armazém por defeito para este artigo
					//Se não enviar a estrutura warehouses e enviar um valor no parâmetro stock, este será colocado no armazém por defeito da sua empresa;



					$taxes = array(
							'tax_id' => '2415009',
							'value' => $taxe_price,
							'order' => '1',
							'cumulative' => '0'
						);
					$my_values = array(
							'company_id' => $company_id,
							'category_id' => $category_id,
							'type' => $type,
							'name' => $name,
							'reference' => $reference,
							'price' => $price,
							'unit_id' => $unit_id,
							'at_product_category' => $at_product_category,
							'has_stock' => "1",
							'exemption_reason' => '',
							'stock' => $stock,
							'taxes' => array($taxes)
					);
					//print_r($my_values);

					$res = artigo_insert($access_token,$my_values);
					$res_txt = json_decode($res, true);
					if($res_txt['valid']==1)
					{
						$sql = "UPDATE `produtos_1` SET ID_Moloni ='".$res_txt['product_id']."'  WHERE `ID` = '$IDb'";
						ExecQuery($hConn,$erp_DBName,$sql);
					}
					echo "I";
					print_r($res_txt);
				}
				$rs2->close();
	    	}
		}
		$rs->close();
	}

	function getAllcountries($your_current_access_token,$company_id='0')
	{
		$my_values = array(
			'company_id' => $company_id,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/countries/getAll/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}
	function getAllpaymentMethods($your_current_access_token,$company_id='0')
	{
		$my_values = array(
			'company_id' => $company_id,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/paymentMethods/getAll/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}
	function getAllMaturityDates($your_current_access_token,$company_id='0')
	{
		$my_values = array(
			'company_id' => $company_id,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/maturityDates/getAll/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}
	function cliente_insert($your_current_access_token,$my_values)
	{
		//https://www.moloni.pt/dev/entities/customers/insert/
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/customers/insert/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}
	function cliente_get_all($your_current_access_token,$company_id='0')
	{
		//https://www.moloni.pt/dev/entities/customers/getall/
		$my_values = array(
			'category_id' => $category_id,
			'company_id' => $company_id,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/customers/getAll/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}
	function cliente_get_id($your_current_access_token,$company_id='0',$N_Contribuinte='')
	{
		$my_values = array(
			'company_id' => $company_id,
			'vat' => $N_Contribuinte,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/customers/getByVat/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}
	function produto_get_id($your_current_access_token,$company_id='0',$Ref='')
	{
		$my_values = array(
			'company_id' => $company_id,
			'reference' => $Ref,
			'search' => $Ref,
			'exact' => 1,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/products/getByReference/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}


	function get_new_token($developer_id,$client_secret,$refresh_token)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/grant/?grant_type=refresh_token&client_id=$developer_id&client_secret=$client_secret&refresh_token=$refresh_token";
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_GET, true);
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;		
	}
	function get_new_refreshtoken($developer_id,$client_secret,$username,$password)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/grant/?grant_type=password&client_id=$developer_id&client_secret=$client_secret&username=$username&password=$password";
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_GET, true);
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;		
	}

	function getAllCompanies($your_current_access_token)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/companies/getAll/?access_token=$your_current_access_token";
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_GET, true);
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;		
	}


	function getAllDocumentTypes($your_current_access_token,$company_id)
	{
		$my_values = array(
			'company_id' => $company_id
		);

		$con = curl_init();
		$url = "https://api.moloni.pt/v1/documents/getAllDocumentTypes/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);

		$res_curl = curl_exec($con);
		curl_close($con);

		return $res_curl;
	}

	function getAllDocuments($your_current_access_token,$company_id)
	{
		$my_values = array(
			'company_id' => $company_id
		);

		$con = curl_init();
		$url = "https://api.moloni.pt/v1/documents/getAll/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);

		$res_curl = curl_exec($con);
		curl_close($con);

		return $res_curl;
	}


	



	function invoice_insert($your_current_access_token,$my_values)
	{
		//https://www.moloni.pt/dev/documents/invoices/insert/
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/purchaseOrder/insert/?access_token=$your_current_access_token";
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}

?>
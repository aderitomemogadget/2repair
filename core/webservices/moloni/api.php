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


die();



	//------------------------------------------------------------------------------------
	echo "Step 1: Ler da BD os dados<br>";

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

	echo "Step 2: Verificar se o token ainda é valido<br>";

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

	/*
	$res = getAllProducts($access_token,$company_id,'4829209');
	$res_txt = json_decode($res, true);
	print_r($res_txt);
	die();
	*/

	/*$res = getAllCategories($access_token,$company_id,'4829209');
	$res_txt = json_decode($res, true);
	print_r($res_txt);
	die();*/

	if($company_id != '')
	{
		//1 - vamos atualizar todas as categorias principais:
		echo '1 - vamos atualizar todas as categorias principais<br>';

		$sql = "SELECT * FROM `produtos_1_familias` WHERE `ID_ORG` = '0' AND `visivel` = '1' AND ID_Moloni = '0'";
		$rs->Open($hConn,$erp_DBName,$sql);
		while(!$rs->EOF())
		{
		    $IDb=$rs->aFields["ID"];
		    $sql = "SELECT * FROM `produtos_1_familias_linguas` WHERE `ID_PAI` = '$IDb' AND `Lang` = 'pt' ";
			$rs2->Open($hConn,$erp_DBName,$sql);
			if(!$rs2->EOF())
			{
		    	$Cabecalho=$rs2->aFields["Cabecalho"];
		    	$parent_id='';
				$pos_enabled='0';
				$my_values = array(
						'company_id' => $company_id,
						'parent_id' => $parent_id,
						'name' => $Cabecalho,
						'description' => $Cabecalho,
						'pos_enabled' => $pos_enabled
				);
				$res = familia_insert($access_token,$my_values);
				$res_txt = json_decode($res, true);
				if($res_txt['valid']==1)
				{
					$sql = "UPDATE  `produtos_1_familias` SET ID_Moloni ='".$res_txt['category_id']."'  WHERE `ID` = '$IDb'";
					ExecQuery($hConn,$erp_DBName,$sql);
				}

			}
			$rs2->close();
			$rs->next();
		}
		$rs->close();

		

		function atualiza_todas_familias($ID_ORG=0,$parent_id=0,$company_id,$access_token)
		{
			global $erp_Server,$erp_UserName,$erp_db_password,$erp_DBName;
			$hConn = OpenConnection($erp_Server,$erp_UserName,$erp_db_password);
			$rs = new clsRecordset();
			$rs2 = new clsRecordset();
			$sql = "SELECT * FROM `produtos_1_familias` WHERE `ID_ORG` = '$ID_ORG' AND `visivel` = '1'";
			$rs->Open($hConn,$erp_DBName,$sql);
			while(!$rs->EOF())
			{
				$IDb=$rs->aFields["ID"];
				$ID_Moloni=$rs->aFields["ID_Moloni"];
		    	if($rs->aFields["ID_Moloni"]==0)
		    	{
		    		//Ainda nao tem id, entao vamos integrar
				    $sql = "SELECT * FROM `produtos_1_familias_linguas` WHERE `ID_PAI` = '$IDb' AND `Lang` = 'pt' ";
					$rs2->Open($hConn,$erp_DBName,$sql);
					if(!$rs2->EOF())
					{
				    	$Cabecalho=$rs2->aFields["Cabecalho"];
						$pos_enabled='0';
						$my_values = array(
								'company_id' => $company_id,
								'parent_id' => $parent_id,
								'name' => $Cabecalho,
								'description' => $Cabecalho,
								'pos_enabled' => $pos_enabled
						);
						$res = familia_insert($access_token,$my_values);
						$res_txt = json_decode($res, true);
						if($res_txt['valid']==1)
						{
							$sql = "UPDATE `produtos_1_familias` SET ID_Moloni ='".$res_txt['category_id']."'  WHERE `ID` = '$IDb'";
							ExecQuery($hConn,$erp_DBName,$sql);
						}

					}
					$rs2->close();
		    	}
		    	else
		    	{
		    		//Vamos atualizar os dados de cada familia
		    		/*$sql = "SELECT * FROM `produtos_1_familias_linguas` WHERE `ID_PAI` = '$IDb' AND `Lang` = 'pt' ";
					$rs2->Open($hConn,$erp_DBName,$sql);
					if(!$rs2->EOF())
					{
				    	$Cabecalho=utf8_encode($rs2->aFields["Cabecalho"]);
						$pos_enabled='0';
						$my_values = array(
								'company_id' => $company_id,
								'category_id' => $ID_Moloni,
								'parent_id' => $parent_id,
								'name' => $Cabecalho,
								'description' => $Cabecalho,
								'pos_enabled' => $pos_enabled
						);
						$res = familia_update($access_token,$my_values);
						$res_txt = json_decode($res, true);
						if($res_txt['valid']==1)
						{
							$sql = "UPDATE `produtos_1_familias` SET ID_Moloni ='".$res_txt['category_id']."'  WHERE `ID` = '$IDb'";
							ExecQuery($hConn,$erp_DBName,$sql);
						}
					}
					$rs2->close();*/

		    	}
		    	atualiza_todas_familias($IDb,$ID_Moloni,$company_id,$access_token);

				$rs->next();
			}
			$rs->close();
		}

		echo "2 - Vamos atualizar todas as sub-familias<br>";
		//2 - Vamos atualizar todas as sub-familias
		atualiza_todas_familias(0,0,$company_id,$access_token);

		function atualiza_todos_produtos($company_id,$access_token)
		{
			global $erp_Server,$erp_UserName,$erp_db_password,$erp_DBName;
			$hConn = OpenConnection($erp_Server,$erp_UserName,$erp_db_password);
			$rs = new clsRecordset();
			$rs2 = new clsRecordset();
			$sql = "SELECT * FROM `produtos_1` WHERE `Apagado`='0' AND `Aproved` = '1'";
			$rs->Open($hConn,$erp_DBName,$sql);
			while(!$rs->EOF())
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

				/*if($rs->aFields["ID_Moloni"]==0)
				{*/
					$sql = "SELECT ID_Moloni FROM `produtos_1_familias` WHERE `ID` = '$ID_ORG' ";
					$rs2->Open($hConn,$erp_DBName,$sql);
					if(!$rs2->EOF())
					{
				    	$category_id=$rs2->aFields["ID_Moloni"];
				    }
				    $rs2->close();
				/*}*/

		    	if($rs->aFields["ID_Moloni"]==0 && $category_id > 0)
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

						//print_r($res_txt);

						//die();

					}
					$rs2->close();
		    	}
		    	else
		    	{
		    		//Vamos atualizar os dados de cada produto
		    		$sql = "SELECT * FROM `produtos_1_linguas` WHERE `ID_PAI` = '$IDb' AND `Lang` = 'pt' ";
					$rs2->Open($hConn,$erp_DBName,$sql);
					if(!$rs2->EOF())
					{
				    	$name=utf8_encode($rs2->aFields["Cabecalho"]);
						$type=1;
						$ean='';
						$unit_id='11408';
						$at_product_category='M';
						$taxes = array(
								'tax_id' => '2415009',
								'value' => $taxe_price,
								'order' => '1',
								'cumulative' => '0'
							);
						$my_values = array(
								'company_id' => $company_id,
								'product_id' => $rs->aFields["ID_Moloni"],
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
						$res = artigo_update($access_token,$my_values);
						print_r($res);
					}
					$rs2->close();

		    	}

		    	echo "*";

				$rs->next();
			}
			$rs->close();
		}

		echo "3 - Vamos atualizar todos os artigos<br>";
		//3 - Vamos atualizar todos os artigos
		atualiza_todos_produtos($company_id,$access_token);

	}

	//----------------------------------------------------------

	die("*******");








	$your_developer_id='clickfielinformticaunipessoallda';
	$your_client_secret_code='a4c6ee652f55581f1c26887ac9cd060aece052de';
	$your_callback_url='https://www.clickfiel.pt/webservices/moloni/api.php';



	//Documentação:
	//https://api.moloni.pt/sandbox/explorer.php



	//1 - obter o autorization token, processo manual:
	$url ="https://api.moloni.pt/v1/authorize/?response_type=code&client_id=clickfielinformticaunipessoallda&redirect_uri=https://www.clickfiel.pt/webservices/moloni/api.php";

	/*
    login: aderitofernandes@gmail.com
	passw: Teste!3030


	USER: carlosleitao@clickfiel.pt
	PW: DookieDookie123

	
	$your_authorization_code='db1cd2df5cf172bddbd704dcb8896b2bb2c3603d';
	*/
	$your_authorization_code=$_GET['code'];
	$url ="https://api.moloni.pt/v1/authorize/?response_type=code&client_id=$your_developer_id&redirect_uri=$your_callback_url";


	//2 passo, OBTER O access token
	//$url ="https://api.moloni.pt/v1/grant/?grant_type=authorization_code&client_id=clickfielinformticaunipessoallda&redirect_uri=https://www.clickfiel.pt/webservices/moloni/api.php&client_secret=8f86dd3178de3fdd499844b6983aab8469c9d527&code=";

	if($_GET['code'])
	{
		echo $url ="https://api.moloni.pt/v1/grant/?grant_type=authorization_code&client_id=$your_developer_id&redirect_uri=$your_callback_url&client_secret=$your_client_secret_code&code=$your_authorization_code";		
	}



	/*


	{"access_token":"b547e4b8247d19d4c4d7c9e3362672f6f1e26214","expires_in":3600,"token_type":"bearer","scope":null,"refresh_token":"5afe9e4f884603499ae5ea9f463d43d0ac14d071"}



	Para aplicações nativas usar:

	https://api.moloni.pt/v1/grant/?grant_type=password&client_id=[your_developer_id]&client_secret=[your_client_secret_code]&username=[your_user_username]&password=[your_user_password]

		Refresh token: tem validade de 14 dias
		Access token: validade 1 hora

	Fazer refresh ao Access Token:
	https://api.moloni.pt/v1/grant/?grant_type=refresh_token&client_id=[your_developer_id]&client_secret=[your_client_secret_code]&refresh_token=[your_refresh_token_code]



	*/
	$your_current_access_token="16b19933e721e3bcd5fc54dcc7fe17927057f61a";
	$refresh_token="fc5b70d976cfa57477478f40e6ac011fef9869e9";




	$company_id='214779';

	//computadores = 6643601 
	//Componentes = 6643608
	//Armazenamento = 6643613  
	
	//Periféricos = 6643617   
	//Imagem = 6643620   
	//Som = 6643625   

	$parent_id='';
	$name='Som';
	$description='Som';
	$pos_enabled='0';
	$my_values = array(
			'company_id' => $company_id,
			'parent_id' => $parent_id,
			'name' => $name,
			'description' => $description,
			'pos_enabled' => $pos_enabled
	);
	//familia_insert($your_current_access_token,$my_values);


	//die();


	$category_id='6643601';
	$type=1;/* O campo type aceita três valores, com o seguinte significado:  1: Produto;2: Serviço; 3: Outros */
	$name='Monitor BenQ Zowie Led 24" XL2540K FHD 240HZ - Reembalado';
	$reference='9H.LJMLB.QBE-R';//O campo reference deve ser único.
	$ean='';
	$price=289.90;
	$unit_id='11408';
	$has_stock='M';
	$at_product_category='M';
	/* 
    M: mercadorias;
    P: matérias-primas, subsidiárias e de consumo;
    A: produtos acabados e intermédios;
    S: subprodutos, desperdícios e refugos;
    T: produtos e trabalhos em curso.
	*/
	$stock=1;

	//Pode enviar o parâmetro warehouse_id para definir um armazém por defeito para este artigo
	//Se não enviar a estrutura warehouses e enviar um valor no parâmetro stock, este será colocado no armazém por defeito da sua empresa;

	$taxes = array(
			'tax_id' => '2415009',
			'value' => $price,
			'order' => '1',
			'cumulative' => '1'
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
			'has_stock' => $has_stock,
			'exemption_reason' => 'teste',
			/*'stock' => $stock,*/
			'taxes' => $taxes
	);	
	echo '<hr>';
	echo "artigo_insert <br>";
	artigo_insert($your_current_access_token,$my_values);
	echo '<hr>';

	die();
	function artigo_insert($your_current_access_token,$my_values)
	{
		//https://www.moloni.pt/dev/products/products/insert/
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/products/insert/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}

	
	function artigo_update($your_current_access_token,$my_values)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/products/update/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}

	echo "getAllCompanies";
	getAllCompanies($your_current_access_token);
	echo "<hr>";

	$my_values = array(
			'company_id' => $company_id,
			'qty' => 50,
			'offset' => 0
	);

	echo 'cliente_get_all';
	cliente_get_all($your_current_access_token,$my_values);
	echo '<hr>';



	function familia_insert($your_current_access_token,$my_values)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/productCategories/insert/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}

	function familia_update($your_current_access_token,$my_values)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/productCategories/update/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;
	}


	function artigo_get($your_current_access_token,$product_id)
	{
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/products/getOne/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		$my_values = array('company_id' => '214779', 'product_id' => $product_id);
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);

		$res_curl = curl_exec($con);
		curl_close($con);
		// análise do resultado
		$res_txt = json_decode($res_curl, true);
		if(!isset($res_txt['error']))
		{
			echo 'Sucesso: '.print_r($res_txt,true).'';
		}
		else
		{
			echo 'Houston, we\'ve got a Problem!';
			echo 'Erro: '.print_r($res_txt,true).'';
		}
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


	function getAllCategories($your_current_access_token,$company_id='0',$parent_id='')
	{
		$my_values = array(
			'parent_id' => $parent_id,
			'company_id' => $company_id
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/productCategories/getAll/?access_token=$your_current_access_token";
		curl_setopt($con, CURLOPT_URL, $url);
		//curl_setopt($con, CURLOPT_GET, true);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;		
	}
	function getAllProducts($your_current_access_token,$company_id='0',$category_id='')
	{
		$my_values = array(
			'category_id' => $category_id,
			'company_id' => $company_id,
			'qty' => '10000',
			'offset' => '0'
		);
		$con = curl_init();
		$url = "https://api.moloni.pt/sandbox/products/getAll/?access_token=$your_current_access_token";
		curl_setopt($con, CURLOPT_URL, $url);
		//curl_setopt($con, CURLOPT_GET, true);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		return $res_curl;		
	}


	getAllDocumentTypes($your_current_access_token);
	function getAllDocumentTypes($your_current_access_token)
	{
		$company_id='214779';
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
		// análise do resultado
		$res_txt = json_decode($res_curl, true);
		if(!isset($res_txt['error']))
		{
			echo 'Sucesso: '.print_r($res_txt,true).'';
		}
		else
		{
			echo 'Houston, we\'ve got a Problem!';
			echo 'Erro: '.print_r($res_txt,true).'';
		}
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
		// análise do resultado
		$res_txt = json_decode($res_curl, true);
		if(!isset($res_txt['error']))
		{
			echo 'Sucesso: '.print_r($res_txt,true).'';
		}
		else
		{
			echo 'Houston, we\'ve got a Problem!';
			echo 'Erro: '.print_r($res_txt,true).'';
		}
	}


	function cliente_get_all($your_current_access_token,$my_values)
	{
		//https://www.moloni.pt/dev/entities/customers/getall/
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/customers/getAll/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		// análise do resultado
		$res_txt = json_decode($res_curl, true);
		if(!isset($res_txt['error']))
		{
			echo 'Sucesso: '.print_r($res_txt,true).'';
		}
		else
		{
			echo 'Houston, we\'ve got a Problem!';
			echo 'Erro: '.print_r($res_txt,true).'';
		}
	}



	function invoice_insert($your_current_access_token,$my_values)
	{
		//https://www.moloni.pt/dev/documents/invoices/insert/
		$con = curl_init();
		$url = "https://api.moloni.pt/v1/invoices/insert/?access_token=$your_current_access_token";    /* Substituir pelo token atual */
		curl_setopt($con, CURLOPT_URL, $url);
		curl_setopt($con, CURLOPT_POST, true);
		curl_setopt($con, CURLOPT_POSTFIELDS, http_build_query($my_values));
		curl_setopt($con, CURLOPT_HEADER, false);
		curl_setopt($con, CURLOPT_RETURNTRANSFER, true);
		$res_curl = curl_exec($con);
		curl_close($con);
		// análise do resultado
		$res_txt = json_decode($res_curl, true);
		if(!isset($res_txt['error']))
		{
			echo 'Sucesso: '.print_r($res_txt,true).'';
		}
		else
		{
			echo 'Houston, we\'ve got a Problem!';
			echo 'Erro: '.print_r($res_txt,true).'';
		}
	}

?>
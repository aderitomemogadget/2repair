<?php
    $path = dirname( __FILE__ ) . '/../../core/';
    require_once $path . 'core_files.php';

    ini_set('display_errors', 1);
    ini_set('display_startup_errors',1);
    error_reporting(0);

    //Verificar se todas as tabelas tem os campos novos:

    /*
		 CREATE TABLE `a_importador_configuracoes_connect` (
                  `conf_id` int(11) NOT NULL AUTO_INCREMENT,
                  `Familia` varchar(255) NOT NULL,
                  `Marca` varchar(255) NOT NULL,
                  `Ignorar` tinyint(1) NOT NULL,
                  PRIMARY KEY (`conf_id`),
                  KEY `Igonrar` (`Ignorar`)
                ) ENGINE=MyISAM AUTO_INCREMENT=511 DEFAULT CHARSET=latin1;

    */


    // vamos verificar se os campos existem todos na base de dados
	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;

	$DB_name='on4tech.pt';


	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$fields=db_list_fields($DB_name,'products_objs_history',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('ID_Integracao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products_objs_history ADD ID_Integracao int(11) NOT NULL ');
	}

	$fields=db_list_fields($DB_name,'products_objs',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('fam_id',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products_objs ADD fam_id int(11) NOT NULL ');
		if(!in_array('obj_val2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products_objs ADD obj_val2 int(11) NOT NULL ');
		if(!in_array('Visivel',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products_objs ADD Visivel tinyint(1) NOT NULL ');
	}

	$fields=db_list_fields($DB_name,'acelerador_pesquisa2',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('Peso',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE acelerador_pesquisa2 ADD Peso int(11) NOT NULL ');
	}


	$fields=db_list_fields($DB_name,'brands',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('img_ext2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE brands ADD img_ext2 char(5) NOT NULL ');
		if(!in_array('ref_integracao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE brands ADD ref_integracao varchar(255) NOT NULL ');
		if(!in_array('tipo',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE brands ADD tipo int(11) NOT NULL ');
	}

	$fields=db_list_fields($DB_name,'brands_lang',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('Texto1',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE brands_lang ADD Texto1 text NOT NULL ');
		if(!in_array('Texto2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE brands_lang ADD Texto2 text NOT NULL ');
	}


	$fields=db_list_fields($DB_name,'products',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('Ref_secundaria',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD Ref_secundaria varchar(255) NOT NULL ');
		if(!in_array('Ref_Ean',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD Ref_Ean varchar(255) NOT NULL ');
		if(!in_array('fornecedor_importacao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD fornecedor_importacao varchar(255) NOT NULL ');
		if(!in_array('personalizacao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD personalizacao text NOT NULL ');
		if(!in_array('encomenda_sem_stock',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD encomenda_sem_stock tinyint(1) NOT NULL ');
		if(!in_array('apagado',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD apagado tinyint(1) NOT NULL ');
		if(!in_array('store_icons',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD store_icons varchar(255) NOT NULL ');

		if(!in_array('margem_fam',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD margem_fam tinyint(1) NOT NULL ');
		if(!in_array('bateria',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD bateria varchar(255) NOT NULL ');
		if(!in_array('estado',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD estado varchar(255) NOT NULL ');
		if(!in_array('localizacao_fisica',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD localizacao_fisica varchar(255) NOT NULL ');
		if(!in_array('margem_prod',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD margem_prod varchar(5) NOT NULL ');
		if(!in_array('kk',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD kk int(1) NOT NULL ');
		if(!in_array('selo_ext',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD selo_ext varchar(100) NOT NULL ');
		if(!in_array('selo_txt',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD selo_txt varchar(255) NOT NULL ');
	}

	$fields=db_list_fields($DB_name,'filters_products',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('fam_id4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_products ADD fam_id4 int(11) NOT NULL ');
		if(!in_array('v_fam_ordem4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_products ADD v_fam_ordem4 int(11) NOT NULL ');
		if(!in_array('fam_ordem4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_products ADD fam_ordem4 int(11) NOT NULL ');
	}

	$fields=db_list_fields($DB_name,'filters_values',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('value_ext',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD value_ext varchar(5) NOT NULL ');
		/*if(!in_array('v_fam_ordem4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD v_fam_ordem4 int(11) NOT NULL ');
		if(!in_array('fam_ordem4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD fam_ordem4 int(11) NOT NULL ');*/
	}

	$fields=db_list_fields($DB_name,'clientes_wishlist',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('CLIENTE_ID_TEMP',$field_array)){$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes_wishlist ADD CLIENTE_ID_TEMP varchar(255) NOT NULL ');}
	}


	$fields=db_list_fields($DB_name,'clientes',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('NumEncomendas',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD NumEncomendas int(11) NOT NULL');
		if(!in_array('idate',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD idate datetime DEFAULT NULL');
		if(!in_array('udate',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD udate datetime DEFAULT NULL');
		if(!in_array('cod_instituicao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD cod_instituicao varchar(50) DEFAULT NULL');
		if(!in_array('Privilegios',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Privilegios int(11) DEFAULT NULL');
		if(!in_array('ID_instituicao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD ID_instituicao int(11) DEFAULT NULL');
		if(!in_array('ID_departamento',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD ID_departamento int(11) DEFAULT NULL');
		if(!in_array('Testes',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Testes tinyint(1) DEFAULT NULL');
		if(!in_array('Plafom',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Plafom double DEFAULT NULL');
		if(!in_array('Token2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Token2 varchar(50) DEFAULT NULL');
		if(!in_array('Num',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Num int(11) DEFAULT NULL');
		if(!in_array('Desconto',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Desconto double DEFAULT NULL');

		if(!in_array('Sobrenome',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Sobrenome varchar(255) DEFAULT NULL');
		if(!in_array('Telefone2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Telefone2 varchar(255) DEFAULT NULL');
		if(!in_array('rma_associado',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD rma_associado tinyint(1) DEFAULT NULL');
		if(!in_array('tem_email',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD tem_email tinyint(1) DEFAULT NULL');
		if(!in_array('Loja',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes ADD Loja varchar(100) DEFAULT NULL');


	}
	$fields=db_list_fields($DB_name,'clientes_notificacoes',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('ENVIADO',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes_notificacoes ADD ENVIADO tinyint(1) DEFAULT "0"');
	}


	$fields=db_list_fields($DB_name,'clientes_wishlist',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('CLIENTE_ID_TEMP',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE clientes_wishlist ADD CLIENTE_ID_TEMP varchar(255) NOT NULL');
	}




	$fields=db_list_fields($DB_name,'encomendas',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('Opinioes_Verificadas',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD Opinioes_Verificadas tinyint(1) NOT NULL');
		if(!in_array('Dispositivo',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD Dispositivo varchar(255) NOT NULL');
		if(!in_array('ID_Enc_Fornecedor',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD ID_Enc_Fornecedor int(11) NOT NULL');
		if(!in_array('portes_taxa',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD portes_taxa double NOT NULL');
		if(!in_array('total_portes_com_iva',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD total_portes_com_iva double NOT NULL');
		if(!in_array('total_portes_sem_iva',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD total_portes_sem_iva double NOT NULL');
		if(!in_array('ID_Integracao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas ADD ID_Integracao int(11) DEFAULT "0"');
	}


	$fields=db_list_fields($DB_name,'encomendas_produtos',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('rma_imei',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas_produtos ADD rma_imei varchar(255) NOT NULL');
		if(!in_array('rma_n_serie',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas_produtos ADD rma_n_serie varchar(255) NOT NULL');
		if(!in_array('rma_obs',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas_produtos ADD rma_obs text NOT NULL');
		if(!in_array('Apagar',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas_produtos ADD Apagar tinyint(1) NOT NULL');
		if(!in_array('ID_Enc_Fornecedor',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE encomendas_produtos ADD ID_Enc_Fornecedor int(11) NOT NULL DEFAULT "0"');
	}


	$fields=db_list_fields($DB_name,'filters_categories',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('brand',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_categories ADD brand tinyint(1) NOT NULL');
		if(!in_array('value_id_import_ref',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_categories ADD value_id_import_ref varchar(255) DEFAULT ""');
	}

	$fields=db_list_fields($DB_name,'filters_categories_lang',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('category_name2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_categories_lang ADD category_name2 varchar(255) NOT NULL');
		if(!in_array('value_id_import_ref',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_categories_lang ADD value_id_import_ref varchar(255) DEFAULT ""');
	}

	$res=Runquery($db_link,$DB_name,'ALTER TABLE `clientes` CHANGE `Password` `Password` VARCHAR( 255 ) CHARACTER SET utf8 COLLATE utf8_general_ci NULL DEFAULT NULL ');



	$fields=db_list_fields($DB_name,'filters_products',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('fam_id4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_products ADD fam_id4 int(11) NOT NULL');
	}



	$fields=db_list_fields($DB_name,'filters_values',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('value_id_import_ref',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD value_id_import_ref varchar(255) NOT NULL');
		if(!in_array('data',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD data int(11) datetime NOT NULL DEFAULT "0000-00-00 00:00:00"');
	}


	$fields=db_list_fields($DB_name,'filters_values_lang',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('values_colorhex',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD values_colorhex varchar(255) NOT NULL');
		if(!in_array('value_id_import_ref',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values ADD value_id_import_ref varchar(255) NOT NULL');
	}



	$fields=db_list_fields($DB_name,'metodos_pagamento',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('Ordem',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE metodos_pagamento ADD Ordem int(11) NOT NULL');
	}

	$fields=db_list_fields($DB_name,'products_families',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('codigo_importacao',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products_families ADD codigo_importacao varchar(255) NOT NULL');
	}

	$fields=db_list_fields($DB_name,'products',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('ID_Marca_Alt1',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt1 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt2 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt3',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt3 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt4',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt4 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt5',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt5 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt6',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt6 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt7',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt7 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt8',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt8 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt9',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt9 int(11) NOT NULL');
		if(!in_array('ID_Marca_Alt10',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products ADD ID_Marca_Alt10 int(11) NOT NULL');
	}



	$fields=db_list_fields($DB_name,'sales_promotions',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('QUATIDADEMAXIMA',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE sales_promotions ADD QUATIDADEMAXIMA int(11) NOT NULL');
	}

	$fields=db_list_fields($DB_name,'sales_promotions_products',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('FAMILIAX',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE sales_promotions_products ADD FAMILIAX int(11) NOT NULL');
		if(!in_array('MARCAX',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE sales_promotions_products ADD MARCAX int(11) NOT NULL');
		if(!in_array('FLAG',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE sales_promotions_products ADD FLAG tinyint(1) DEFAULT "0"');
	}

	$fields=db_list_fields($DB_name,'filters_values_lang',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('values_name2',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE filters_values_lang ADD values_name2 varchar(255) NOT NULL');
	}




	/*


	CREATE TABLE `products_objs_logs` (
	  `obj_id` int(11) NOT NULL,
	  `admin_id` int(11) NOT NULL,
	  `obj_type` varchar(100) NOT NULL,
	  `obj_type_id` int(11) NOT NULL,
	  `obj_iva` decimal(10,4) NOT NULL,
	  `obj_iva_txt` text NOT NULL,
	  `obj_qtdmin` decimal(10,4) NOT NULL,
	  `obj_pvp` decimal(10,4) NOT NULL,
	  `obj_pvp2` decimal(10,4) NOT NULL,
	  `obj_stock` int(11) NOT NULL,
	  `obj_promo` decimal(10,4) NOT NULL,
	  `obj_promo_ativo` tinyint(1) NOT NULL,
	  `obj_destaque` tinyint(1) NOT NULL DEFAULT '0',
	  `obj_travelsize` tinyint(1) NOT NULL DEFAULT '0',
	  `obj_novo` tinyint(1) NOT NULL DEFAULT '0',
	  `obj_novo2` tinyint(1) NOT NULL,
	  `obj_outlet` tinyint(1) NOT NULL,
	  `obj_ativo` tinyint(1) NOT NULL,
	  `obj_val` int(11) NOT NULL,
	  `obj_val2` int(11) NOT NULL,
	  `obj_ecotaxas` text NOT NULL,
	  `obj_destaque_data` date DEFAULT '0000-00-00',
	  `obj_novo_data` date DEFAULT '0000-00-00',
	  `obj_outlet_data` date DEFAULT '0000-00-00',
	  `obj_promo_data` date DEFAULT '0000-00-00',
	  `obj_dia_data` date DEFAULT '0000-00-00',
	  `obj_dia` tinyint(1) DEFAULT NULL,
	  `fam_id` int(11) NOT NULL,
	  `grau` varchar(255) NOT NULL,
	  `Promo_data_ini` date NOT NULL,
	  `Promo_data_fim` date NOT NULL,
	  `Promo_descricao` longtext NOT NULL,
	  `obj_Supplier_ID` int(11) DEFAULT NULL,
	  `obj_promo_id` tinyint(1) DEFAULT NULL,
	  `i_date` datetime NOT NULL
	) ENGINE=MyISAM DEFAULT CHARSET=utf8;
	*/

	$fields=db_list_fields($DB_name,'products_objs_logs',$db_link);
	$columns=db_num_fields($fields);
	if($columns>0)
	{
		$field_array=array();
		for($i=0;$i < $columns;$i++){$field_array[$i]=db_field_name($fields,$i);}
		if(!in_array('obj_pvp',$field_array))$res=Runquery($db_link,$DB_name,'ALTER TABLE products_objs_logs ADD obj_pvp decimal(10,4) NOT NULL ');
	}






	function verify_keys($tablename='',$keys)
	{
	    global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
		$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
		$rs=new DataObj;

		$t=count($keys);
		$i=0;
		while($i<$t)
		{
			$sql = 'SHOW KEYS FROM '.$tablename.'  WHERE Key_name="'.$keys[$i].'"';
			$rs->db_open($db_link,$DB_name,$sql);
			if($rs->db_data['Key_name']==$keys[$i])
			{
				//existe
			}
			else
			{
				//nao existe
				echo "<br>";
				echo $sql = 'CREATE INDEX '.$keys[$i].' ON '.$tablename.'('.$keys[$i].')';
				$res=Runquery($db_link,$DB_name,$sql);
			}
			$rs->db_close();
			$i++;
		}
	}

	verify_keys('products',array('ID_ORG','Ref','ID_Integracao','Ref_secundaria','Ordem','ID_Marca','Aproved','Ref_Ean'));
	verify_keys('products_objs',array('obj_pvp','fam_id','obj_type','obj_type_id','obj_iva','obj_stock','obj_promo','obj_promo_ativo','obj_destaque','obj_travelsize','obj_novo','obj_ativo','obj_val','obj_val2','obj_Supplier_ID'));
	verify_keys('products_objs_combo',array('obj_type','obj_type_id','obj_val'));
	verify_keys('products_objs_history',array('ID_ORG','Supplier_ID','ID_Integracao','data_i','data_u'));
	verify_keys('products_objs_history_day',array('ID_ORG','Supplier_ID','ID_Integracao','data_i','data_u','ID_Integracao'));
	verify_keys('products_objs_lang',array('ID_PAI','Lang'));
	verify_keys('products_objs_logs',array('obj_pvp','fam_id','obj_type','obj_type_id','obj_iva','obj_stock','obj_promo','obj_promo_ativo','obj_destaque','obj_travelsize','obj_novo','obj_ativo','obj_val','obj_val2'));
	verify_keys('products_families',array('visivel'));
	verify_keys('menus_filtros',array('menu_fam_id','menu_cat_id','menu_valor_id'));
	verify_keys('filters_products',array('fam_id4','v_fam_ordem4','fam_ordem4','filtros_rel2','filtro_active','prod_id'));
	verify_keys('encomendas_produtos',array('ID_Produto'));


	/*

	SELECT obj_type_id as ID_Produto, COUNT(encomendas_produtos.ID) AS N_Compras
	FROM products_objs
	INNER JOIN encomendas_produtos on encomendas_produtos.ID_Produto=products_objs.obj_type_id
	LEFT JOIN products On products.ID=products_objs.obj_type_id
	WHERE products.Aproved=1 group by products_objs.obj_type_id

	UNION

	SELECT obj_type_id as ID_Produto, NULL FROM products_objs
	LEFT JOIN products On products.ID=products_objs.obj_type_id
	INNER JOIN products_families_obj FPO on FPO.ID_PROD=products_objs.obj_type_id
	INNER JOIN products_families on products_families.ID=FPO.ID_ORG
	WHERE products.Aproved=1 AND products_families.visivel=1

	group by products_objs.obj_type_id ORDER BY `N_Compras` DESC limit 0,15


	SELECT pf.ID,pf.ID_ORG,pf.Margem_formula FROM products_families pf WHERE pf.visivel=1 AND pf.ID=32
	SELECT menu_cat_id, menu_valor_id, menu_valor_nome FROM menus_filtros
	SELECT count(prod_id) as total FROM filters_products WHERE (fam_id2=10 OR fam_id3=10) AND filtros_

 	accounts
	acelerador_pesquisa
	a_importador_configuracoes
	blocos_linguas
	blocos_linguas_lang
	brands
	brands_destaques
	brands_lang
	brands_offers
	chat_admin
	chat_clientes
	chat_msg
	clientes
	clientes_comparador
	clientes_ddos
	clientes_enderecos
	clientes_notificacoes
	clientes_pagamentos
	clientes_prod_visualizados
	clientes_temp
	clientes_visitas
	clientes_wishlist
	comments
	country_zones
	country_zones_lang
	credito
	cron_job
	currency
	currency_countries
	custos_logisticos
	custos_logisticos_products
	drafts
	drafts_lang
	emails
	encomendas
	encomendas_emails
	encomendas_estados
	encomendas_estados_lang
	encomendas_historico
	encomendas_historico_produtos
	encomendas_ips_webservices
	encomendas_ofertas
	encomendas_produtos
	encomendas_produtos_rmas
	encomendas_temp
	entrega
	entrega_lang
	environments
	environments_lang
	equip_substituicao
	equip_substituicao_lang
	eupagoreferences
	eupago_mbway_logs
	events
	extensao_garantia
	extensao_garantia_products
	filters_categories
	filters_categories_lang
	filters_products
	filters_values
	filters_values_lang
	forms
	form_fields
	form_options
	form_records
	form_records_fields
	grupos_clientes
	grupos_emails
	grupos_logins
	ifthen_mbway_logs
	imagens
	imagens_lang
	linguas
	localizacoes
	localizacoes_lang
	logins
	logs_crons
	lojas
	loja_servicos_transporte
	magnimeiosreferences
	mails
	mails_folders
	mails_log
	marcas_rmas
	media
	media_comportamento
	media_stats_ips
	media_stats_small
	media_type
	mensagens
	menus_filtros
	menus_links
	menus_links_lang
	metodos_expedicao
	metodos_expedicao_lang
	metodos_pagamento
	metodos_pagamento_lang
	modelos_rmas
	modulos
	modulos_config
	modulos_config_site
	modulos_imgs
	modulos_imgs_lang
	modulos_lang
	mrw_CONFIG_subs
	mrw_ORDERS_SEND
	msg_folders
	msg_predefinidas
	msg_predefinidas_lang
	multi_portes
	multi_portes_products
	news1
	news1_families
	news1_families_lang
	news1_images
	news1_lang
	news1_objs
	news1_objs_lang
	news1_tecidos
	nl_config
	nl_emails_agendados
	nl_emails_registados
	nl_emails_removidos
	nl_grupos
	nl_grupos_linguas
	nl_newsletter
	nl_newsletters_enviadas
	nl_newsletter_template
	nl_newsletter_template_prods
	nl_processos
	nl_stats2
	pages
	pages_lang
	pages_news
	pages_poll
	pedido_recolha
	personalizacao
	personalizacao_lang
	pesquisa
	pontos
	pontos_registos
	portes
	portes_gratuitos
	products
	products_destaques
	products_extraloja
	products_families
	products_families_lang
	products_families_obj
	products_images
	products_import
	products_lang
	products_objs
	products_objs_combo
	products_objs_history
	products_objs_lang
	products_objs_logs
	products_observer
	products_personalizacao
	products_personalizacao2
	products_promocoes
	products_search
	products_sync
	products_sync_web
	products_sync_web_prods
	products_testemunhos
	produtos_alternativos
	produtos_destaque
	produtos_destaque_hora
	produtos_opcoes
	produtos_regras1
	produtos_sugestoes
	rgpd_aprovacoes
	rgpd_esquecimentos
	rgpd_termos_aceitacao
	rgpd_termos_aceitacao_lang
	rmas
	rmas_linhas
	rmas_logs
	rma_lojas
	rma_lojas_lang
	sales_margins
	sales_margins_products
	sales_promotions
	sales_promotions_offers
	sales_promotions_products
	sales_promotions_reserves
	servicos_extra
	servicos_extra_products
	sessions
	sibs_mbway_logs
	sms_scheduler
	sms_scheduler_users
	stats
	stats2
	sync_history
	templates
	templates_email
	templates_email_lang
	templates_imgs
	templates_lang
	templates_site
	templates_site_lang
	users_area
	vouchers
	z_integracao_api*/

	?>
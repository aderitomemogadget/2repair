<?php
    $path = dirname( __FILE__ ) . '/../../core/';
    require_once $path . 'core_files.php';

    ini_set('display_errors', 1);
    ini_set('display_startup_errors',1);
    error_reporting(1);

    $rs=new DataObj;
    $rs2=new DataObj;
    $rs3=new DataObj;
    global $DB_host,$DB_user,$DB_pass, $DB_name;
    $db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);


    echo "Verificar se existem produtos duplicados\n";
    $rs->db_open($db_link, $DB_name, "SELECT * FROM filters_products");
    while(!$rs->EOF())
    {
        $filtro_id = $rs->db_data['filtro_id'];
        $prod_id = $rs->db_data['prod_id'];

        $rs2->db_open($db_link, $DB_name, "SELECT * FROM products where  ID=$prod_id");
        if(!$rs2->EOF())
        {
            echo $sql='DELETE FROM filters_products WHERE filtro_id="'.$filtro_id.'"';
            $res=Runquery($db_link, $DB_name, $sql);
        }
        $rs2->db_close();


        $rs->db_next();
    }
    $rs->db_close();


?>FIM
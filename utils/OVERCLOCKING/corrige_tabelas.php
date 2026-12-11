<?php
    $path = dirname( __FILE__ ) . '/../../core/';
    require_once $path . 'core_files.php';

    ini_set('display_errors', 1);
    ini_set('display_startup_errors',1);
    error_reporting(0);

    $rs=new DataObj;
    $rs2=new DataObj;
    $rs3=new DataObj;
    global $DB_host,$DB_user,$DB_pass, $DB_name;
    $db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);


    echo "A otimizar products_objs<br>";
    $rs->db_open($db_link, $DB_name, 'SELECT * FROM products_objs WHERE obj_type_id NOT IN (SELECT ID FROM products) ');
    while(!$rs->EOF())
    {
        $obj_id = $rs->db_data['obj_id'];
        $res=Runquery($db_link, $DB_name, 'DELETE FROM  products_objs WHERE  obj_id = '.$obj_id);
        $rs->db_next();
    }
    $rs->db_close();
    echo "A otimizar products_objs_lang<br>";
    $rs->db_open($db_link, $DB_name, 'SELECT * FROM products_objs_lang WHERE ID_PAI NOT IN (SELECT obj_id FROM products_objs) ');
    while(!$rs->EOF())
    {
        $ID = $rs->db_data['ID'];
        $res=Runquery($db_link, $DB_name, 'DELETE FROM  products_objs_lang WHERE ID = '.$ID);
        //delete
        $rs->db_next();
    }
    $rs->db_close();
    echo "A otimizar filters_products<br>";
    $rs->db_open($db_link, $DB_name, 'SELECT * FROM filters_products WHERE prod_id NOT IN (SELECT ID FROM products) ');
    while(!$rs->EOF())
    {
        $filtro_id = $rs->db_data['filtro_id'];
        $res=Runquery($db_link, $DB_name, 'DELETE FROM  filters_products WHERE filtro_id = '.$filtro_id);
        //delete
        $rs->db_next();
    }
    $rs->db_close();

?>FIM
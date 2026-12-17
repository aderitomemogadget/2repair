<?php
// Historico das gravacoes manuais: copiar a linha realmente persistida,
// incluindo os campos obrigatorios que o INSERT antigo omitia.
function product_stock_history_save($db, $productId, $objectId, $previousStock, $adminId)
{
    $productId=(int)$productId; $objectId=(int)$objectId; $adminId=(int)$adminId;
    if ($productId<=0 || $objectId<=0) throw new RuntimeException('Produto invalido para o historico de stock.');
    $rs=new DataObj;
    $sql="SELECT * FROM products_objs WHERE obj_id=$objectId AND obj_type='products' AND obj_type_id=$productId";
    if (!$rs->db_open($db,$GLOBALS['DB_name'],$sql) || $rs->EOF()) throw new RuntimeException('Nao foi possivel ler o stock gravado para o historico.');
    $row=$rs->db_data;
    $rs->db_close();
    $name=null;
    if ($adminId>0) {
        if (!$rs->db_open($db,$GLOBALS['DB_name'],'SELECT Nome FROM logins WHERE ID='.$adminId)) throw new RuntimeException('Nao foi possivel identificar o utilizador do historico.');
        if (!$rs->EOF()) $name=$rs->db_data['Nome'];
        $rs->db_close();
    }
    // Campos da estrutura de products_objs_logs confirmada na BD. Defaults
    // neutros para campos antigos que nao existam na linha de origem.
    $defaults=array(
        'obj_type'=>'products','obj_type_id'=>$productId,'obj_iva'=>0,'obj_iva_txt'=>'',
        'obj_qtdmin'=>0,'obj_pvp'=>0,'obj_pvp2'=>0,'obj_stock'=>0,'obj_promo'=>0,
        'obj_promo_ativo'=>0,'obj_destaque'=>0,'obj_travelsize'=>0,'obj_novo'=>0,
        'obj_novo2'=>0,'obj_outlet'=>0,'obj_ativo'=>0,'obj_val'=>0,'obj_val2'=>0,
        'obj_ecotaxas'=>'','obj_destaque_data'=>null,'obj_novo_data'=>null,
        'obj_outlet_data'=>null,'obj_promo_data'=>null,'obj_dia_data'=>null,
        'obj_dia'=>null,'fam_id'=>0,'grau'=>'','Promo_data_ini'=>'0000-00-00',
        'Promo_data_fim'=>'0000-00-00','Promo_descricao'=>'','obj_Supplier_ID'=>null,
        'obj_promo_id'=>null
    );
    $values=array();
    foreach ($defaults as $field=>$default) $values[$field]=$row[$field] ?? $default;
    $values['admin_id']=$adminId;
    // Guardar o nome tambem: o historico continua legivel apos remover o login.
    $values['admin_nome']=$name;
    $values['source_obj_id']=$objectId;
    $values['obj_stock_anterior']=$previousStock;
    $values['i_date']=(new DateTimeImmutable('now',new DateTimeZone('Europe/Lisbon')))->format('Y-m-d H:i:s');
    $fields=array(); $literals=array();
    foreach ($values as $field=>$value) {
        $fields[]='`'.$field.'`';
        $literals[]=$value===null ? 'NULL' : "'".addslashes((string)$value)."'";
    }
    $sql='INSERT INTO products_objs_logs ('.implode(',',$fields).') VALUES ('.implode(',',$literals).')';
    if (!Runquery($db,$GLOBALS['DB_name'],$sql)) throw new RuntimeException('O historico de stock nao foi gravado. Verifique a atualizacao da tabela products_objs_logs.');
    return true;
}

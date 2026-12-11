<?php
$path=dirname( __FILE__ ).'/../core/';  
    include $path.'core_files.php'; 
    $output = array();
//$site_lang;
    $sel_keys = array('key_condicao'=>array('pt'=>'Condição','en'=>'Condition'),
                      'key_tipologia'=>array('pt'=>'Tipologia','en'=>'Type'),
                      'idname_condicao'=>array('pt'=>'field32','en'=>'field32'),
                      'idname_tipologia'=>array('pt'=>'field33','en'=>'field32'),
                     );

    $db_link=\db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
    
    

    $tables = array(array('table'=>'condicao',
                    'placeholder'=>$sel_keys['key_condicao'][$GLOBALS['site_lang']],
                    'id'=>$sel_keys['idname_condicao'][$GLOBALS['site_lang']],
                    'name'=>$sel_keys['idname_condicao'][$GLOBALS['site_lang']]
                         ),
                    array('table'=>'tipologia',
                    'placeholder'=>$sel_keys['key_tipologia'][$GLOBALS['site_lang']],
                    'id'=>$sel_keys['idname_tipologia'][$GLOBALS['site_lang']],
                    'name'=>$sel_keys['idname_tipologia'][$GLOBALS['site_lang']]
                         )     
                   );

/**/
foreach ($tables as $table) {

    $sql="SELECT t.ID, tl.nome FROM ".$table['table']." t 
          inner join ".$table['table']."_lang tl
          on t.ID=tl.ID_PAI  
          WHERE visivel=1 AND tl.Lang='".$GLOBALS['site_lang']."'
          order by ordem";
    
    $rs=new Dataobj;
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
   
    $str = '<select id="'.$table['id'].'" name="'.$table['name'].'" class="form-control">';
    $str .= '<option selected disabled>'.$table['placeholder'].'</option>';
    while(!$rs->EOF())
    {
        $str .= '<option value="'.$rs->db_data['nome'].'" >'.$rs->db_data['nome'].'</option>';
        $rs->db_next();
    }
    $rs->db_close();
    $str .= '</select>';
    $output[$table['table']] = $str;

}
/**/

    echo json_encode($output);

?>
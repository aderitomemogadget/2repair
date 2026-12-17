<?php
require dirname(__DIR__).'/adminCP/products/stock_history.php';
function historycheck($ok,$message) {if (!$ok) throw new RuntimeException($message);}
$DB_name='test';$savedSql=null;$dbFailure=false;$missingSource=false;
$snapshot=array('obj_type'=>'products','obj_type_id'=>24930,'obj_stock'=>5,'obj_val2'=>1,'obj_pvp'=>'7.2500','obj_iva_txt'=>"IVA d'origem",'obj_ecotaxas'=>'taxa','fam_id'=>80,'grau'=>'A','obj_pvp2'=>'6.0000','obj_novo2'=>1,'obj_val'=>4,'obj_Supplier_ID'=>0);
class DataObj {
    public $db_data=array(); private $empty=false;
    public function db_open($link,$db,$sql) {
        if (strpos($sql,'SELECT * FROM products_objs WHERE ')===0) {
            historycheck(strpos($sql,'obj_id=33319')!==false && strpos($sql,'obj_type_id=24930')!==false,'Snapshot limitado ao objeto e produto corretos');
            $this->empty=$GLOBALS['missingSource'];$this->db_data=$GLOBALS['snapshot'];return true;
        }
        historycheck($sql==='SELECT Nome FROM logins WHERE ID=7','Identifica utilizador correto');
        $this->empty=false;$this->db_data=array('Nome'=>"Joao d'Agua");return true;
    }
    public function EOF() {return $this->empty;}
    public function db_close() {}
}
function Runquery($link,$db,$sql) {$GLOBALS['savedSql']=$sql;return !$GLOBALS['dbFailure'];}
$before=time();
historycheck(product_stock_history_save(null,24930,33319,3,7),'Grava historico');
preg_match('/INSERT INTO products_objs_logs \((.*?)\) VALUES \((.*)\)$/s',$savedSql,$parts);
$columns=array_map(function($v){return trim($v,'`');},explode(',',$parts[1]));
$values=str_getcsv($parts[2],',',"'",'\\');
historycheck(count($columns)===count($values),'Colunas e valores alinhados');
$entry=array_combine($columns,$values);
foreach (array('obj_iva_txt','obj_pvp2','obj_novo2','obj_val','obj_ecotaxas','fam_id','grau') as $required) historycheck(array_key_exists($required,$entry),'Preenche campo obrigatorio: '.$required);
historycheck($entry['admin_id']==='7' && strpos($savedSql,"Joao d\\'Agua")!==false,'Guarda ID e nome com escape');
historycheck($entry['obj_stock_anterior']==='3' && $entry['obj_stock']==='5','Stock anterior e realmente guardado');
historycheck($entry['obj_val2']==='1' && $entry['source_obj_id']==='33319','Distingue Normal e Revenda pelo objeto original');
historycheck($entry['obj_pvp']==='7.2500' && $entry['fam_id']==='80' && $entry['obj_pvp2']==='6.0000','Snapshot preserva valores reais sem substituir por dados do formulario');
$stamp=DateTimeImmutable::createFromFormat('Y-m-d H:i:s',$entry['i_date'],new DateTimeZone('Europe/Lisbon'));
historycheck($stamp && $stamp->getTimestamp()>=$before && $stamp->getTimestamp()<=time(),'Data de gravacao em Lisboa');
historycheck(strpos($savedSql,'reserva_stocks')===false && strpos($savedSql,'UPDATE products_objs')===false,'Historico nao muda stock nem reservas');
product_stock_history_save(null,24930,33319,null,7);
historycheck(strpos($savedSql,',NULL,')!==false,'Produto novo nao inventa stock anterior');
$dbFailure=true;
try {product_stock_history_save(null,24930,33319,3,7);throw new LogicException('Expected failure');}
catch (RuntimeException $error) {historycheck(strpos($error->getMessage(),'historico de stock nao foi gravado')!==false,'Erro de historico nao e silencioso');}
$dbFailure=false;$missingSource=true;$savedSql=null;
try {product_stock_history_save(null,24930,33319,3,7);throw new LogicException('Expected missing source');}
catch (RuntimeException $error) {historycheck($savedSql===null,'Sem snapshot nao inventa log de sucesso');}
echo "OK: historico de stock, utilizador, data, valores anteriores/gravados, campos obrigatorios e falhas.\n";

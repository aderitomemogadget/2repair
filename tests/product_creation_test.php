<?php
// Executar com PHP 8 e -d short_open_tag=1. Sem acesso a BD ou ficheiros de clientes.
error_reporting(E_ALL & ~E_WARNING & ~E_DEPRECATED & ~E_NOTICE);
session_start();
require dirname(__DIR__).'/adminCP/products/product_submission.php';
require_once dirname(__DIR__).'/adminCP/products/stock_history.php';
$source=file_get_contents(dirname(__DIR__).'/adminCP/products/funcoes.inc.php');
$names=array('InsertNewProd','InsertProdLinguas','products_images_save','products_objs_save',
    'produto_personalizacao2','products_families_save','products_objs_filtros_save','products_acabamentos_save',
    'products_objs_standard','reserva_stock','ChangeProd','ChangeProdLinguas',
    'product_image_preview','product_image_clear_thumbnails');
$tokens=token_get_all($source);
foreach ($tokens as $i=>$token) {
    if (!is_array($token) || $token[0]!==T_FUNCTION) continue;
    $j=$i+1;while (is_array($tokens[$j]) && $tokens[$j][0]===T_WHITESPACE) $j++;
    if (!is_array($tokens[$j]) || !in_array($tokens[$j][1],$names,true)) continue;
    $code='';$depth=0;$opened=false;
    for ($j=$i;$j<count($tokens);$j++) {
        $part=$tokens[$j];$code.=is_array($part)?$part[1]:$part;
        if ($part==='{') {$depth++;$opened=true;}
        if (is_array($part) && in_array($part[0],array(T_CURLY_OPEN,T_DOLLAR_OPEN_CURLY_BRACES),true)) $depth++;
        if ($part==='}' && --$depth===0 && $opened) break;
    }
    eval($code);
}
function check_creation($ok,$msg) {if (!$ok) throw new Exception($msg);}
$DB_host=$DB_user=$DB_pass=$DB_name=$admin_lang='test';$admin_id=1;
$queries=array();$copied=0;$insertCount=0;
function db_opendb_conection(...$args) {return null;}
function db_closedb_conection($link) {}
function str2SQLstr($s) {return "'".addslashes((string)$s)."'";}
function Runquery($link,$db,$sql) {
    $GLOBALS['queries'][]=$sql;
    if (isset($GLOBALS['imageRows']) && preg_match('/DELETE from `products_images`.*Ordem="(\d+)"/i',$sql,$match)) unset($GLOBALS['imageRows'][(int)$match[1]]);
    if (preg_match('/INSERT INTO products\s*\(/i',$sql)) $GLOBALS['insertCount']++;
    return true;
}
function db_get_last_insert_id($link) {return 777;}
function copia_segura($from,$to) {$GLOBALS['copied']++;}
function encontraFamiliasRecursiva_x($id) {return array(80);}
class DataObj {
    public $db_data=array();
    private $hasRow=false;
    function db_open(...$args) {
        $sql=$args[2];$this->hasRow=false;
        if (strpos($sql,'SELECT * FROM products_objs WHERE obj_id=')===0) {
            $this->hasRow=true;$this->db_data=array('obj_stock'=>0,'obj_val2'=>0);
        }
        if (isset($GLOBALS['imageRows']) && strpos($sql,'SELECT img_ext FROM products_images')===0) {
            if (preg_match('/Ordem=\x27(\d+)\x27/',$sql,$match)) $ext=$GLOBALS['imageRows'][(int)$match[1]] ?? null;
            else $ext=reset($GLOBALS['imageRows']);
            if ($ext) {$this->hasRow=true;$this->db_data=array('img_ext'=>$ext);}
        }
        if (!empty($GLOBALS['editingProduct']) && stripos($sql,'Select ee_ext,ue_ext')===0) {
            $this->hasRow=true;$this->db_data=array_fill_keys(array('ee_ext','ue_ext','dt_ext','destaque_ext','destaque2_ext','destaque3_ext','destaque4_ext'),'');
        }
        if (!empty($GLOBALS['editingProduct']) && strpos($sql,'SELECT ID,SEO_img,ICON_img')===0) {
            $this->hasRow=true;$this->db_data=array('ID'=>777,'SEO_img'=>'','ICON_img'=>'');
        }
        return true;
    }
    function EOF() {return !$this->hasRow;}
    function db_close(...$args) {$this->hasRow=false;}
    function db_next() {}
}
$_POST=array();$_FILES=array();
$key=product_submission_issue();
check_creation(product_submission_begin($key)===0,'Primeiro envio autorizado');
try {product_submission_begin($key);throw new Exception('Reenvio pendente autorizado');}
catch (RuntimeException $expected) {}
$reflection=new ReflectionFunction('InsertNewProd');$args=array();
foreach ($reflection->getParameters() as $parameter) {
    $args[]=($parameter->getName()==='Img_peq')
        ? array('name'=>array('foto.jpeg'),'tmp_name'=>array('dummy')) : '';
}
$args[0]=80;
$result=InsertNewProd(...$args);
check_creation($result['prod_id']===777 && $result['res'],'Criacao completa sem listas opcionais');
check_creation($copied===1,'Imagem guardada');
check_creation(count(array_filter($queries,function($q) {return strpos($q,'insert into products_lang')!==false;}))===1,'Criacao chega aos textos apos personalizacao vazia');
check_creation(product_submission_begin($key)===777 && $insertCount===1,'Reenvio devolve o mesmo produto');
// ID persistido logo apos INSERT, antes de qualquer falha em imagens/precos/cache.
$key2=product_submission_issue();product_submission_begin($key2);product_submission_record(778);
check_creation(product_submission_begin($key2)===778,'Falha posterior ao INSERT nao permite outro INSERT');
foreach (array('','invalid',str_repeat('a',48)) as $invalid) {
    try {product_submission_begin($invalid);throw new Exception('Chave invalida aceite');}
    catch (RuntimeException $expected) {}
}
products_objs_filtros_save(777);products_acabamentos_save(777);
products_images_save(777,array());
$key3=product_submission_issue();check_creation(product_submission_begin($key3)===0,'Outro formulario independente');
$_POST=array('obj_val2'=>array(0,1),'obj_stock'=>array(3,3),'obj_preco'=>array(12.90,10.90));
$before=count($queries);InsertNewProd(...$args);
$priceInserts=array_filter(array_slice($queries,$before),function($q) {return preg_match('/INSERT INTO\s+products_objs\s*\(/i',$q);});
check_creation(count($priceInserts)===2,'Preserva gravacao dos dois grupos de precos e stock');
session_write_close();session_start();
check_creation(product_submission_begin($key)===777,'Protecao persiste entre pedidos da mesma sessao');
echo "OK: criacao com imagem e campos opcionais ausentes, textos, reenvios e chaves invalidas.\n";

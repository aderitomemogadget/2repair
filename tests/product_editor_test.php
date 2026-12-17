<?php
require __DIR__.'/product_creation_test.php';
function write_lang($key,$fallback='') {return $fallback;}
function gera_lista_familias(...$args) {}
function gera_lista_marcas2(...$args) {}
function get_produtc_price(...$args) {return array('PVP'=>0,'IVA'=>23);}
function get_product_families(...$args) {return array();}
function get_product_families_Margem_formula(...$args) {return '';}
function get_product_families_Portes_formula(...$args) {return '';}
function getPortesGratuitos(...$args) {return 0;}
function getDadosAdministradorAdmin(...$args) {return '';}
function seo($url) {return $url;}
function portes_extra_prod(...$args) {return null;}
function extensao_garantia_prod(...$args) {return null;}
function servicos_extra_prod(...$args) {return null;}
function multi_portes_prod(...$args) {return null;}
$ID=25186;$aproved=$m_marca=0;$stock=0;$prod_conf=array('tem_tabelas_precos'=>1);
$GLOBALS['CAMPOS_EXTRA']=0;$GLOBALS['carrinho_conf']=array();
$GLOBALS['iva_default']=23;$_GET['ID']=25186;
ob_start();
include dirname(__DIR__).'/adminCP/products/tabs/tab_dados.php';
$html=ob_get_clean();
check_creation(strpos($html,'name="ref"')!==false,'Referencia editavel');
check_creation(strpos($html,'name="obj_stock[]"')!==false,'Tabela de precos visivel');
ob_start();include dirname(__DIR__).'/adminCP/products/tabs/tab_acabamentos.php';$finishes=ob_get_clean();
check_creation(strpos($finishes,'tableacabamentos')!==false || strpos($finishes,'Acabamento')!==false,'Separador sem acabamentos guardados');
$GLOBALS['CAMPOS_EXTRA']=1;
$GLOBALS['carrinho_conf']=array('tem_custos_logisticos'=>1,'tem_extensao_garantia'=>1,'tem_servicos_extra'=>1,'tem_multiportes'=>1);
ob_start();include dirname(__DIR__).'/adminCP/products/tabs/tab_dados.php';$optionalHtml=ob_get_clean();
check_creation(strpos($optionalHtml,'name="ref"')!==false && strpos($optionalHtml,'name="obj_stock[]"')!==false,'Ficha com configuracoes opcionais e listas vazias');
echo "OK: ficha de produto sem dados opcionais.\n";

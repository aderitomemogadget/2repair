<?php
require __DIR__.'/product_creation_test.php';
$fixture=sys_get_temp_dir().'/2repair-remove-'.bin2hex(random_bytes(6));
mkdir($fixture.'/files/products',0777,true);
$site_shell_url=$fixture.'/';$img_path=$fixture.'/files/products/';
$imageRows=array(7=>'jpeg',9=>'png');
try {
    file_put_contents($img_path.'777_7.jpeg','test fixture');
    file_put_contents($img_path.'777_7_small.png','thumbnail');
    file_put_contents($img_path.'777_9.png','keep this other slot');
    $html=product_image_preview(777,7,'jpeg');
    check_creation(strpos($html,'max-height:240px')!==false && strpos($html,'width:100%"')===false,'Preview limitada');
    unlink($img_path.'777_7.jpeg');
    $html=product_image_preview(777,7,'jpeg');
    check_creation(strpos($html,'<img')===false && strpos($html,'já não existe')!==false,'Ficheiro em falta nao mostra imagem partida');
    // Slot 7, sem uploads: count(names) nao podia determinar o ultimo indice.
    products_images_save(777,array(),array(7=>1),array(7=>1));
    check_creation(!isset($imageRows[7]) && isset($imageRows[9]),'Remove apenas o registo selecionado mesmo sem ficheiro');
    check_creation(!file_exists($img_path.'777_7_small.png') && file_exists($img_path.'777_9.png'),'Limpa miniaturas apenas da imagem removida');
    products_images_save(777,array(),array(7=>1),array(7=>1));
    check_creation(isset($imageRows[9]),'Repetir remocao nao afeta outras imagens');
    file_put_contents($img_path.'777_9_prod.png','thumbnail');
    products_images_save(777,array('name'=>array(9=>'')),array(9=>1),array(9=>1));
    check_creation(!$imageRows && !file_exists($img_path.'777_9.png') && !file_exists($img_path.'777_9_prod.png'),'Remove original e miniatura em indice nao consecutivo');
    check_creation(strpos(end($queries),'img_ext=""')!==false,'Limpa imagem principal quando nao restam imagens');
    echo "OK: preview limitada, ficheiro ausente, remocao sem upload, indices com intervalos e miniaturas.\n";
} finally {
    foreach (glob($img_path.'*') as $file) unlink($file);
    rmdir($img_path);rmdir($fixture.'/files');rmdir($fixture);
}

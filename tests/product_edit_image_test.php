<?php
require __DIR__.'/product_creation_test.php';
$editingProduct=true;$_POST=array();$_FILES=array();
$img_path=sys_get_temp_dir().'/';
function del_produtc_info(...$args) {}
$reflection=new ReflectionFunction('ChangeProd');$args=array();
foreach ($reflection->getParameters() as $parameter) {
    $args[]=($parameter->getName()==='Img_peq')
        ? array('name'=>array('foto.jpeg'),'tmp_name'=>array('dummy'))
        : ($parameter->getName()==='Download_peq' ? array('name'=>'','temp'=>'') : '');
}
$args[0]=777;$args[1]=80;
$before=$copied;$result=ChangeProd(...$args);
check_creation($result===true && $copied===$before+1,'Editar produto com imagem JPEG termina gravacao');
echo "OK: edicao com imagem.\n";

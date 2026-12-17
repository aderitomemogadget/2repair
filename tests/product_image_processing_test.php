<?php
require dirname(__DIR__).'/core/gd.php';
if (!extension_loaded('gd')) throw new RuntimeException('Este teste requer GD.');
$dir=sys_get_temp_dir().'/2repair-image-test-'.bin2hex(random_bytes(6));
mkdir($dir);$site_shell_url=$dir.'/';
try {
    $image=imagecreatetruecolor(160,120);
    imagefill($image,0,0,imagecolorallocate($image,230,230,230));
    imagejpeg($image,$dir.'/source.jpeg');
    imagepng($image,$dir.'/source.png');
    $mark=imagecreatetruecolor(30,10);
    imagepng($mark,$dir.'/mark.png');
    foreach (array('jpeg','png') as $ext) {
        geraimagens('source.'.$ext,'thumb-'.$ext.'.png',80,60,array(),0,0,array('ativo'=>1,'imagem'=>'mark.png'));
        $size=getimagesize($dir.'/thumb-'.$ext.'.png');
        if (!$size || $size[0]!==80 || $size[1]!==60) throw new Exception('Miniatura invalida: '.$ext);
        $decoded=imagecreatefromstring(file_get_contents($dir.'/thumb-'.$ext.'.png'));
        $center=imagecolorsforindex($decoded,imagecolorat($decoded,40,30));
        if ($center['red']>20) throw new Exception('Marca de agua nao foi aplicada: '.$ext);
    }
    $tiny=imagecreatetruecolor(1,1);imagepng($tiny,$dir.'/tiny.png');
    WatermarkImage($dir.'/tiny.png','mark.png');
    if (getimagesize($dir.'/tiny.png')[0]!==1) throw new Exception('Imagem pequena invalida');
    $hash=hash_file('sha256',$dir.'/source.png');
    WatermarkImage($dir.'/source.png','missing.png');
    file_put_contents($dir.'/invalid.png','invalid image');
    WatermarkImage($dir.'/source.png','invalid.png');
    if (hash_file('sha256',$dir.'/source.png')!==$hash) throw new Exception('Marca invalida alterou original');
    $transparent=imagecreatetruecolor(160,120);
    imagealphablending($transparent,false);
    imagefill($transparent,0,0,imagecolorallocatealpha($transparent,0,0,0,127));
    imagesavealpha($transparent,true);imagepng($transparent,$dir.'/transparent.png');
    WatermarkImage($dir.'/transparent.png','mark.png');
    $decoded=imagecreatefrompng($dir.'/transparent.png');
    $corner=imagecolorsforindex($decoded,imagecolorat($decoded,0,0));
    if ($corner['alpha']!==127) throw new Exception('Perda de transparencia');
    echo "OK: miniaturas JPEG e PNG com marca de agua real em GD.\n";
} finally {
    foreach (glob($dir.'/*') as $fixture) unlink($fixture);
    rmdir($dir);
}

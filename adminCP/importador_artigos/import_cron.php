<?php
ini_set('max_execution_time','0');
ini_set('memory_limit','-1');
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(-1);

$path = dirname( __FILE__ ) . '/../../core/';
require_once $path . 'core_files.php';
require_once dirname( __FILE__ ) . '/funcoes.inc.php';

global $site_shell_url;
$arr_ficheiros=array();


$i=0;
//foreach (glob("/home/rolisa/importar_done/artigos_*.pt",GLOB_NOSORT) as $filename)
foreach (glob("/home/rolisa/importar/artigos_*.pt",GLOB_NOSORT) as $filename)
{
    $arr_ficheiros[$i] = $filename;
    $i++;
}

echo "total de produtos: $i\n";


$t=$i;

$i=0;
while($i<$t)
{
    $ficheiro = $arr_ficheiros[$i];
    if(substr_count($ficheiro,'.pt'))
    {
        $op=1;
        if($op==1)
        {
            global $DB_host,$DB_user,$DB_pass,$DB_name,$site_shell_url,$site_http_url;
            $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
            $rs = new DataObj; $rs2 = new DataObj; $rs3 = new DataObj; $rs4 = new DataObj;
            echo "## IMPORTAÇÃO INICIADA ##\n";
            echo "\n\n";
            
            $Existe=0;
            $N_Existe=0;
            $variante_id = 0;
            $variante_nome = '';
            $ID_ORG = 0;
            $ID_Marca = 0;
            $last_ref='';

            $sql = "UPDATE products set FLAG=0";
            $res=Runquery($db_link,$DB_name,$sql);

            $Separador='|';

            $fp2 = fopen($ficheiro, "r");
            $fim=0;
            while(!$fim)
            {
                $linha = fgetcsv($fp2, '',$Separador);
                if($linha != '')
                {
                    $Ref                     = $linha[0];
                    $Designacao              = $linha[1];
                    $Unidade1                = $linha[2];
                    $Unidade2                = $linha[3];
                    $Filtro1                 = $linha[4];//codigo do desconto
                    $Tipo_ID                 = $linha[5];
                    $Familia_ID              = $linha[6];
                    $SubFamilia_ID           = $linha[7];
                    $Descricao               = $linha[8];
                    $Filtro2                 = $linha[9];//Dimensoes descritivo 45X52X40|45|52|40|0.164
                    $Filtro3                 = $linha[10];//Dimensoes 1
                    $Filtro4                 = $linha[11];//Dimensoes 2
                    $Filtro5                 = $linha[12];//Dimensoes 3
                    $Filtro6                 = $linha[13];//Peso
                    $PVP                     = $linha[14];//PVP
                    $IMG                     = $linha[15];//IMG
                    $PDF                     = $linha[16];//PDF
                    $UnidMedida              = $linha[17];//unidade de medida
                    $Valor                   = $linha[18];//Valor da unidade de medida
                    cria_atualiza_produtos($Ref,$Designacao,$Unidade1,$Unidade2,$Filtro1,$Tipo_ID,$Familia_ID,$SubFamilia_ID,$Descricao,$Filtro2,$Filtro3,$Filtro4,$Filtro5,$Filtro6,$PVP,$IMG,$PDF,$UnidMedida,$Valor);
                }
                else $fim=1;
            }


            fclose($fp2);

            echo "Existem = $Existe \n";
            echo "Não Existem = $N_Existe \n";
            echo "\n\n";
            echo "## IMPORTAÇÃO TERMINADA ##\n";

            if(copy($ficheiro, str_replace('/importar/', '/importar_done/',$ficheiro)))
            {
                unlink($ficheiro);
            }

            //$sql = "DELETE FROM products WHERE Flag=0";
            //$res=Runquery($db_link,$DB_name,$sql);
        }
    }

    $i++;
}
?>
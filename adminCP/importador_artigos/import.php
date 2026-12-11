<?php
    require_once('settings.inc.php');
    require_once('../layout/header.inc.php');
    require_once('../layout/body.inc.php');
    require_once '../products/filtros/funcoes.inc.php';

    ini_set('display_errors',1);
    ini_set('display_startup_errors',1);
    error_reporting(0);


?>
<table class="t3" align="center" border="0" cellpadding="0" cellspacing="0">
    <tr>
        <td valign="top" align="left"><?php require_once('../layout/menus.inc.php'); ?>
            <table class="p1" width="100%" border="0" cellspacing="0" cellpadding="0">
                <tr><td style="color:#FFF" align="center"><h3>Importa&ccedil;&atilde;o de ARTIGOS</h3></td></tr>
            </table>
            <form name="form1" method="post" action="import_trata.php" enctype="multipart/form-data">
                <table width="100%" border="0" cellpadding="5" cellspacing="0" style="background-color:#FFF">
                <tr>
                    <td colspan="2" style="padding:0 10px;font-size: 16px;color: blue" align="left">

                        <table style="background-color:#FFF;font-size:10px" width="100%" cellspacing="0" cellpadding="0" border="0">
                        <tbody><tr><td colspan="2" height="25" align="center"><b>ESTRUTURA DO FICHEIRO</b></td></tr>
                        <tr>
                            <td colspan="2" style="padding:0 10px;" align="center">
                                <table width="100%" cellspacing="0" cellpadding="5" border="1">
                                    <tbody>
                                    <tr>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Codigo</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Descricao</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Un.Medida</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Descricao UM</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Cod.AcessoRapido</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Tipo</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Familia</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">SubFamilia</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Descontinuado</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Descricao2</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Dimensao1</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Dimensao2</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Dimensao3</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">Peso</td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                        <td style="font-weight: bold; padding: 5px;" align="center">x...x</td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center">Obrigatório</td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                        <td style="font-weight: bold; color: rgb(255, 0, 0); padding: 5px;" align="center"></td>
                                    </tr>
                                </tbody></table>
                            </td>
                        </tr>                    
                        <tr>
                            <td style="padding:10px" width="120" align="left"><input type="file" name="import_file"></td>
                            <td style="padding:10px" valign="top" align="left"><input type="submit" class="botao" value="Importar XLSX ou DAT"></td>
                        </tr>
                        </tbody>
                        </table>

                            <?php
                            $ficheiro=$_GET['f'];
                            if(substr_count($ficheiro,'xlsx'))
                            {
                                $ficheiro=str_replace('.xlsx','',$ficheiro);
                                $ficheiro=$site_shell_url.'files/tmp/artigos/'.$ficheiro.'.xlsx';
                                if($op==1)
                                {
                                    require('php-excel-reader/excel_reader2.php');
                                    require('SpreadsheetReader.php');
                                    $Reader = new SpreadsheetReader($ficheiro);
                                    $Sheets = $Reader -> Sheets();
                                    // Vou buscar sempre a primeira folha
                                    $Reader -> ChangeSheet(0);

                                    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_shell_url,$site_http_url;
                                    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
                                    $rs = new DataObj; $rs2 = new DataObj; $rs3 = new DataObj; $rs4 = new DataObj;
                                    echo "## IMPORTAÇÃO INICIADA ##\n";
                                    echo "\n\n";
                                    $i=0;
                                    $Existe=0;
                                    $N_Existe=0;
                                    $variante_id = 0;
                                    $variante_nome = '';
                                    $ID_ORG = 0;
                                    $ID_Marca = 0;
                                    $last_ref='';

                                    $sql = "UPDATE products set Flag=0";
                                    $res=Runquery($db_link,$DB_name,$sql);


                                    foreach ($Reader as $Row => $linha)
                                    {
                                        echo "<hr>";
                                        if($i==0)
                                        {
                                            $j=0;
                                            $pos=15;
                                            $fim=0;
                                            $filtro_cabecalhos=array();
                                            while(!$fim)
                                            {
                                                if(trim($linha[$pos]) != '')
                                                {
                                                    $filtro_cabecalhos[$j]=trim($linha[$pos]);
                                                    $pos++;
                                                    $j++;
                                                }
                                                else $fim=1;
                                            }
                                        }
                                        if($i>0)
                                        {
                                            $Marca                   = $linha[0];
                                            $Categoria               = $linha[1];
                                            $SubCategoria            = $linha[2];
                                            $Ref                     = $linha[3];
                                            $Designacao              = $linha[4];
                                            $Texto_longo             = $linha[5];
                                            $PVP                     = $linha[6];
                                            $PVP2                    = $linha[7];
                                            $Dias                    = $linha[8];
                                            $Qtd                     = $linha[9];
                                            $EAN                     = $linha[10];
                                            $imagem1                 = $linha[11];
                                            $imagem2                 = $linha[12];
                                            $imagem3                 = $linha[13];

                                            $Qtd                     = 999999;
                                            //Limpar as referencias a primeira vez
                                            $sql = "SELECT ID,Aproved FROM products WHERE Ref = '$Ref'";
                                            $rs->db_open($db_link,$DB_name,$sql);
                                            if(!$rs->EOF())
                                            {
                                            	echo "> Encontrou ";
                                                $prod_id = $rs->db_data['ID'];
                                                $aproved = $rs->db_data['Aproved'];
                                                $Existe++;

                                                $sql = "SELECT * FROM brands_lang WHERE Nome = '$Marca'";
                                                $rs2->db_open($db_link,$DB_name,$sql);
                                                if(!$rs2->EOF())
                                                {
                                                    $ID_Marca = $rs2->db_data['ID_PAI'];
                                                }
                                                else
                                                {
                                                    $sql = "INSERT INTO brands (Visivel) values ('1')";
                                                    $res=Runquery($db_link,$DB_name,$sql);
                                                    $ID_Marca=db_get_last_insert_id($db_link);

                                                    $sql = "INSERT INTO brands_lang (ID_PAI,Nome,Lang) values ('$ID_Marca','$Marca','pt')";
                                                    $res=Runquery($db_link,$DB_name,$sql);

                                                }
                                                $rs2->db_close();                                        


                                                $sql = "UPDATE products set Aproved=1,Carrinho=1,Flag=1,produto_standard=1,Ref_Ean='$EAN',ID_Marca='$ID_Marca' WHERE ID = $prod_id";
                                                $res=Runquery($db_link,$DB_name,$sql);

                                                $sql = "UPDATE products_lang set Texto1='$Texto_longo' WHERE ID_PAI = $prod_id";
                                                $res=Runquery($db_link,$DB_name,$sql);

                                            }
                                            else
                                            {
                                                echo "> Não Encontrou";
                                                $sql = "SELECT * FROM products_families_lang WHERE Cabecalho = '$SubCategoria'";
                                                $rs2->db_open($db_link,$DB_name,$sql);
                                                if(!$rs2->EOF())
                                                {
                                                    $ID_ORG = $rs2->db_data['ID_PAI'];
                                                    $sql = "INSERT INTO products (ID_ORG,Ref,Aproved,Ref_Ean) values ('$ID_ORG','$Ref','1','$EAN')";
                                                    $res=Runquery($db_link,$DB_name,$sql);
                                                    $prod_id=db_get_last_insert_id($db_link);

                                                    $sql = "INSERT INTO products_lang (ID_PAI,Cabecalho,Texto1,Lang) values ('$prod_id','$Designacao','$Texto_longo','pt')";
                                                    $res=Runquery($db_link,$DB_name,$sql);

                                                    if($PVP2<$PVP && $PVP2>0)$sql = "INSERT INTO products_objs (obj_promo_ativo,obj_type_id,obj_iva,obj_stock,obj_pvp,obj_promo) values ('1','$prod_id','23','$Qtd','$PVP','$PVP2')";
                                                    else $sql = "INSERT INTO products_objs (obj_type_id,obj_iva,obj_stock,obj_pvp,obj_promo) values ('$prod_id','23','$Qtd','$PVP','$PVP2')";

                                                    $res=Runquery($db_link,$DB_name,$sql);

                                                    $sql = "INSERT INTO products_families_obj (ID_PROD,ID_ORG) values ('$prod_id','$ID_ORG')";
                                                    $res=Runquery($db_link,$DB_name,$sql);

                                                }
                                                $rs2->db_close();
                                            } 
                                            $rs->db_close();


                                            if($Ref != $last_ref)
                                            {
                                            	$last_ref=$Ref;
                                            	$sql = "DELETE FROM filters_products WHERE prod_id = $prod_id";
                                                $res=Runquery($db_link,$DB_name,$sql);

                                                //Atualiza o preço com o que vem na primeira linha:
                                                $sql = "SELECT * FROM products_objs WHERE obj_type_id = '$prod_id'";
                                                $rs2->db_open($db_link,$DB_name,$sql);
                                                if(!$rs2->EOF())
                                                {
                                                    $obj_type_id=$rs2->db_data['obj_id'];
                                                    if($PVP2<$PVP && $PVP2>0)$sql = "UPDATE products_objs set obj_type='products',obj_iva='23',obj_ativo='1',obj_promo_ativo='1',obj_val='1', obj_stock='$Qtd',obj_pvp='$PVP',obj_promo='$PVP2' WHERE obj_type_id = $prod_id";
                                                    else $sql = "UPDATE products_objs set obj_type='products',obj_iva='23',obj_ativo='1',obj_promo_ativo='0',obj_val='1', obj_stock='$Qtd',obj_pvp='$PVP',obj_promo='0' WHERE obj_type_id = $prod_id";
                                                    $res=Runquery($db_link,$DB_name,$sql);
                                                }
                                                else
                                                {
                                                    $sql = "INSERT INTO products_objs (obj_type_id,obj_iva,obj_stock,obj_pvp,obj_promo) values ('$prod_id','23','$Qtd','$PVP','$PVP2')";
                                                    $res=Runquery($db_link,$DB_name,$sql);
                                                    $obj_type_id=db_get_last_insert_id($db_link);
                                                }



                                                echo $sql = "SELECT * FROM products_objs_lang WHERE ID_PAI = '$obj_type_id'";
                                                $rs2->db_open($db_link,$DB_name,$sql);
                                                if(!$rs2->EOF())
                                                {
                                                }
                                                else
                                                {
                                                    echo $sql = "INSERT INTO products_objs_lang (ID_PAI,Lang) values ('$obj_type_id','pt')";
                                                    $res=Runquery($db_link,$DB_name,$sql);
                                                }



                                            }
                                            //
                                            //Depois começam o filtros
                                            $fim=0;
                                            $pos=15;
                                            $j=0;
                                            $filtro=array();
                                            while(!$fim)
                                            {
                                                $filtro[$j]=trim($linha[$pos]);
                                                $pos++;
                                                $j++;

                                                if($pos>19)$fim=1;
                                            }
                                            echo "Ref: $Ref <br>";
                                            if($prod_id>0)
                                            {
                                                atualiza_artigo_filtro($prod_id,$Qtd,$Qtd2,$PVP,$PVP2,$Dias,$filtro_cabecalhos,$filtro);
                                            }
                                        }
                                        $i++;
                                    }
                                    echo "Existem = $Existe \n";
                                    echo "Não Existem = $N_Existe \n";
                                    echo "\n\n";
                                    echo "## IMPORTAÇÃO TERMINADA ##\n";

                                    //$sql = "DELETE FROM products WHERE Flag=0";
                                    //$res=Runquery($db_link,$DB_name,$sql);
                                }

                                if($op==2)
                                {
                                    unlink($ficheiro);
                                }
                            }

                            if(substr_count($ficheiro,'dat'))
                            {
                                $ficheiro=str_replace('.dat','',$ficheiro);
                                $ficheiro=$site_shell_url.'files/tmp/artigos/'.$ficheiro.'.dat';
                                if($op==1)
                                {
                                    global $DB_host,$DB_user,$DB_pass,$DB_name,$site_shell_url,$site_http_url;
                                    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
                                    $rs = new DataObj; $rs2 = new DataObj; $rs3 = new DataObj; $rs4 = new DataObj;
                                    echo "## IMPORTAÇÃO INICIADA ##\n";
                                    echo "\n\n";
                                    $i=0;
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
                                            $Filtro1                 = $linha[4];
                                            $Tipo_ID                 = $linha[5];
                                            $Familia_ID              = $linha[6];
                                            $SubFamilia_ID           = $linha[7];
                                            $Descricao               = $linha[8];
                                            $Filtro2                 = $linha[9];//Dimensoes
                                            $Filtro3                 = $linha[10];//Dimensoes
                                            $Filtro4                 = $linha[11];//Dimensoes
                                            $Filtro5                 = $linha[12];//Dimensoes
                                            $Filtro6                 = $linha[13];//Dimensoes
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

                                    //$sql = "DELETE FROM products WHERE Flag=0";
                                    //$res=Runquery($db_link,$DB_name,$sql);
                                }
                                if($op==2)
                                {
                                    unlink($ficheiro);
                                }
                            }

                            ?>
                            <table border="1" cellspacing="0" cellpadding="5" style="border-color:#ccc;margin-top:50px">
                            <tr>
                                <td align="left" style="font-weight:bold; background-color: #FFF; color: black; font-size: 16px"><?php
                                // FICHEIROS XLSX QUE SERÃO PARA IMPORTAR
                                foreach (glob($GLOBALS['site_shell_url']."files/tmp/artigos/*.xlsx") as $filename)
                                {
                                    $filename=str_replace($GLOBALS['site_shell_url']."files/tmp/artigos/",'',$filename);
                                    $arr_loks[] = $filename;
                                    echo '<a style="font-size:16px" href="'.$GLOBALS['site_http_url'].'files/tmp/artigos/'.$filename.'" target="_new">'.$filename.'</a><br><br>';
                                    echo '<a style="font-size:16px" href="import.php?op=1&f='.$filename.'"> » Atualizar site </a><br><br>';
                                    echo '<a style="font-size:16px" href="import.php?op=2&f='.$filename.'"> » Remover ficheiro </a><br><br>';
                                    echo '<br>';
                                }

                                foreach (glob($GLOBALS['site_shell_url']."files/tmp/artigos/*.dat") as $filename)
                                {
                                    $filename=str_replace($GLOBALS['site_shell_url']."files/tmp/artigos/",'',$filename);
                                    $arr_loks[] = $filename;
                                    echo '<a style="font-size:16px" href="'.$GLOBALS['site_http_url'].'files/tmp/artigos/'.$filename.'" target="_new">'.$filename.'</a><br><br>';
                                    echo '<a style="font-size:16px" href="import.php?op=1&f='.$filename.'"> » Atualizar site </a><br><br>';
                                    echo '<a style="font-size:16px" href="import.php?op=2&f='.$filename.'"> » Remover ficheiro </a><br><br>';
                                    echo '<br>';
                                }
                                ?>
                                </td>
                            </tr>
                            </table>

                            <hr/>
                        </td>
                    </tr>
                </table>
            </form>
        </td>
    </tr>
</table>

<?php require_once('../layout/bottom.inc.php');

?>
<table width="100%" cellpadding="0" cellspacing="0" border="0">
    <input type="hidden" name="bloco_lang" id="bloco_lang" class="form-control" value="<?php echo $GLOBALS['admin_lang']?>" style="width:50px"/>
    <tr><td colspan="2">&nbsp;</td></tr>

    
    <tr>
        <td align="left">Familia:</td>
        <td align="left">
            <table width="100%" cellpadding=0 cellspacing=0 border=0 >
                <tr>
                    <td style="font-weight:bold">
                        <?php echo gera_lista_familias($familia_id);?>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr><td style="border-bottom:#c0c0c0 1px solid" colspan="2">&nbsp;</td></tr>
    <tr><td colspan="2">&nbsp;</td></tr>
    <tr>
        <td align="left" width="150">Produtos:</td>
        <td align="left">
            <table cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td width="45">
                        <label class="label_check" for="pers_prods">
                            <input type="checkbox" name="pers_prods" id="pers_prods" value="1" <?php if($pers_prods==1){ echo 'checked="checked"';} ?> />
                        </label>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr><td style="border-bottom:#c0c0c0 1px solid" colspan="2">&nbsp;</td></tr>
    <tr><td colspan="2">&nbsp;</td></tr>
</table>

<div id="productTable">
    <?php
        global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang,$ID;
        $db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
        $rs_1=new DataObj;
        $rs=new DataObj;

        if($familia_id == 0) $familia_id='';

        if($pers_prods == 1){
            // $sql_1 = "SELECT products.ID FROM products INNER JOIN products_families_obj ON products.ID=products_families_obj.ID_PROD WHERE products_families_obj.ID_ORG=".$familia_id;
            $sql_1 = "SELECT * FROM extensao_garantia_products WHERE FAMILIA = ".$familia_id;
            // echo '<pre>'.$sql_1.'</pre>';
            $rs_1->db_open($db_link,$DB_name,$sql_1);
            $total=$rs_1->db_rows;
            $rs_1->db_close();

            $porpagina=20;
            $n_pags=ceil($total / $porpagina); // n de paginas
            if(!isset($_GET['pagina'])) $pagina='1';
            else $pagina=$_GET['pagina'];
            $inicio=$pagina - 1;
            $inicio=$inicio * $porpagina;
            $sql=$sql_1." LIMIT $inicio,$porpagina";
            // echo $sql2;
            $rs->db_open($db_link,$DB_name,$sql);

            if($n_pags > 1){
                $paginacao='<div class="btn-group">';
                $p_seo = 'pagina.php?garantia_id='.$_GET['garantia_id'].'&tab='.$_GET['ID'].'';
                if($pagina > 6)
                {
                    if(substr_count($p_seo,'?')) $ash='&pagina=1';	else $ash='&pagina=1';
                    $pgn='onclick=window.open("'.$p_seo.$ash.'","_self")';
                    $paginacao .= '<button type="button" class="btn btn-white" '.$pgn.'>1...</button>';
                }
                for($pi=($pagina - 6); $pi < ($pagina + 7); $pi++)
                {
                    if(substr_count($p_seo,'?')) $ash='&pagina='.$pi;	else $ash='?pagina='.$pi;
                    $png = 'onclick="a(\''.$familia_id.'\', \''.$ash.'\')"';
                    $paginacao .= ($pi >= 1 && $pi <= $n_pags) ? $pagina == $pi ? '<button type="button" class="btn btn-white active" '.$pgn.'>'.sprintf(($pi)).'</button>' : '<button type="button" class="btn btn-white" '.$pgn.'>'.sprintf($pi).'</button>' :'';
                }
                if($n_pags!=$pagina)
                {
                    if(substr_count($p_seo,'?')) $ash='&pagina='.$n_pags;	else $ash='?pagina='.$n_pags;
                    $pgn='onclick=window.open("'.$p_seo.$ash.'","_self")';
                    $paginacao .= '<button type="button" class="btn btn-white" '.$pgn.'>'.sprintf($n_pags).'</button>';
                }
                $paginacao .= '</div>';
            }
            // echo '<pre>'.$sql.'</pre>';
            if(!$rs->EOF()){
                ?>
                <table class="new_quadros" width="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                    <tbody>
                        <tr>
                            <td>
                                <table class="titulo_janela" width="100%" height="30px" cellspacing="0" cellpadding="5" border="0">
                                    <tbody>
                                        <tr>
                                            <td width="5px" style="padding: 5px;">&nbsp;</td>
                                            <td class="branco" style="padding: 5px;">Produtos Associados</td>
                                            <td style="padding: 5px;">
                                                <input class="form-control" name="pesquisa2" type="text" style="width: 200px;float: right;">
                                            </td>
                                            <td width="50px" style="padding: 5px;">
                                                <input value=" OK " class="btn btn-primary" type="submit">
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <table class="table table-bordered table-hover table-striped table-td-valign-middle grid" width="100%" cellpadding="0" cellspacing="0" border="0">
                                    <tbody>
                                        <tr>
                                            <td class="preto" width="29" align="center" title="Visivel" style="padding: 2px;"><img alt="produtos activos" src="./img/ok.png" border="0" align="absmiddle"></td>
                                            <td class="preto" width="29" align="center" title="Listar produtos com foto" style="padding: 2px;">Foto</td>
                                            <td class="preto" width="50" align="center" style="padding: 2px;">ID</td>
                                            <td class="preto" width="80" align="center" style="padding: 2px;">REF</td>
                                            <td class="preto" width="100" align="center" style="padding: 2px;">MARCA</td>
                                            <td class="preto" width="200px" align="center" style="padding: 2px;">FAMILIA</td>
                                            <td class="preto" style="padding: 2px;" align="center">DESIGNAÇÃO</td>
                                            <td class="preto" style="padding: 2px;" align="center">SUPPLIER</td>
                                            <td class="preto" style="padding: 2px;" align="center">PREÇO SITE</td>
                                            <td class="preto" style="padding: 2px;" align="center">STOCK</td>
                                        </tr>
                                        <?php

                                        while(!$rs->EOF()){
                                            // $id_prod = $rs->db_data["ID"];
                                            $id_prod = $rs->db_data["PROD_ID"];
                                            
                                            $rs2 = new DataObj;
                                            $sql2 = "   SELECT p.ID AS ID, p.ID_ORG, p.REF AS Ref, p.ID_Marca AS Marca, pl.Cabecalho AS Nome, pfl.Cabecalho AS familia, po.obj_Supplier_ID, po.obj_pvp, po.obj_stock, p.Aproved, p.Sync
                                                        FROM products p
                                                        INNER JOIN products_objs po ON p.ID = po.obj_type_id
                                                        INNER JOIN products_lang pl ON p.ID = pl.ID_PAI
                                                        INNER JOIN products_families pf ON p.ID_ORG = pf.ID
                                                        INNER JOIN products_families_lang pfl ON pf.ID = pfl.ID_PAI
                                                        WHERE p.ID=".$id_prod;
                                            $rs2->db_open($db_link,$DB_name,$sql2);

                                            if(!$rs2->EOF()){
                                                $id_prod = $rs2->db_data["ID"];
                                                $ref = $rs2->db_data["Ref"];
                                                $marca = $rs2->db_data["Marca"];
                                                $familia = $rs2->db_data["familia"];
                                                $designacao = $rs2->db_data["Nome"];
                                                $suplier = $rs2->db_data["obj_Supplier_ID"];
                                                $preco = $rs2->db_data["obj_pvp"];
                                                $stock = $rs2->db_data["obj_stock"];

                                                $aproved = $rs2->db_data["Aproved"];
                                                $sync = $rs2->db_data["Sync"];

                                                $marca = get_brand_name($marca);

                                                if(file_exists('../../files/products/'.$rs2->db_data["ID"].'_1_small.png')) $prod_img = '../../files/products/'.$rs2->db_data["ID"].'_1_small.png';
                                                elseif(file_exists('../../files/products/'.$rs2->db_data["ID"].'_1.jpg')) $prod_img = '../../files/products/'.$rs2->db_data["ID"].'_1.jpg';
                                                elseif(file_exists('../../files/products/'.$rs2->db_data["ID"].'_1.png')) $prod_img = '../../files/products/'.$rs2->db_data["ID"].'_1.png';
                                                elseif(file_exists('../../files/products/'.$rs2->db_data["ID"].'_0_small.jpg')) $prod_img = '../../files/products/'.$rs2->db_data["ID"].'_0_small.jpg';
                                                elseif(file_exists('../../files/products/'.$rs2->db_data["ID"].'_0.jpg')) $prod_img = '../../files/products/'.$rs2->db_data["ID"].'_0.jpg';
                                                elseif(file_exists('../../files/products/'.$rs2->db_data["ID"].'_0.png')) $prod_img = '../../files/products/'.$rs2->db_data["ID"].'_0.png';
                                                
                                                ?>
                                                <tr>
                                                    <td width="29" align="center"><? if($aproved) echo "<img src='img/ok.png' border='0' align='absmiddle' title='Produto Activo' />"; else echo "-"; ?></td>
                                                    <td class="preto"><img style="max-width:50px" src="<? echo$prod_img; ?>" border="0" alt=""></td>
                                                    <td class="preto" align="center"><? echo $id_prod; ?></td>
                                                    <td class="preto" align="center"><? echo $ref; ?></td>
                                                    <td class="preto" align="center"><? echo $marca; ?></td>
                                                    <td class="preto" align="center"><? echo $familia; ?></td>
                                                    <td class="preto" align="center"><? echo $designacao; ?></td>
                                                    <td class="preto" align="center" ><? echo(($sync == 1) ? strtoupper(PROJETO) : $GLOBALS['Suppliers_nomes'][$suplier]); ?>></td>
                                                    <td class="preto" align="center"><? echo $preco; ?></td>
                                                    <td class="preto" align="center"><? echo $stock; ?></td>
                                                </tr>
                                                <?
                                            }
                                            $rs->db_next();
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
            
                <?
            }
            $rs->db_close();

        }

    ?>
</div>

<script>
    function a($selectedFamilia,$pag){
        $.ajax({
            type: 'GET',
            url: 'ajax/get_products.php',
            data: { familia_id: $selectedFamilia, pagina: $pag },
            success: function (response) {
                $('#productTable').html(response);
            }
        });
    }
</script>


<script>
// $(document).ready(function () {
//     $('#familia_id').change(function () {
//         var selectedFamilia = $(this).val();
        
//         $.ajax({
//             type: 'GET',
//             url: 'ajax/get_products.php',
//             data: { familia_id: selectedFamilia },
//             success: function (response) {
//                 $('#productTable').html(response);
//             }
//         });
//     });
// });
</script>
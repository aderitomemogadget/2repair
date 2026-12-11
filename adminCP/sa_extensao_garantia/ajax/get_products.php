<?php

// require_once "../settings.inc.php";
header('Content-Type: text/html; charset=utf-8');
$path = '../../../core/';
require_once $path . 'core_files.php';
require_once $path . 'admin_globals.php';
require_once '../funcoes.inc.php';
require_once '../funcoes_avancada.inc.php';

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    if (isset($_GET['action']) && $_GET['action'] == 'grava') {
        die('1');
        $serializedFormData = $_GET['dtform'];
        parse_str($serializedFormData, $formData);
        $checked_prods = [];
        foreach ($formData as $key => $value) {
            if (strpos($key, 'chk_') === 0 && $value === 'on') {
                $id_prod = substr($key, 4);
                $checked_prods[] = $id_prod;
            }
        }

        $rs_f = new DataObj;
        foreach ($checked_prods as $str_id) {
            $sql_f = "SELECT * FROM extensao_garantia_products WHERE PROD_ID=$str_id";
            $rs_f->db_open($db_link, $DB_name, $sql_f);

            $garantia_id = $_GET['garantia_id'];
            $familia_id = $_GET['FAMILIA'];

            if (!$rs_f->EOF()) {
                $sql_f2 = "UPDATE extensao_garantia_products SET PROD_ID=$str_id WHERE PROD_ID=$str_id";
            } else {
                $sql_f2 = "INSERT INTO extensao_garantia_products (promo_id, PROD_ID, FAMILIA) VALUES ($garantia_id, $str_id, $familia_id)";
            }
            $res = Runquery($db_link, $DB_name, $sql_f2);

            if (!$res) {
                echo db_error($db_link) . $sql_f2 . "<br>";
            }
        }
    }
}


try {
    $familia_id = isset($_GET['familia_id']) ? intval($_GET['familia_id']) : 0;

    if($familia_id > 0){
        global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang,$ID;
        $db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
        $rs_1=new DataObj;
        $rs=new DataObj;

        if($familia_id == 0) $familia_id='';

        $sql_1 = "SELECT products.ID FROM products INNER JOIN products_families_obj ON products.ID=products_families_obj.ID_PROD WHERE products_families_obj.ID_ORG=".$familia_id;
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
                $ash='1';
                $png = 'onclick="a(\''.$familia_id.'\', \''.$ash.'\')"';
                $paginacao .= '<button type="button" class="btn btn-white" onclick="a(\''.$familia_id.'\', \''.$ash.'\')">1...</button>';
            }
            for($pi=($pagina - 6); $pi < ($pagina + 7); $pi++)
            {
                $ash= $pi;
                $png = 'onclick="a(\''.$familia_id.'\', \''.$ash.'\')"';
                $paginacao .= ($pi >= 1 && $pi <= $n_pags) ? $pagina == $pi ? '<button type="button" class="btn btn-white active" onclick="a(\''.$familia_id.'\', \''.$ash.'\')">'.sprintf(($pi)).'</button>' : '<button type="button" class="btn btn-white" onclick="a(\''.$familia_id.'\', \''.$ash.'\')">'.sprintf($pi).'</button>' :'';
            }
            if($n_pags!=$pagina)
            {
                $ash=$n_pags;
                $png = 'onclick="a(\''.$familia_id.'\', \''.$ash.'\')"';
                $paginacao .= '<button type="button" class="btn btn-white" onclick="a(\''.$familia_id.'\', \''.$ash.'\')">'.sprintf($n_pags).'</button>';
            }
            $paginacao .= '</div>';
        }

        // echo '<pre>'.$sql.'</pre>';
        if(!$rs->EOF()){

            // echo '<form id="form_prds" name="lista_produtos" method="get" onSubmit="grava_p()">';
            echo '  
                <input type="hidden" name="promo_id" id="promo_id" value="'.$_GET['garantia_id'].'">
                <input type="hidden" name="FAMILIA" id="FAMILIA" value="'.$familia_id.'">
                <table class="new_quadros" width="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                    <tbody>
                        <tr>
                            <td>
                                <table class="titulo_janela" width="100%" height="30px" cellspacing="0" cellpadding="5" border="0">
                                    <tbody>
                                        <tr>
                                            <td width="5px" style="padding: 5px;">&nbsp;</td>
                                            <td class="branco" style="padding: 5px;">Produtos</td>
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
                                            <td class="preto" width="29" align="center" style="padding: 2px;">&nbsp;</td>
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
                                        </tr>';

                                        while(!$rs->EOF()){
                                            $id_prod = $rs->db_data["ID"];
                                            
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

                                                if(file_exists('../../../files/products/'.$rs2->db_data["ID"].'_1_small.png')) $prod_img = '../../../files/products/'.$rs2->db_data["ID"].'_1_small.png';
                                                elseif(file_exists('../../../files/products/'.$rs2->db_data["ID"].'_1.jpg')) $prod_img = '../../../files/products/'.$rs2->db_data["ID"].'_1.jpg';
                                                elseif(file_exists('../../../files/products/'.$rs2->db_data["ID"].'_1.png')) $prod_img = '../../../files/products/'.$rs2->db_data["ID"].'_1.png';
                                                elseif(file_exists('../../../files/products/'.$rs2->db_data["ID"].'_0_small.jpg')) $prod_img = '../../../files/products/'.$rs2->db_data["ID"].'_0_small.jpg';
                                                elseif(file_exists('../../../files/products/'.$rs2->db_data["ID"].'_0.jpg')) $prod_img = '../../../files/products/'.$rs2->db_data["ID"].'_0.jpg';
                                                elseif(file_exists('../../../files/products/'.$rs2->db_data["ID"].'_0.png')) $prod_img = '../../../files/products/'.$rs2->db_data["ID"].'_0.png';
                                                

                                                echo '<tr>';
                                                    echo '<td width="29" align="center"><input type="checkbox" name="chk_'.$id_prod.'" id="chk_'.$id_prod.'" value="'.$id_prod.'" class="cb" /></td>';
                                                    echo '<td width="29" align="center">'; if($aproved) echo "<img src='img/ok.png' border='0' align='absmiddle' title='Produto Activo' />"; else echo "-"; echo '</td>';
                                                    echo '<td class="preto"><img style="max-width:50px" src="'.$prod_img.'" border="0" alt=""></td>';
                                                    echo '<td class="preto" align="center">'.$id_prod.'</td>';
                                                    echo '<td class="preto" align="center">'.$ref.'</td>';
                                                    echo '<td class="preto" align="center">'.$marca.'</td>';
                                                    echo '<td class="preto" align="center">'.$familia.'</td>';
                                                    echo '<td class="preto" align="center">'.$designacao.'</td>';
                                                    echo '<td class="preto" align="center" >'.(($sync == 1) ? strtoupper(PROJETO) : $GLOBALS['Suppliers_nomes'][$suplier]).'></td>';
                                                    echo '<td class="preto" align="center">'.$preco.'</td>';
                                                    echo '<td class="preto" align="center">'.$stock.'</td>';
                                                echo '</tr>';
                                            }
                                            $rs->db_next();
                                        }

                                    echo '</tbody>
                                </table>
                                <table border="0" cellspacing="0" cellpadding="0">
                                    <tbody>
                                        <tr>
                                            <td>'.$paginacao.'</td>
                                        </tr>
                                        <tr><td>&nbsp;</td></tr>
                                        <tr>
                                            <td>
                                                <input type="submit" name="GRAVAR" value="GRAVAR" class="btn btn-primary" style="padding:5px">
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>';
            // echo '</form>';
        }
    }
    elseif($familia_id != '' || $familia_id != 0){
        echo '<h3>Somente sub-familias retornam produtos!</h3>';
    }
    else{
        echo '<h3>Selecione uma familia!</h3>';
    }

} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
} 

$rs->db_close();

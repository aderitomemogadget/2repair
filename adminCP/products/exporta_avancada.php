<? 
	include "settings.inc.php";
	header('Content-type: application/csv');
	header("Content-Disposition: attachment; filename=produtos.csv");
	header('Expires: 0');
	header('Cache-Control: must-revalidate,post-check=0,pre-check=0');
	header('Pragma: public');

	global $DB_host,$DB_user,$DB_pass,$DB_name,$admin_lang;
	$db_link=db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$dados=new DataObj;
    $dados2= new DataObj;

	$count =0;

    function getfiltros_av($campo1,$campo2,$campoBD,$tipo)
    {
        $tags=array("<",">",">=","<=","=",'"',"'","!","!=");
        $campo1=stripslashes($campo1);
        $campo2=stripslashes($campo2);
        if($tipo=="ex" || $tipo=="lista"){if($campo1!="")return $campoBD." = '".$campo1."'";}
        elseif($tipo=="s"){
            $campo1=str_replace("'",'{p}',$campo1);
            if($campo1=="is null" || $campo1=="="){
                return "LOWER(".$campoBD.") is null";
            }
            else
                if($campo1!="")return (substr_count($campo1,'"')>0 ? " LOWER(".$campoBD.")='".str_replace('"','',$campo)."'" :" LOWER(".$campoBD.") like '%".$campo1."%' ");
        }
        elseif($tipo=="num" || $tipo=="perc"){
            if($campo1!=""){
                if($campo1=="is null" || $campo1=="=") return $campoBD." is null ";
                $array=explode(";",$campo1);
                $i=0;
                $aux="";
                while($i<count($array)){
                    if($aux)$aux.=" and ";
                    $campo1=$array[$i];
                    $campo1_aux=str_replace($tags,"",$campo1);
                    $campo1_aux=str_replace(",",".",$campo1_aux);
                    if(substr_count($campo1,'<>')>0 || substr_count($campo1,'!=')>0)$aux.=$campoBD." <> '".$campo1_aux."' ";
                    elseif(substr_count($campo1,'>=')>0)$aux.=$campoBD." >='".$campo1_aux."' ";
                    elseif(substr_count($campo1,'<=')>0)$aux.=$campoBD." <='".$campo1_aux."' ";
                    elseif(substr_count($campo1,'=')>0)$aux.=$campoBD."='".$campo1_aux."' ";
                    elseif(substr_count($campo1,'>')>0)$aux.=$campoBD." > '".$campo1_aux."' ";
                    elseif(substr_count($campo1,'<')>0)$aux.=$campoBD." < '".$campo1_aux."' ";
                    else $aux.=$campoBD." Like '%".$campo1_aux."%' ";
                    $i++;
                }
                return $aux;
            }
        }
        elseif($tipo=="data"){
            if($campo1 && !$campo2){
                if(is_numeric($campo1))return "Year(".$campoBD.")='$campo1'";
                else return $campoBD." Like '$campo1%'";
            }
            elseif(!$campo1 && $campo2){
                if(is_numeric($campo2)) return "Year(".$campoBD.")='$campo2'";
                else return $campoBD." Like '$campo2%'";
            }
            elseif($campo1 && $campo2){
                if(is_numeric($campo1) && is_numeric($campo2))return "(Year(".$campoBD.")>='$campo1' and Year(".$campoBD.")<='$campo2')";
                return $campoBD." Between '$campo1' and '$campo2'";
            }
        }
        elseif($tipo=="ano"){if($campo1) return "YEAR(".$campoBD.")=".$campo1;}
        return "";
    }

    function show_breadcrums_recursivo_on($id_pai)
    {
        global $DB_host,$DB_user,$DB_pass,$DB_name;
        $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
        $rs = new Dataobj;
        $sql = 'select pf.ID, pf.ID_ORG, pfl.Cabecalho from products_families pf inner join products_families_lang pfl on (pf.ID=pfl.ID_PAI) where pfl.Lang="'.$GLOBALS['site_lang'].'" and pf.ID="'.$id_pai.'"';
        $rs->db_open($db_link,$DB_name,$sql);
        if(!$str) $str = '-';	else $str='';
        if(!$rs->EOF()){
            if($rs->db_data['ID_ORG']==0){
                $str=htmlentities_memo(stripslashes(($rs->db_data['Cabecalho']))).$str;
            }
            else{
                $str=htmlentities_memo(stripslashes($rs->db_data['Cabecalho'])).$str;
                $str=show_breadcrums_recursivo_on($rs->db_data['ID_ORG']).$str;
            }
        }
        $rs->db_close();

        return $str;
    }

    function get_product_families_av($id_pai)
    {
        $db_link=\db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
        $rs=new Dataobj;
        $margem=array();

        //$sql='SELECT pf.ID,pf.ID_ORG,pf.MargemCli,pf.MargemTipo FROM products_families pf WHERE pf.visivel=1 AND pf.ID='.$id_pai;
        $sql='SELECT pf.ID,pf.ID_ORG,pf.MargemCli,pf.MargemTipo FROM products_families pf WHERE pf.ID='.$id_pai;
        $rs->db_open($db_link,$GLOBALS['DB_name'],$sql);
        if(!$rs->EOF()){
            if(floatval($rs->db_data['MargemCli']) > 0){
                $margem[0]=$rs->db_data['MargemCli'];
                $margem[1]=$rs->db_data['MargemTipo'];
            }
            else $margem=get_product_families_av($rs->db_data['ID_ORG']);
        }
        $rs->db_close();
        return $margem;
    }

    if($_GET['show_results']==1){

        //**************************OBTER OS FILTROS***********************************************
        if($visivel) $where.=" AND Aproved=1 ";

        $aux=getfiltros_av($pesq_id,"", "products.ID", "num");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($pesq_peso,"", "products.Peso", "num");
        if($aux!="") $where.=" AND " . $aux;

        //$aux=getfiltros_av($pesq_ref,"","products_objs_lang.Cabecalho", "s");
        $aux=getfiltros_av($pesq_ref,"","products.Ref", "s");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($sel_marca,"", "ID_Marca", "ex");
        if($aux!="") $where.=" AND " . $aux;

        // $aux=getfiltros_av($pesq_fam,"", "products_families_lang.Cabecalho", "s");
        // $aux=getfiltros_av($m_familia,"", "products_families_lang.ID_PAI", "num");
        if(isset($_GET['m_familia']) && $_GET['m_familia'] > 0) $where.=" AND (products_families_obj.ID_ORG='".$_GET['m_familia']."')";
        if(isset($_GET['m_familia']) && $_GET['m_familia'] == -1) $where.=" AND (products_families_obj.ID_ORG='0')";

        $aux=getfiltros_av($pesq_desig,"", "products_lang.Cabecalho", "s");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($sel_unvenda,"", "unidade_venda", "ex");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($pesq_preco,"", "products_objs.obj_pvp", "num");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($pesq_iva,"", "products_objs.obj_iva", "num");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($pesq_suplier,"", "products_objs.obj_Supplier_ID", "ex");
        if($aux!="") $where.=" AND " . $aux;

        $aux=getfiltros_av($pesq_ean,"", "products.Ref_Ean", "ex");
        if($aux!="") $where.=" AND " . $aux;

        // if($visivelweb!="") $where.=" AND Aproved=1";

        if($sel_estado==5) $where.=" AND Carrinho=1";
        elseif($sel_estado==1) $where.=" AND products_objs.obj_destaque=1";
        elseif($sel_estado==2) $where.=" AND (products_objs.obj_promo_ativo=1 and products_objs.obj_promo > 0 && products_objs.obj_promo<>products_objs.obj_pvp)";
        elseif($sel_estado==3) $where.=" AND (products_objs.obj_travelsize=1)";
        elseif($sel_estado==4) $where.=" AND (products_objs.obj_novo=1)";
        elseif($sel_estado==6) $where.=" AND (products.Aproved=1)";
        elseif($sel_estado==7) $where.=" AND (products.Aproved=0)";
        elseif($sel_estado==8) $where.=" AND (products.Sync=1)";

        if(isset($_GET['fotos']) && $_GET['fotos'] > 0)
        {
            $join = ' INNER JOIN products_images ON products_images.ID_ORG=products.ID';
            $where2 = ' AND products_images.img_ext<>"" ';
        }
        else
        {
            $join = '';
            $where2 = '';
        }
            // echo 'where2:'.$where2;
        if($pesq_stock)
        {
            $aux=getfiltros_av($pesq_stock,"", "products_objs.obj_stock", "num");
            if($aux!="") $where.=" AND " . $aux;
        }
        /******************************************************************************************/

        $sql = 'SELECT
                    products.*, products_lang.Cabecalho as nome_produto,
                    products.Carrinho as est_carrinho, products_objs.obj_destaque as est_dest,
                    if(products_objs.obj_promo_ativo=1 and products_objs.obj_promo > 0 && products_objs.obj_promo<>products_objs.obj_pvp, 1, 0) as est_prom,
                    products_objs.obj_travelsize as est_travel, products_objs.obj_novo as est_novo,
                    products_families_lang.Cabecalho as nome_familia,
                    products.Ref As Ref,products_objs.obj_pvp as PrecoCusto,products_objs.obj_iva as iva,products_objs.obj_Supplier_ID,
                    products_objs.obj_stock as Stock,
                    products_families_obj.ID_ORG as fam_id2
                FROM
                    products
                    LEFT OUTER JOIN products_lang ON products_lang.ID_PAI=products.ID AND products_lang.Lang="'.$admin_lang.'"
                    LEFT OUTER JOIN products_families_obj ON products_families_obj.ID_PROD=products.ID
                    LEFT OUTER JOIN products_families_lang ON products_families_lang.ID_PAI=products_families_obj.ID_ORG AND products_families_lang.Lang="'.$admin_lang.'"
                    LEFT OUTER JOIN products_objs ON products_objs.obj_type_id=products.ID
                ';

        if($join) $sql .= $join;
        $sql .= ' WHERE 1=1' . $where.$where2;
        if($order) $sql .= ' GROUP BY products.ID';
        if($order) $sql .= ' ORDER BY '.$order;
        

        $line .= "ID;REF;MARCA;FAMILIA;DESIGNACAO;SUPPLIER;PVP;IVA;EAN;STOCK;PESO;ESTADO;MARGEM;\n";

        $dados->db_open($db_link,$DB_name,$sql);
        while(!$dados->EOF())
        {
            $prod_id = $dados->db_data["ID"];
            $ordem = $dados->db_data["Ordem"];
            $ref = $dados->db_data["Ref"];
            $ean = $dados->db_data["Ref_Ean"];
            $aproved = $dados->db_data["Aproved"];
            $Stock = (isset($dados->db_data["Stock"]) && $dados->db_data["Stock"] > 0) ? $dados->db_data["Stock"] :0;
            

            // MARCA DO PRODUTO
            $marca = $dados->db_data["ID_Marca"];
            $sql = 'SELECT Nome FROM brands INNER JOIN brands_lang ON brands.ID=brands_lang.ID_PAI WHERE brands.ID="'.$marca.'"';
            $dados2->db_open($db_link,$DB_name,$sql);
            if(!$dados2->EOF()) $marca = $dados2->db_data["Nome"];	else $marca = '-';
            $dados2->db_close();

            // FAMILIAS DO PRODUTO
            $familia = $dados->db_data["fam_id2"];
            $familia = rtrim(show_breadcrums_recursivo_on($familia),'-');

            //nome_familia

            $Peso = $dados->db_data["Peso"];
            if(!$Peso)$Peso = $dados->db_data["peso_cliente"];

            $precoCusto=$dados->db_data["PrecoCusto"];
            $iva=$dados->db_data["iva"];
            $cabecalho=$dados->db_data["nome_produto"];

            $obj_Supplier_ID=$dados->db_data["obj_Supplier_ID"];

            $state = '';
            if($dados->db_data["est_carrinho"]==1) $state .= 'Pode adicionar ao carrinho';
            if($dados->db_data["est_dest"]==1) $state .= 'Em destaque na homepage';
            if($dados->db_data["est_prom"]==1) $state .= 'Em promoção';
            if($dados->db_data["est_travel"]==1) $state .= 'Pode ser expedido para fora de Portugal';
            if($dados->db_data["est_novo"]==1) $state .= 'Novidade';
            if($dados->db_data["Sync"]==1) $state .= 'Sync OFF';

        
            $rs2 = new DataObj;
            $sql='select ID_ORG from products_families_obj where ID_PROD='.$prod_id;
            $rs2->db_open($db_link,$GLOBALS['DB_name'],$sql);
            if(!$rs2->EOF())$cat=$rs2->db_data['ID_ORG'];
            $rs2->db_close();

            $margem_fam=get_product_families_av($cat);
            $margem=$margem_fam[0];            

            $rs2 = new DataObj;
            $sql='select margem_prod from products where ID='.$prod_id;
            $rs2->db_open($db_link,$GLOBALS['DB_name'],$sql);
            if(!$rs2->EOF())$margem_prod=$rs2->db_data['margem_prod'];
            $rs2->db_close();

            $margem_final = '';
            if($margem_prod > 0) $margem_final = $margem_prod;
            else $margem_final = $margem;


            $line .= $prod_id.";".$ref.";".$marca.";".$familia.";".$cabecalho.";".$GLOBALS['Suppliers_nomes'][$obj_Supplier_ID].";".$precoCusto.";".$iva.";".$ean.";".$Stock.";".$Peso.";".$state.";".$margem_final."% \n";

            $dados->db_next();
            $count++;
        }
    }
	$dados->db_close();

    if($line)
	{
		$filename='produtos_avancada_'.date('YmdHmi').'.csv';
		header('Content-Encoding: UTF-8');
        header('Content-type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment;filename=\"".$filename."\"");
        header("Cache-Control: max-age=0");
        echo "\xEF\xBB\xBF";               

	  echo $line;
	}
?>
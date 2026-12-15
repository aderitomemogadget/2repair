<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__) {
    exit();
}

function search_elastic($indice='',$str='')
{
    // Forth Step: Search Property Listing 
    $json_doc = array(
        "query" => [
            "multi_match" => array(
                 "query" =>  "*$str*",
                 "fields" =>["Cabecalho","Texto","Ref","EAN"],
                 "fuzziness" => "AUTO")
        ]
    );


    $_json_doc = array(
        "query" => [
            "match" => array(
                 "Cabecalho" =>  array(
                    "query" => "*$str*",
                    "auto_generate_synonyms_phrase_query" => "true")
             )
        ]
    );

    $_json_doc = array(
        "query" => [
            "match_phrase" => [
                    "Texto" => "*$str*"
             ]
        ]
    );


    $json_doc = json_encode($json_doc);
    $baseUri = 'http://localhost:9200/'.$indice.'/listing/_search?size=50';
    $curlInit = curl_init();
    curl_setopt($curlInit, CURLOPT_URL, $baseUri);
    curl_setopt($curlInit, CURLOPT_PORT, '9200');
    curl_setopt($curlInit, CURLOPT_TIMEOUT, 200);
    curl_setopt($curlInit, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curlInit, CURLOPT_FORBID_REUSE, 0);
    curl_setopt($curlInit, CURLOPT_CUSTOMREQUEST, 'GET');
    curl_setopt($curlInit, CURLOPT_POSTFIELDS, $json_doc);
    curl_setopt($curlInit, CURLOPT_HTTPHEADER,
        array(
            'Content-Type:application/json'
        )
    );
    $response = curl_exec($curlInit);
    curl_close($curlInit);
    return $response;
}


function strong_words( $title, $searched_words_array) {
    //for all words in array
    foreach ($searched_words_array as $word){

        $lastPos = 0;
        $positions = array();
        //find all positions of word
        while (($lastPos = stripos($title, $word, $lastPos))!== false) {
           $positions[] = $lastPos;
           $lastPos = $lastPos + strlen($word);
        }
        //reverse sort numeric array 
        rsort($positions);

        // highlight all occurances
        foreach ($positions as $pos) {
            $title = strong_word($title , $word, $pos);
        }
    }

//apply strong html code to occurances  
$title = str_replace('#####','</strong>',$title);
$title = str_replace('*****','<strong>',$title);
return $title; // return highlighted data
}


function strong_word($title , $word, $pos){
//ugly hack to not use <strong> , </strong> here directly, as it can get replaced if searched word contains charcters from strong
$title = substr_replace($title, '#####', $pos+strlen($word) , 0) ;
$title = substr_replace($title, '*****', $pos , 0) ;
return $title;
} 
function searchProductsMemoryTable($searchstr,$PRODS_LIMIT=999999)
{
    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars))
    {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    $prods = array();

    $searchstr2=iconv('UTF-8','ASCII//TRANSLIT',$searchstr);

    $array_palavras=explode(" ",$searchstr);
    $and='';
    $and2='';
    $i=0;
    while($i< count($array_palavras))
    {
        $k=$array_palavras[$i];
        if($i>0)$and .= " OR ";
        if($i>0)$and2 .= " OR ";
        $and .= " ( STR like '$k' ) ";
        $and2 .= " ( STR like '$k%' ) ";
        $i++;
    }


    $array_palavras2=explode(" ",$searchstr2);
    $total=count($array_palavras2);
    //----------------------------
    $sql = " SELECT ID_Prod,COUNT(ID_Prod) as QTD, Cabecalho FROM acelerador_pesquisa2 WHERE ( " . $and . " ) GROUP BY ID_Prod ORDER BY QTD DESC, Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    if($_GET['ver_sql']==1){echo($sql);}
    $t=0;
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            if($rs->db_data['QTD'] >= $total)
            {
                $t++;
                $nome = $rs->db_data['Cabecalho'];
                $nome=strong_words( $nome, $array_palavras2);
                $prods[$rs->db_data['ID_Prod']] = $nome;
            }
            $rs->db_next();
        }
        if($t<=0)
        {
            $rs->first();
            while (!$rs->EOF())
            {
                $t++;
                $nome = $rs->db_data['Cabecalho'];
                $nome=strong_words( $nome, $array_palavras2);
                $prods[$rs->db_data['ID_Prod']] = $nome;
                $rs->db_next();
            }
        }
    }
    $rs->db_close();
    //----------------------------
    if($t<=0)
    {
        $sql = " SELECT ID_Prod,COUNT(ID_Prod) as QTD, Cabecalho FROM acelerador_pesquisa2 WHERE ( " . $and2 . " ) GROUP BY ID_Prod ORDER BY QTD DESC, Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
        $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
        if (!$rs->EOF())
        {
            while (!$rs->EOF())
            {
                $t++;
                $nome = $rs->db_data['Cabecalho'];
                $nome=strong_words( $nome, $array_palavras2);
                $prods[$rs->db_data['ID_Prod']] = $nome;
                $rs->db_next();
            }
        }
        $rs->db_close();
    }

    return $prods;
}
function searchProductsMemoryTable__($searchstr,$PRODS_LIMIT=999999)
{
    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars))
    {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    $prods = array();

    /*$sql = " SELECT * FROM acelerador_pesquisa2 WHERE `STR` =  '$searchstr' GROUP BY ID_Prod ORDER BY Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            $prods[$rs->db_data['ID_Prod']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
    }
    $rs->db_close();*/

    $searchstr2=iconv('UTF-8','ASCII//TRANSLIT',$searchstr);

    $array_palavras=explode(" ",$searchstr);
    $and='';
    $i=0;
    while($i< count($array_palavras))
    {
        $k=$array_palavras[$i];
        if($i>0)$and .= " OR ";
        //if(substr($k, -1)=='s')$k=substr($k,0,strlen($k)-1);
        $and .= " ( STR like '$k%' ) ";
        $i++;
    }


    $array_palavras2=explode(" ",$searchstr2);
    //SELECT ID_Prod,COUNT(ID_Prod) FROM acelerador_pesquisa2 WHERE ( ( STR = 'lcd' ) OR ( STR = 'napofix' ) OR ( STR = 'preto' ) OR ( STR = '240' ) OR ( STR = 'e4' ) ) GROUP BY ID_Prod ORDER BY Cabecalho ASC 
    
    $sql = " SELECT ID_Prod,COUNT(ID_Prod) as QTD, Cabecalho FROM acelerador_pesquisa2 WHERE ( " . $and . " ) GROUP BY ID_Prod ORDER BY QTD DESC, Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
   if($_GET['ver_sql']==1){echo($sql);}
    //echo($sql);
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            $nome = $rs->db_data['Cabecalho'];
            $nome=strong_words( $nome, $array_palavras2);
            $prods[$rs->db_data['ID_Prod']] = $nome;
            $rs->db_next();
        }
    }
    $rs->db_close();

    return $prods;
}
function searchProductsMemoryTable_($searchstr,$PRODS_LIMIT=999999)
{
    
    if($GLOBALS['use_elastic_search']==1)
    {
        $prods = array();
        $res = search_elastic(PROJETO,$searchstr);
        $res2=json_decode($res,true);

        $prods = array();
        $res2=$res2['hits']['hits'];
        $i=0;
        $t=count($res2);
        while($i<$t)
        {

            $ID_Prod = $res2[$i]['_source']['ID_Prod'];
            $Cabecalho = $res2[$i]['_source']['Cabecalho'];
            $prods[$ID_Prod] = $Cabecalho;
            $i++;
        }
        return $prods;

    //************************************************************
    
    }

    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars))
    {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    $prods = array();

    //$PRODS_LIMIT = 10;

    //1 - criterio
    $and = " ( LOWER(EAN) Like '%$searchstr%' OR  LOWER(Ref) Like '%$searchstr%'  OR  LOWER(Cabecalho) Like '%$searchstr%'  OR LOWER(Texto) Like '%$searchstr%' ) ";
    $sql = " SELECT * FROM acelerador_pesquisa WHERE ( " . $and . " ) GROUP BY ID_Prod ORDER BY Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');

    if($_GET['pp']==1)echo $sql;
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            $prods[$rs->db_data['ID_Prod']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
        $rs->db_close();
        return $prods;
    }

    //2 - criterio
    $array_palavras=explode(" ", $searchstr);
    $and='';
    $i=0;
    while($i< count($array_palavras))
    {
        $k=$array_palavras[$i];
        if($i>0)$and .= " AND ";
        if(substr($k, -1)=='s')$k=substr($k,0,strlen($k)-1);
        $and .= " ( LOWER(EAN) Like '%$k%' OR  LOWER(Ref) Like '%$k%'  OR  LOWER(Cabecalho) Like '%$k%'  OR LOWER(Texto) Like '%$k%' ) ";
        $i++;
    }
    $sql = " SELECT * FROM acelerador_pesquisa WHERE ( " . $and . " ) GROUP BY ID_Prod ORDER BY Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');

    if($_GET['pp']==1)echo $sql;

    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            $prods[$rs->db_data['ID_Prod']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
        $rs->db_close();

        return $prods;
    }
    //3- Critério
    $and = "LOWER(REPLACE(Cabecalho,' ','') Like '%$searchstr%') OR
            LOWER(REPLACE(Texto,' ','') LIKE '%$searchstr%')";

    $sql = " SELECT * FROM acelerador_pesquisa WHERE ( " . $and . " ) GROUP BY ID_Prod ORDER BY Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);


    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            $prods[$rs->db_data['ID_Prod']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
    }
    $rs->db_close();

    return $prods;


}
function strtolower_min($str)
{
    $str = str_replace("Á", "á", $str);
    $str = str_replace("À", "à", $str);
    $str = str_replace("Â", "â", $str);
    $str = str_replace("Ä", "ä", $str);
    $str = str_replace("Ã", "ã", $str);
    $str = str_replace("É", "é", $str);
    $str = str_replace("È", "è", $str);
    $str = str_replace("Ê", "ê", $str);
    $str = str_replace("Ë", "ë", $str);
    $str = str_replace("Í", "í", $str);
    $str = str_replace("Ì", "ì", $str);
    $str = str_replace("Î", "î", $str);
    $str = str_replace("Ï", "ï", $str);
    $str = str_replace("Ó", "ó", $str);
    $str = str_replace("Ò", "ò", $str);
    $str = str_replace("Ô", "ô", $str);
    $str = str_replace("Ö", "ö", $str);
    $str = str_replace("Õ", "õ", $str);
    $str = str_replace("Ú", "ú", $str);
    $str = str_replace("Ù", "ù", $str);
    $str = str_replace("Û", "û", $str);
    $str = str_replace("Ü", "ü", $str);
    $str = str_replace("Ç", "ç", $str);

    return mb_strtolower(ltrim(rtrim($str)), 'UTF-8');
}

function getGenFiles($vars = array())
{
    $site_country    = '';
    $destaques       = 0;
    $fam_id          = 0;
    $relacionados    = 0;
    $cat             = '';
    $PRODS_SHOW      = '';
    $tipo_catalogo   = '';
    $ALLPRODUCTS     = '';
    $filtro_wishlist = '';
    $session_p       = '';
    $filtro_fam      = '';
    $filtro_marcas   = '';
    $pesquisa        = '';
    $filtro_pesquisa = '';
    $nojson          = 0;
    $FILTROS_SHOW    = 0;
    $PRODS_LIMIT     = 0;

    if (!empty($vars) && array_key_exists('destaques', $vars)) {
        $destaques = $vars['destaques'];
    }
    if (!empty($vars) && array_key_exists('fam_id', $vars)) {
        $fam_id = $vars['fam_id'];
    }
    if (!empty($vars) && array_key_exists('prod_id', $vars)) {
        $prod_id = $vars['prod_id'];
    }
    if (!empty($vars) && array_key_exists('site_country', $vars)) {
        $site_country = $vars['site_country'];
    }
    if (!empty($vars) && array_key_exists('relacionados', $vars)) {
        $relacionados = $vars['relacionados'];
    }
    if (!empty($vars) && array_key_exists('cat', $vars)) {
        $cat = $vars['cat'];
    }
    if (!empty($vars) && array_key_exists('PRODS_SHOW', $vars)) {
        $PRODS_SHOW = $vars['PRODS_SHOW'];
    }
    if (!empty($vars) && array_key_exists('tipo_catalogo', $vars)) {
        $tipo_catalogo = $vars['tipo_catalogo'];
    }
    if (!empty($vars) && array_key_exists('ALLPRODUCTS', $vars)) {
        $ALLPRODUCTS = $vars['ALLPRODUCTS'];
    }
    if (!empty($vars) && array_key_exists('filtro_wishlist', $vars)) {
        $filtro_wishlist = $vars['filtro_wishlist'];
    }
    if (!empty($vars) && array_key_exists('session_p', $vars)) {
        $session_p = $vars['session_p'];
    }
    if (!empty($vars) && array_key_exists('filtro_fam', $vars)) {
        $filtro_fam = $vars['filtro_fam'];
    }
    if (!empty($vars) && array_key_exists('filtro_marcas', $vars)) {
        $filtro_marcas = $vars['filtro_marcas'];
    }
    if (!empty($vars) && array_key_exists('pesquisa', $vars)) {
        $pesquisa = $vars['pesquisa'];
    }
    if (!empty($vars) && array_key_exists('filtro_pesquisa', $vars)) {
        $filtro_pesquisa = $vars['filtro_pesquisa'];
    }
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars)) {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    if (!empty($vars) && array_key_exists('nojson', $vars)) {
        $nojson = $vars['nojson'];
    }
    if (!empty($vars) && array_key_exists('FILTROS_SHOW', $vars)) {
        $FILTROS_SHOW = $vars['FILTROS_SHOW'];
    }

    $return = '';

    $familia_filtros   = 'files/filtros/filtros_prods_' . $cat . '_' . $GLOBALS['site_lang'] . '.txt';
    $familia_filtros_c = 'files/filtros/filtros_prods_' . $cat . '_c_' . $GLOBALS['site_lang'] . '.txt';

    $marcas_filtros   = 'files/filtros/marca_filtros_prods_' . $filtro_marcas . '_' . $GLOBALS['site_lang'] . '.txt';
    $marcas_filtros_c = 'files/filtros/marca_filtros_prods_' . $filtro_marcas . '_c_' . $GLOBALS['site_lang'] . '.txt';
    if ($FILTROS_SHOW == 1 && $ALLPRODUCTS == 1) {

        $filtros .= FILTRO_CARACTERISTICAS_NEW(0, 'all');
        $return  .= $filtros;

    } elseif ($ALLPRODUCTS == 1) {
        $lines = '';
        $a     = 0;

        foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p*" . $GLOBALS['site_lang'] . ".json") as $filename) {
            $dh  = fopen($filename, 'r');
            $prd = fread($dh, filesize($filename));
            if ($a > 0) {
                $lines .= ',' . $prd;
            } else {
                $lines .= $prd;
            }
            $a++;
        }

        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($filtro_wishlist == 1) {
        $prods = explode(';', $session_p);

        $lines = '';
        $b     = 0;

        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($destaques == 1) {
        $lines = '';
        $b     = 0;
        $prods = GERA_PRODUTOS_DESTAQUES();
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($relacionados == 1) {
        $lines = '';
        $b     = 0;
        $prods = getProdutosRelacionados($prod_id);
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($PRODS_SHOW == 1 && $cat > 0) {

        $lines = '';
        $b     = 0;

        foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*f" . $cat . "_*_" . $GLOBALS['site_lang'] . ".json") as $filename) {
            $dh  = fopen($filename, 'r');
            $prd = fread($dh, filesize($filename));
            if (!substr_count($prd, 'ref" : ""')) {
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }

        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($FILTROS_SHOW == 1 && $cat > 0) {
        $filtros = '';

        // echo 'xxx'.stream_resolve_include_path(SITE_SHELL_URL.$familia_filtros);
        // echo '<br>';
        // echo SITE_SHELL_URL.$familia_filtros;

        if (stream_resolve_include_path(SITE_SHELL_URL . $familia_filtros)) {
            // $return .=  file_get_contents2($GLOBALS['site_http_url_internal'].$familia_filtros);

            $filename = SITE_SHELL_URL . $familia_filtros;
            $fp       = fopen($filename, "r");
            $return   .= fread($fp, filesize($filename));
            fclose($fp);
        }
        if (stream_resolve_include_path(SITE_SHELL_URL . $familia_filtros_c)) {
            // $return .=  file_get_contents2($GLOBALS['site_http_url_internal'].$familia_filtros);

            $filename = SITE_SHELL_URL . $familia_filtros_c;
            $fp       = fopen($filename, "r");
            $return   .= fread($fp, filesize($filename));
            fclose($fp);
        }

        // if(stream_resolve_include_path($GLOBALS['site_shell_url'].$familia_filtros)) $return .=  file_get_contents2($GLOBALS['site_http_url_internal'].$familia_filtros);
        // if(stream_resolve_include_path($GLOBALS['site_shell_url'].$familia_filtros_c)) $return .=  file_get_contents2($GLOBALS['site_http_url_internal'].$familia_filtros_c);
    } elseif ($PRODS_SHOW == 1 && $filtro_marcas) // AQUI COMEÇAM AS MARCAS -
    {
        $lines = '';
        $a     = 0;

        // $filtro_fam=intval($_GET['filtro_fam']);

        $way = '';
        if ($filtro_fam > 0) {
            $way = glob($GLOBALS['site_shell_url'] . "files/filtros/*f" . $filtro_fam . "_*_m" . $filtro_marcas . "_*_" . $GLOBALS['site_lang'] . ".json");

        } else {
            $way = glob($GLOBALS['site_shell_url'] . "files/filtros/*_m" . $filtro_marcas . "_*_" . $GLOBALS['site_lang'] . ".json");
        }

        foreach ($way as $filename) {

            // $return .=  $filename.'<br>';
            $dh  = fopen($filename, 'r');
            $prd = fread($dh, filesize($filename));
            if ($a > 0) {
                $lines .= ',' . $prd;
            } else {
                $lines .= $prd;
            }
            $a++;
        }

        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($FILTROS_SHOW == 1 && $filtro_marcas) {
        if (stream_resolve_include_path($GLOBALS['site_shell_url'] . $marcas_filtros)) {
            $return .= file_get_contents2($GLOBALS['site_http_url_internal'] . $marcas_filtros);
        }
        if (stream_resolve_include_path($GLOBALS['site_shell_url'] . $marcas_filtros_c)) {
            $return .= file_get_contents2($GLOBALS['site_http_url_internal'] . $marcas_filtros_c);
        }
    } elseif ((isset($_GET['FILTROS_SHOW_FM']) && $_GET['FILTROS_SHOW_FM'] == 1) && $filtro_marcas && $filtro_fam) {
        $filtros = FILTRO_MARCAS_NEW_FM($filtro_marcas, $filtro_fam);
        $return  .= $filtros;
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "destaque") {
        $lines = '';
        $b     = 0;
        $prods = GERA_PRODUTOS_DESTAQUES();
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines && $nojson == 0) {
            $return .= 'var products=[' . $lines . '];';
        } elseif ($lines && $nojson == 1) {
            $return .= $lines;
        }
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "visitados") {
        $lines = '';
        $b     = 0;
        $prods = GERA_PRODUTOS_DESTAQUES_VISTITADOS();
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines && $nojson == 0) {
            $return .= 'var products=[' . $lines . '];';
        } elseif ($lines && $nojson == 1) {
            $return .= $lines;
        }
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "dodia") {
        $lines = '';
        $b     = 0;
        $prods = BuscarProdutosDia();
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }

    } elseif ($FILTROS_SHOW == 1 && $tipo_catalogo == "destaque") {
        $filtros .= FILTRO_CARACTERISTICAS_NEW(0, 5);
        $return  .= $filtros;
    } elseif ($FILTROS_SHOW == 1 && $tipo_catalogo == "outlet") {
        $filtros .= FILTRO_CARACTERISTICAS_NEW(0, 'outlet');
        $return  .= $filtros;
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "outlet") {
        $lines = '';
        $b     = 0;
        $prods = BuscarProdutosOutlet();

        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($FILTROS_SHOW == 1 && $tipo_catalogo == "novidade") {
        $filtros .= FILTRO_CARACTERISTICAS_NEW(0, 'novidade');
        $return  .= $filtros;
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "novidade") {
        $lines = '';
        $b     = 0;
        $prods = BuscarProdutosNovidades();
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines) {
            $return .= 'var products=[' . $lines . '];';
        }
    } elseif ($FILTROS_SHOW == 1 && $tipo_catalogo == "promocao") {
        // $filtros.= filtros_left();
        // $filtros.= FILTRO_MARCAS_NEW(0,4);
        // $filtros.= FILTRO_PRECOS_NEW(getPrecosblocos(0,4));
        $filtros .= FILTRO_CARACTERISTICAS_NEW(0, 4);
        $return  .= $filtros;
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "promocao") {
        $lines = '';
        $b     = 0;
        $prods = BuscarProdutosPromocoes($PRODS_LIMIT);
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines && $nojson == 0) {
            $return .= 'var products=[' . $lines . '];';
        } elseif ($lines && $nojson == 1) {
            $return .= $lines;
        }
    } elseif (($PRODS_SHOW == 1) && $tipo_catalogo == "maisvendido") {
        $lines = '';
        $b     = 0;
        $prods = BuscarProdutosMaisVendidos();
        for ($a = 0;$a < count($prods);$a++) {
            foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prods[$a] . "_" . $GLOBALS['site_lang'] . ".json") as $filename) {
                $dh  = fopen($filename, 'r');
                $prd = fread($dh, filesize($filename));
                if ($b > 0) {
                    $lines .= ',' . $prd;
                } else {
                    $lines .= $prd;
                }
                $b++;
            }
        }
        if ($lines && $nojson == 0) {
            $return .= 'var products=[' . $lines . '];';
        } elseif ($lines && $nojson == 1) {
            $return .= $lines;
        }
    } elseif ($FILTROS_SHOW == 1 && $filtro_pesquisa) {
        if ($pesquisa) {
            $Str_pesquisar = $pesquisa;
            // $filtros.= FILTRO_MARCAS_NEW(0,3);
            // $filtros.= FILTRO_PRECOS_NEW(getPrecosblocos(0,3));
            $filtros .= FILTRO_CARACTERISTICAS_NEW(0, 3);
            $return  .= $filtros;
        }
    }
    elseif (($PRODS_SHOW == 1) && $filtro_pesquisa)
    {
        global $pesquisa;

        if ($pesquisa)
        {
            $searchstr = mb_strtolower(rtrim(ltrim($pesquisa)), 'UTF-8');

            $prod_id    = array();
            $maxResults = 32;

            //$prods = searchProductsMemoryTable($searchstr);
            // 1º pesquisar por ref ou EAN =

            //$prods = searchProductsByRef(1, $searchstr);
            $prods = searchProductsMemoryTable($searchstr);
            if (!empty($prods))
            {
                $prod_id = array_replace($prods, $prod_id);
            }
            else
            {
                // 2º pesquisar por nome =
                $prods = searchProductsByName(1, $searchstr);
                if (!empty($prods)) {
                    $prod_id = array_replace($prods, $prod_id);
                } else {
                    // 3º pesquisar por familia =
                    $prods = searchProductsByFamilyName(1, $searchstr);
                    if (!empty($prods)) {
                        $prod_id = array_replace($prods, $prod_id);
                    } else {
                        // 4º pesquisar por marca =
                        $prods = searchProductsByBrandName(1, $searchstr);
                        if (!empty($prods)) {
                            $prod_id = array_replace($prods, $prod_id);
                        } else {
                            // 5º pesquisar por ref no inicio ou fim
                            $total = count($prod_id);
                            if ($total <= $maxResults) {
                                $prods = searchProductsByRef(2, $searchstr);
                                if (!empty($prods)) {
                                    $prod_id = array_replace($prods, $prod_id);
                                }
                            }
                            // 6º pesquisar por nome no inicio ou fim
                            $total = count($prod_id);
                            if ($total <= $maxResults) {
                                $prods = searchProductsByName(2, $searchstr);
                                if (!empty($prods)) {
                                    $prod_id = array_replace($prods, $prod_id);
                                }
                            }
                            // 7º pesquisar por familia no inicio ou fim
                            $total = count($prod_id);
                            if ($total <= $maxResults) {
                                $prods = searchProductsByFamilyName(2, $searchstr);
                                if (!empty($prods)) {
                                    $prod_id = array_replace($prods, $prod_id);
                                }
                            }
                            // 8º pesquisar por marca no inicio ou fim
                            $total = count($prod_id);
                            if ($total <= $maxResults) {
                                $prods = searchProductsByBrandName(2, $searchstr);
                                if (!empty($prods)) {
                                    $prod_id = array_replace($prods, $prod_id);
                                }

                                $total = count($prod_id);
                                if ($total <= $maxResults) {
                                    // 9º pesquisar por ref parcial
                                    if ($total <= $maxResults) {
                                        $prods = searchProductsByRef(3, $searchstr);
                                        if (!empty($prods)) {
                                            $prod_id = array_replace($prods, $prod_id);
                                        }
                                    }
                                    // 10º pesquisar por nome parcial
                                    $total = count($prod_id);
                                    if ($total <= $maxResults) {
                                        $prods = searchProductsByName(3, $searchstr);
                                        if (!empty($prods)) {
                                            $prod_id = array_replace($prods, $prod_id);
                                        }
                                    }
                                    // 11º pesquisar por familia parcial
                                    $total = count($prod_id);
                                    if ($total <= $maxResults) {
                                        $prods = searchProductsByFamilyName(3, $searchstr);
                                        if (!empty($prods)) {
                                            $prod_id = array_replace($prods, $prod_id);
                                        }
                                    }
                                    // 12º pesquisar por marca parcial
                                    $total = count($prod_id);
                                    if ($total <= $maxResults) {
                                        $prods = searchProductsByBrandName(3, $searchstr);
                                        if (!empty($prods)) {
                                            $prod_id = array_replace($prods, $prod_id);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }



            $total  = count($prod_id);
            $return = '';
            $unico  = 0;
            if ($total == 1)
            {
                $unico = 1;
            }

            // if($log_sql == 1) echo $total.'<br>';

            $lines = '';
            if ($total > 0)
            {
                if ($unico == 1)
                {
                    reset($prod_id);
                    $prod_id = key($prod_id);
                    $return  .= '<script>window.location.href="' . seo('pages.php?page_id=' . $GLOBALS['products_page_id'],$prod_id, 2) . '";</script>';
                }
                else
                {
                    $c = 0;
                    foreach ($prod_id as $prodId => $prodName)
                    {
                        foreach (glob($GLOBALS['site_shell_url'] . "files/filtros/*_p" . $prodId . "_" . $GLOBALS['site_lang'] . ".json") as $filename)
                        {
                            $dh  = fopen($filename, 'r');
                            $prd = fread($dh, 8192);
                            if ($c > 0)
                            {
                                $lines .= ',' . $prd;
                            }
                            else
                            {
                                $lines .= $prd;
                            }
                            $c++;
                        }
                    }
                }
            }
            $filtros = '';
            if ($lines && $nojson == 0)
            {
                $lines=str_replace('"m_id" : ,"','"m_id" : "","',$lines);
                $return .= 'var products=[' . $lines . '];';
            }
            elseif ($lines && $nojson == 1)
            {
                $return .= $lines;
            }
        }
    }
    elseif(($PRODS_SHOW == 1) && $filtro_pesquisa)
    {
        global $pesquisa,$DB_host,$DB_user,$DB_pass,$DB_name;
        $existe=0;
        $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
        $rs=new DataObj;
        $rs2=new DataObj;

        if($pesquisa)
        {
            // SE ESTIVERMOS NA HOME PAGE VAMOS FAZER UMA PESQUISA DIRETA A BASE DE DADOS
            $Str_pesquisar=strtolower_min($pesquisa);

            global $DB_host,$DB_user,$DB_pass,$DB_name,$site_lang;

            $unico=1;
            $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
            $rs=new DataObj;

            // $and=' lower(pol.Cabecalho) like "%'.$Str_pesquisar.'%" ';
            $and=' lower(pl.Cabecalho) like "%'.$Str_pesquisar.'%" ';
            $and .= ' OR replace(lower(pl.Cabecalho), \' \',\'\') like "%'.$Str_pesquisar.'%" ';
            $and .= ' OR lower(p.Ref) like "%'.$Str_pesquisar.'%" ';
            // $and .= ' OR lower(pl.Texto1) like "%'.$Str_pesquisar.'%" ';
            $sql='
                    SELECT
                        p.ID as PID
                    FROM
                        products p
                        INNER JOIN products_lang pl ON pl.ID_PAI=p.ID
                        INNER JOIN products_objs po ON po.obj_type_id=p.ID
                        INNER JOIN brands b ON b.ID=p.ID_Marca
                    WHERE
                        ( '.$and.' )
                        AND p.Aproved=1
                        AND pl.Lang="'.$site_lang.'"
                        AND b.Visivel=1
                    GROUP BY
                        p.ID
                    ORDER BY
                        p.TXPV DESC
                    '.($PRODS_LIMIT > 0 ? 'Limit '.$PRODS_LIMIT: '').'
                    ';
            // echo 'a) '.$sql.'<br>';
            $rs->db_open($db_link,$DB_name,$sql);

            if($rs->EOF())
            {
                $unico=0;
                // $Str_pesquisar1=$Str_pesquisar;


                $Str_pesquisar1=explode(' ', $Str_pesquisar);
                $and1='';
                $and2='';
                for($z=0; $z<count($Str_pesquisar1); $z++)
                {
                    if($and1 != '') $and1 .= ' AND lower(pl.Cabecalho) like "%'.$Str_pesquisar1[$z].'%"';
                    else $and1 .= ' lower(pl.Cabecalho) like "%'.$Str_pesquisar1[$z].'%"';

                    if($and2 != '') $and2 .= ' AND lower(pl.Texto1) like "%'.$Str_pesquisar1[$z].'%"';
                    else $and2 .= ' lower(pl.Texto1) like "%'.$Str_pesquisar1[$z].'%"';
                }
                // $and=' (pl.Cabecalho like "%'.$Str_pesquisar1.'%" A pl.Cabecalho like "%'.$Str_pesquisar2.'%") ';
                // $and .= ' OR (p.Ref like "%'.$Str_pesquisar1.'%" OR p.Ref like "%'.$Str_pesquisar2.'%") ';
                // $and .= ' OR (pl.Texto1 like "%'.$Str_pesquisar1.'%" OR pl.Texto1 like "%'.$Str_pesquisar2.'%") ';
                $sql='
                        SELECT
                            p.ID as PID
                        FROM
                            products p
                            INNER JOIN products_lang pl ON pl.ID_PAI=p.ID
                            INNER JOIN products_objs po ON po.obj_type_id=p.ID
                            INNER JOIN brands b ON b.ID=p.ID_Marca
                        WHERE
                            (( '.$and1.' ) OR ( '.$and2.' ))
                            AND p.Aproved=1
                            AND pl.Lang="'.$site_lang.'"
                            AND b.Visivel=1
                        GROUP BY
                            p.ID
                        ORDER BY
                        p.TXPV DESC
                        '.($PRODS_LIMIT > 0 ? 'Limit '.$PRODS_LIMIT: '').'
                    ';
                    // echo 'b) '.$sql;
                    $rs->db_open($db_link,$DB_name,$sql);
                    if($rs->EOF() && !is_numeric($Str_pesquisar))
                    {
                        $unico=0;
                        $Str_pesquisar1=$Str_pesquisar;
                        $Str_pesquisar2=$Str_pesquisar;

                            $Str_pesquisar1=substr($Str_pesquisar,0,strlen($Str_pesquisar1)-1);
                            $Str_pesquisar2=substr($Str_pesquisar,1,strlen($Str_pesquisar1));
                            // $and=' (pol.Cabecalho like "%'.$Str_pesquisar1.'%" OR pol.Cabecalho like "%'.$Str_pesquisar2.'%") ';
                            $and=' (lower(pl.Cabecalho) like "%'.$Str_pesquisar1.'%" OR lower(pl.Cabecalho) like "%'.$Str_pesquisar2.'%") ';
                            $and .= ' OR (lower(p.Ref) like "%'.$Str_pesquisar1.'%" OR lower(p.Ref) like "%'.$Str_pesquisar2.'%") ';
                            $and .= ' OR (lower(pl.Texto1) like "%'.$Str_pesquisar1.'%" OR lower(pl.Texto1) like "%'.$Str_pesquisar2.'%") ';
                            $sql='
                                    SELECT
                                        p.ID as PID
                                    FROM
                                        products p
                                        INNER JOIN products_lang pl ON pl.ID_PAI=p.ID
                                        INNER JOIN products_objs po ON po.obj_type_id=p.ID
                                        INNER JOIN brands b ON b.ID=p.ID_Marca
                                    WHERE
                                        ( '.$and.' )
                                        AND p.Aproved=1
                                        AND pl.Lang="'.$site_lang.'"
                                        AND b.Visivel=1
                                    GROUP BY
                                        p.ID
                                    ORDER BY
                                    p.TXPV DESC
                                    '.($PRODS_LIMIT > 0 ? 'Limit '.$PRODS_LIMIT: '').'
                                ';
                                $rs->db_open($db_link,$DB_name,$sql);

                    }
            }



            $total=$rs->db_rows;	$return='';

            $lines='';
            if($total > 0)
            {
                if($total==1 && $unico==1 && $PRODS_LIMIT==0)
                {
                    $prod_id=$rs->db_data['PID'];
                    $return .=  '<script>window.location.href="'.seo('pages.php?page_id='.$GLOBALS['products_page_id'], $prod_id, 2).'";</script>';
                }
                else
                {
                    while(!$rs->EOF())
                    {
                        $prod_id=$rs->db_data['PID'];

                        foreach (glob($GLOBALS['site_shell_url']."files/filtros/*_p".$prod_id."_".$GLOBALS['site_lang'].".json") as $filename)
                        {
                            $dh=fopen($filename, 'r'); $prd=fread($dh, filesize($filename));
                            if($b > 0) $lines .= ','.$prd; else $lines .= $prd;
                            $b++;
                        }
                        $rs->db_next();
                    }
                }
            }
            $rs->db_close();
            $filtros='';
            if($lines && $nojson == 0) $return .=  'var products=['.$lines.'];';
            elseif($lines && $nojson == 1) $return .= $lines;
        }
    } 

    return $return;
}

function stripAccents($str)
{
    return strtr(utf8_decode($str), utf8_decode('àáâãäçèéêëìíîïñòóôõöùúûüýÿÀÁÂÃÄÇÈÉÊËÌÍÎÏÑÒÓÔÕÖÙÚÛÜÝ'),
        'aaaaaceeeeiiiinooooouuuuyyAAAAACEEEEIIIINOOOOOUUUUY');
}

function stripPlural($str)
{
    if (mb_substr($str, -2) == 'as') {
        $str = str_replace('as', 'a', $str);
    }
    if (mb_substr($str, -3) == 'ies') {
        $str = str_replace('ies', 'y', $str);
    }
    if (mb_substr($str, -2) == 'ies') {
        $str = str_replace('es', 'e', $str);
    }
    if (mb_substr($str, -2) == 'is') {
        $str = str_replace('is', 'i', $str);
    }
    if (mb_substr($str, -2) == 'os') {
        $str = str_replace('os', 'o', $str);
    }
    if (mb_substr($str, -2) == 'us') {
        $str = str_replace('us', 'u', $str);
    }
    if (mb_substr($str, -2) == 's') {
        $str = str_replace('s', '', $str);
    }

    return $str;
}



function searchProductsByRef($type = 1, $searchstr='')
{
    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars)) {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }

    $and = '';
    if ($type == 1)
    {
        $and .= " LOWER(p.Ref) = '$searchstr' ";
        $and .= " OR LOWER(p.Ref_ean)='$searchstr' ";
    }
    else
    {
        $searchSemAcentos                = stripAccents($searchstr);
        $searchComPalavrasMeio           = str_replace(' ', '%', $searchstr);
        $searchSemPlural                 = stripPlural($searchstr);
        $searchPalavras                  = explode(' ', $searchstr);
        $searchVariasPalavras            = implode(',', $searchPalavras);
        $searchVariasPalavrasSemAccentos = $searchPalavras;
        foreach ($searchVariasPalavrasSemAccentos as $pos => $palavra)$searchVariasPalavrasSemAccentos[$pos] = stripAccents($palavra);
        $searchVariasPalavrasSemAccentos = implode(',', $searchVariasPalavrasSemAccentos);
        $searchVariasPalavrasSemPlural   = $searchPalavras;
        foreach ($searchVariasPalavrasSemPlural as $pos => $palavra)$searchVariasPalavrasSemPlural[$pos] = stripPlural($palavra);
        $searchVariasPalavrasSemPlural = implode(',', $searchVariasPalavrasSemPlural);
        $searchComPalavrasMeioSemPlural = $searchPalavras;
        foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra)$searchComPalavrasMeioSemPlural[$pos] = stripPlural($palavra);

        if ($type == 2)
        {
            $and .= " LOWER(p.Ref) like '%$searchstr' OR LOWER(p.Ref) like '$searchstr%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchSemAcentos' OR LOWER(p.Ref) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchComPalavrasMeio' OR LOWER(p.Ref) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchSemPlural' OR LOWER(p.Ref) like '$searchSemPlural%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchstr' OR LOWER(p.Ref_ean) like '$searchstr%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchSemAcentos' OR LOWER(p.Ref_ean) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchComPalavrasMeio' OR LOWER(p.Ref_ean) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchSemPlural' OR LOWER(p.Ref_ean) like '$searchSemPlural%' ";
        }
        elseif ($type == 3)
        {
            $and .= " LOWER(p.Ref) like '%$searchstr' OR LOWER(p.Ref) like '$searchstr%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchSemAcentos' OR LOWER(p.Ref) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchComPalavrasMeio' OR LOWER(p.Ref) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchSemPlural' OR LOWER(p.Ref) like '$searchSemPlural%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchstr' OR LOWER(p.Ref_ean) like '$searchstr%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchSemAcentos' OR LOWER(p.Ref_ean) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchComPalavrasMeio' OR LOWER(p.Ref_ean) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchSemPlural' OR LOWER(p.Ref_ean) like '$searchSemPlural%' ";
            $and .= " OR (INSTR('$searchstr', LOWER(p.Ref)) > 0 AND p.Ref <> '') OR LOWER(p.Ref) like '%$searchstr%' ";
            $and .= " OR (INSTR('$searchSemAcentos', LOWER(p.Ref)) > 0 AND p.Ref <> '') OR LOWER(p.Ref) like '%$searchSemAcentos%' ";
            $and .= " OR LOWER(p.Ref) like '%$searchComPalavrasMeio%' ";
            $and .= " OR (INSTR('$searchSemPlural', LOWER(p.Ref)) > 0 AND p.Ref <> '') OR LOWER(p.Ref) like '%$searchSemPlural%' ";
            $and .= " OR (INSTR('$searchstr', LOWER(p.Ref_ean)) > 0 AND p.Ref_ean <> '') OR LOWER(p.Ref_ean) like '%$searchstr%' ";
            $and .= " OR (INSTR('$searchSemAcentos', LOWER(p.Ref_ean)) > 0 AND p.Ref_ean <> '') OR LOWER(p.Ref_ean) like '%$searchSemAcentos%' ";
            $and .= " OR LOWER(p.Ref_ean) like '%$searchComPalavrasMeio%' ";
            $and .= " OR (INSTR('$searchSemPlural', LOWER(p.Ref_ean)) > 0 AND p.Ref_ean <> '') OR LOWER(p.Ref_ean) like '%$searchSemPlural%' ";
            $and .= " OR LOWER(p.Ref) IN ('$searchVariasPalavras') ";
            $and .= " OR LOWER(p.Ref) IN ('$searchVariasPalavrasSemAccentos') ";
            $and .= " OR LOWER(p.Ref) IN ('$searchVariasPalavrasSemPlural') ";
            foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
                $and .= " OR LOWER(p.Ref) like '%$palavra%' ";
            }
            $and .= " OR LOWER(p.Ref_ean) IN ('$searchVariasPalavras') ";
            $and .= " OR LOWER(p.Ref_ean) IN ('$searchVariasPalavrasSemAccentos') ";
            $and .= " OR LOWER(p.Ref_ean) IN ('$searchVariasPalavrasSemPlural') ";
            foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
                $and .= " OR LOWER(p.Ref_ean) like '%$palavra%' ";
            }
        }
    }

    $prods=array();

    $sql = " SELECT p.ID, pl.Cabecalho FROM products p INNER JOIN products_lang AS pl ON pl.ID_PAI=p.ID WHERE ( " . $and . " ) AND p.Aproved=1 AND pl.Lang='{$GLOBALS['site_lang']}' GROUP BY p.ID ORDER BY pl.Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF())
    {
        while (!$rs->EOF())
        {
            $prods[$rs->db_data['ID']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
    }
    $rs->db_close();

    return $prods;
}

function searchProductsByName($type = 1, $searchstr)
{
    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars)) {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    $prods                           = array();

    if ($type == 1)
    {
        $and = " LOWER(pl.Cabecalho) Like '%$searchstr%' ";
    }
    else
    {
        $searchSemAcentos                = stripAccents($searchstr);
        $searchComPalavrasMeio           = str_replace(' ', '%', $searchstr);
        $searchSemPlural                 = stripPlural($searchstr);
        $searchPalavras                  = explode(' ', $searchstr);
        $searchVariasPalavras            = implode(',', $searchPalavras);
        $searchVariasPalavrasSemAccentos = $searchPalavras;
        foreach ($searchVariasPalavrasSemAccentos as $pos => $palavra)$searchVariasPalavrasSemAccentos[$pos] = stripAccents($palavra);
        $searchVariasPalavrasSemAccentos = implode(',', $searchVariasPalavrasSemAccentos);
        $searchVariasPalavrasSemPlural   = $searchPalavras;
        foreach ($searchVariasPalavrasSemPlural as $pos => $palavra)$searchVariasPalavrasSemPlural[$pos] = stripPlural($palavra);
        $searchVariasPalavrasSemPlural = implode(',', $searchVariasPalavrasSemPlural);
        $searchComPalavrasMeioSemPlural = $searchPalavras;
        foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra)$searchComPalavrasMeioSemPlural[$pos] = stripPlural($palavra);

        $and = '';
        if ($type == 2)
        {
            $and .= " LOWER(pl.Cabecalho) like '%$searchstr' OR LOWER(pl.Cabecalho) like '$searchstr%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchSemAcentos' OR LOWER(pl.Cabecalho) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchComPalavrasMeio' OR LOWER(pl.Cabecalho) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchSemPlural' OR LOWER(pl.Cabecalho) like '$searchSemPlural%' ";
        } elseif ($type == 3) {
            $and .= " LOWER(pl.Cabecalho) like '%$searchstr' OR LOWER(pl.Cabecalho) like '$searchstr%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchSemAcentos' OR LOWER(pl.Cabecalho) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchComPalavrasMeio' OR LOWER(pl.Cabecalho) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchSemPlural' OR LOWER(pl.Cabecalho) like '$searchSemPlural%' ";
            $and .= " OR (INSTR('$searchstr', LOWER(pl.Cabecalho)) > 0 AND pl.Cabecalho <> '') OR LOWER(pl.Cabecalho) like '%$searchstr%' ";
            $and .= " OR (INSTR('$searchSemAcentos', LOWER(pl.Cabecalho)) > 0 AND pl.Cabecalho <> '') OR LOWER(pl.Cabecalho) like '%$searchSemAcentos%' ";
            $and .= " OR LOWER(pl.Cabecalho) like '%$searchComPalavrasMeio%' ";
            $and .= " OR (INSTR('$searchSemPlural', LOWER(pl.Cabecalho)) > 0 AND pl.Cabecalho <> '') OR LOWER(pl.Cabecalho) like '%$searchSemPlural%' ";
            $and .= " OR LOWER(pl.Cabecalho) IN ('$searchVariasPalavras') ";
            $and .= " OR LOWER(pl.Cabecalho) IN ('$searchVariasPalavrasSemAccentos') ";
            $and .= " OR LOWER(pl.Cabecalho) IN ('$searchVariasPalavrasSemPlural') ";
            foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
                $and .= " OR LOWER(pl.Cabecalho) like '%$palavra%' ";
            }
        }
    }

    $sql = " SELECT p.ID, pl.Cabecalho FROM products p INNER JOIN products_lang AS pl ON pl.ID_PAI=p.ID WHERE ( " . $and . " ) AND p.Aproved=1 AND pl.Lang='{$GLOBALS['site_lang']}' GROUP BY p.ID ORDER BY pl.Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF()) {
        while (!$rs->EOF()) {
            $prods[$rs->db_data['ID']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
    }
    $rs->db_close();

    return $prods;
}

function searchProductsByFamilyName($type = 1, $searchstr)
{
    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars)) {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    $prods                           = array();

    $and = '';
    if ($type == 1)
    {
        $and .= " LOWER(pfl.Cabecalho) Like '%$searchstr%' ";
    }
    else
    {
        $searchSemAcentos                = stripAccents($searchstr);
        $searchComPalavrasMeio           = str_replace(' ', '%', $searchstr);
        $searchSemPlural                 = stripPlural($searchstr);
        $searchPalavras                  = explode(' ', $searchstr);
        $searchVariasPalavras            = implode(',', $searchPalavras);
        $searchVariasPalavrasSemAccentos = $searchPalavras;
        foreach ($searchVariasPalavrasSemAccentos as $pos => $palavra) {
            $searchVariasPalavrasSemAccentos[$pos] = stripAccents($palavra);
        }
        $searchVariasPalavrasSemAccentos = implode(',', $searchVariasPalavrasSemAccentos);
        $searchVariasPalavrasSemPlural   = $searchPalavras;
        foreach ($searchVariasPalavrasSemPlural as $pos => $palavra) {
            $searchVariasPalavrasSemPlural[$pos] = stripPlural($palavra);
        }
        $searchVariasPalavrasSemPlural = implode(',', $searchVariasPalavrasSemPlural);

        $searchComPalavrasMeioSemPlural = $searchPalavras;
        foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
            $searchComPalavrasMeioSemPlural[$pos] = stripPlural($palavra);
        }

        if ($type == 2)
        {
            $and .= " LOWER(pfl.Cabecalho) like '%$searchstr' OR LOWER(pfl.Cabecalho) like '$searchstr%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchSemAcentos' OR LOWER(pfl.Cabecalho) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchComPalavrasMeio' OR LOWER(pfl.Cabecalho) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchSemPlural' OR LOWER(pfl.Cabecalho) like '$searchSemPlural%' ";
        } elseif ($type == 3) {
            $and .= " LOWER(pfl.Cabecalho) like '%$searchstr' OR LOWER(pfl.Cabecalho) like '$searchstr%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchSemAcentos' OR LOWER(pfl.Cabecalho) like '$searchSemAcentos%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchComPalavrasMeio' OR LOWER(pfl.Cabecalho) like '$searchComPalavrasMeio%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchSemPlural' OR LOWER(pfl.Cabecalho) like '$searchSemPlural%' ";
            $and .= " OR (INSTR('$searchstr', LOWER(pfl.Cabecalho)) > 0 AND pfl.Cabecalho <> '') OR LOWER(pfl.Cabecalho) like '%$searchstr%' ";
            $and .= " OR (INSTR('$searchSemAcentos', LOWER(pfl.Cabecalho)) > 0 AND pfl.Cabecalho <> '') OR LOWER(pfl.Cabecalho) like '%$searchSemAcentos%' ";
            $and .= " OR LOWER(pfl.Cabecalho) like '%$searchComPalavrasMeio%' ";
            $and .= " OR (INSTR('$searchSemPlural', LOWER(pfl.Cabecalho)) > 0 AND pfl.Cabecalho <> '') OR LOWER(pfl.Cabecalho) like '%$searchSemPlural%' ";
            $and .= " OR LOWER(pfl.Cabecalho) IN ('$searchVariasPalavras') ";
            $and .= " OR LOWER(pfl.Cabecalho) IN ('$searchVariasPalavrasSemAccentos') ";
            $and .= " OR LOWER(pfl.Cabecalho) IN ('$searchVariasPalavrasSemPlural') ";
            foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
                $and .= " OR LOWER(pfl.Cabecalho) like '%$palavra%' ";
            }
        }
    }

    $sql = " SELECT p.ID, pl.Cabecalho FROM products p INNER JOIN products_lang AS pl ON pl.ID_PAI=p.ID INNER JOIN filters_products AS fp ON fp.prod_id=p.ID INNER JOIN products_families AS pf ON (fp.fam_id1=pf.ID OR fp.fam_id2=pf.ID OR fp.fam_id3=pf.ID OR fp.fam_id4=pf.ID) INNER JOIN products_families_lang AS pfl ON pfl.ID_PAI=pf.ID WHERE ( " . $and . " ) AND p.Aproved=1 AND pl.Lang='{$GLOBALS['site_lang']}' AND pf.Visivel=1 AND pfl.Lang='{$GLOBALS['site_lang']}' GROUP BY p.ID ORDER BY pl.Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF()) {
        while (!$rs->EOF()) {
            $prods[$rs->db_data['ID']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
    }
    $rs->db_close();

    return $prods;
}

function searchProductsByBrandName($type = 1, $searchstr)
{
    $db_link     = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs          = new DataObj();
    $PRODS_LIMIT = 0;
    if (!empty($vars) && array_key_exists('PRODS_LIMIT', $vars)) {
        $PRODS_LIMIT = $vars['PRODS_LIMIT'];
    }
    $prods                           = array();
    $searchSemAcentos                = stripAccents($searchstr);
    $searchComPalavrasMeio           = str_replace(' ', '%', $searchstr);
    $searchSemPlural                 = stripPlural($searchstr);
    $searchPalavras                  = explode(' ', $searchstr);
    $searchVariasPalavras            = implode(',', $searchPalavras);
    $searchVariasPalavrasSemAccentos = $searchPalavras;
    foreach ($searchVariasPalavrasSemAccentos as $pos => $palavra) {
        $searchVariasPalavrasSemAccentos[$pos] = stripAccents($palavra);
    }
    $searchVariasPalavrasSemAccentos = implode(',', $searchVariasPalavrasSemAccentos);
    $searchVariasPalavrasSemPlural   = $searchPalavras;
    foreach ($searchVariasPalavrasSemPlural as $pos => $palavra) {
        $searchVariasPalavrasSemPlural[$pos] = stripPlural($palavra);
    }
    $searchVariasPalavrasSemPlural = implode(',', $searchVariasPalavrasSemPlural);

    $searchComPalavrasMeioSemPlural = $searchPalavras;
    foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
        $searchComPalavrasMeioSemPlural[$pos] = stripPlural($palavra);
    }
    $and = '';
    if ($type == 1) {
        $and .= " LOWER(bl.Nome) = '$searchstr' ";
    } elseif ($type == 2) {
        $and .= " LOWER(bl.Nome) like '%$searchstr' OR LOWER(bl.Nome) like '$searchstr%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchSemAcentos' OR LOWER(bl.Nome) like '$searchSemAcentos%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchComPalavrasMeio' OR LOWER(bl.Nome) like '$searchComPalavrasMeio%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchSemPlural' OR LOWER(bl.Nome) like '$searchSemPlural%' ";
    } elseif ($type == 3) {
        $and .= " LOWER(bl.Nome) like '%$searchstr' OR LOWER(bl.Nome) like '$searchstr%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchSemAcentos' OR LOWER(bl.Nome) like '$searchSemAcentos%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchComPalavrasMeio' OR LOWER(bl.Nome) like '$searchComPalavrasMeio%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchSemPlural' OR LOWER(bl.Nome) like '$searchSemPlural%' ";
        $and .= " OR (INSTR('$searchstr', LOWER(bl.Nome)) > 0 AND bl.Nome <> '') OR LOWER(bl.Nome) like '%$searchstr%' ";
        $and .= " OR (INSTR('$searchSemAcentos', LOWER(bl.Nome)) > 0 AND bl.Nome <> '') OR LOWER(bl.Nome) like '%$searchSemAcentos%' ";
        $and .= " OR LOWER(bl.Nome) like '%$searchComPalavrasMeio%' ";
        $and .= " OR (INSTR('$searchSemPlural', LOWER(bl.Nome)) > 0 AND bl.Nome <> '') OR LOWER(bl.Nome) like '%$searchSemPlural%' ";
        $and .= " OR LOWER(bl.Nome) IN ('$searchVariasPalavras') ";
        $and .= " OR LOWER(bl.Nome) IN ('$searchVariasPalavrasSemAccentos') ";
        $and .= " OR LOWER(bl.Nome) IN ('$searchVariasPalavrasSemPlural') ";
        foreach ($searchComPalavrasMeioSemPlural as $pos => $palavra) {
            $and .= " OR LOWER(bl.Nome) like '%$palavra%' ";
        }
    }

    $sql = " SELECT p.ID, pl.Cabecalho FROM products p INNER JOIN products_lang AS pl ON pl.ID_PAI=p.ID INNER JOIN filters_products AS fp ON fp.prod_id=p.ID INNER JOIN brands AS b ON fp.marca_id=b.ID INNER JOIN brands_lang AS bl ON bl.ID_PAI=b.ID WHERE ( " . $and . " ) AND p.Aproved=1 AND pl.Lang='{$GLOBALS['site_lang']}' AND b.Visivel=1 AND bl.Lang='{$GLOBALS['site_lang']}' GROUP BY p.ID ORDER BY pl.Cabecalho ASC " . ($PRODS_LIMIT > 0 ? 'Limit ' . $PRODS_LIMIT : '');
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    if (!$rs->EOF()) {
        while (!$rs->EOF()) {
            $prods[$rs->db_data['ID']] = $rs->db_data['Cabecalho'];
            $rs->db_next();
        }
    }
    $rs->db_close();

    return $prods;
}



function getCategoriesProds($prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name;
    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs = new DataObj;
    $sql = "SELECT filtros_rel as filtros_rel2 FROM filters_products_fast WHERE prod_id = $prod_id";

    $rs->db_open($db_link,$DB_name,$sql);
    $return = $rs->EOF() ? null : formatProductFilterCategories($rs->db_data['filtros_rel2']);
    $rs->db_close();
    return $return;
}

function getSearchProductCategoryRows(array $productIds): ?array
{
    global $DB_host,$DB_user,$DB_pass,$DB_name;
    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs = new DataObj;
    $rowsByProduct = [];

    foreach (array_chunk($productIds, 500) as $ids) {
        $idList = implode(',', array_map('intval', $ids));
        $sql = "SELECT prod_id, filtros_rel FROM filters_products_fast WHERE prod_id IN ($idList)";
        if (!$rs->db_open($db_link, $DB_name, $sql)) {
            $rs->db_close();
            return null;
        }
        while (!$rs->EOF()) {
            $rowsByProduct[$rs->db_data['prod_id']] = $rs->db_data['filtros_rel'];
            $rs->db_next();
        }
        $rs->db_close();
    }

    return $rowsByProduct;
}

function formatProductFilterCategories($combo, ?array &$valueNames = null): string
{
    $categories = [];
    foreach (explode(';', (string) $combo) as $value) {
        $components = explode('_', $value);
        $categoryId = $components[0];
        $valueId = $components[1] ?? '';
        if ($categoryId === '' || $valueId === '') {
            continue;
        }

        if ($valueNames === null) {
            $name = str_replace('"', '', (string) buscavalorfiltros($valueId));
        } else {
            if (!array_key_exists($valueId, $valueNames)) {
                $valueNames[$valueId] = str_replace('"', '', (string) buscavalorfiltros($valueId));
            }
            $name = $valueNames[$valueId];
        }
        $categories[] = '{ "cat" : "'.$name.'","c_id" : "'.$categoryId.'_'.$valueId.'" }';
    }

    return implode(',', $categories);
}

function getCategoriesProds______($prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name;
    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs = new DataObj;    
    $sql = "SELECT filtros_rel2 FROM filters_products WHERE prod_id = $prod_id limit 0,1";

    $rs->db_open($db_link,$DB_name,$sql);
    if(!$rs->EOF())
    {
        $combo = $rs->db_data["filtros_rel2"];
        $combos_separados=explode(";",$combo);
        $return='';
        foreach($combos_separados as $values)
        {
            $componentes=explode("_",$values);
            $id_cat=$componentes[0];
            $id_value=$componentes[1];
            
            if($id_cat!='' && $id_value!='')
            {
                $valor_name=buscavalorfiltros($id_value);
                if($return != '') $return .= ',{ "cat" : "'.$valor_name.'","c_id" : "'.$id_cat.'_'.$id_value.'" }';
                else $return .= '{ "cat" : "'.$valor_name.'","c_id" : "'.$id_cat.'_'.$id_value.'" }';
            }
        }
    }
    $rs->db_close();
    return $return;
}

function getCategoriesProds_($prod_id=0)
{
    global $DB_host,$DB_user,$DB_pass,$DB_name;
    $db_link = db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $familia = new DataObj;
    $sql = 'SELECT cat_id,valor_id FROM filters_products WHERE prod_id='.$prod_id.' GROUP BY valor_id ';

    $familia->db_open($db_link,$DB_name,$sql);
    if(!$familia->EOF())
    {
        $old_cat_id = array('');
        while(!$familia->EOF())
        {
            $valor_id=$familia->db_data['valor_id'];
            $valor_nome=buscavalorfiltros($valor_id);
            if($valor_nome) $arr_valores[] = array($familia->db_data['cat_id'].'_'.$valor_id, $valor_nome);
            $familia->db_next();
        }
    }
    $familia->db_close();
    $return='';
    for($a=0; $a < count($arr_valores); $a++)
    {
        if($a > 0) $return .= ',{ "cat" : "'.$arr_valores[$a][1].'","c_id" : "'.$arr_valores[$a][0].'" }';
        else $return .= '{ "cat" : "'.$arr_valores[$a][1].'","c_id" : "'.$arr_valores[$a][0].'" }';
    }
    return $return;
}
function getFamiliesProds($families=array())
{
    if ($families === null) return '';

    $return='';
    for($a=0; $a < count($families); $a++)
    {
        if($a > 0) $return .= ',{ "fam" : "'.$families[$a][0].'","f_id" : '.$families[$a][1].' }';
        else $return .= '{ "fam" : "'.$families[$a][0].'","f_id" : '.$families[$a][1].' }';
    }
    return $return;
}
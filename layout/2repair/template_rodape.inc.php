<?php 
        if($GLOBALS['rodape'] && !isset($_GET['popup'])) put_content($rodape);
        $search_token = gerarCSFRToken(100, 'search_token');
    ?>
    </div>
    <!-- Start of Sticky Footer -->
    <div class="sticky-footer sticky-content fix-bottom">
        <a href="index.php" class="sticky-link active">
            <i class="w-icon-home"></i>
            <p>Home</p>
        </a>
        <? /*<a href="#" class="sticky-link">
            <i class="w-icon-category"></i>
            <p>Shop</p>
        </a>*/?>
        <a href="p5-registo-utilizador-pt" class="sticky-link">
            <i class="w-icon-account"></i>
            <p>Área Reservada</p>
        </a>
        <a href="p27-carrinho-finalizar-pt" class="sticky-link">
            <i class="w-icon-cart"></i>
            <p>Carrinho</p>
        </a>
        <div class="header-search hs-toggle dir-up">
            <a class="search-toggle sticky-link" onclick="showMobile()">
                <i class="w-icon-search"></i>
                <p>Pesquisa</p>
            </a>
            <form id="searchbox_mobile" action="<?php echo seo('pages.php?page_id='.$GLOBALS['pesquisa_page_id']) ?>" class="input-wrapper">
                <input type="hidden" name="token" value="<?php echo $search_token; ?>"/>
                <script>
                    function validarPesquisa_mobile2() { $("#pesquisa-mobile").val() = $("#pesquisa-mobile2").val();validarPesquisa_mobile();}
                </script>

                <input id="pesquisa-mobile2" type="text" class="form-control" name="search" autocomplete="off" placeholder="search" required />
                <button onclick="$('#searchbox_mobile').submit()" class="btn btn-search" type="submit">
                    <i class="w-icon-search"></i>
                </button>
            </form>
        </div>
    </div>
    <!-- End of Sticky Footer -->

    <!-- Start of Scroll Top -->
    <a id="scroll-top" class="scroll-top" href="#top" title="Top" role="button">
        <i class="w-icon-angle-up"></i>
        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 70 70">
            <circle id="progress-indicator" fill="transparent" stroke="#000000" stroke-miterlimit="10" cx="35" cy="35"
                r="34" style="stroke-dasharray: 16.4198, 400;"></circle>
        </svg>
    </a>
    <!-- End of Scroll Top -->

    <div id="search_mobile" class="search_mobile">
        <form name="pesquisa2" id="searchbox2" action="<?=seo('pages.php?page_id='.$GLOBALS['pesquisa_page_id'])?>" method="GET" onsubmit="return validarPesquisa_mobile()">
            <div style="width:100%;height:40px;padding:5px;border-bottom:solid 1px #ccc">
                <input placeholder="Introduza o nome do artigo..."  onkeyup="showMobileHints();" autocomplete="off" type="text" value="" id="pesquisa-mobile" name="pesquisa" style="font-size:16px;width:100%;left:40px;position:fixed;height:30px;border:0" />
                <div style="position:fixed;top:0;left:0;z-index:99999;height:30px;line-height:30px;margin-left:10px;margin-top:7px;width:40px"><a class="profile-toggle" onclick="hideMobile()"><i style="font-size:20px;color:#000" class="fa fa-arrow-left" aria-hidden="true"></i> </a></div>
            </div>
            <div id="search_mobile_hinters" class="search_mobile_hinters"></div>
        </form>
    </div>

    <!-- Start of Mobile Menu -->
    <div class="mobile-menu-wrapper">
        <div class="mobile-menu-overlay"></div>
        <!-- End of .mobile-menu-overlay -->

        <a href="#" class="mobile-menu-close"><i class="close-icon"></i></a>
        <!-- End of .mobile-menu-close -->

        <div class="mobile-menu-container scrollable">

            <script>
                function validarPesquisa_mobile() { if($.trim($("#pesquisa-mobile").val()) != "") return true; else {   Apprise("O campo de pesquisa encontra-se vazio.");  return false;}}

                var timer = 0;

                function showMobile()
                {
                    $(".app-header").hide();
                    $(".homepageContainer").hide();
                    $("#search_mobile").show();
                    $("#search_mobile_hinters").show();
                    $("#pesquisa-mobile").focus();
                }
                function hideMobile()
                {
                    $("#search_mobile").hide();
                    $("#search_mobile_hinters").hide();
                    $(".app-header").show();
                    $(".homepageContainer").show();
                }
                function showMobileHints()
                {
                    if($("#pesquisa-mobile").val() != "")
                    {                                   
                        clearTimeout(timer);                                    
                        timer = setTimeout(function () {
                            var str = $("#pesquisa-mobile").val();
                            $.ajax({type: "GET",url: SITE_HTTP_AJAX_URL+"livesearchm.php",data: { q: str }}).done(function(resultado){$("#search_mobile_hinters").html(resultado);});
                        }, 1000 || 0);
                    }
                }
            </script>

            <form name="pesquisa2" id="searchbox2" style="z-index: 9999999;position: relative;" action="p4-pesquisa-pt" method="get" class="input-wrapper" method="GET" onsubmit="return validarPesquisa_mobile()">
                <input type="text" id="pesquisa-mobile" class="form-control" name="pesquisa" autocomplete="off" placeholder="Pesquisa" required onfocus="showMobile()" />
                <button onclick="$('#searchbox2').submit();" class="btn btn-search" type="submit">
                    <i class="w-icon-search"></i>
                </button>
            </form>
            <!-- End of Search Form -->
            <div class="tab">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a href="#main-menu" class="nav-link active">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a href="#categories" class="nav-link">Categorias</a>
                    </li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane active" id="main-menu">
                    <ul class="mobile-menu"><? cria_menu_mobile(1); ?></ul>
                </div>
                <div class="tab-pane" id="categories">
                    <ul class="mobile-menu">
                        <?  //familias_no_menu()?>

                        <?php
                        // function familias_no_menu()
                        // { 

                            global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
                            $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
                            $rs=new Dataobj; 
                            $rs2=new Dataobj;
                            $sql = 'SELECT pf.*,Cabecalho,Cabecalho2 from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID 
                                    WHERE pf.visivel=1 AND pfl.Lang="'.$GLOBALS['site_lang'].'"
                                    AND pf.ID_ORG=80
                                    ORDER BY pf.Ordem ASC limit 0,20';
                            $rs->db_open($db_link,$DB_name,$sql);
                            if(!$rs->EOF()){
                                while(!$rs->EOF()){
                                    $IDb = $rs->db_data['ID'];
                                    $img_ext = $rs->db_data['img_ext'];
                                    $Cabecalho = $rs->db_data['Cabecalho'];
                                    $Cabecalho2 = $rs->db_data['Cabecalho2'];
                                    $img_src = '';
                                    if(file_exists('files/products_families/'.$IDb.'_2.'.$img_ext) && $img_ext!='') $img_src = 'files/products_families/'.$IDb.'_2.'.$img_ext.'';

                                    if($Cabecalho2 != '') $p_seo = seo('pages.php?page_id='.$Cabecalho2);
                                    else $p_seo = seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);

                                    ?>
                                    <li class="has-submenu_new">
                                        <a href="javascript:;" target="_self" onclick="window.location.href='<?= $p_seo?>'"> <?=$Cabecalho?></a>
                                        <? //sub_familias_no_menu($IDb); ?>
                                    </li>
                                    <?
                                    $rs->db_next();
                                }
                            }
                            $rs->db_close();
                        // }

                        ?>
                        <? /*
                        <li>
                            <a href="p146-c-146-page-pt" class="font-weight-bold text-primary text-uppercase ls-25">
                                View All Categories<i class="w-icon-angle-right"></i>
                            </a>
                        </li>*/?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <!-- End of Mobile Menu -->
    <!-- Plugin JS File -->
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/sticky/sticky.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/parallax/parallax.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/jquery.plugin/jquery.plugin.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/swiper/swiper-bundle.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/imagesloaded/imagesloaded.pkgd.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/isotope/isotope.pkgd.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/skrollr/skrollr.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/magnific-popup/jquery.magnific-popup.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/zoom/jquery.zoom_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/jquery.countdown/jquery.countdown.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/photoswipe/photoswipe.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/vendor/photoswipe/photoswipe-ui-default.min_v_<?=dumpcache?>.js"></script>
    <script src="<?=SITE_HTTP_URL?>layout/<?=PROJETO?>/assets/js/main_v_<?=dumpcache?>.js?v=<?=filemtime(__DIR__.'/assets/js/main.js')?>"></script>
    <? include $path.'../cookies/memogadgetcookiebot.php'; ?>
<?php
    require_once dirname(dirname(__DIR__)).'/core/site_popups.php';
    if (site_popups_homepage(isset($page_id) ? $page_id : 0)) {
?>
    <link rel="stylesheet" href="<?=SITE_HTTP_URL?>layout/2repair/css/site-popups.css?v=2">
    <script defer src="<?=SITE_HTTP_URL?>layout/2repair/js/site-popups.js?v=2" data-popup-endpoint="<?=htmlspecialchars(SITE_HTTP_URL.'ajax/site_popup.php', ENT_QUOTES, 'UTF-8')?>"></script>
<?php } ?>
</body>
</html>

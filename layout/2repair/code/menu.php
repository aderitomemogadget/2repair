<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__)
{
	exit();
}

function show_multiple_menus($id=0)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj;
    $return='';
	$cache_filename=SITE_SHELL_URL.'files/tmp/show_multiple_menus_'.$id.'_'.$GLOBALS['site_lang'].'.txt';
	$gerar='';

	if(isset($_GET['gerar'])) $gerar=intval($_GET['gerar']);
	if($gerar!=1 && file_exists($cache_filename) ) $return=file_get_contents($cache_filename);
	else
	{

		// $sql='SELECT ID, TipoMenu FROM menus_links WHERE ID_ORG="'.$id.'" AND Visivel=1 ORDER BY Ordem ASC';
		$sql='SELECT menus_links.ID, menus_links.TipoMenu,  menus_links.catalogo_id,  menus_links.class,  menus_links.video, menus_links.img_ext, menus_links.novajanela, menus_links.URL_Link, menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE ID_ORG="'.$id.'" AND Visivel=1 AND menus_links_lang.Lang="'.$site_lang.'" ORDER BY Ordem ASC';
		// echo $sql;
		$rs->db_open($db_link,$DB_name,$sql);

		if(!$rs->EOF())
		{

			$total=$rs->db_rows;
			$a=0;

			$return .= '<div style="display: flex;-webkit-flex-wrap: wrap;-ms-flex-wrap: wrap;flex-wrap: wrap">';
			//$return .= '<div style="" class="row">';
			while(!$rs->EOF())
			{
				$a++;
				$IDb=$rs->db_data['ID'];
				$TipoMenu=$rs->db_data['TipoMenu'];
				$URL_Nome=$rs->db_data['URL_Nome2'];

				if($TipoMenu == 'familias')
				{
					// if($total == $a) $return .= show_menu_footer_families($IDb, 'col-sm-2');
					// else $return .= show_menu_footer_families($IDb);
				}
				elseif($TipoMenu == 'newsletter')
				{
					ob_start();
					$return2='';
					newsletterRegisterSmallForm($TipoMenu, 'col-sm-2');
					$return2=ob_get_contents(); // Grab output
					$return .= '<section class="footer-block newsletter_fot"><h4>'.$URL_Nome.'</h4><ul class="toggle-footer" style="text-align:left"><li style="text-align:left"><span>'.getLinguas('key_subscribe_newsletter2').'</span>'.$return2.'<div class="clear"></div></li><div class="clear"></div></ul></section>';
					ob_end_clean(); // Discard output buffer
				}
				else
				{
					if($total == $a) $return .= show_menu_footer_w($IDb, 'col-sm-2');
					else $return .= show_menu_footer_w($IDb);
				}

				$rs->db_next();
			}
			$return .= '<div class="clear"></div>';
			$return .= '</div>';
		}
		$rs->db_close(1);

		$fh=fopen($cache_filename, 'w');
		fwrite($fh, $return);
		fclose($fh);
		chmod($cache_filename, 0755);
	}

	return $return;
}

function show_menu_footer_urls($id=0, $nomargin='col-sm-2')
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj; $rs2=new Dataobj;$i=4; $i2=0; $Indexar=0;$Index='';$return='';

	$cache_filename=SITE_SHELL_URL.'files/tmp/show_menu_footer_urls_'.$id.'_'.$GLOBALS['site_lang'].'.txt';
	$gerar='';

	if(isset($_GET['gerar'])) $gerar=intval($_GET['gerar']);
	if($gerar!=1 && file_exists($cache_filename) ) $return=file_get_contents($cache_filename);
	else
	{

		$sql='SELECT menus_links.ID, menus_links.TipoMenu,  menus_links.catalogo_id,  menus_links.class,  menus_links.video, menus_links.img_ext, menus_links.novajanela, menus_links.URL_Link, menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE ID_ORG="'.$id.'" AND Visivel=1 AND menus_links_lang.Lang="'.$site_lang.'" ORDER BY Ordem ASC';
		$rs->db_open($db_link,$DB_name,$sql);

		if(!$rs->EOF())
		{
			$URL_Nome='';
			$sql='SELECT menus_links.class, menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE menus_links.ID="'.$id.'" AND menus_links.Visivel=1 AND menus_links_lang.Lang="'.$site_lang.'" ORDER BY Ordem ASC';
			$rs2->db_open($db_link, $DB_name, $sql);
			if(!$rs2->EOF())
			{
				$URL_Nome=$rs2->db_data['URL_Nome2'];
				$class=$rs2->db_data['class'];
			}
			$rs2->db_close();



			while(!$rs->EOF())
			{
				// $i++;
				$IDb=$rs->db_data['ID'];
				$img_ext=$rs->db_data['img_ext'];

				$catalogo_id=$rs->db_data['catalogo_id'];
				$class=$rs->db_data['class'];

				if($catalogo_id > 0) $URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1); else $URL_Link=seo($rs->db_data['URL_Link']);

				if($URL_Link == '') $URL_Link='#';
				$URL_Nome=$rs->db_data['URL_Nome2'];


				$video=str_replace("\n", '<br>', $rs->db_data['video']);
				$novajanela=$rs->db_data["novajanela"];
				if($novajanela == 1) $open=' target="_blank"';
				else $open='';
				// $Indexar=$rs->db_data["Indexar"];
				if($Indexar == 0) $Index=' rel="nofollow" ';
				else  $Index='';


				$stl='';
				$stl2='';
				if($img_ext && file_exists($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
				{
					$stl='style="display:inline-block"';
					$stl2='class="nobullet"';
				}


				if($img_ext && file_exists($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
				{
					if($size=@getimagesize($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
					{
						$w = $size[0];
						$h = $size[1];
					}
					$return .= '<a '.$stl2.' href="'.$URL_Link.'" title="'.$URL_Nome.'" '.$open.' '.$Index.'><img style="width:100%;max-width:'.$w.'px" src="files/menus/'.$IDb.'_1.'.$img_ext.'" title="'.$URL_Nome.'" alt="" /></a>';

				}
				elseif($URL_Link)
				{
					$return .= '<a href="'.$URL_Link.'" title="'.$URL_Nome.'" '.$open.' '.$Index.' class="url"><span>'.$URL_Nome.'</span></a>';

				}
				elseif($video)
				{
				}
				else
				{
					$return .= ''.$URL_Nome.'';

				}


				$i2++;
				$rs->db_next();
			}

			$return .= '';
		}
		$rs->db_close(1);

		$fh=fopen($cache_filename, 'w');
		fwrite($fh, $return);
		fclose($fh);
		chmod($cache_filename, 0755);
	}

	return $return;
}
function show_menu_footer_w($id=0, $nomargin='col-sm-2')
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj; $rs2=new Dataobj; $rs3=new Dataobj;
    $sql='SELECT menus_links.ID, menus_links.TipoMenu,  menus_links.catalogo_id,  menus_links.class,  menus_links.video, menus_links.img_ext, menus_links.novajanela, menus_links.URL_Link, menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE ID_ORG="'.$id.'" AND Visivel=1 AND menus_links_lang.Lang="'.$site_lang.'" ORDER BY Ordem ASC';
	$rs->db_open($db_link,$DB_name,$sql);
	$i=4; $i2=0; $Indexar=0;$Index='';$return='';
	if(!$rs->EOF())
	{
		$URL_Nome='';
		$sql='SELECT menus_links.class,   menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE menus_links.ID="'.$id.'" AND menus_links.Visivel=1 AND menus_links_lang.Lang="'.$site_lang.'" ORDER BY Ordem ASC';
		$rs2->db_open($db_link, $DB_name, $sql);
		if(!$rs2->EOF())
		{
			$URL_Nome=$rs2->db_data['URL_Nome2'];
			$class=$rs2->db_data['class'];
		}
		$rs2->db_close();

		/* if($nomargin) $return='<div class="col-xs-4 col-md-3 bottom_blocos '.$nomargin.'" style="padding-right:0">';
		else  */
		if($class=='block_contact_infos') $return='<section id="'.$class.'" "><div>';
		else $return='<section id="'.$class.'" class="footer-block">';

		if($URL_Nome) $return .= '<h4>'.$URL_Nome.'</h4>';

		$return .= '<ul class="toggle-footer">';

		while(!$rs->EOF())
		{
			// $i++;
			$IDb=$rs->db_data['ID'];
			$img_ext=$rs->db_data['img_ext'];



			$catalogo_id=$rs->db_data['catalogo_id'];
			$class=$rs->db_data['class'];

			if($catalogo_id > 0) $URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1); else $URL_Link=seo($rs->db_data['URL_Link']);
			$URL_Nome=$rs->db_data['URL_Nome2'];


			$video=str_replace("\n", '<br>', $rs->db_data['video']);
			$novajanela=$rs->db_data["novajanela"];
			if($novajanela == 1) $open=' target="_blank"';
			else $open='';
			// $Indexar=$rs->db_data["Indexar"];
			if($Indexar == 0) $Index=' rel="nofollow" ';
			else  $Index='';


			$stl='';
			$stl2='';
			if($img_ext && file_exists($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
			{
				$stl='style="float:left;content:\'\'"';
				$stl2='class="nobullet"';
			}

			if($class != '') $return .= '<li class="'.$class.'" '.$stl.'>'; else $return .= '<li class="item" '.$stl.'>';

			if($img_ext && file_exists($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
			{
				if($size=@getimagesize($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
				{
					$w = $size[0];
					$h = $size[1];
				}
				$return .= '<a '.$stl2.' href="'.$URL_Link.'" title="'.$URL_Nome.'" '.$open.' '.$Index.'><img style="width:100%;max-width:'.$w.'px" src="files/menus/'.$IDb.'_1.'.$img_ext.'" title="'.$URL_Nome.'" alt="" /></a>';

			}
			elseif($URL_Link)
			{
				$return .= '<a href="'.$URL_Link.'" title="'.$URL_Nome.'" '.$open.' '.$Index.'><span>'.$URL_Nome.'</span></a>';

			}
			elseif($video)
			{
				// $return .= '<ul>';
				// $return .= '<li>';

				// ob_start();

				// $return2='';
				// trata_tags(clean_code($video));
				// $return2=ob_get_contents(); //Grab output

				// ob_end_clean(); //Discard output buffer


				// if($return2=='') $return .= $video; else $return .= $return2;

				// $return .= '</li>';
				// $return .= '</ul>';
			}
			else
			{
				$return .= ''.$URL_Nome.'';

			}

			$return .= '</li>';

			$i2++;
			$rs->db_next();
		}

		if($class=='block_contact_infos') $return .= '</ul></div></section>';
		else $return .= '</ul></section>';
	}
	$rs->db_close(1);

	return $return;
}

function show_menu_footer_families($id=0, $nomargin='col-sm-2')
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj; $rs2=new Dataobj;
	$return='';
    $sql='SELECT
				pf.ID, pfl.Cabecalho
			FROM
				products_families pf INNER JOIN products_families_lang pfl ON pfl.ID_PAI=pf.ID
			WHERE
				pf.ID_ORG=1
				AND pfl.lang="'.$GLOBALS['site_lang'].'"
			ORDER BY
				pf.Ordem';
	$rs->db_open($db_link,$DB_name,$sql);
	$i=4; $i2=0;
	if(!$rs->EOF())
	{
		$URL_Nome='';
		$sql='SELECT menus_links.class,   menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE menus_links.ID="'.$id.'" AND menus_links.Visivel=1 AND menus_links_lang.Lang="'.$site_lang.'" ORDER BY Ordem ASC';
		$rs2->db_open($db_link, $DB_name, $sql);
		if(!$rs2->EOF())
		{
			$URL_Nome=$rs2->db_data['URL_Nome2'];
			$class=$rs2->db_data['class'];
		}
		$rs2->db_close();

		/* if($nomargin) $return='<div class="col-xs-4 col-md-3 bottom_blocos '.$nomargin.'" style="padding-right:0">';
		else  */
		if($class=='block_contact_infos') $return='<section id="'.$class.'" class="footer-block col-xs-12 '.$nomargin.'"><div>';
		else $return='<section id="'.$class.'" class="footer-block col-xs-12 '.$nomargin.'">';

		if($URL_Nome) $return .= '<h4>'.$URL_Nome.'</h4>';

		$return .= '<ul class="toggle-footer">';

		while(!$rs->EOF())
		{
			// $i++;
			$URL_Nome=$rs->db_data['Cabecalho'];
			$catalogo_id=$rs->db_data['ID'];




			if($catalogo_id > 0) $URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1); else $URL_Link=seo($rs->db_data['URL_Link']);





			if($class != '') $return .= '<li class="'.$class.'">'; else $return .= '<li class="item">';

			if($img_ext && file_exists($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
			{
				if($size=@getimagesize($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
				{
					$w = $size[0];
					$h = $size[1];
				}
				$return .= '<a href="'.$URL_Link.'" title="'.$URL_Nome.'" '.$open.' '.$Index.'><img style="width:100%;max-width:'.$w.'px" src="files/menus/'.$IDb.'_1.'.$img_ext.'" title="'.$URL_Nome.'" alt="" /></a>';
			}
			elseif($URL_Link)
			{
				$return .= '<a href="'.$URL_Link.'" title="'.$URL_Nome.'" '.$open.' '.$Index.'><span>'.$URL_Nome.'</span></a>';

			}
			elseif($video)
			{
				// $return .= '<ul>';
				// $return .= '<li>';

				// ob_start();

				// $return2='';
				// trata_tags(clean_code($video));
				// $return2=ob_get_contents(); //Grab output

				// ob_end_clean(); //Discard output buffer


				// if($return2=='') $return .= $video; else $return .= $return2;

				// $return .= '</li>';
				// $return .= '</ul>';
			}
			else
			{
				$return .= ''.$URL_Nome.'';

			}

			$return .= '</li>';

			$i2++;
			$rs->db_next();
		}

		if($class=='block_contact_infos') $return .= '</ul></div></section>';
		else $return .= '</ul></section>';
	}
	$rs->db_close(1);

	return $return;
}


function show_menu_topo()
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj; $rs2=new Dataobj;
    $sql='
			SELECT
				pf.ID, pfl.Cabecalho
			FROM
				products_families pf INNER JOIN products_families_lang pfl ON pfl.ID_PAI=pf.ID
			WHERE
				pf.ID_ORG=1
				AND pfl.lang="'.$GLOBALS['site_lang'].'"
			ORDER BY
				pf.Ordem
			';
	$rs->db_open($db_link,$DB_name,$sql);
	$i=0;
	if(!$rs->EOF())
	{

		$return .= '<div id="freeplace-menu_t">';
		$return .= '<div id="freeplace-menu" class="top_menu"><ul>';

		while(!$rs->EOF())
		{
			$i++;
			$nomeb=$rs->db_data['Cabecalho'];
			$catalogo_id=$rs->db_data['ID'];

			if(temproductfiltersfams($catalogo_id))
			{
				$return .= '<li class="">';
				$return .= '<a href="'.$p_seo.'">'.$nomeb.'</a>';
				$res=show_submenu_topo($catalogo_id);
				if($res['return']) $return.='<div class="cbp-hrsub"><div class="cbp-hrsub-inner">'.$res['return'].'</div></div>';
				$return .= '</li>';
			}

			$rs->db_next();
		}

		$return .= '</ul></div>';
		$return .= '</div>';
	}
	$rs->db_close();

	return $return;
}

function show_submenu_topo($ID_ORG=0, $z=0)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj; $rs2=new Dataobj;
    $sql='
			SELECT
				pf.ID, pfl.Cabecalho
			FROM
				products_families pf INNER JOIN products_families_lang pfl ON pfl.ID_PAI=pf.ID
			WHERE
				pf.ID_ORG='.$ID_ORG.'
				AND pfl.lang="'.$GLOBALS['site_lang'].'"
			ORDER BY
				pf.Ordem=0, pf.Ordem
			';
	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$x=5;
		$y=0;
		while(!$rs->EOF())
		{
			if($x==$y)
			{
				// if($z==0) $return .= '<div class="clearright"></div>';
				$y=0;
				$stl='style="min-width:100px;margin-left:0"';
			}
			else $stl='style="min-width:100px"';

			$nomeb=$rs->db_data['Cabecalho'];
			$catalogo_id=$rs->db_data['ID'];

			if(temproductfiltersfams($catalogo_id))
			{
				$submenus=show_submenu_topo2($catalogo_id, 1);
				$return .= '<div class="colm" '.$stl.'>';
				$return .= '<a href="'.seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1).'">'.$nomeb.'</a><div class="clear"></div>';
				$return .= $submenus['return'];
				$return .= '</div>';
			}
			$y++;
			$rs->db_next();
		}
	}
	$rs->db_close();
	return array('return' => $return, 'total' => $rs->db_rows);
}

function show_submenu_topo2($ID_ORG=0, $z=0)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$site_lang,$page_id,$seo,$site_shell_url;
    $db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
    $rs=new Dataobj; $rs2=new Dataobj;
    $sql='
			SELECT
				pf.ID, pfl.Cabecalho
			FROM
				products_families pf INNER JOIN products_families_lang pfl ON pfl.ID_PAI=pf.ID
			WHERE
				pf.ID_ORG='.$ID_ORG.'
				AND pfl.lang="'.$GLOBALS['site_lang'].'"
			ORDER BY
				pf.Ordem=0, pf.Ordem
			';
	$rs->db_open($db_link,$DB_name,$sql);

	if(!$rs->EOF())
	{
		$x=7; $y=0;

		$return .= '<div class="colm3">';
		while(!$rs->EOF())
		{


			if($x==$y)
			{
				$return .= '</div><div class="colm3">';
				$y=0;
			}

			$nomeb=$rs->db_data['Cabecalho'];
			$catalogo_id=$rs->db_data['ID'];

			if(temproductfiltersfams($catalogo_id))
			{
				$return .= '<div class="colm2">';

				$return .= '<a href="'.seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1).'">'.$nomeb.'</a><div class="clear"></div>';

				$return .= '</div>';
			}


			$y++;
			$rs->db_next();
		}
		$return .= '</div>';
	}
	$total=$rs->db_rows;
	$rs->db_close();
	return array('return' => $return, 'total' => $total);
}

function temproductfiltersfams($family_id)
{
	global $DB_host,$DB_user,$DB_pass,$DB_name;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new DataObj;
	$result=0;
	$pos=0;
	$sql='
			SELECT count(prod_id) as total
			FROM
				filters_products f
				INNER JOIN products p ON p.ID=f.prod_id
			WHERE
				(f.fam_id1='.$family_id.' OR f.fam_id2='.$family_id.' OR f.fam_id3='.$family_id.')
				AND f.filtro_active=1
				AND f.prod_id > 0
				AND p.Aproved=1
			';
	// echo $sql;
	$rs->db_open($db_link,$DB_name, $sql);
	if(!$rs->EOF() && $rs->db_data['total'] > 0) $result=1;
	$rs->db_close();
	return $result;
}

function show_menu_footer($id=0, $nomargin='')
{
	global $DB_host, $DB_user, $DB_pass, $DB_name, $site_lang, $site_shell_url;
	$db_link=\db_opendb_conection($DB_host, $DB_user, $DB_pass);
	$rs=new Dataobj;
	$rs2=new Dataobj;
	$sql='SELECT menus_links.ID, menus_links.img_ext, menus_links.novajanela, menus_links.URL_Link, menus_links_lang.URL_Nome2, menus_links.Indexar FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE ID_ORG="' . $id . '" AND Visivel=1 AND menus_links_lang.Lang="' . $site_lang . '" ORDER BY ORDEM ASC';
	$rs->db_open($db_link, $DB_name, $sql);
	$i=0;
	if (!$rs->EOF())
	{
		$sql='SELECT menus_links_lang.URL_Nome2 FROM menus_links INNER JOIN menus_links_lang ON menus_links_lang.ID_PAI=menus_links.ID WHERE menus_links.ID="' . $id . '" AND menus_links.Visivel=1 AND menus_links_lang.Lang="' . $site_lang . '" ORDER BY ORDEM ASC';
		$rs2->db_open($db_link, $DB_name, $sql);
		if (!$rs2->EOF())
		{
			$URL_Nome=$rs2->db_data['URL_Nome2'];
		}
		else
		{
			$URL_Nome='';
		}
		$rs2->db_close();

		$return='<div class="bottom_blocos ' . $nomargin . '">';
		if ($URL_Nome)
		{
			$return .= '<h2>' . $URL_Nome . '</h2>';
		}

		$return .= '<ul>';

		while (!$rs->EOF())
		{
			$i++;
			$IDb=$rs->db_data['ID'];
			$img_ext=$rs->db_data['img_ext'];
			$URL_Link=seo($rs->db_data['URL_Link']);
			$URL_Nome=$rs->db_data['URL_Nome2'];
			$novajanela=$rs->db_data["novajanela"];
			if ($novajanela == 1)
			{
				$open=' target="_blank"';
			}
			else
			{
				$open='';
			}
			$Indexar=$rs->db_data["Indexar"];
			if ($Indexar == 0)
			{
				$Index=' rel="nofollow" ';
			}
			else
			{
				$Index='';
			}

			if ($img_ext && file_exists($site_shell_url . 'files/menus/' . $IDb . '_1.' . $img_ext))
			{
				if($size=@getimagesize($site_shell_url.'files/menus/'.$IDb.'_1.'.$img_ext))
				{
					$w = $size[0];
					$h = $size[1];
				}

				if ($URL_Link == '')$return .= '<li class="social"><img style="width:100%;max-width:'.$w.'px"  src="files/menus/' . $IDb . '_1.' . $img_ext . '" title="' . $URL_Nome . '" alt="" /></li>';
				else $return .= '<li class="social"><a href="' . $URL_Link . '" title="' . $URL_Nome . '" ' . $open . ' ' . $Index . '><img src="files/menus/' . $IDb . '_1.' . $img_ext . '" title="' . $URL_Nome . '" alt="" /></a></li>';
			}
			elseif ($URL_Link)
			{

				$return .= '<li class="icon"><a href="' . $URL_Link . '" title="' . $URL_Nome . '" ' . $open . ' ' . $Index . '>' . $URL_Nome . '</a></li>';
			}
			else
			{
				$return .= '<li>' . $URL_Nome . '</li>';
			}

			$rs->db_next();
		}
		$return .= '</ul>';

		$return .= '</div>';
	}
	$rs->db_close();

	return $return;
}


function show_menu($id_pai=0)
{

	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$rs=new Dataobj;
	$rs2=new Dataobj;
	$rs3=new Dataobj;
	$return='';

	$dados=cliente_logado();
	if($dados && $dados['Grupo'] > 0) $sql='SELECT * FROM menus_links where ID_ORG="'.$id_pai.'" AND Visivel=1 ORDER BY Ordem ASC';
	else $sql='SELECT * FROM menus_links where ID_ORG="'.$id_pai.'" AND Logado=0 AND Visivel=1 ORDER BY Ordem ASC';


	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		$uri=$_SERVER['REQUEST_URI'];
		$uri=str_replace($site_http_url,'',$uri);

		$return .= '<nav id="main-nav"><ul id="main-menu" class="sm sm-clean">';

		/*$return .= '<div class="menu-container-mega"><div class="container">';
		$return .= '<div class="menu"><ul>';*/

		while(!$rs->EOF())
		{

			$IDb=$rs->db_data['ID'];
			$Largura=$rs->db_data['Largura'];
			$catalogo_id=0;
			$catalogo_id=$rs->db_data['catalogo_id'];
			if($catalogo_id > 0)$p_seo=str_replace($GLOBALS['site_http_url'],'',seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1));
			else $p_seo='#';
			$TipoBanner=$rs->db_data['TipoBanner'];
			$TipoMenu=$rs->db_data['TipoMenu'];
			$templates_id=explode(';',$rs->db_data['template_id']);
			$URL_Link=seo($rs->db_data['URL_Link']);
			$URL_Link=str_replace($site_http_url,'',$URL_Link);

			$sql='SELECT URL_Nome2 FROM menus_links_lang WHERE ID_PAI='.$IDb.' and lang="'.$site_lang.'"';
			$rs2->db_open($db_link,$DB_name,$sql);
			if(!$rs2->EOF())
			{
				$nomeb=$rs2->db_data['URL_Nome2'];

				if($TipoMenu=='familias')
				{
					if(productCategoryHasProducts($catalogo_id))
					{
						if($URL_Link!='')
						{
							$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1);
							$return.='<li>';
							$return.='<a href="'.$URL_Link.'"><div class="menulink">'.$nomeb.'</div></a>';
							$return.='</li>';
						}
						else
						{
							$res=show_menu_shop_hoverintent($catalogo_id,$TipoBanner,$nomeb);

							$return.='<li>';
							if($res) $return.='<a href="'.$p_seo.'" onclick="if(is_touch_device()) return false;">'.$nomeb.'</a>';
							else $return.='<a href="'.$p_seo.'">'.$nomeb.'</a>';

							// if($res) $return.='<div class="cbp-hrsub"><div class="cbp-hrsub-inner">'.$res.'</div></div>';
							if($res) $return .= $res;
							$return.='</li>';
						}
					}
					else
					{
						$res=show_menu_shop_hoverintent(0,$TipoBanner,$nomeb);

						$return.='<li>';
						if($res) $return.='<a href="'.$p_seo.'" onclick="if(is_touch_device()) return false;">'.$nomeb.'</a>';
						else $return.='<a href="'.$p_seo.'">'.$nomeb.'</a>';

						// if($res) $return.='<div class="cbp-hrsub"><div class="cbp-hrsub-inner">'.$res.'</div></div>';
						if($res) $return .= $res;
						$return.='</li>';
					}
				}
				elseif($TipoMenu=='marcas')
				{
					// if(IS_FAM_ACTIVE($catalogo_id))
					// {
						if($URL_Link!='')
						{
							$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1);
							$return .= '<li>';
							$return .= '<a href="'.$URL_Link.'"><div class="menulink">'.$nomeb.'</div></a>';
							$return .= '</li>';
						}
						else
						{
							$res=getSubMenuItensbrands2($catalogo_id);

							$return .= '<li>';
							if($res) $return .= '<a href="'.$p_seo.'" onclick="if(is_touch_device()) return false;">'.$nomeb.'</a>';
							else $return .= '<a href="'.$p_seo.'">'.$nomeb.'</a>';

							if($res) $return .= $res;
							$return.='</li>';
						}
					// }
				}
				elseif($catalogo_id > 0)
				{
					
					$fam=get_family_info($catalogo_id);
					if(!empty($fam) && is_array($fam) && $fam['reparacoes'] == 1)
					{
						$res=getSubMenuItensFams2($catalogo_id);

							$return .= '<li>';
							if($res) $return .= '<a href="'.$p_seo.'" onclick="if(is_touch_device()) return false;">'.$nomeb.'</a>';
							else $return .= '<a href="'.$p_seo.'">'.$nomeb.'</a>';

							if($res) $return .= $res;
							$return.='</li>';
					}
					else
					{
						$res=show_menu_shop_hoverintent($catalogo_id,$TipoBanner,$nomeb);

						$return.='<li>';
						if($res) $return.='<a href="'.$p_seo.'"  onclick="if(is_touch_device()) return false;">'.$nomeb.'</a>';
						else $return.='<a href="'.$p_seo.'">'.$nomeb.'</a>';

						if($res) $return .= $res;
						$return.='</li>';
					}
				}
				else
				{
					
					$sql="
							SELECT m.* ,ml.URL_Nome2 FROM menus_links m INNER JOIN menus_links_lang ml ON ml.ID_PAI=m.ID
							WHERE ID_ORG='".$IDb."' AND Visivel=1 AND ml.lang='$site_lang' ORDER BY Ordem ASC
							";
					$rs3->db_open($db_link,$DB_name,$sql);
					if(!$rs3->EOF())
					{
						
						$return.='<li>';
						$return.='<a href="#">'.$nomeb.'</a>';
						$return.='<ul>';
						while(!$rs3->EOF())
						{
							$catalogo_id=0;
							$catalogo_id=$rs3->db_data['catalogo_id'];
							$TipoMenu=$rs3->db_data['TipoMenu'];
							$URL_Link='';
							if($TipoMenu=='catalogo')$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1);
							else $URL_Link=$rs3->db_data['URL_Link'];
							$URL_Link=seo(str_replace($site_http_url,'',$URL_Link));
							$return.='<li><a href="'.$URL_Link.'">'.$rs3->db_data['URL_Nome2'].'</a></li>';
							$rs3->db_next();
						 }
						$return.='</ul>';
						$return.='</li>';

					}
					else
					{
						$class=($rs->db_data['class']!='')?$class=$rs->db_data['class']:'';

						$return.='<li>';
						if($URL_Link!="") $return.='<a class="'.$class.'" href="'.$URL_Link.'">'.$nomeb.'</a>';
						else $return.='<a href="#" class="'.$class.'">'.$nomeb.'</a>';
						$return.='</li>';
					}
					$rs3->db_close();
				}
			}
			$rs2->db_close();
			$rs->db_next();
		}
		//$return.='</ul></div></div></div>';
		$return.='</nav></ul>';
	}
	else
	{
		$sql='Select * from menus_links where ID="'.$id_pai.'"';
		$rs->db_open($db_link,$DB_name,$sql);
		if(!$rs->EOF())
		{
			$IDb=$rs->db_data['ID'];
			$Largura=$rs->db_data['Largura'];
			$catalogop_id=0;
			$catalogop_id=$rs->db_data['catalogo_id'];
			$TipoMenu=$rs->db_data['TipoMenu'];
			$templates_id=explode(';',$rs->db_data['template_id']);
			$URL_Link=seo($rs->db_data['URL_Link']);
			$URL_Link=str_replace($site_http_url,'',$URL_Link);
			$uri=$_SERVER['REQUEST_URI'];
			$uri=str_replace($site_http_url,'',$uri);
			$return.='<div id="freeplace-menu" class="freeplace-menu"><ul>';
			if($TipoMenu=='familias')
			{
				$sql="Select pf.ID,pfl.Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID where pf.ID_ORG=".$catalogop_id." and pfl.lang='$site_lang'";
				$rs2->db_open($db_link,$DB_name,$sql);
				while(!$rs2->EOF())
				{
					$nomeb=$rs2->db_data['Cabecalho'];
					$catalogo_id=$rs2->db_data['ID'];
					$return.='<li>';
					$return.='<a href="'.$p_seo.'">'.$nomeb.'</a>';
					$res=show_menu_shop_hoverintent($catalogo_id,$TipoBanner,$nomeb);
					if($res) $return.='<div class="cbp-hrsub"><div class="cbp-hrsub-inner">'.$res.'</div></div>';
					$return.='</li>';
					$rs2->db_next();
				}
				$rs2->db_close();
			}
			elseif($TipoMenu=='marcas')
			{

				$sql="Select pf.ID,pfl.Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID where pf.ID_ORG=".$catalogop_id." and pfl.lang='$site_lang'";
				$rs2->db_open($db_link,$DB_name,$sql);
				while(!$rs2->EOF())
				{
					$nomeb=$rs2->db_data['Cabecalho'];
					$catalogo_id=$rs2->db_data['ID'];
					$return.='<li>';
					$return.='<a href="'.$p_seo.'">'.$nomeb.'</a>';
					// $res=show_menu_shop_hoverintent($catalogo_id,$TipoBanner,$nomeb);
					if($res) $return.='<div class="cbp-hrsub"><div class="cbp-hrsub-inner">'.$res.'</div></div>';
					$return.='</li>';
					$rs2->db_next();
				}
				$rs2->db_close();
			}
			$return.='</ul></nav><div class="c"></div></div></div></div>';
		}
	}
	$rs->db_close();
	echo $return;
}

function show_menu_lateral($id_pai, $tipo=0, $showfilter = 0)
{
	return show_menu_lateral_novo($id_pai,$tipo,$showfilter);
	
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$tema,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$rs2=new Dataobj;
	$rs3=new Dataobj;

	$return='';

	if(isset($_GET['cat']) && intval($_GET['cat']) > 0 && $showfilter  == 1)
	{
		// $return .= '<h3 class="titulo_filtro">Filtrar por</h2>';
		//$return .= show_menu_brands(0,$TipoBanner,$nomeb);
			$return .= filtros_left(1);
			echo $return;
			return '';
		//exit;
	}

	$cache_filename=SITE_SHELL_URL.'files/tmp/show_menu_lateral_'.$id_pai.'_'.intval($_GET['cat']).'_'.$GLOBALS['site_lang'].'.txt';
	$gerar='';
	if(isset($_GET['gerar'])) $gerar=intval($_GET['gerar']);

	if($gerar!=1 && file_exists($cache_filename) ) $return=file_get_contents($cache_filename);
	else
	{
		$return='';

		if(isset($_GET['cat']) && intval($_GET['cat']) > 0)
		{
			$return .= '<h3 style="border-bottom:1px solid #c0c0c0;padding:0px">Filtrar por</h2>';
			//$return .= show_menu_brands(0,$TipoBanner,$nomeb);
			$return .= filtros_left(1);
		}
		$return .= '<h3 style="border-bottom:1px solid #c0c0c0;padding:10px">Navegar por</h2>';

		$oculta=0;
		$sql='Select * from menus_links where ID_ORG="'.$id_pai.'" and Visivel=1 order by Ordem asc';
		$rs->db_open($db_link,$DB_name,$sql);
		if($rs->EOF())
		{
			$sql='Select * from menus_links where ID="'.$id_pai.'" and Visivel=1 order by Ordem asc';
			$oculta=1;
		}

		$rs->db_open($db_link,$DB_name,$sql);
		if(!$rs->EOF())
		{
			$i=0; $x=10; $x2=0;
			$uri=$_SERVER["REQUEST_URI"];
			$uri=str_replace($site_http_url, '', $uri);
			$return .= '<section id="categorias-menu" data-accordion-group>';

			$style='';
			while(!$rs->EOF())
			{
				$i++;
				$IDb=$rs->db_data["ID"];
				$Largura=$rs->db_data["Largura"];
				$catalogo_id=0;
				$catalogo_id=$rs->db_data["catalogo_id"];
				$menu_ext=$rs->db_data["img_ext"];
				if($catalogo_id > 0) $p_seo=str_replace($GLOBALS['site_http_url'],'',seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1));
				else $p_seo='#';
				$TipoBanner=$rs->db_data["TipoBanner"];
				$TipoMenu=$rs->db_data["TipoMenu"];
				$templates_id=explode(';',$rs->db_data["template_id"]);
				$URL_Link=seo($rs->db_data['URL_Link']);
				$URL_Link=str_replace($site_http_url,'',$URL_Link);

				$img='';
				if(file_exists('files/menus/'.$IDb.'_1.'.$menu_ext) && $menu_ext!='') $img='<img src="files/menus/'.$IDb.'_1.'.$menu_ext.'" style="max-width:20px" alt="" />';


				$sql="Select URL_Nome2 from menus_links_lang where ID_PAI=$IDb and lang='$site_lang'";
				$rs2->db_open($db_link,$DB_name,$sql);
				if(!$rs2->EOF())
				{
					$nomeb=$rs2->db_data["URL_Nome2"];

					if($TipoMenu=='familias')
					{
						if(productCategoryHasProducts($catalogo_id))
						{
							if($URL_Link!="")
							{
								$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1);
								$return .= '<section data-accordion><button data-control>';
								$return .= '<a href="'.$URL_Link.'">'.$img.' '.$nomeb.'</a>';
								$return .= '</button></section>';
							}
							else
							{
								$res=getSubFam_lateral($catalogo_id);

								if($oculta==1)
								{
									if($res) $return .= '<div data-content>'.$res.'</div></section>';
								}
								else
								{									
									if($res) $p_seo='javascript:void(0);';
									$return .= '<section data-accordion><button data-control><a href="'.$p_seo.'" id="mn'.$IDb.'" onClick="return false">'.$img.' '.$nomeb.'</a></button>';
									if($res) $return .= '<div data-content>'.$res.'</div></section>';
								}
							}
						}
						elseif(productSubCategoryHasProducts($catalogo_id))
						{
							$res=getSubFam_lateral($catalogo_id);
							if($res) $p_seo='javascript:void(0);';
							$return .= '<section data-accordion><button class="no-subcategories" data-control><a href="'.$p_seo.'" id="mn'.$IDb.'">'.$img.' '.$nomeb.'</a></button>';
							if($res) $return .= '<div data-content>'.$res.'</div></section>';
							$return .= '';
						}
					}
					elseif($TipoMenu=='marcas')
					{
						/*$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1);
						$return .= '<section data-accordion><button data-control>';
						$return .= '<a href="'.$URL_Link.'">'.$nomeb.'</a>';
						$return .= '</button></section>';*/

						/*
						$return.='<div class="menu_tipo"><a href="'.$p_seo.'" onclick="SwitchMenuH('.$IDb.')">'.$nomeb.'</a></div>';
						$res=show_menu_brands(0,$TipoBanner,$nomeb);
						if($res) $return.='<div class="submenu" id="sub'.$IDb.'">'.$res.'<div class="c"></div></div>';*/
					}
					elseif($catalogo_id > 0)
					{
						$res=getSubFam_lateral($catalogo_id);
						if($res) $p_seo='javascript:void(0);';
						$return .= '<button data-control>';
						$return .= '<a href="'.$p_seo.'" id="mn'.$IDb.'">'.$img.' '.$nomeb.'</a>';
						// if($res) $return .= '<ul class="cd-secondary-nav is-hidden bgcolor2">'.$res.'<div class="c"></div></ul>';
						$return .= '</button>';
					}
					else
					{

						$sql="SELECT m.* , ml.URL_Nome2
								FROM menus_links m
								INNER JOIN menus_links_lang ml ON ml.ID_PAI=m.ID
								WHERE ID_ORG='".$IDb."' AND Visivel=1 AND ml.lang='$site_lang'
								ORDER BY Ordem ASC";
						$rs3->db_open($db_link,$DB_name,$sql);
						if(!$rs3->EOF())
						{

							$p_seo='javascript:void(0);';
							$return .= '<section data-accordion><button data-control><a href="'.$p_seo.'" id="mn'.$IDb.'" onClick="return false;">'.$img.' '.$nomeb.'</a></button>';
							$return .= '<div data-content>';

							$j=0;
							while(!$rs3->EOF())
							{
								$catalogo_id=0;
								$catalogo_id=$rs3->db_data["catalogo_id"];
								$TipoMenu=$rs3->db_data["TipoMenu"];
								$URL_Link='';
								if($TipoMenu=='catalogo')$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1);
								else $URL_Link=$rs3->db_data['URL_Link'];
								$URL_Link=seo(str_replace($site_http_url,'',$URL_Link));
								$return .= '<article><a href="'.$URL_Link.'">'.$rs3->db_data['URL_Nome2'].'</a></article>';
								$j++;
								$rs3->db_next();
							 }

							$return .= '</div></section>';


						}
						else
						{
							$return .= '<section data-accordion style="padding:6px">';
							if($URL_Link!="") $return .='<article><a href="'.$URL_Link.'">'.$img.' '.$nomeb.'</a></article>';
							else $return .= '<article><a href="javascript:void(0);">'.$img.' '.$nomeb.'</a></article>';
							$return .= '</section><div style="clear:both"></div>';
						}
						$rs3->db_close();
					}
				}
				$rs2->db_close();
				$rs->db_next();
			}
			$return .= '</section>';
		}
		else
		{
			$sql='Select * from menus_links where ID="'.$id_pai.'"';
			$rs->db_open($db_link,$DB_name,$sql);
			if(!$rs->EOF())
			{
				$i=0;
				$uri=$_SERVER["REQUEST_URI"];
				$uri=str_replace($site_http_url,"",$uri);
				$return .= '<section id="categorias-menu" data-accordion-group>';
				$style='';

				$i++;
				$IDb=$rs->db_data["ID"];
				$Largura=$rs->db_data["Largura"];
				$catalogop_id=0;
				$catalogop_id=$rs->db_data["catalogo_id"];
				$TipoMenu=$rs->db_data["TipoMenu"];
				$templates_id=explode(';',$rs->db_data["template_id"]);
				$URL_Link=seo($rs->db_data['URL_Link']);
				$URL_Link=str_replace($site_http_url,'',$URL_Link);

				if($TipoMenu=='familias') $sql="Select pf.ID,pfl.Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID where pf.ID_ORG=".$catalogop_id." and pfl.lang='$site_lang'";
				else $sql='';

				// $return .= $sql;
				$rs2->db_open($db_link,$DB_name,$sql);
				while(!$rs2->EOF())
				{
					$nomeb=$rs2->db_data["Cabecalho"];
					$catalogo_id=$rs2->db_data["ID"];
					$return .= '<li class="">';
					$return .= '<a href="'.$p_seo.'">'.$nomeb.'</a>';
					$res=getSubFam_lateral($catalogo_id);



					if(productCategoryHasProducts($catalogo_id))
					{
						if($URL_Link!="")
						{
							$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id,$catalogo_id,1);
							$return .= '<section data-accordion><button data-control>';
							$return .= '<a href="'.$URL_Link.'">'.$img.' '.$nomeb.'</a>';
							$return .= '</button></section>';
						}
						else
						{
							$res=getSubFam_lateral($catalogo_id);
							if($res) $p_seo='javascript:void(0);';
							$return .= '<section data-accordion><button data-control><a href="'.$p_seo.'" id="mn'.$IDb.'" onClick="return false">'.$img.' '.$nomeb.'</a></button>';
							if($res) $return .= '<div data-content>'.$res.'</div></section>';
							$return .= '';
						}
					}
					elseif(productSubCategoryHasProducts($catalogo_id))
					{
						$res=getSubFam_lateral($catalogo_id);
						if($res) $p_seo='javascript:void(0);';
						$return .= '<section data-accordion><button class="no-subcategories" data-control><a href="'.$p_seo.'" id="mn'.$IDb.'">'.$img.' '.$nomeb.'</a></button>';
						if($res) $return .= '<div data-content>'.$res.'</div></section>';
						$return .= '';
					}





					if($res) $return .= '<div class="cbp-hrsub"><div class="cbp-hrsub-inner">'.$res.'</div></div>';
					$return .= '</li>';
					$rs2->db_next();
				}
				$rs2->db_close();
				$return .= '</section>';
			}
		}
		$rs->db_close();

		$fh=fopen($cache_filename, 'w');
		fwrite($fh, $return);
		fclose($fh);
		chmod($cache_filename, 0755);
	}
	echo $return;
}
function show_menu_lateral_novo($id_pai, $tipo=0, $showfilter = 0)
{
	/**
	echo 'menulateral function';
	/**/
	global $DB_host,$DB_user,$DB_pass,$DB_name,$m_http_url_images,$site_http_url,$tema,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$rs2=new Dataobj;
	$rs3=new Dataobj;

	$return='';

	if(isset($_GET['cat']) && intval($_GET['cat']) > 0 && $showfilter  == 1)
	{
		$return .= filtros_left(1);
		echo $return;
		return '';
	}

	$cache_filename=SITE_SHELL_URL.IMG_FOLDER.'/tmp/show_menu_lateral_novo'.$id_pai.'_'.$tipo.$GLOBALS['site_lang'].'.txt';
	$time_expire=time() - 60*60*24*1;
	$gerar='';
	if(isset($_GET['gerar'])) $gerar=intval($_GET['gerar']);
	if($gerar!=1 && file_exists($cache_filename) && filectime($cache_filename) > $time_expire) $return=file_get_contents($cache_filename);
	else
	{
		$return .= '<div class="left-side-cm">
		<span id="button-menu-sup" data-toggle="collapse" data-target="#catproductos">Categorias de produtos<div class="seta closed" id="setamenu"></div></span>
		<div id="catproductos" class="collapse cat-menu-novo" style="margin-left:0">
		<ul class="dropdown hide-for-small" id="main-dd" onmouseover="defineblock();">';

		$sql="Select pf.ID,pfl.Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID where pf.ID_ORG=0 and pf.visivel=1 and pfl.lang='$site_lang' order by pf.Ordem ASC";

		$sql='Select * from menus_links where ID_ORG="'.$id_pai.'" and Visivel=1 order by Ordem asc';
		$rs->db_open($db_link, $DB_name, $sql);
		while (!$rs->EOF())
		{
			$IDb=$rs->db_data["ID"];
			$sql="Select URL_Nome2 from menus_links_lang where ID_PAI=$IDb and lang='$site_lang'";
			$rs2->db_open($db_link,$DB_name,$sql);
			if(!$rs2->EOF())
			{
				$nomeb=$rs2->db_data["URL_Nome2"];
			}
			$rs2->db_close();

			$catalogo_id=$rs->db_data["catalogo_id"];
			//$catalogo_id=$rs->db_data["ID"];
 
			$return .= '<li>';						
			$return .= '<a class="leftpartmenu" href="#">'.$nomeb.'</a><span class="setamenu"></span>';
			$return .= '<div class="dropd" style="overflow: auto; min-height: 476px;">';

			//Sub-menus:
			$sql="Select pf.ID,pfl.Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID where pf.ID_ORG=".$catalogo_id." and pf.visivel=1 and pfl.lang='$site_lang' order by pf.Ordem ASC";
			$rs2->db_open($db_link, $DB_name, $sql);
			while (!$rs2->EOF())
			{
				$nome2b=stripslashes($rs2->db_data["Cabecalho"]);
				$catalogo2_id=$rs2->db_data["ID"];
				$p_seo=str_replace($GLOBALS['site_http_url'], '', seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo2_id, $catalogo2_id, 1));

				$return .= '<div class="opcol">';
					$return .= '<div class="sub-opcol">';
						$return .= '<a class="fam-b" href="'.$p_seo.'">'.$nome2b.'</a>';

						//sub-sub menus:
						//Sub-menus:
						$sql="Select pf.ID,pfl.Cabecalho from products_families pf inner join products_families_lang pfl on pfl.ID_PAI=pf.ID where pf.ID_ORG=".$catalogo2_id." and pf.visivel=1 and pfl.lang='$site_lang' order by pf.Ordem ASC";
						$rs3->db_open($db_link, $DB_name, $sql);
						$return .= '<div>';
						while (!$rs3->EOF())
						{
							$nome3b=stripslashes($rs3->db_data["Cabecalho"]);
							$catalogo3_id=$rs3->db_data["ID"];
							$p_seo=str_replace($GLOBALS['site_http_url'], '', seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo3_id, $catalogo3_id, 1));

							$return .= '<a class="fam-c" href="'.$p_seo.'">'.$nome3b.'</a>';
							$rs3->db_next();
						}
						$rs3->db_close();
						$return .= '</div>';


					$return .= '</div>';
				$return .= '</div>';
				$rs2->db_next();
			}
			$rs2->db_close();


			$return .= '</div>';
			$return .= '</li>';
			
			$rs->db_next();
		}
		$rs->db_close();

		$return .= '</ul>
		</div>
		</div>';





		$fh=fopen($cache_filename, 'w');
		fwrite($fh,$return);
		fclose($fh);
		chmod($cache_filename, 0755);
	}
	echo $return;
	?>
	<style>
		.cat-menu-novo li:hover > .dropdown, .cat-menu-novo li .dropdown:hover {
		  visibility: visible;
		  opacity: 1;
		  display: block;
		}
		.cat-menu-novo li:hover > .dropd, .cat-menu-novo li .dropd:hover {
		  visibility: visible;
		  opacity: 1;
		  display: block;
		  left: 340px;
		  position: absolute;
		}
		.leftpartmenu{color: #fff !important;text-transform: uppercase;}

		.cat-menu-novo ul li {
			padding: 5px;
			padding-right: 40px;
			width: 100%;
			text-align: left;
			background: none;
			border-radius: 0;
			border: none;
			border-bottom-color: currentcolor;
			border-bottom-style: none;
			border-bottom-width: medium;
			border-bottom: solid 1px #ddd;
			background-color: #2a4e7b;
			color: #fff;


			font-weight: 400;
			line-height: 22px;
			width: 100%;
			font-size: 13px;
			padding-left: 40px;

			list-style-type: none;
		}
		.cat-menu-novo ul li:hover{background-color: #a9c2dc;}
		.leftpartmenu{
		  color: #777777;
		}

		.cat-menu-novo li .dropdown {
		  margin-left: -24px;
		}
		.cat-menu-novo li .dropdown {
		  background: rgba(237,239,238,1.0);
		  visibility: hidden;
		  opacity: 0;
		  position: absolute;
		  /*transition: all 0.5s ease;*/
		  margin-left: -29px;
		  display: block;
		  width: 340px;
		  z-index: 9999999;
		  box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 20px 0 rgba(0, 0, 0, 0.19);
		  top: 55px;
		}

		.cat-menu-novo li .dropd {
		  visibility: hidden;
		  opacity: 0;
		  position: absolute;
		  /*transition: all 0.5s ease;*/
		  background: rgba(255,255,255,1);
		  left: 340px;
		  display: block;
		  width: 1088px;
		  top: 0px;
		  box-shadow: 4px 4px 8px 0 rgba(0, 0, 0, 0.2), 10px 2px 10px 0px rgba(0, 0, 0, 0.19);
		  padding: 30px 0px;
		}
		.cat-menu-novo li .dropd .opcol {
		  color: #000000;
		}
		.cat-menu-novo li .dropd .opcol .sub-opcol {
		  width: 260px;
		  float: left;
		  color: #ffffff;
		  padding: 3px 0px;
		  color: #000000;
		  margin-bottom: 5px;
		}
		.cat-menu-novo li .dropd .opcol .fam-b {
		  text-transform: uppercase;
		}
		.cat-menu-novo li .dropd .opcol .fam-b {
		  color: #2a4e7b;
		  font-weight: 600;
		}
		.cat-menu-novo li .dropd a {
		  padding-left: 20px;
		  padding-left: 20px;
			width: 100%;
			display: block;
		}
		.cat-menu-novo li .dropd .opcol .sub-opcol:hover {
		  cursor: pointer;
		}
		.cat-menu-novo li:hover > .dropdown, .cat-menu-novo li .dropdown:hover {
		  visibility: visible;
		}



	</style>
	<script>
		function defineblock(){
			var parentDiv = $("#main-dd").height();
			var childDiv = $(".dropd").height();
			$(".dropd").css("min-height",parentDiv);
		}
	</script>
	<script type="text/javascript">
	$("#button-menu-sup").click(function(){
		if($("#setamenu").hasClass( 'closed')){
			$("#setamenu").removeClass('closed').addClass('open');
		}else{
			$("#setamenu").removeClass('open').addClass('closed');
		}
	});
	</script>
	<?php
}
function getSubFam_lateral($ID_ORG=0)
{
	$menus='';

	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$sql ='SELECT pf.ID,pfl.Cabecalho,pfl.Cabecalho2
	FROM products_families pf
	INNER JOIN products_families_lang pfl ON pfl.ID_PAI=pf.ID
	WHERE pf.visivel=1 AND pfl.lang="'.$site_lang.'" AND pf.ID_ORG="'.$ID_ORG.'"
	ORDER BY pf.Ordem=0,pf.Ordem ASC,pfl.Cabecalho ASC';

	$rs->db_open($db_link,$DB_name,$sql);
	if(!$rs->EOF())
	{
		while(!$rs->EOF())
		{
			$IDb=$rs->db_data['ID'];
			$nomeb=$rs->db_data['Cabecalho'];
			if($rs->db_data['Cabecalho2'])$nomeb=$rs->db_data['Cabecalho2'];

			$res=getSubFam_lateral($IDb);
			$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb,$IDb,1);
			if($res) $menus .= '<article data-accordion><button data-control><a href="javascript:void(0)" id="mn'.$IDb.'">'.$nomeb.'</a></button><div data-content>'.$res.'</div></article>';
			else
			{
				//$res=get_menus_filtros_lateral($IDb);
				if($res) $menus .= '<article data-accordion><button data-control><a href="javascript:void(0)" id="mn'.$IDb.'">'.$nomeb.'</a></button><div data-content>'.$res.'</div></article>';
				else $menus .= '<article><a href="'.$URL_Link.'">'.$nomeb.'</a></article>';
			}
			$rs->db_next();
		}
	}
	$rs->db_close();
	return $menus;
}
function get_menus_filtros_lateral($IDb)
{
	$menus='';
	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$rs2=new Dataobj;

	//Le o tipo de filtro
	$sql='SELECT menu_cat_id, menu_cat_nome FROM menus_filtros WHERE menu_fam_id="'.$IDb.'" AND menu_visivel=1 AND menu_cat_id > 0 AND menu_valor_id=0 ORDER BY menu_ordem ASC';

	$rs->db_open($db_link,$DB_name,$sql);
	$a=0;
	if(!$rs->EOF())
	{
		$URL_Link=seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$IDb, $IDb, 1);

		//Le os filtros todos
		while(!$rs->EOF())
		{
			$cat_id=$rs->db_data['menu_cat_id'];
			$menu_cat_nome=$rs->db_data['menu_cat_nome'];

			$sql ='SELECT menu_cat_id, menu_valor_id, menu_valor_nome
			FROM menus_filtros
			WHERE menu_fam_id="'.$IDb.'" AND menu_visivel=1 AND menu_cat_id='.$cat_id.' AND menu_valor_id > 0
			ORDER BY menu_ordem ASC';

			$rs2->db_open($db_link,$DB_name,$sql);
			$b=0; $tt=$rs2->db_rows;
			if(!$rs2->EOF())
			{
				$menus .= '<article data-accordion>';
				$menus .= '<button data-control><a href="javascript:void(0);">'.$menu_cat_nome.'</a></button> <div data-content>';
				while(!$rs2->EOF())
				{
					$b++;
					$cat_id=$rs2->db_data['menu_cat_id'];
					$valor_id=$rs2->db_data['menu_valor_id'];
					$menu_valor_nome=$rs2->db_data['menu_valor_nome'];
					$menus .= '<article onclick="clean_filters_silent();window.open(\''.$URL_Link.'?filtro='.$cat_id.'_'.$valor_id.'\',\'_self\')"><a href="'.$URL_Link.'?filtro='.$cat_id.'_'.$valor_id.'">'.$menu_valor_nome.'</a></article>';
					$rs2->db_next();
				}
				$menus .= '</div></article>';
			}
			$rs2->db_close();
			$a++;
			$rs->db_next();
		}
	}
	$rs->db_close();

	return $menus;
}


function carrinho_apenas_icon()
{
    echo '<div class="cart-bonus">';
    echo '<a href="#" onclick="$(\'#listProdsCart\').toggle();$(\'#listProdsCart2\').hide();">';
    echo '<div class="cartitems">';
    echo '<div class="floatl">';
    echo '<img style="float:left;width:25px;height:25px;margin-left: 10px;" src="layout/'.PROJETO.'/images/carrinho_white.svg"><br>Carrinho';
    echo '<div class="itens" style="float:left">'.carrinho_apenas_icon_2('qtd').'</div>';
    echo '</div></a>';
    echo '<div class="clear"></div>';
    echo '</div>';
    carrinho_small_visualiza();
    echo '</div>';
}

function carrinho_apenas_icon_2($tipo='qtd')
{
    global $shop, $site_http_url, $registo_page_id, $cart_purchage_id, $site_lang, $key_minishop_products, $key_minishop_product, $key_minishop_hover, $key_wishlist_hover, $key_minishop_hover2;

    if ($GLOBALS['n_enc'] > 0)
    {
        $total=0;
        if ($tipo == 'qtd')
        {
            $qtd=0;
            for ($p=1; $p <= count($shop); $p++)
            {
                $qtd += $shop[$p][2];
            }
            echo '<span class="itensnum">'.$qtd.'</span>';
        }
        elseif ($tipo == 'valor')
        {
            $i=1;
            $found=0;
            $portes_pagar=0;
            while ($i <= $GLOBALS['n_enc'] && $found == 0)
            {
                $prod_id=$shop[$i][1];
                $qtd=$shop[$i][2];
                $opcoes=$shop[$i][6];
                $opcoes_id=0;
                $opcoes_id=(isset($shop[$i][7]) ? $shop[$i][7] : 0);
				$garantia_id=0; $garantia_id=$shop[$i][8];

                $info=get_produtc_info($prod_id);
                if ($opcoes_id > 0)
                {
                    $info['prod_precos']=get_produtc_price_combo($prod_id, $opcoes_id);
                }
                $total += ($info['prod_precos']['PVP'] * $qtd);
                $i++;
            }
            echo numberformat($total);
        }
        elseif ($tipo == 'bonus')
        {
            $i=1;
            $found=0;
            $portes_pagar=0;
            while ($i <= $GLOBALS['n_enc'] && $found == 0)
            {
                $prod_id=$shop[$i][1];
                $info=show_prod_points($prod_id);
                $total += $info;
                $i++;
            }

            echo numberformat($total);
        }
    } else {
        if ($tipo == 'qtd') {
            echo '<span class="itensnum">0</span>';
        } elseif ($tipo == 'valor') {
            echo numberformat(0);
        } elseif ($tipo == 'bonus') {
            echo numberformat(0);
        }
    }
}



function show_menu_topologado_hva($id_pai=0,$responsive=0)
{
	$dados_cliente=cliente_logado();
	if(!$dados_cliente) //Se nao estiver logado vamos fazer cache dos menus para tornar o site mais rapido
	{
		$cache_filename=SITE_SHELL_URL.'files/tmp/show_menu_topologado_'.$id_pai.'_'.$responsive.$GLOBALS['site_lang'].'.txt';
		$time_expire=time() - 60*60; // Expire Time (1 hora)
		$gerar='';
		if(isset($_GET['gerar'])) $gerar=intval($_GET['gerar']);
		if($gerar!=1 && file_exists($cache_filename) && filectime($cache_filename) > $time_expire)
		{
			$return=file_get_contents($cache_filename);
			return $return;
		}
	}





	global $DB_host,$DB_user,$DB_pass,$DB_name,$site_http_url,$site_lang;
	$db_link=\db_opendb_conection($DB_host,$DB_user,$DB_pass);
	$rs=new Dataobj;
	$rs2=new Dataobj;
	$rs3=new Dataobj;
	$return='';
	$return_resp='';
	$sql='SELECT m.ID, m.img_ext, m.catalogo_id, m.tipo_catalogo, m.TipoMenu, m.URL_Link, m.menu_icon_fa, ml.texto_icon_fa, ml.URL_Nome2 FROM menus_links m INNER JOIN	menus_links_lang ml ON ml.ID_PAI=m.ID WHERE m.ID_ORG="'.$id_pai.'" AND m.Visivel=1 AND ml.Lang="'.$GLOBALS['site_lang'].'" '.(isset($dados_cliente) && is_array($dados_cliente) ? ' AND (Logado=2 OR Logado=0)' :' AND (Logado=1 OR Logado=0)').' ORDER BY m.Ordem ASC';
	$rs->db_open($db_link,$DB_name,$sql);

	if(!$rs->EOF())
	{
		$return .= '<div class="top_menu">';
		$return .= '<div class="clear"></div>';
		$return .= '<ul class="menu-desk" id="menutop'.$id_pai.'">';

		$return_resp .= '<div class="drop3">';
		$return_resp .= '<div class="m_menu" onclick="BlurryMenu.openMenu()"><i class="fa fa-bars" aria-hidden="true"></i></div>';
		$return_resp .= '<div class="m_respons"><a href="homepage"><img src="'.(defined('LOGOTIPO_MOBILE') ? LOGOTIPO_MOBILE :'layout/'.PROJETO.'/logos/logo_top_resp.png').'" alt="" border="0" /></a></div>';
		if($GLOBALS['linguas_topo_mobile']==1){
			$return_resp .= '<div class="m_linguas">'.show_linguas('',1).'</div>';
		}
		$return_resp .= '<div class="m_menu2">';
		$return_resp .= '<div class="m_social"><a href="'.seo('pages.php?page_id='.$GLOBALS['cart_purchage_id']).'"><i class="fa fa-shopping-cart" aria-hidden="true"></i></a></div>';
		//$return_resp .= '<div class="m_social" ><a href="'.seo('pages.php?page_id='.$GLOBALS['wishlist_page_id']).'?show_wishlist=1"><i class="fa fa-star" aria-hidden="true"></i></a></div>';
		$return_resp .= '<div class="m_social" onclick="BlurryMenu.openMenu(1)"><i class="fa fa-search" aria-hidden="true"></i></div>';
		$return_resp .= '</div>';
		$return_resp .= '<div id="powermenu1_bg" style="display:none;width:100%;height:100vh;position:fixed;z-index:2;left:0;background-color:#000;opacity:0.5"></div>';
		$return_resp .= '<div id="menu">';
		$return_resp .= '<nav id="powermenu1" class="powerlistmenu"><ul>';
		if(isset($dados_cliente) && is_array($dados_cliente)) $return_resp .= '<li class="join-m"><a href="'.seo('pages.php?page_id='.$GLOBALS['registo_page_id']).'">Minha Conta</a></li>';
		else $return_resp .= '<li class="join-m"><a href="'.seo('pages.php?page_id='.$GLOBALS['registo_page_id']).'?registar=1">'.getLinguas('key_registeseaqui').'</a></li>';

		$return_resp .= '<li class="login-m"><a href="" '.(isset($dados_cliente) && is_array($dados_cliente) ? 'class="online"' :'').' style="font-size:40px !important">c<i class="fa fa-user"></i></a><ul><li style="position:relative">';

		ob_start();
		$return2='';
		show_menu_login3(1);
		$return2=ob_get_contents(); //Grab output
		$return_resp .= $return2;
		ob_end_clean(); //Discard output buffer

		$return_resp .= '</li></ul></li>';
		$return_resp .= '<div class="clear"></div>';
		$return_resp .= '<li class="pesqm"><div class="line">';
		$return_resp .= '<script>function validarPesquisa_mobile() { if($.trim($("#pesquisa-mobile").val()) != "") return true; else {	Apprise("'.getLinguas('key_search_empty').'");	return false;}}</script>';
		$return_resp .= '<form name="pesquisa2" id="searchbox2" action="'.seo('pages.php?page_id=' . $GLOBALS['pesquisa_page_id']).'" method="GET" onsubmit="return validarPesquisa_mobile()">';
		$return_resp .= '<a onclick="return false;" class="text-m"><input type="text" value="" id="pesquisa-mobile" name="pesquisa" /></a>';
		$return_resp .= '<a onclick="return false;" class="pesquisa-m" style="font-size:24px"> <i class="fa fa-search" aria-hidden="true" onclick="$(\'#searchbox2\').submit();"></i></form>';
		$return_resp .= '<div class="clear"></div></div></li>';
		$return_resp .= '<div class="clear"></div>';

		$a=0;
		while(!$rs->EOF())
		{
			$submenus='';
			$submenus_mobile='';
			$menu_id=$rs->db_data['ID'];
			$menu_ext=$rs->db_data['img_ext'];
			$catalogo_id=$rs->db_data['catalogo_id'];
			$catalogo_tipo=$rs->db_data['tipo_catalogo']; // CAMPO 'Catálogo de Produtos' MARCAS ou CATEGORIAS
			$menu_tipo=$rs->db_data['TipoMenu']; // SELECT BOX BACKOFFICE 'Tipo Menu'
			$menu_nome=$rs->db_data['URL_Nome2'];
			$menu_url=\seo($rs->db_data['URL_Link']);
			$img='';
			if(file_exists('files/menus/'.$menu_id.'_1.'.$menu_ext) && $menu_ext!='') $img='<img class="svg" src="files/menus/'.$menu_id.'_1.'.$menu_ext.'">';
			$menu_url2='';
			$res_fams='';
			$class_active='';
			if($menu_url != '')$menu_url2=$menu_url;
			$res_menus=show_sub_menu($menu_id,$responsive); // SUBMENUS DOS MENUS
			if($res_menus) $submenus.=$res_menus;
			if($res_menus) $submenus_mobile.=$res_menus;
			if($catalogo_id > 0 && $menu_tipo == 'familias')
			{
				$sum_fams=show_menu_subfamilias($catalogo_id, 0, $rec_fams, $reparacoes);
				$class='';
				if(in_array($catalogo_id, $rec_fams))$class='class="t active"'; else $class='class="t"';
				$p_seo=\seo('pages.php?page_id='.$GLOBALS['catalog_page_id'].'&cat='.$catalogo_id, $catalogo_id, 1);
				if(empty($sum_fams['return']) || $reparacoes == 1)
				{
					$submenus_mobile.=getSubMenuItens($catalogo_id);
					$p_seo2=$p_seo;
				}
				else $p_seo2='#';

				if(!empty($sum_fams['return']) && ($catalogo_id > 0 && $menu_tipo == 'familias')) $submenus_mobile.=$sum_fams['return'];

				//Vamos buscar filtros
			}
			if($res_menus) $menu_url2='#';
			// MENU NIVEL 0
			$class='';
			$class=devolve_class($menu_tipo, $submenus, $a, $class_active); // CARACTERISTICAS DO MENU
			if($menu_tipo == 'user_data' && $dados_cliente['Nome']=='') $return.='<li '.$class.' id="m_'.$menu_id.'" data_active="'.$class_active.'" data_id="'.$menu_id.'" data_menu="menutop'.$id_pai.'" style="margin-right:0">';
			else $return.='<li '.$class.' id="m_'.$menu_id.'" data_active="'.$class_active.'" data_id="'.$menu_id.'" data_menu="menutop'.$id_pai.'" '.(isset($menu_url2) && $menu_url2=='#' ? 'data-onclick="showMenuTab('.$menu_id.', \'menutop'.$id_pai.'\');return false;"' :'').'>';

			// URL E NOME MENU
			if($menu_tipo == 'sales') $return.='<a href="'.$menu_url2.'" '.(isset($menu_url2) && $menu_url2=='#' ? 'onclick="showMenuTab('.$menu_id.', \'menutop'.$id_pai.'\');return false;"' :'').'><span>'.$menu_nome.'</span></a>';
			elseif($menu_tipo == 'login')
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'" onclick="toggleLoginBox();return false"><span>'.$img.'</span></a>';
				else $return.='<a style="text-align:center" href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'" onclick="toggleLoginBox();return false"><img style="width:20px;height:20px" src="layout/'.PROJETO.'/images/login.svg"><br>Login/Registo</a>';
			}
			elseif($menu_tipo == 'minha_conta')
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><img style="width:20px;height:20px" src="layout/'.PROJETO.'/images/login.svg"><br>Area Reservada</a><span></span></a>';
			}
			elseif($menu_tipo == 'favoritos')
			{
				/*if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><i class="fa fa-star" aria-hidden="true" style="font-size:23px"></i> <span>'.('<span id="wishlist-count">'.$GLOBALS['total_wishlist'].'</span>').'</span></a>';*/
			}
			elseif($menu_tipo == 'linguas') $return.='<div class="wrapper-linguas" onclick="$(\'.dropdown\').show();return false;">'.show_linguas_rep().'</div>';
			// elseif($menu_tipo == 'user_data' && $dados_cliente['Nome']!='') $return.='<a href="'.$menu_url2.'" style="text-transform:lowercase">'.mb_strimwidth($dados_cliente['Nome'].' '.$dados_cliente['Apelido'], 0, 8, "...").'</a>';	// $return.='<a href="#" style="text-transform:uppercase" onclick="window.open(\''.$GLOBALS['site_http_url'].$dados_cliente['Nickname'].'\',\'_self\');return false;">'.mb_strimwidth($dados_cliente['Nome'].' '.$dados_cliente['Apelido'], 0, 8, "...").'</a>';
			elseif($menu_tipo == 'user_data' && $dados_cliente['Nome']!='')
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><i style="font-size:40px" class="fa fa-user2">&nbsp;</i></a>';
			}
			// elseif($menu_tipo == 'favoritos') $return.='<a href="#">'.$menu_nome.(isset($total_wishlist) ? '('.$total_wishlist.')' :'').'</a>';
			elseif($menu_tipo == 'minas_encomendas')
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><i class="fa fa-shopping-basket" style="font-size:40px">&nbsp;</i><span></span></a>';
			}
			elseif($menu_tipo == 'carrinho')
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><i class="fa fa-shopping-cart" style="font-size:40px">&nbsp;</i></a>';
			}
			elseif($menu_tipo == 'logout')
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><i class="fas fa-sign-out-alt" style="font-size:40px" aria-hidden="true"></i> <span></span></a>';
			}
			// elseif($menu_tipo == 'search') $return.='<a href="#" onclick="$(\'#pesquisa_topo\').submit();return false;">'.$menu_nome.'</a>';
			else
			{
				if($img)$return.='<a href="'.$menu_url2.'" title="'.htmlentities($menu_nome).'"><span>'.$img.'</span></a>';
				else $return.='<a href="'.$menu_url2.'">'.$menu_nome.'</a>';
			}

			if($menu_tipo == 'favoritos') $return.='<div class="total-fav">0</div>';
			elseif($menu_tipo == 'carrinho') $return.='<div class="total-cart">0</div><div class="total-cart-res" style="display:none"></div>';
			elseif($menu_tipo == 'search')
			{
				if(isset($_GET['pesquisa'])) $pesq=($_GET['pesquisa']);
				$return.='<div class="total-search"><script>function validarPesquisa(){if($.trim($("#pesquisa").val())!="") return true;else{Apprise("'.getLinguas('key_pesquisa_vazia').'");return false;}}</script><form name="pesquisa" id="pesquisa_topo" action="'.\seo('pages.php?page_id='.$GLOBALS['pesquisa_page_id']).'" method="GET" onsubmit="return validarPesquisa()"><input value="'.htmlentities($pesq).'" name="pesquisa" id="pesquisa" value="" type="text" /><input type="submit"></form></div>';
			}
			elseif($menu_tipo == 'login' || $menu_tipo == 'user_data')
			{
				// $return.=show_menu_login();
				// $return.=showWisthListProds();
				// $return.=showCartListProds();
			}

			if($submenus != '')
			{
				if($a==0) $return.='<div class="cbp-hrsub active" id="sm_'.$menu_id.'">'.$submenus.'</div>';
				else $return.='<div class="cbp-hrsub" id="sm_'.$menu_id.'">'.$submenus.'</div>';
				$a++;
			}

			$return.='</li>';

			$return_resp.='<li>';
			$return_resp.='<a href="'.$menu_url2.'" '.(isset($menu_url2) && $menu_url2=='#' ? 'onclick="return false;"' :'').'>'.$img.$menu_nome.'</a>';
			if($submenus_mobile != '')
			{
				$return_resp.='<ul>';
				$return_resp.=$submenus_mobile;
				$return_resp.='</ul>';
			}
			$return_resp.='</li>';


			$rs->db_next();
		}
		$return .= '</ul><div class="c"></div></div>';
		$return_resp .= '</ul><div class="c"></div></nav></div>';
	}
	else
	{
		$return .= '<div class="top_menu">';
		$return .= '<div class="clear"></div>';
		$return .= '<ul class="menu-desk " id="menutop'.$id_pai.'">';
		$return_resp .= '<div class="drop3">';
		$return_resp .= '<div class="m_menu" onclick="BlurryMenu.openMenu()"><i class="fa fa-bars" aria-hidden="true"></i></div>';
		$return_resp .= '<div class="m_respons"><a href="homepage"><img src="layout/'.PROJETO.'/logos/logo_top_resp.png" alt="" border="0" /></a></div>';
		$return_resp .= '<div class="m_menu2">';
		$return_resp .= '<div class="m_social"><a href="'.seo('pages.php?page_id='.$GLOBALS['cart_purchage_id']).'"><i class="fa fa-shopping-cart" aria-hidden="true"></i></a></div>';
		//$return_resp .= '<div class="m_social" ><a href="'.seo('pages.php?page_id='.$GLOBALS['wishlist_page_id']).'"><i class="fa fa-star-o" aria-hidden="true"></i></a></div>';
		$return_resp .= '<div class="m_social" onclick="BlurryMenu.openMenu(1)"><i class="fa fa-search" aria-hidden="true"></i></div>';
		$return_resp .= '</div>';
		$return_resp .= '<div id="powermenu1_bg" style="display:none;width:100%;height:100vh;position:fixed;z-index:2;left:0;background-color:#000;opacity:0.5"></div>';
		$return_resp .= '<div id="menu">';
		$return_resp .= '<nav id="powermenu1" class="powerlistmenu"><ul>';
		if(isset($dados_cliente) && is_array($dados_cliente)) $return_resp .= '<li class="join-m"><a href="'.seo('pages.php?page_id=146').'">sell</a></li>';
		else $return_resp .= '<li class="join-m"><a href="'.seo('pages.php?page_id='.$GLOBALS['registo_page_id']).'?registar=1">join</a></li>';

		$return_resp .= '<li class="login-m"><a href="" '.(isset($dados_cliente) && is_array($dados_cliente) ? 'class="online"' :'').' style="font-size:40px !important">b<i class="fa fa-user "></i></a><ul><li style="position:relative">';

		ob_start();
		$return2='';
		show_menu_login3(1);
		$return2=ob_get_contents(); //Grab output
		$return_resp .= $return2;
		ob_end_clean(); //Discard output buffer

		$return_resp .= '</li></ul></li>';
		$return_resp .= '<div class="clear"></div>';
		$return_resp .= '<li class="pesqm"><div class="line">';
		$return_resp .= '<script>function validarPesquisa_mobile() {
			if($.trim($("#pesquisa-mobile").val()) != "") return true; else {	Apprise("'.getLinguas('key_search_empty').'");	return false;}}</script>';
		$return_resp .= '<form name="pesquisa2" id="searchbox2" action="'.seo('pages.php?page_id=' . $GLOBALS['pesquisa_page_id']).'" method="GET" onsubmit="return validarPesquisa_mobile()">';
		$return_resp .= '<a onclick="return false;" class="text-m"><input type="text" value="ssss" id="pesquisa-mobile" name="pesquisa" /></a>';
		$return_resp .= '<a onclick="return false;" class="pesquisa-m" style="font-size:24px"> <i class="fa fa-search" aria-hidden="true" onclick="$(\'#searchbox2\').submit();"></i></form>';
		$return_resp .= '<div class="clear"></div></div></li>';
		$return_resp .= '<div class="clear"></div>';

		$sum_fams=show_menu_subfamilias(9485, 0, $rec_fams, $reparacoes);

		$class='';
		if(!empty($sum_fams['return'])) $submenus_mobile .= $sum_fams['return'];
		if($submenus_mobile != '')
		{
			$return_resp .= $submenus_mobile;
		}
		$return .= '<div class="c"></div></div>';
		$return_resp .= '</ul><div class="c"></div></nav></div>';
	}
	$rs->db_close(1);


	if(!$dados_cliente)
	{
		$fh=fopen($cache_filename, 'w');
		if($responsive == 1)fwrite($fh, $return_resp);
		else fwrite($fh, $return);
		fclose($fh);
	}


	if($responsive == 1) echo $return_resp;
	else echo $return;
}

function show_linguas_institucional($isMobile = 0)
{
    $response = '';
    $pageURL = get_uri();

    $db_link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
    $rs = new Dataobj;
    $sql = 'SELECT l.Sigla,l.Cabecalho FROM linguas l WHERE l.Visivel=1 ORDER BY l.Ordem ASC';
    $rs->db_open($db_link, $GLOBALS['DB_name'], $sql);
    $t = 0;
    if (!$rs->EOF()) {
        $linguas = '';
        while (!$rs->EOF()) {
            $sigla = $rs->db_data['Sigla'];
           // $cabecalho = $rs->db_data['Cabecalho'];
            $pageURL = str_replace('?site_lingua=' . $sigla, '', $pageURL);
            $pageURL = str_replace('&site_lingua=' . $sigla, '', $pageURL);

            if (substr_count($pageURL, '?') > 0) {
                $op = '&';
            } else {
                $op = '?';
            }

            $URL = $pageURL . $op . 'site_lingua=' . $sigla;

            $attrs = '';
            if ($GLOBALS['site_lang'] == $sigla) {
                $attrs = ' selected="selected"';
            }
            if ($isMobile == 1) {
                $linguas .= sprintf('<li><a href="%s">%s</a></li>', $URL, mb_strtoupper($sigla, 'UTF-8'));
            } else {
                $linguas .= sprintf('<option value="%s" %s>%s</option>', $URL, $attrs, mb_strtoupper($sigla, 'UTF-8'));
            }

            $t++;
            $rs->db_next();
        }

        if ($t > 1) {
            $label = $GLOBALS['txt_linguas_label'][$GLOBALS['site_lang']];

            if ($isMobile == 1) {
                $response .= '<ul id="lang-menu" class="collapse language-collapse slide custom">';
                $response .= sprintf('%s', $linguas);
                $response .= '</ul>';
            } else {
                $response .= sprintf('<div id="fw-langs" class="fw-langs"><div class="label"></div><select onchange="window.open(this.value,\'_self\')">%s</select></div>', $linguas);
            }
        }
    }
    $rs->db_close();

    return $response;
}
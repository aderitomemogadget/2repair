<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) exit;

function site_popups_homepage($pageId) {
    if ((int)$pageId <= 0) return false;
    $db=db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
    $rs=new DataObj;
    $ok=@$rs->db_open($db,$GLOBALS['DB_name'],'SELECT ID FROM pages WHERE ID='.(int)$pageId.' AND (DefaultHome=1 OR DefaultHome2=1) LIMIT 1');
    if (!$ok) return false;
    $home=!$rs->EOF();$rs->db_close();return $home;
}

function site_popups_allowed($row, $clientId, $now) {
    if (!empty($row['test_mode'])) return $clientId>0 && (int)$row['test_user_id']===$clientId;
    return !empty($row['visible']) && $now >= $row['starts_at'] && $now < $row['ends_at']
        && ($row['audience']==='all' || ($row['audience']==='logged_in' && $clientId>0));
}

function site_popups_current($clientId) {
    $clientId=max(0,(int)$clientId);
    $clock=new DateTime('now',new DateTimeZone('Europe/Lisbon'));
    $now=$clock->format('Y-m-d H:i:s');
    $db=db_opendb_conection($GLOBALS['DB_host'],$GLOBALS['DB_user'],$GLOBALS['DB_pass']);
    $rs=new DataObj;
    $audience=$clientId>0 ? "audience IN ('all','logged_in')" : "audience='all'";
    $test=$clientId>0 ? ' OR (test_mode=1 AND test_user_id='.$clientId.')' : '';
    $sql="SELECT * FROM site_popups WHERE (test_mode=0 AND visible=1 AND starts_at<='$now' AND ends_at>'$now' AND $audience)$test ORDER BY test_mode DESC,starts_at DESC,id DESC LIMIT 1";
    // Ausencia da tabela/colunas durante o envio por FTP nao interrompe a homepage.
    if (!@$rs->db_open($db,$GLOBALS['DB_name'],$sql)) return null;
    $row=$rs->EOF() ? null : $rs->db_data;
    $rs->db_close();
    if (!$row || !site_popups_allowed($row,$clientId,$now)) return null;
    $image='';
    if (preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/D',$row['image'])) $image=$GLOBALS['site_http_url'].'files/popups/'.$row['image'];
    return array('id'=>(int)$row['id'],'title'=>$row['title'],'text'=>$row['body'],'image'=>$image,
        'presentation'=>isset($row['presentation']) && in_array($row['presentation'],array('standard','image_left','image_right'),true) ? $row['presentation'] : 'standard',
        'display_frequency'=>isset($row['display_frequency']) && $row['display_frequency']==='always' ? 'always' : 'once_session',
        'test_mode'=>!empty($row['test_mode']),'version'=>sha1($row['updated_at'].'|'.$row['title'].'|'.$row['body'].'|'.$row['image']));
}

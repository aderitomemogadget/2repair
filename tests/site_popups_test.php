<?php
if (PHP_SAPI!=='cli')exit;
// Sem configuracao privada ou ligacoes reais a MySQL.
require_once dirname(__DIR__).'/core/site_popups.php';
function notice_assert($condition,$message){if(!$condition)throw new Exception($message);}
$now='2026-12-14 12:00:00';
$row=array('visible'=>1,'starts_at'=>'2026-12-14 10:00:00','ends_at'=>'2026-12-15 10:00:00','audience'=>'all','test_mode'=>0,'test_user_id'=>0);
notice_assert(site_popups_allowed($row,0,$now),'Publico anonimo');
$row['audience']='logged_in';
notice_assert(!site_popups_allowed($row,0,$now),'Anonimo excluido de login');
notice_assert(site_popups_allowed($row,12,$now),'Cliente autenticado');
$row['visible']=0;notice_assert(!site_popups_allowed($row,12,$now),'Oculto nao publicado');
$row['visible']=1;notice_assert(!site_popups_allowed($row,12,$row['ends_at']),'Fim exclusivo');
notice_assert(!site_popups_allowed($row,12,'2026-12-13 12:00:00'),'Antes do inicio');
$row['test_mode']=1;$row['test_user_id']=9;$row['visible']=0;
notice_assert(site_popups_allowed($row,9,'2030-01-01 00:00:00'),'Apenas tester, mesmo oculto e expirado');
notice_assert(!site_popups_allowed($row,8,$now),'Outro cliente nao recebe teste');
notice_assert(!site_popups_allowed($row,0,$now),'Visitante nao recebe teste');
$row['test_user_id']=0;notice_assert(!site_popups_allowed($row,0,$now),'Teste sem conta nao fica publico');
function db_opendb_conection(){return null;}
class DataObj {
    public $db_data;private $empty;
    function db_open($db,$name,$sql){$GLOBALS['notice_queries'][]=$sql;$this->db_data=$GLOBALS['notice_row'];$this->empty=!$this->db_data;return !$GLOBALS['notice_db_fail'];}
    function EOF(){return $this->empty;}
    function db_close(){}
}
$GLOBALS['DB_host']=$GLOBALS['DB_user']=$GLOBALS['DB_pass']=$GLOBALS['DB_name']='mock';
$GLOBALS['site_http_url']='https://example.invalid/';$notice_queries=array();$notice_db_fail=false;
$notice_row=array_merge($row,array('id'=>1,'title'=>'<script>Teste</script>','body'=>'Aviso','image'=>str_repeat('a',32).'.png','test_user_id'=>9,'updated_at'=>$now));
$result=site_popups_current(9);
notice_assert($result && $result['test_mode'] && $result['title']===$notice_row['title'],'Conteudo devolvido ao tester');
notice_assert($result['presentation']==='standard' && $result['display_frequency']==='once_session','Registos antigos usam defaults');
$notice_row['presentation']='image_right';$notice_row['display_frequency']='always';
$configured=site_popups_current(9);
notice_assert($configured['presentation']==='image_right' && $configured['display_frequency']==='always','Opcoes BO chegam ao site');
notice_assert(!isset($result['test_user_id']) && !isset($result['audience']),'Resposta sem identificacao do tester');
notice_assert(strpos(end($notice_queries),'test_user_id=9')!==false,'Query restringe conta');
notice_assert(site_popups_current(8)===null,'Defesa adicional se DB devolver teste de outra conta');
site_popups_current(0);
notice_assert(strpos(end($notice_queries),' OR (test_mode=1')===false,'Sem testes na query anonima');
$notice_row=array('ID'=>1);
notice_assert(site_popups_homepage(1),'Homepage configurada');
notice_assert(strpos(end($notice_queries),'DefaultHome=1 OR DefaultHome2=1')!==false,'Homepage depende da configuracao');
$notice_row=null;notice_assert(!site_popups_homepage(123),'Outras paginas excluidas');
$notice_db_fail=true;notice_assert(site_popups_current(9)===null,'Tabela ausente nao interrompe site');
echo "OK: audiencias, teste restrito por conta, datas, privacidade, homepage configurada e falhas DB.\n";

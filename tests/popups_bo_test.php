<?php
if (PHP_SAPI !== 'cli') exit;
// Teste isolado: nao carrega configuracao, nao liga a MySQL e nao escreve uploads.
require_once dirname(__DIR__).'/adminCP/popups/funcoes.inc.php';
require_once dirname(__DIR__).'/core/seguranca.php';
function popup_assert($condition, $message) {
    if (!$condition) throw new Exception($message);
}
$post = array('title'=>"Férias d'été", 'body'=>"Encerrados\nVoltamos em breve.", 'starts_at'=>'2026-12-20T09:00', 'ends_at'=>'2026-12-28T09:00', 'audience'=>'all', 'visible'=>'1');
list($data,$errors) = popup_validate($post);
popup_assert(!$errors && $data['starts_at']==='2026-12-20 09:00:00', 'Datas validas');
popup_assert($data['presentation']==='standard' && $data['display_frequency']==='once_session','Defaults compativeis');
foreach (array('standard','image_left','image_right') as $layout) {
    $options=$post;$options['presentation']=$layout;$options['display_frequency']='always';
    list($chosen,$errors)=popup_validate($options);
    popup_assert(!$errors && $chosen['presentation']===$layout && $chosen['display_frequency']==='always','Apresentacao e frequencia');
}
foreach (array('presentation','display_frequency') as $field) {
    $invalid=$post;$invalid[$field]='invalid';
    list($discard,$errors)=popup_validate($invalid);popup_assert(count($errors)>0,'Rejeitar opcao desconhecida');
}
foreach (array('2026-02-30T09:00','2026-12-20T25:00','amanha','') as $bad) {
    $invalid=$post; $invalid['starts_at']=$bad;
    list($discard,$errors)=popup_validate($invalid);
    popup_assert(count($errors)>0,'Rejeitar data invalida');
}
$invalid=$post;$invalid['ends_at']=$post['starts_at'];
list($discard,$errors)=popup_validate($invalid);popup_assert(count($errors)>0,'Rejeitar periodo vazio');
$invalid=$post;$invalid['ends_at']='2026-12-19T09:00';
list($discard,$errors)=popup_validate($invalid);popup_assert(count($errors)>0,'Rejeitar fim anterior ao inicio');
$invalid=$post;$invalid['audience']='admins';
list($discard,$errors)=popup_validate($invalid);popup_assert(count($errors)>0,'Rejeitar publico desconhecido');
$invalid=$post;$invalid['title']=array('bad');
list($discard,$errors)=popup_validate($invalid);popup_assert(count($errors)>0,'Rejeitar titulo em array');
$logged=$post;$logged['audience']='logged_in';unset($logged['visible']);
list($hidden,$errors)=popup_validate($logged);
popup_assert(!$errors && !$hidden['visible'] && $hidden['audience']==='logged_in','Oculto por defeito e publico autenticado');
$tz=new DateTimeZone('Europe/Lisbon');
popup_assert(popup_status($data,new DateTime('2026-12-19 09:00:00',$tz))==='Agendado','Antes do inicio');
popup_assert(popup_status($data,new DateTime('2026-12-20 09:00:00',$tz))==='Dentro do período','Inicio inclusivo');
popup_assert(popup_status($data,new DateTime('2026-12-28 09:00:00',$tz))==='Expirado','Fim exclusivo');
popup_assert(popup_status($hidden,new DateTime('2026-12-23 09:00:00',$tz))==='Oculto','Oculto prevalece sobre periodo');
popup_assert(popup_html('<script>"&')==='&lt;script&gt;&quot;&amp;','Escapar HTML');
$GLOBALS['site_http_url']='https://example.invalid/';
popup_assert(popup_image_url('../../conf.php')==='', 'Rejeitar caminhos de imagem');
popup_assert(popup_image_url(str_repeat('a',32).'.svg')==='', 'Rejeitar SVG');
popup_assert(popup_image_url(str_repeat('a',32).'.png')==='https://example.invalid/files/popups/'.str_repeat('a',32).'.png','Imagem gerada');
popup_assert(popup_upload(array('error'=>UPLOAD_ERR_NO_FILE))==='', 'Upload opcional');
try { popup_upload(array('error'=>UPLOAD_ERR_INI_SIZE)); throw new Exception('Limite ignorado'); }
catch (RuntimeException $expected) {}
$_SESSION=array('ss_admin_id'=>7);
$token=seguranca_token('admin_popups');
popup_assert(seguranca_validar_token('admin_popups',$token),'Token de formulario');
popup_assert(!seguranca_validar_token('admin_popups','errado'),'Rejeitar CSRF');
popup_assert(!seguranca_validar_token('admin_popups',array()),'Rejeitar token array');
$GLOBALS['DB_host']=$GLOBALS['DB_user']=$GLOBALS['DB_pass']=$GLOBALS['DB_name']='mock';
$queries=array();$dbFail=false;
function db_opendb_conection(){return null;}
function Runquery($db,$name,$sql){$GLOBALS['queries'][]=$sql;return !$GLOBALS['dbFail'];}
$data['image']='';popup_save(0,$data);popup_save(3,$data);
popup_assert(strpos($queries[0],'INSERT INTO site_popups SET ')===0,'Criar');
popup_assert(strpos($queries[0],'`presentation`='.popup_sql('standard'))!==false && strpos($queries[0],'`display_frequency`='.popup_sql('once_session'))!==false,'Guardar apresentacao e frequencia');
popup_assert(strpos($queries[1],'UPDATE site_popups SET ')===0 && substr($queries[1],-10)==='WHERE id=3','Editar apenas ID pedido');
popup_assert(strpos($queries[0],popup_sql($post['title']))!==false,'Titulo com apostrofo preservado');
popup_assert(strpos($queries[0],'created_by=7')!==false && strpos($queries[1],'created_by=')===false,'Autoria e criacao preservadas');
$attack="x'); DROP TABLE site_popups; --";
popup_assert(popup_sql($attack)==="X'".bin2hex($attack)."'", 'Texto SQL tratado como literal');
$dbFail=true;
try { popup_save(3,$data);throw new Exception('Falha DB ignorada'); } catch (RuntimeException $expected) {}
// Novos campos: modo teste exige conta e fica separado da publicacao.
$testPost=$post;$testPost['test_mode']='1';
list($discard,$errors)=popup_validate($testPost);popup_assert(count($errors)>0,'Teste exige utilizador');
$testPost['test_user_email']='teste@example.invalid';
list($testData,$errors)=popup_validate($testPost);
popup_assert(!$errors && $testData['test_mode']===1,'Conta de teste valida');
$testData['visible']=0;
popup_assert(popup_status($testData)==='Modo teste','Situacao de teste explicita');
$testData['test_user_id']=9;$dbFail=false;popup_save(3,$testData);
popup_assert(strpos(end($queries),'test_mode=1')!==false && strpos(end($queries),'test_user_id=9')!==false,'Guardar restricao de teste');
echo "OK: validacao de datas e publico, estados temporais, HTML, imagens, CSRF, INSERT/UPDATE e erros de gravacao (DB simulada).\n";

<?php
if(PHP_SAPI!=='cli')exit();
// Extrair as duas funcoes reais, substituindo apenas o carregamento da configuracao.
// Nenhuma configuracao privada ou biblioteca SMTP e carregada neste teste.
function expedicoes_emails_ativos(){return false;}
function email_smtp_configuracao(){throw new Exception('Nao deve ler SMTP enquanto desligado');}
$tokens=token_get_all(file_get_contents(dirname(__DIR__).'/core/email.php'));
foreach($tokens as $i=>$t){
    if(!is_array($t)||$t[0]!==T_FUNCTION)continue;
    $j=$i+1;while(is_array($tokens[$j])&&$tokens[$j][0]===T_WHITESPACE)$j++;
    if(!is_array($tokens[$j])||!in_array($tokens[$j][1],array('send_email','send_phpmailer_v2','email_standard','sendgrid_email'),true))continue;
    $code='';$depth=0;$opened=false;
    for($j=$i;$j<count($tokens);$j++){$v=$tokens[$j];$code.=is_array($v)?$v[1]:$v;if($v==='{'){$opened=true;$depth++;}if($v==='}'&&--$depth===0&&$opened)break;}
    $code=str_replace("require_once __DIR__.'/expedicoes.php';",'',$code);eval($code);
}
if(send_email('teste@example.invalid','Teste','Corpo')!==false)throw new Exception('Bloqueio central falhou');
if(send_phpmailer_v2('teste@example.invalid','Teste','Corpo')!==false)throw new Exception('Bloqueio SMTP direto falhou');
if(email_standard('teste@example.invalid','Teste','Corpo')!==false)throw new Exception('Bloqueio de mail() falhou');
if(sendgrid_email('teste@example.invalid','Teste','Corpo','')!==false)throw new Exception('Bloqueio de envio alternativo falhou');
echo "OK: nenhum acesso SMTP com emails desligados.\n";

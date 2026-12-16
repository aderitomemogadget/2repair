<?php
if (PHP_SAPI !== 'cli') exit();
// Apenas funcoes de apresentacao: nao carrega conf/conf.php nem acede a uma BD real.
$source = file_get_contents(dirname(__DIR__).'/core/loja_reparacoes.php');
$tokens = token_get_all($source);
foreach ($tokens as $i=>$token) {
    if (!is_array($token) || $token[0] !== T_FUNCTION) continue;
    $j=$i+1;while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) $j++;
    if (!is_array($tokens[$j]) || !in_array($tokens[$j][1],array('consultar_reparacoes','mostra_rma'),true)) continue;
    $code='';$depth=0;$opened=false;
    for ($j=$i;$j<count($tokens);$j++) {
        $part=$tokens[$j];$code.=is_array($part)?$part[1]:$part;
        if ($part==='{') {$depth++;$opened=true;}
        if (is_array($part) && in_array($part[0],array(T_CURLY_OPEN,T_DOLLAR_OPEN_CURLY_BRACES),true)) $depth++;
        if ($part==='}' && --$depth===0 && $opened) break;
    }
    eval($code);
}
function exigir_detalhe($ok,$msg) {if (!$ok) throw new Exception($msg);}
$DB_host=$DB_user=$DB_pass=$DB_name='test';$GLOBALS['registo_page_id']=5;
$loggedClient=array('cli_id'=>90);$missing=false;$queries=array();
function cliente_logado() {return $GLOBALS['loggedClient'];}
function db_opendb_conection($host,$user,$pass) {return null;}
function seo($url) {return '/registo';}
function seguranca_token($name) {return 'token-de-teste';}
preg_match_all('/\$rs->db_data\[\x27([^\x27]+)\x27\]/',$source,$keys);
$record=array_fill_keys($keys[1],'');
$record=array_replace($record,array('ID'=>20219,'ID_Cliente'=>90,'ID_SITE'=>444,'m_marca'=>'ACER','m_modelo'=>'AI-810',
    'm_nserie'=>'TESTE-RMA-01','cliente_nome'=>'Ana','cliente_apelido'=>'Teste','total'=>12.30,'m_valor'=>12.30,
    'm_avaria'=>'Nao liga','m_observacoestec_relatorio'=>'Relatorio de teste','DataInsert'=>'2026-12-14 10:00:00'));
class DataObj {
    public $db_rows=0;public $db_data=array();
    public function db_open($link,$db,$query) {
        $GLOBALS['queries'][]=$query;$this->db_rows=0;$this->db_data=array();
        if (strpos($query,'SELECT r.* FROM rmas r WHERE')===0 && !$GLOBALS['missing']) {
            exigir_detalhe(strpos($query,'r.ID_Cliente=90')!==false && strpos($query,'p.ID_Cliente=90')!==false,'Consulta limitada ao titular autenticado');
            $this->db_data=$GLOBALS['record'];$this->db_rows=1;
        }
        if (strpos($query,'SELECT r.ID AS registo_id')===0) {
            exigir_detalhe(strpos($query,'r.ID_Cliente=90')!==false && strpos($query,'p.ID_Cliente=90')!==false,'Listagem limitada ao titular');
            $this->db_data=array('registo_id'=>20219,'Marca'=>'ACER','Modelo'=>'AI-810','NumeroSerie'=>'TESTE-RMA-01',
                'TipoEquipamento'=>'','Referencia'=>'TESTE-RMA-01','estado'=>$GLOBALS['listState'],
                'created_at'=>'2026-12-14 10:00:00','tipo_registo'=>'rma');$this->db_rows=1;
        }
        if (strpos($query,'FROM rmas_linhas WHERE ID_ORG=20219')!==false && !empty($GLOBALS['budgetLine'])) {
            $this->db_data=$GLOBALS['budgetLine'];$this->db_rows=1;
        }
        return true;
    }
    public function EOF() {return $this->db_rows===0;}
    public function db_close() {$this->db_rows=0;}
    public function db_next() {$this->db_rows=0;}
}
// Sem software/hardware selecionados: count(null) causava TypeError no PHP 8.
ob_start();mostra_rma(20219);$html=ob_get_clean();
foreach (array('Relatório de intervenção','2R020219','ACER','AI-810','TESTE-RMA-01','Relatorio de teste') as $text) exigir_detalhe(strpos($html,$text)!==false,'Mostrar detalhe '.$text);
exigir_detalhe(strpos($html,'customer-repair-findings')===false,'Sem listas opcionais nao ha seccoes vazias');
$_GET=array('ID'=>'20219');$queries=array();
ob_start();consultar_reparacoes();$html=ob_get_clean();
exigir_detalhe(strpos($html,'Voltar às minhas reparações')!==false && strpos($html,'Relatório de intervenção')!==false,'ID abre vista de detalhe');
exigir_detalhe(strpos($html,'id="results"')===false,'Nao inserir o relatorio na tabela da lista');
$missing=true;
ob_start();mostra_rma(20219);$html=ob_get_clean();
exigir_detalhe(strpos($html,'não encontrada')!==false && strpos($html,'TESTE-RMA-01')===false,'RMA inexistente ou de outro titular nao revela dados');
$missing=false;$queries=array();$loggedClient=false;
ob_start();mostra_rma(20219);$html=ob_get_clean();
exigir_detalhe(!$queries && strpos($html,'TESTE-RMA-01')===false,'Sessao obrigatoria antes de consultar detalhe');
$loggedClient=array('cli_id'=>90);$queries=array();$_GET=array('ID'=>array('20219'));
ob_start();consultar_reparacoes();$html=ob_get_clean();
exigir_detalhe(strpos($html,'não encontrada')!==false,'Rejeitar ID em array');
$queries=array();
ob_start();mostra_rma(444,1,'reparacao');$html=ob_get_clean();
exigir_detalhe(strpos($queries[0],'WHERE r.ID_SITE=444')!==false && strpos($html,'2R020219')!==false,'Distinguir ID da reparacao e do RMA');
$_GET=array();$_SESSION=array();$listState=3;
ob_start();consultar_reparacoes();$html=ob_get_clean();
foreach (array('customer-repair-card','Ver reparação','Aceitar orçamento','Recusar orçamento','Aguarda resposta ao orçamento',
    'method="post"','name="rma_orcamento_token" value="token-de-teste"') as $text) exigir_detalhe(strpos($html,$text)!==false,'Lista e confirmacao: '.$text);
exigir_detalhe(strpos($html,'onclick="rmaOrcamentoConfirmar(20219,\'rma\',\'aceitar\')"')!==false,'Botao ligado ao RMA e acao corretos');
exigir_detalhe(strpos($html,'tipo=rma')!==false,'Ver reparacao preserva tipo de identificador');
$listState=5;
ob_start();consultar_reparacoes();$html=ob_get_clean();
exigir_detalhe(strpos($html,'Entregue / enviado ao cliente')!==false && strpos($html,'onclick="rmaOrcamentoConfirmar(')===false,'Sem botoes de decisao depois de entregue');
$budgetLine=array('Quantidade'=>2,'Ref'=>'PECA-01','Cabecalho'=>'Peca <teste>','Preco'=>10);
$record['software_na']=1;$record['hardware_nl']=1;$record['m_avaria']='<script>teste</script>';
ob_start();mostra_rma(20219);$html=ob_get_clean();
foreach (array('Não arranca','Não liga','PECA-01','Peca &lt;teste&gt;','10,00 €','Preço unit. s/IVA','&lt;script&gt;teste&lt;/script&gt;') as $text) exigir_detalhe(strpos($html,$text)!==false,'Dados e valores preservados: '.$text);
exigir_detalhe(strpos($html,'<script>teste</script>')===false,'Dados da reparacao nao executam HTML');
echo "OK: detalhe PHP 8 sem listas opcionais, navegacao, sessao, titularidade e IDs.\n";

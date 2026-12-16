<?php
// Adaptador 2repair. Os scripts api*.php antigos ficam preservados, sem serem incluidos.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) exit();

class Moloni2RepairException extends Exception {}
class Moloni2RepairUncertain extends Moloni2RepairException {}
class Moloni2RepairRejected extends Moloni2RepairException {}

function moloni_2repair_response_errors($response)
{
    // A API v1 pode devolver HTTP 200 com uma lista de codigos de validacao.
    // Nunca mostrar descriptions/valores recebidos: podem conter dados ou segredos.
    $messages=array(1=>'campo obrigatorio',2=>'valor numerico invalido',3=>'email invalido',
        4=>'valor ja existente',5=>'valor nao permitido',6=>'URL invalido',7=>'codigo postal invalido',
        8=>'NIF portugues invalido',9=>'data invalida',10=>'associacao invalida',11=>'comunicacao AT recusada',
        12=>'data fora do intervalo permitido',13=>'telefone invalido',14=>'ordem dos impostos invalida',
        15=>'mais de um imposto IVA',16=>'dados de identificacao incompletos',17=>'limite do campo atingido');
    $errors=array();
    $walk=function($items,$depth)use(&$walk,&$errors,$messages){
        if($depth>4 || count($errors)>=8)return;
        foreach($items as $key=>$item){
            if (($key==='errors' || $key==='error') && is_array($item)) { $walk($item,$depth+1); continue; }
            if (!is_int($key) && !ctype_digit((string)$key)) continue;
            $code=is_string($item)?$item:(is_array($item) && isset($item['code'],$item['description']) && is_string($item['code'])?$item['code']:null);
            if($code!==null && preg_match('/\A([0-9]{1,3})\s+([a-zA-Z_][a-zA-Z0-9_.\[\]]*)(?:\s|$)/',$code,$parts)){
                $number=(int)$parts[1];
                $errors[]=$parts[2].': '.(isset($messages[$number])?$messages[$number]:'valor recusado').' (codigo '.$number.')';
            } elseif(is_array($item) && isset($item[0])) $walk($item,$depth+1);
            if(count($errors)>=8)break;
        }
    };
    $walk($response,0);
    return array_values(array_unique($errors));
}

function moloni_2repair_lookup_rows($endpoint, $rows)
{
    $fields = array('companies/getAll'=>'company_id', 'documentSets/getAll'=>'document_set_id',
        'taxes/getAll'=>'tax_id', 'paymentMethods/getAll'=>'payment_method_id',
        'maturityDates/getAll'=>'maturity_date_id', 'measurementUnits/getAll'=>'unit_id',
        'productCategories/getAll'=>'category_id', 'countries/getAll'=>'country_id');
    if (!isset($fields[$endpoint])) throw new Moloni2RepairException('Consulta nao permitida.');
    $result = array();
    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row[$fields[$endpoint]])) continue;
        $result[] = array('id'=>$row[$fields[$endpoint]],
            'name'=>isset($row['name']) ? $row['name'] : (isset($row['vat']) ? $row['vat'] : ''),
            'type'=>isset($row['type']) ? $row['type'] : '', 'value'=>isset($row['value']) ? $row['value'] : '');
    }
    return $result;
}

function moloni_2repair_config()
{
    $defaults = require __DIR__.'/config.example.php';
    $file = dirname(dirname(dirname(__DIR__))).'/conf/moloni.local.php';
    if (is_file($file)) {
        $local = require $file;
        if (!is_array($local)) throw new Moloni2RepairException('Configuracao Moloni invalida.');
        $defaults = array_replace($defaults, $local);
    }
    return $defaults;
}

function moloni_2repair_errors($c)
{
    $errors = array();
    foreach (array('developer_id', 'client_secret', 'redirect_uri') as $key) {
        if (empty($c[$key])) $errors[] = 'Preencher '.$key.'.';
    }
    foreach (array('company_id', 'document_set_id', 'maturity_date_id') as $key) {
        if (empty($c[$key])) $errors[] = 'Preencher '.$key.'.';
    }
    if (empty($c['company_vat'])) $errors[] = 'Preencher company_vat para confirmar a empresa.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $c['start_from']) || !strtotime($c['start_from'])) {
        $errors[] = 'Definir start_from (data/hora de inicio da integracao).';
    }
    if (!in_array($c['document_type'], array('purchaseOrder', 'invoices', 'invoiceReceipts'), true)) $errors[] = 'Tipo de documento nao suportado.';
    if ((int)$c['document_status'] !== 0) $errors[] = 'Esta integracao cria apenas rascunhos; fechar documentos no Moloni apos conferencia.';
    if (empty($c['payment_method_map'])) $errors[] = 'Configurar payment_method_map.';
    if (empty($c['tax_map'])) $errors[] = 'Configurar tax_map.';
    if (!empty($c['create_products']) && (empty($c['category_id']) || empty($c['unit_id']))) $errors[] = 'Definir category_id e unit_id antes de criar artigos.';
    if (parse_url($c['redirect_uri'], PHP_URL_SCHEME) !== 'https') $errors[] = 'redirect_uri tem de usar HTTPS.';
    return $errors;
}

class Moloni2RepairStore
{
    private $link;
    private $db;
    public function __construct()
    {
        $this->link = db_opendb_conection($GLOBALS['DB_host'], $GLOBALS['DB_user'], $GLOBALS['DB_pass']);
        $this->db = $GLOBALS['DB_name'];
    }
    public function quote($v)
    {
        // Literais hexadecimais evitam depender dos escapes incompletos de alguns db_engine.
        return $v === '' ? "''" : 'CONVERT(0x'.bin2hex((string)$v).' USING utf8)';
    }
    public function execute($sql)
    {
        // Nao enviar tokens ou dados de clientes para o log generico de SQL do BO.
        $old = isset($GLOBALS['admin_id']) ? $GLOBALS['admin_id'] : null;
        $GLOBALS['admin_id'] = 0;
        try { $ok = Runquery($this->link, $this->db, $sql); }
        catch (Exception $e) { $GLOBALS['admin_id'] = $old; throw new Moloni2RepairException('Falha na base de dados Moloni.'); }
        $GLOBALS['admin_id'] = $old;
        if (!$ok) throw new Moloni2RepairException('Falha na base de dados Moloni.');
        return true;
    }
    public function rows($sql)
    {
        $rs = new DataObj;
        if (!$rs->db_open($this->link, $this->db, $sql)) throw new Moloni2RepairException('Falha ao consultar dados Moloni. Instalar as tabelas se necessario.');
        $rows = array();
        while (!$rs->EOF()) { $rows[] = $rs->db_data; $rs->db_next(); }
        $rs->db_close();
        return $rows;
    }
    public function one($sql)
    {
        $rows = $this->rows($sql);
        return isset($rows[0]) ? $rows[0] : null;
    }
    public function installed()
    {
        // BACKUP: SHOW TABLES LIKE nao aceita a expressao CONVERT usada por quote().
        // $r = $this->one('SHOW TABLES LIKE '.$this->quote('moloni_2repair_jobs'));
        // return (bool)$r;
        $names=array('moloni_2repair_meta','moloni_2repair_jobs','moloni_2repair_entities');
        $quoted=array();
        foreach($names as $name) $quoted[]=$this->quote($name);
        $r=$this->one('SELECT COUNT(*) AS installed_tables FROM information_schema.tables'
            .' WHERE table_schema=DATABASE() AND table_name IN ('.implode(',',$quoted).')');
        return $r && (int)$r['installed_tables']===count($names);
    }
    public function install()
    {
        $this->execute("CREATE TABLE IF NOT EXISTS moloni_2repair_meta (name varchar(100) NOT NULL, value mediumtext NOT NULL, PRIMARY KEY(name)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->execute("CREATE TABLE IF NOT EXISTS moloni_2repair_jobs (
            order_id int NOT NULL, company_id int NOT NULL, document_set_id int NOT NULL,
            document_type varchar(30) NOT NULL, reference varchar(80) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending', document_id bigint unsigned NOT NULL DEFAULT 0,
            attempts int NOT NULL DEFAULT 0, last_error varchar(500) NOT NULL DEFAULT '',
            created_at datetime NOT NULL, updated_at datetime NOT NULL, next_attempt datetime DEFAULT NULL,
            PRIMARY KEY(order_id), KEY status_retry(status,next_attempt), UNIQUE KEY remote_ref(company_id,reference)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->execute("CREATE TABLE IF NOT EXISTS moloni_2repair_entities (
            company_id int NOT NULL, kind varchar(20) NOT NULL, local_key varchar(64) NOT NULL,
            remote_id bigint unsigned NOT NULL, PRIMARY KEY(company_id,kind,local_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    }
    public function lock()
    {
        $r = $this->one('SELECT GET_LOCK('.$this->quote('moloni_2repair_'.sha1($this->db)).',0) AS acquired');
        if (!$r || (int)$r['acquired'] !== 1) throw new Moloni2RepairException('Ja existe um processamento Moloni em curso.');
    }
    public function unlock()
    {
        $this->one('SELECT RELEASE_LOCK('.$this->quote('moloni_2repair_'.sha1($this->db)).') AS released');
    }
    public function meta($key, $value = null)
    {
        if ($value !== null) {
            $this->execute('REPLACE INTO moloni_2repair_meta (name,value) VALUES ('.$this->quote($key).','.$this->quote(json_encode($value)).')');
            return $value;
        }
        $r = $this->one('SELECT value FROM moloni_2repair_meta WHERE name='.$this->quote($key));
        return $r ? json_decode($r['value'], true) : null;
    }
    public function order($id)
    {
        $order = $this->one('SELECT * FROM encomendas WHERE ID='.(int)$id);
        if (!$order) throw new Moloni2RepairException('Encomenda nao encontrada.');
        $order['lines'] = $this->rows('SELECT * FROM encomendas_produtos WHERE ID_PAI='.(int)$id.' AND Apagar=0 AND Estado<>8 ORDER BY ID ASC');
        return $order;
    }
    public function discover($c)
    {
        // Apenas encomendas concluidas e pagas; excluir carrinhos/rascunhos e devolucoes.
        $ids = $this->rows("SELECT e.ID FROM encomendas e LEFT JOIN moloni_2repair_jobs j ON j.order_id=e.ID
            WHERE j.order_id IS NULL AND e.Encomenda_Paga=1 AND e.Anulada=0
            AND e.Estado NOT IN ('','-1','19','20','21','22','23','24','25','26')
            AND e.TotalDocComIva>0 AND e.Data_Criacao >= ".$this->quote($c['start_from'])."
            AND EXISTS (SELECT 1 FROM encomendas_produtos ep WHERE ep.ID_PAI=e.ID AND ep.Apagar=0 AND ep.Estado<>8)
            ORDER BY e.ID ASC LIMIT ".max(1, min(50, (int)$c['batch_size'])));
        foreach ($ids as $r) {
            $ref = '2REPAIR-ENC-'.(int)$r['ID'];
            $this->execute('INSERT IGNORE INTO moloni_2repair_jobs (order_id,company_id,document_set_id,document_type,reference,created_at,updated_at) VALUES ('.(int)$r['ID'].','.(int)$c['company_id'].','.(int)$c['document_set_id'].','.$this->quote($c['document_type']).','.$this->quote($ref).',NOW(),NOW())');
        }
    }
    public function pending($limit, $attempts)
    {
        return $this->rows("SELECT * FROM moloni_2repair_jobs WHERE status IN ('pending','retry','sending','uncertain')
            AND attempts<".(int)$attempts." AND (next_attempt IS NULL OR next_attempt<=NOW()) ORDER BY order_id ASC LIMIT ".(int)$limit);
    }
    public function registerTest($id, $c)
    {
        $ref='2REPAIR-TESTE-ENC-'.(int)$id;
        $this->execute('INSERT IGNORE INTO moloni_2repair_jobs (order_id,company_id,document_set_id,document_type,reference,created_at,updated_at) VALUES ('.(int)$id.','.(int)$c['company_id'].','.(int)$c['document_set_id'].",'purchaseOrder',".$this->quote($ref).',NOW(),NOW())');
        return $this->job($id);
    }
    public function updateJob($id, $fields)
    {
        $allowed = array('status','document_id','attempts','last_error','next_attempt');
        $set = array('updated_at=NOW()');
        foreach ($fields as $key => $value) {
            if (!in_array($key, $allowed, true)) throw new Moloni2RepairException('Campo de acompanhamento invalido.');
            $set[] = $key.'='.($value === null ? 'NULL' : $this->quote($value));
        }
        $this->execute('UPDATE moloni_2repair_jobs SET '.implode(',', $set).' WHERE order_id='.(int)$id);
    }
    public function job($id) { return $this->one('SELECT * FROM moloni_2repair_jobs WHERE order_id='.(int)$id); }
    public function entity($company, $kind, $key, $remote = null)
    {
        $key = sha1($key);
        if ($remote !== null) {
            $this->execute('REPLACE INTO moloni_2repair_entities (company_id,kind,local_key,remote_id) VALUES ('.(int)$company.','.$this->quote($kind).','.$this->quote($key).','.(int)$remote.')');
            return (int)$remote;
        }
        $r = $this->one('SELECT remote_id FROM moloni_2repair_entities WHERE company_id='.(int)$company.' AND kind='.$this->quote($kind).' AND local_key='.$this->quote($key));
        return $r ? (int)$r['remote_id'] : 0;
    }
    public function attachInvoice($orderId, $file)
    {
        // Nao substituir uma fatura anteriormente anexada manualmente.
        $this->execute('UPDATE encomendas SET enc_Fatura='.$this->quote($file).' WHERE ID='.(int)$orderId." AND (enc_Fatura='' OR enc_Fatura IS NULL)");
    }
}

class Moloni2RepairClient
{
    private $config;
    private $store;
    private $transport;
    public function __construct($config, $store, $transport = null)
    {
        $this->config = $config; $this->store = $store; $this->transport = $transport;
    }
    private function tokenKey() { return 'oauth:'.sha1($this->config['developer_id']); }
    public function connected() { $t = $this->store->meta($this->tokenKey()); return !empty($t['refresh_token']); }
    public function authorizationUrl($state)
    {
        return 'https://api.moloni.pt/v1/authorize/?'.http_build_query(array('response_type'=>'code','client_id'=>$this->config['developer_id'],'redirect_uri'=>$this->config['redirect_uri'],'state'=>$state));
    }
    private function grant($values)
    {
        $values['client_id'] = $this->config['developer_id'];
        $values['client_secret'] = $this->config['client_secret'];
        $r = $this->http('grant', $values, true);
        if (empty($r['access_token']) || empty($r['refresh_token']) || empty($r['expires_in'])) throw new Moloni2RepairException('Resposta de autenticacao incompleta. Voltar a autorizar a conta.');
        $r['expires_at'] = time() + (int)$r['expires_in'] - 60;
        $this->store->meta($this->tokenKey(), $r);
        return $r;
    }
    public function authorize($code)
    {
        return $this->grant(array('grant_type'=>'authorization_code','redirect_uri'=>$this->config['redirect_uri'],'code'=>$code));
    }
    private function token($refresh = false)
    {
        $t = $this->store->meta($this->tokenKey());
        if (empty($t['refresh_token'])) throw new Moloni2RepairException('Autorizar primeiro a conta Moloni no BO.');
        if ($refresh || empty($t['expires_at']) || $t['expires_at'] <= time()) $t = $this->grant(array('grant_type'=>'refresh_token','refresh_token'=>$t['refresh_token']));
        return $t['access_token'];
    }
    public function request($endpoint, $data = array())
    {
        $data['company_id'] = (int)$this->config['company_id'];
        $data['access_token'] = $this->token();
        try { return $this->http($endpoint, $data); }
        catch (Moloni2RepairException $e) {
            if ($e->getCode() !== 401) throw $e;
            $data['access_token'] = $this->token(true);
            return $this->http($endpoint, $data);
        }
    }
    private function http($endpoint, $data, $grant = false)
    {
        if ($this->transport) return call_user_func($this->transport, $endpoint, $data, $grant);
        if (!function_exists('curl_init')) throw new Moloni2RepairException('A extensao PHP cURL e obrigatoria.');
        if (!preg_match('#^[a-zA-Z]+(?:/[a-zA-Z]+)?$#', $endpoint)) throw new Moloni2RepairException('Endpoint Moloni invalido.');
        $url = 'https://api.moloni.pt/v1/'.$endpoint.'/';
        if ($grant) { $url .= '?'.http_build_query($data); $body = null; }
        else { $url .= '?access_token='.rawurlencode($data['access_token']); unset($data['access_token']); $body = http_build_query($data); }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>45,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2));
        if (!$grant) { curl_setopt($ch,CURLOPT_POST,true); curl_setopt($ch,CURLOPT_POSTFIELDS,$body); }
        $raw = curl_exec($ch); $status = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $failed = curl_errno($ch); curl_close($ch);
        if ($failed || $raw === false || $status >= 500) throw new Moloni2RepairUncertain('Sem confirmacao da resposta Moloni (rede/servidor).');
        $r = json_decode($raw,true);
        if (!is_array($r)) throw new Moloni2RepairUncertain('Resposta Moloni nao reconhecida.');
        if ($status === 401 || (isset($r['error']) && $r['error']==='invalid_token')) throw new Moloni2RepairException('Autorizacao Moloni expirada.',401);
        $validationErrors=moloni_2repair_response_errors($r);
        if($validationErrors) throw new Moloni2RepairRejected('Moloni recusou '.$endpoint.': '.implode('; ',$validationErrors).'.');
        if ($status >= 400 || isset($r['error']) || isset($r['errors']) || (isset($r['valid']) && (int)$r['valid'] !== 1)) {
            // Guardar apenas campos/codigos; nunca o corpo da resposta nem os dados enviados.
            $keys = array_slice(array_keys($r),0,8);
            throw new Moloni2RepairRejected('Moloni recusou '.$endpoint.' (HTTP '.$status.'; campos: '.implode(', ',array_map('strval',$keys)).').');
        }
        return $r;
    }
}

class Moloni2RepairExporter
{
    private $config;
    private $store;
    private $api;
    public function __construct($config, $store, $api)
    {
        $this->config=$config; $this->store=$store; $this->api=$api;
    }
    public static function eligible($order)
    {
        return (int)$order['Encomenda_Paga'] === 1 && (int)$order['Anulada'] === 0
            && !in_array((string)$order['Estado'], array('','-1','19','20','21','22','23','24','25','26'), true)
            && (float)$order['TotalDocComIva'] > 0;
    }
    private function listResult($result, $id)
    {
        if (isset($result[$id])) return array($result);
        if (empty($result)) return array();
        foreach ($result as $row) {
            if (!is_array($row) || !isset($row[$id])) throw new Moloni2RepairException('Resposta de pesquisa Moloni inesperada.');
        }
        return $result;
    }
    private function tax($rate)
    {
        $key = (string)(0 + $rate);
        if (!isset($this->config['tax_map'][$key]) || (int)$this->config['tax_map'][$key] <= 0) throw new Moloni2RepairException('Falta mapear a taxa IVA '.$key.'.');
        if ((float)$rate == 0 && empty($this->config['exemption_reason'])) throw new Moloni2RepairException('Linha com IVA zero: definir motivo de isencao.');
        return array(array('tax_id'=>(int)$this->config['tax_map'][$key], 'value'=>(float)$rate, 'order'=>1, 'cumulative'=>0));
    }
    public function line($reference, $name, $qty, $grossUnit, $rate, $discount, $specialId = 0)
    {
        if ($qty <= 0 || $grossUnit < 0 || $rate < 0 || $discount < 0 || $discount > 100 || trim($name)==='') throw new Moloni2RepairException('Linha da encomenda com valores invalidos.');
        return array('reference'=>trim($reference),'name'=>$name,'qty'=>(float)$qty,
            'price'=>round($grossUnit/(1+$rate/100),6),'discount'=>(float)$discount,
            'taxes'=>$this->tax($rate),'exemption_reason'=>$rate==0?$this->config['exemption_reason']:'',
            'special_id'=>(int)$specialId,'gross_total'=>$grossUnit*$qty*(1-$discount/100));
    }
    public function prepare($order, $previewOnly = false)
    {
        if ($previewOnly) {
            // O site apresenta Estado vazio/0 como Registada. A conferencia manual
            // pode analisar esse estado inicial e encomendas por pagar, sem exportar.
            if ((int)$order['Anulada']!==0 || in_array((string)$order['Estado'],array('-1','19','20','21','22','23','24','25','26'),true)) throw new Moloni2RepairException('Encomenda anulada ou em estado nao permitido para validacao.');
            if ((float)$order['TotalDocComIva']<=0) throw new Moloni2RepairException('A encomenda nao tem um total positivo.');
        } elseif (!self::eligible($order)) throw new Moloni2RepairException('Encomenda nao paga, anulada ou ainda em rascunho.');
        if (!empty($order['MOEDA']) && !in_array(strtoupper($order['MOEDA']), array('EUR','EURO','EUROS','€'),true)) throw new Moloni2RepairException('Moeda diferente de EUR: conferencia necessaria.');
        $lines=array();
        foreach ($order['lines'] as $row) {
            $special=isset($this->config['special_product_map'][(int)$row['ID_Produto']])?(int)$this->config['special_product_map'][(int)$row['ID_Produto']]:0;
            if (trim($row['Ref'])==='' && !$special) throw new Moloni2RepairException('Linha sem referencia: mapear o artigo especial antes do envio.');
            if (!empty($row['Ecotax'])) throw new Moloni2RepairException('Linha com ecotaxa: conferencia necessaria.');
            $lines[]=$this->line($row['Ref'],$row['Nome'],(float)$row['Qtd'],(float)$row['Valor'],(float)$row['IVA_taxa'],(float)$row['Perc_Desconto'],$special);
        }
        if (!$lines) throw new Moloni2RepairException('Encomenda sem linhas.');
        $shipping=(float)$order['Portes'];
        if ($shipping>0) {
            if (empty($this->config['shipping_product_id'])) throw new Moloni2RepairException('Configurar shipping_product_id para os portes.');
            if (!is_numeric($order['IvaPortes'])) throw new Moloni2RepairException('Taxa IVA dos portes em falta.');
            $lines[]=$this->line('','Portes',1,$shipping,(float)$order['IvaPortes'],0,$this->config['shipping_product_id']);
        }
        if ((float)$order['Taxas']>0) {
            if (empty($this->config['charges_product_id']) || (float)$order['TaxasSemIva']<=0) throw new Moloni2RepairException('Taxas adicionais: configurar artigo e conferir o valor sem IVA.');
            $rate=round(((float)$order['Taxas']/(float)$order['TaxasSemIva']-1)*100,2);
            $lines[]=$this->line('','Encargos de pagamento',1,(float)$order['Taxas'],$rate,0,$this->config['charges_product_id']);
        }
        $total=0; $taxTotal=0;
        foreach ($lines as $l) {
            $total+=$l['gross_total'];
            $taxTotal+=$l['gross_total']-($l['price']*$l['qty']*(1-$l['discount']/100));
        }
        // Nunca compensar diferencas inventando descontos, taxas ou valores de artigos.
        if (abs(round($total,2)-round((float)$order['TotalDocComIva'],2))>0.02) throw new Moloni2RepairException('Total das linhas/portes difere do total pago. Conferir descontos e linhas no BO.');
        return $lines;
    }
    public function preview($id)
    {
        if ((int)$id <= 0) throw new Moloni2RepairException('Indicar uma encomenda valida.');
        $order=$this->store->order((int)$id);
        // Nao altera a encomenda, nao cria clientes/artigos/documentos nem registos de envio.
        $paid=(int)$order['Encomenda_Paga']===1;
        $lines=$this->prepare($order,true);
        $country=trim($order['enc_Pais']);
        if (empty($this->config['country_map'][$country])) throw new Moloni2RepairException('Pais de faturacao sem correspondencia Moloni.');
        if ((int)$this->config['country_map'][$country]===1) {
            $vat=preg_replace('/\s+/','',trim($order['enc_Nif']));
            if (preg_match('/^PT\d{9}$/i',$vat)) $vat=substr($vat,2);
            if ($vat!=='' && $vat!=='0' && !self::validPtVat($vat)) throw new Moloni2RepairException('NIF portugues invalido. Corrigir os dados de faturacao da encomenda antes do teste.');
            if (!preg_match('/^\d{7}$/',preg_replace('/[\s-]/','',trim($order['enc_Codigo_Postal'])))) throw new Moloni2RepairException('Codigo postal portugues invalido.');
        }
        if (trim($order['enc_Nome'].' '.$order['enc_Apelido'].' '.$order['enc_Empresa'])==='' || trim($order['enc_Morada'])==='' || trim($order['enc_Cidade'].' '.$order['enc_Localidade'])==='') throw new Moloni2RepairException('Dados de faturacao incompletos.');
        if (empty($this->config['payment_method_map'][(int)$order['Metodo_pagamento']])) throw new Moloni2RepairException('Metodo de pagamento sem correspondencia Moloni.');
        $this->destination($order);
        $this->companyCheck();
        $result=array();
        foreach ($lines as $line) {
            $productId=$line['special_id'];
            if (!$productId) {
                $found=$this->listResult($this->api->request('products/getByReference',array('reference'=>$line['reference'],'exact'=>1,'qty'=>50)),'product_id');
                foreach ($found as $product) if ((string)$product['reference']===$line['reference']) { $productId=(int)$product['product_id']; break; }
            } else {
                $product=$this->api->request('products/getOne',array('product_id'=>(int)$productId));
                if (empty($product['product_id']) || (int)$product['product_id']!==(int)$productId) throw new Moloni2RepairException('Artigo especial nao confirmado no Moloni.');
            }
            if (!$productId) throw new Moloni2RepairException('Artigo sem correspondencia no Moloni: '.$line['reference'].'.');
            $result[]=array('reference'=>$line['reference'],'product_id'=>$productId,'qty'=>$line['qty'],'total'=>round($line['gross_total'],2));
        }
        return array('order_id'=>(int)$id,'paid'=>$paid,'total'=>round((float)$order['TotalDocComIva'],2),'lines'=>$result,'snapshot_hash'=>hash('sha256',serialize($order)));
    }
    private function customer($order)
    {
        $country=trim($order['enc_Pais']);
        if (!isset($this->config['country_map'][$country])) throw new Moloni2RepairException('Pais de faturacao sem correspondencia Moloni.');
        $countryId=(int)$this->config['country_map'][$country];
        $vat=preg_replace('/\s+/','',trim($order['enc_Nif']));
        if($countryId===1 && preg_match('/^PT\d{9}$/i',$vat)) $vat=substr($vat,2);
        if ($vat==='' || $vat==='0') $vat='999999990';
        if ($countryId===1 && !self::validPtVat($vat)) throw new Moloni2RepairException('NIF portugues invalido. Conferir a encomenda.');
        $zip=trim($order['enc_Codigo_Postal']);
        if ($countryId===1) {
            $digits=preg_replace('/[\s-]/','',$zip);
            if (!preg_match('/^\d{7}$/',$digits)) throw new Moloni2RepairException('Codigo postal portugues invalido.');
            $zip=substr($digits,0,4).'-'.substr($digits,4);
        }
        $name=trim($order['enc_Empresa'])!==''?$order['enc_Empresa']:trim($order['enc_Nome'].' '.$order['enc_Apelido']);
        $city=trim($order['enc_Cidade'])!==''?$order['enc_Cidade']:$order['enc_Localidade'];
        if (trim($name)==='' || trim($order['enc_Morada'])==='' || trim($city)==='') throw new Moloni2RepairException('Dados de faturacao incompletos.');
        $method=(int)$order['Metodo_pagamento'];
        if (empty($this->config['payment_method_map'][$method])) throw new Moloni2RepairException('Metodo de pagamento sem correspondencia Moloni.');
        // Chave por dados de faturacao: nao reutilizar a morada de outro cliente sem NIF.
        $identity=json_encode(array($vat,$countryId,$name,$order['enc_Morada'],$zip,$city,$order['enc_Email']));
        $id=$this->store->entity($this->config['company_id'],'customer',$identity);
        if ($id) return $id;
        if($vat!=='999999990') {
            $existing=$this->listResult($this->api->request('customers/getByVat',array('vat'=>$vat,'qty'=>50)),'customer_id');
            $billing=array('name'=>$name,'address'=>$order['enc_Morada'],'zip_code'=>$zip,'city'=>$city);
            $matches=array();$exact=array();$otherCountry=false;
            foreach($existing as $r) {
                $remoteVat=isset($r['vat'])?preg_replace('/\s+/','',trim((string)$r['vat'])):'';
                if($countryId===1 && preg_match('/^PT\d{9}$/i',$remoteVat)) $remoteVat=substr($remoteVat,2);
                if($remoteVat!==$vat) continue; // A pesquisa pode devolver correspondencias parciais.
                if(!isset($r['country_id']) || (int)$r['country_id']!==$countryId) { $otherCountry=true;continue; }
                if(empty($r['customer_id'])) continue;
                $matches[(int)$r['customer_id']]=$r;
                $same=true;
                foreach($billing as $key=>$value) {
                    if(!isset($r[$key]) || strtolower(trim($r[$key]))!==strtolower(trim($value))) $same=false;
                }
                if($same) $exact[(int)$r['customer_id']]=$r;
            }
            // O NIF identifica o cliente mesmo quando o nome/morada mudaram.
            // Nao criar outro cliente com o mesmo NIF nem alterar a ficha no Moloni.
            $selected=count($matches)===1?$matches:$exact;
            if(count($selected)===1) {
                $r=reset($selected);
                return $this->store->entity($this->config['company_id'],'customer',$identity,(int)$r['customer_id']);
            }
            if($matches) throw new Moloni2RepairException('Existem varios clientes Moloni com o mesmo NIF e pais. Conferir as fichas antes de enviar.');
            if($otherCountry) throw new Moloni2RepairException('Cliente Moloni com o mesmo NIF mas pais diferente ou em falta. Conferir a ficha antes de enviar.');
        }
        $number='2R-'.substr(sha1($identity),0,16);
        $found=$this->listResult($this->api->request('customers/getByNumber',array('number'=>$number,'qty'=>50)),'customer_id');
        foreach ($found as $r) {
            if ((string)$r['number']===$number && (string)$r['vat']===$vat) {
                return $this->store->entity($this->config['company_id'],'customer',$identity,(int)$r['customer_id']);
            }
        }
        if (!$this->config['create_customers']) throw new Moloni2RepairException('Cliente ainda nao associado ao Moloni; criacao automatica desativada.');
        $r=$this->api->request('customers/insert',array('vat'=>$vat,'number'=>$number,'name'=>$name,
            'language_id'=>(int)$this->config['language_id'],'address'=>$order['enc_Morada'],'zip_code'=>$zip,
            'city'=>$city,'country_id'=>$countryId,'email'=>$order['enc_Email'],'phone'=>$order['enc_Telefone'],
            // A API valida estes campos numericos mesmo quando sao facultativos.
            'salesman_id'=>0,'payment_day'=>0,'discount'=>0.0,'credit_limit'=>0.0,'delivery_method_id'=>0,
            'maturity_date_id'=>(int)$this->config['maturity_date_id'],
            'payment_method_id'=>(int)$this->config['payment_method_map'][$method]));
        if (empty($r['customer_id'])) throw new Moloni2RepairException('Moloni nao confirmou a criacao do cliente.');
        return $this->store->entity($this->config['company_id'],'customer',$identity,(int)$r['customer_id']);
    }
    public static function validPtVat($vat)
    {
        if ($vat==='999999990') return true;
        if (!preg_match('/^[1235689]\d{8}$/',$vat)) return false;
        $sum=0; for($i=0;$i<8;$i++) $sum+=(int)$vat[$i]*(9-$i);
        $check=11-($sum%11); if($check>=10)$check=0;
        return $check===(int)$vat[8];
    }
    private function product($line)
    {
        if ($line['special_id']) return $line['special_id'];
        $ref=$line['reference'];
        $id=$this->store->entity($this->config['company_id'],'product',$ref);
        if ($id) return $id;
        $found=$this->listResult($this->api->request('products/getByReference',array('reference'=>$ref,'exact'=>1,'qty'=>50)),'product_id');
        foreach ($found as $r) if ((string)$r['reference']===$ref) return $this->store->entity($this->config['company_id'],'product',$ref,(int)$r['product_id']);
        if (!$this->config['create_products']) throw new Moloni2RepairException('Artigo sem correspondencia no Moloni: '.$ref.'.');
        $r=$this->api->request('products/insert',array('category_id'=>(int)$this->config['category_id'],
            'unit_id'=>(int)$this->config['unit_id'],'type'=>1,'name'=>$line['name'],'reference'=>$ref,
            'price'=>$line['price'],'has_stock'=>0,'stock'=>0,'taxes'=>$line['taxes'],'exemption_reason'=>$line['exemption_reason']));
        if (empty($r['product_id'])) throw new Moloni2RepairException('Moloni nao confirmou a criacao do artigo.');
        return $this->store->entity($this->config['company_id'],'product',$ref,(int)$r['product_id']);
    }
    public function remoteDocument($job, $total)
    {
        $matches=array();
        for($page=0;$page<20;$page++) {
            $rows=$this->listResult($this->api->request('documents/getAll',array('your_reference'=>$job['reference'],'document_set_id'=>(int)$job['document_set_id'],'qty'=>50,'offset'=>$page*50)),'document_id');
            foreach($rows as $r) if(isset($r['your_reference']) && (string)$r['your_reference']===$job['reference'] && (int)$r['document_set_id']===(int)$job['document_set_id']) $matches[]=$r;
            if(count($rows)<50) break;
        }
        if($page>=20) throw new Moloni2RepairException('Pesquisa de documentos demasiado abrangente. Conferir antes de criar.');
        if(count($matches)>1) throw new Moloni2RepairException('Mais de um documento Moloni para esta encomenda. Conferir manualmente.');
        if(!$matches) return 0;
        $codes=array('purchaseOrder'=>'NE','invoices'=>'FT','invoiceReceipts'=>'FR');
        if(empty($matches[0]['document_type']['saft_code']) || $matches[0]['document_type']['saft_code']!==$codes[$job['document_type']]) throw new Moloni2RepairException('Documento ja existente com tipo diferente. Conferir manualmente.');
        if(!isset($matches[0]['net_value']) || abs((float)$matches[0]['net_value']-(float)$total)>0.02) throw new Moloni2RepairException('Documento ja existente com total diferente. Conferir manualmente.');
        return (int)$matches[0]['document_id'];
    }
    private function companyCheck()
    {
        $companies=$this->listResult($this->api->request('companies/getAll'),'company_id');
        foreach($companies as $r) if((int)$r['company_id']===(int)$this->config['company_id'] && preg_replace('/\D/','',$r['vat'])===preg_replace('/\D/','',$this->config['company_vat'])) return;
        throw new Moloni2RepairException('A empresa autorizada nao corresponde a 2repair/configuracao.');
    }
    private function destination($order)
    {
        if(empty($order['enc_Morada_ent'])) return array();
        $country=trim($order['enc_Pais_ent']);
        if(!isset($this->config['country_map'][$country])) throw new Moloni2RepairException('Pais de entrega sem correspondencia Moloni.');
        $countryId=(int)$this->config['country_map'][$country];
        $zip=trim($order['enc_Codigo_Postal_ent']);
        if($countryId===1) {
            $zip=preg_replace('/[\s-]/','',$zip);
            if(!preg_match('/^\d{7}$/',$zip)) throw new Moloni2RepairException('Codigo postal de entrega invalido.');
            $zip=substr($zip,0,4).'-'.substr($zip,4);
        }
        return array('delivery_destination_address'=>$order['enc_Morada_ent'],
            'delivery_destination_city'=>trim($order['enc_Cidade_ent'])!==''?$order['enc_Cidade_ent']:$order['enc_Localidade_ent'],
            'delivery_destination_zip_code'=>$zip,'delivery_destination_country'=>$countryId);
    }
    public function run()
    {
        if(empty($this->config['enabled'])) throw new Moloni2RepairException('Integracao desligada na configuracao.');
        $errors=moloni_2repair_errors($this->config);
        if($errors) throw new Moloni2RepairException(implode(' ',$errors));
        $this->store->lock();
        try {
            $this->companyCheck();
            $this->store->discover($this->config);
            $jobs=$this->store->pending(max(1,min(50,(int)$this->config['batch_size'])),max(1,(int)$this->config['max_attempts']));
            $result=array('done'=>0,'review'=>0,'retry'=>0);
            foreach($jobs as $job) {
                $state=$this->process($job);
                if(isset($result[$state])) $result[$state]++;
            }
        } catch(Exception $e) { $this->store->unlock(); throw $e; }
        $this->store->unlock();
        return $result;
    }
    public function manualTest($id, $expectedHash)
    {
        if (!empty($this->config['enabled']) || $this->config['document_type']!=='purchaseOrder' || (int)$this->config['document_status']!==0) throw new Moloni2RepairException('Teste manual exige envio desligado e notas de encomenda em rascunho.');
        if ((int)$id<=0 || !is_string($expectedHash)) throw new Moloni2RepairException('Validar primeiro a encomenda.');
        $this->store->lock();
        try {
            if (!hash_equals($expectedHash,hash('sha256',serialize($this->store->order((int)$id))))) throw new Moloni2RepairException('A encomenda mudou. Validar novamente antes de criar o teste.');
            $this->preview((int)$id);
            $job=$this->store->job((int)$id);
            if ($job && $job['reference']!=='2REPAIR-TESTE-ENC-'.(int)$id) throw new Moloni2RepairException('A encomenda ja tem um envio normal registado. Nao pode ser usada neste teste.');
            if (!$job) $job=$this->store->registerTest((int)$id,$this->config);
            if (!$job || $job['reference']!=='2REPAIR-TESTE-ENC-'.(int)$id) throw new Moloni2RepairException('Nao foi possivel preparar o teste desta encomenda.');
            $this->process($job,true);
            return $this->store->job((int)$id);
        } finally { $this->store->unlock(); }
    }
    public function process($job, $manualTest = false)
    {
        $id=(int)$job['order_id']; $attempt=(int)$job['attempts']+1;
        $uncertain=in_array($job['status'],array('sending','uncertain'),true);
        $posting=false;
        try {
            if ($manualTest) {
                if (!empty($this->config['enabled']) || $job['document_type']!=='purchaseOrder' || (int)$this->config['document_status']!==0 || $job['reference']!=='2REPAIR-TESTE-ENC-'.$id) throw new Moloni2RepairException('Configuracao de teste invalida.');
            } elseif (strpos($job['reference'],'2REPAIR-TESTE-ENC-')===0) throw new Moloni2RepairException('Teste manual: verificar apenas pelo botao de teste no BO.');
            if((int)$job['company_id']!==(int)$this->config['company_id'] || $job['document_type']!==$this->config['document_type'] || (int)$job['document_set_id']!==(int)$this->config['document_set_id']) throw new Moloni2RepairException('Configuracao mudou desde o registo da encomenda. Conferir manualmente.');
            $order=$this->store->order($id);
            if($manualTest) $this->prepare($order,true);
            elseif(!self::eligible($order)) throw new Moloni2RepairException('Pagamento/estado alterado. Conferir antes de enviar.');
            $this->store->updateJob($id,array('attempts'=>$attempt));
            $remote=$this->remoteDocument($job,$order['TotalDocComIva']);
            if($remote) {
                $this->store->updateJob($id,array('status'=>'done','document_id'=>$remote,'last_error'=>'','next_attempt'=>null));
                return 'done';
            }
            if($uncertain) throw new Moloni2RepairUncertain('Envio anterior sem confirmacao. Nao sera criado outro documento automaticamente; conferir no Moloni.');
            $lines=$this->prepare($order,$manualTest);
            $customer=$this->customer($order);
            $products=array();
            foreach($lines as $line) {
                $productId=$this->product($line);
                unset($line['reference'],$line['special_id'],$line['gross_total']);
                $line['product_id']=$productId; $line['order']=count($products)+1;
                $products[]=$line;
            }
            // Confirmar novamente pagamento/total depois das chamadas de clientes e artigos.
            $latest=$this->store->order($id);
            if($manualTest) $this->prepare($latest,true);
            if((!$manualTest && !self::eligible($latest)) || json_encode($latest)!==json_encode($order)) throw new Moloni2RepairException('A encomenda mudou durante a preparacao. Voltar a conferir.');
            $payload=array('date'=>date('Y-m-d'),'expiration_date'=>date('Y-m-d'),
                'document_set_id'=>(int)$job['document_set_id'],'customer_id'=>$customer,
                'maturity_date_id'=>(int)$this->config['maturity_date_id'],'your_reference'=>$job['reference'],
                'products'=>$products,'status'=>0,'notes'=>$manualTest ? 'TESTE DE INTEGRACAO - encomenda 2repair #'.$id.'. Rascunho de teste; nao confirma pagamento.' : 'Encomenda online 2repair #'.$id.'. Pagamento confirmado no site.');
            $payload=array_merge($payload,$this->destination($order));
            // Persistir ANTES do POST. Se o processo morrer, a proxima execucao apenas reconcilia.
            $this->store->updateJob($id,array('status'=>'sending','last_error'=>''));
            $posting=true;
            $r=$this->api->request($job['document_type'].'/insert',$payload);
            if(empty($r['document_id']) || empty($r['valid'])) throw new Moloni2RepairUncertain('Criacao do documento sem confirmacao do identificador.');
            $this->store->updateJob($id,array('status'=>'done','document_id'=>(int)$r['document_id'],'last_error'=>'','next_attempt'=>null));
            return 'done';
        } catch(Moloni2RepairUncertain $e) {
            $state=($posting || $uncertain)?'uncertain':'retry';
            // Nao perder o estado incerto ao esgotar tentativas: uma repeticao manual
            // deve continuar a pesquisar, sem voltar a executar o POST.
            if($state==='retry' && $attempt >= (int)$this->config['max_attempts']) $state='review';
            $this->store->updateJob($id,array('status'=>$state,'attempts'=>$attempt,'last_error'=>substr($e->getMessage(),0,500),'next_attempt'=>date('Y-m-d H:i:s',time()+300)));
            return $state==='review'?'review':'retry';
        } catch(Exception $e) {
            // Uma falha local apos o POST nao prova que o documento nao foi criado.
            $state=($posting && !($e instanceof Moloni2RepairRejected))?'uncertain':'review';
            $this->store->updateJob($id,array('status'=>$state,'attempts'=>$attempt,'last_error'=>substr($e->getMessage(),0,500),'next_attempt'=>null));
            return 'review';
        }
    }
    public function syncInvoice($job)
    {
        if(empty($this->config['download_invoice_pdf'])) throw new Moloni2RepairException('Download automatico de faturas desligado.');
        if((int)$job['company_id']!==(int)$this->config['company_id'] || empty($job['document_id']) || !in_array($job['document_type'],array('invoices','invoiceReceipts'),true)) throw new Moloni2RepairException('Este registo nao corresponde a uma fatura Moloni.');
        $order=$this->store->order($job['order_id']);
        if(!empty($order['enc_Fatura'])) return $order['enc_Fatura'];
        $doc=$this->api->request('documents/getOne',array('document_id'=>(int)$job['document_id']));
        if(!isset($doc['status']) || (int)$doc['status']!==1) throw new Moloni2RepairException('A fatura ainda esta em rascunho no Moloni.');
        if(!isset($doc['your_reference']) || $doc['your_reference']!==$job['reference']) throw new Moloni2RepairException('Referencia do documento diferente da encomenda.');
        $r=$this->api->request('documents/getPDFLink',array('document_id'=>(int)$job['document_id'],'signed'=>1));
        if(empty($r['url'])) throw new Moloni2RepairException('Moloni nao devolveu a ligacao do PDF.');
        $url=$r['url']; $host=strtolower((string)parse_url($url,PHP_URL_HOST));
        if(parse_url($url,PHP_URL_SCHEME)!=='https' || !in_array($host,$this->config['pdf_hosts'],true) || parse_url($url,PHP_URL_USER) || parse_url($url,PHP_URL_PORT)) throw new Moloni2RepairException('Dominio do PDF nao autorizado. Conferir pdf_hosts.');
        $bytes=''; $overflow=false;
        $ch=curl_init($url);
        curl_setopt_array($ch,array(CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>45,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2));
        curl_setopt($ch,CURLOPT_WRITEFUNCTION,function($ch,$chunk)use(&$bytes,&$overflow){if(strlen($bytes)+strlen($chunk)>20*1024*1024){$overflow=true;return 0;}$bytes.=$chunk;return strlen($chunk);});
        $ok=curl_exec($ch); $http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if(!$ok || $overflow || $http!==200 || substr($bytes,0,5)!=='%PDF-') throw new Moloni2RepairException('Nao foi possivel obter um PDF valido.');
        $root=dirname(dirname(dirname(__DIR__))).'/files/encomendas';
        if(!is_dir($root) || !is_writable($root)) throw new Moloni2RepairException('Pasta files/encomendas sem permissao de escrita.');
        $name='moloni_'.(int)$job['document_id'].'_'.bin2hex(openssl_random_pseudo_bytes(12)).'.pdf';
        if(file_put_contents($root.'/'.$name,$bytes,LOCK_EX)!==strlen($bytes)) throw new Moloni2RepairException('Falha ao guardar PDF.');
        $this->store->attachInvoice($job['order_id'],$name);
        return $name;
    }
}

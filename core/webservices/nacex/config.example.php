<?php
// Copiar para conf/expedicoes.local.php. Nao colocar credenciais no repositorio.
return array(
    'emails_enabled' => true, // SMTP e entrega validados; pode ser suspenso em conf/expedicoes.local.php.
    'api_enabled' => false,
    'contract_confirmed' => false,
    'username' => '', 'password' => '', 'agency' => '', 'customer' => '',
    'endpoint' => 'https://pda.nacex.com/nacex_ws/ws',
    'create_method' => 'putExpedicion',
    // Confirmar com a agencia o protocolo, campos, servicos e posicoes da resposta.
    'request_charset' => 'UTF-8',
    'success_prefix' => '',
    'response_map' => array(), // 'remote_id'=>indice, 'tracking'=>indice (indices a partir de zero).
    'sender' => array('name'=>'2repair','address'=>'','country'=>'PT','zip'=>'','city'=>'','phone'=>''),
    'services' => array(
        4 => array('service'=>'','package'=>'','payment'=>'','cod'=>false),
        6 => array('service'=>'','package'=>'','payment'=>'','cod'=>false),
        9 => array('service'=>'','package'=>'','payment'=>'','cod'=>true),
        10 => array('service'=>'','package'=>'','payment'=>'','cod'=>false),
    ),
    // Campos do WS a confirmar na documentacao contratual da NACEX.
    'field_map' => array('agency'=>'del_cli','customer'=>'num_cli','reference'=>'ref_cli',
        'service'=>'tip_ser','package'=>'tip_env','payment'=>'tip_cob','parcels'=>'bul','weight'=>'kil',
        'sender_name'=>'nom_rec','sender_address'=>'dir_rec','sender_country'=>'pais_rec',
        'sender_zip'=>'cp_rec','sender_city'=>'pob_rec','sender_phone'=>'tel_rec',
        'name'=>'nom_ent','address'=>'dir_ent','country'=>'pais_ent','zip'=>'cp_ent','city'=>'pob_ent','phone'=>'tel_ent','cod'=>'ree'),
    'country_map' => array(165=>'PT',195=>'ES',232=>'PT',233=>'PT'),
    'carriers' => array(4=>'nacex',6=>'nacex',9=>'nacex',10=>'nacex',11=>'nacex',
        5=>'gls',7=>'gls',8=>'gls',12=>'ctt',13=>'ctt',14=>'pickup'),
    // Sem parametros inventados: ate confirmar ligacao direta, abrir o formulario oficial.
    'tracking_urls' => array('nacex'=>'https://www.nacex.com/irSeguimiento.do',
        'gls'=>'https://gls-group.eu/PT/pt/seguimento-encomendas',
        'ctt'=>'https://www.ctt.pt/particulares/encomendas/acompanhar.html'),
    'max_attempts' => 5,
    'batch_size' => 10,
);

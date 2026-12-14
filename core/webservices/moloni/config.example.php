<?php
// Copiar para conf/moloni.local.php e preencher no servidor. Nunca guardar segredos no Git.
return array(
    'enabled' => false,
    'developer_id' => '',
    'client_secret' => '',
    'redirect_uri' => 'https://www.2repair.pt/adminCP/encomendas/moloni.php',
    'company_id' => 0,
    'company_vat' => '509953026',
    // Data/hora de inicio, Europe/Lisbon. Nao preencher com uma data antiga sem conferir duplicados.
    'start_from' => '', // Exemplo: 2026-12-15 10:00:00
    'document_set_id' => 0,
    // Nota de encomenda em rascunho; nao emite faturas nem movimenta stocks no site.
    'document_type' => 'purchaseOrder',
    'document_status' => 0,
    'language_id' => 1,
    'maturity_date_id' => 0,
    'payment_method_map' => array(), // ID do site => ID Moloni (13=MB, 17=MB WAY, etc.)
    // IDs reais desta BD: 165=Portugal, 232=Acores, 233=Madeira. No Moloni sao o pais Portugal.
    'country_map' => array('Portugal' => 1, 'PT' => 1, '165' => 1, '232' => 1, '233' => 1),
    'tax_map' => array(), // Taxa IVA do site => tax_id Moloni, ex.: '23' => 123456
    'exemption_reason' => '', // Obrigatorio para linhas com IVA zero; confirmar com a contabilidade.
    'create_customers' => true,
    'create_products' => false, // Ativar depois de definir category_id e unit_id.
    'category_id' => 0,
    'unit_id' => 0,
    // Produto de servico no Moloni. Mantem portes fora da importacao do catalogo.
    'shipping_product_id' => 0,
    'charges_product_id' => 0,
    // Linhas especiais sem referencia: ID_Produto do site => product_id Moloni.
    'special_product_map' => array(),
    // So anexa a enc_Fatura documentos do tipo invoices/invoiceReceipts ja fechados.
    'download_invoice_pdf' => false,
    'batch_size' => 10,
    'max_attempts' => 5,
    'pdf_hosts' => array('api.moloni.pt', 'www.moloni.pt', 'moloni.pt'),
);

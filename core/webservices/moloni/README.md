# Moloni — integração 2repair

Adaptador para a API **Moloni v1**, compatível com PHP 5.6. Não é um adaptador Moloni ON.
Envia encomendas **após confirmação do pagamento**, criando **notas de encomenda em rascunho**.
Não emite nem fecha automaticamente documentos fiscais. Não altera `Sync`, preços ou stocks
dos produtos do site. A faturação é conferida e concluída no Moloni.

## O que foi preparado

- Leitura de `encomendas` e `encomendas_produtos`, usando os dados guardados na venda.
- Configuração independente da antiga `moloni_config`, que continua preservada.
- OAuth com autorização no Moloni, renovação de tokens e confirmação do NIF da empresa.
- Correspondência de clientes por NIF e dados de faturação; clientes sem NIF são separados
  por dados de faturação, evitando misturar diferentes pessoas no consumidor final.
- Correspondência de artigos por referência. Criação opcional sem gestão de stocks Moloni.
- IVA e meios de pagamento mapeados explicitamente para IDs Moloni.
- Portes separados; validação do total pago antes de criar entidades/documentos.
- Tabelas próprias InnoDB, sem alterar as tabelas comerciais atuais.
- Bloqueio de execuções simultâneas e associação persistente por referência `2REPAIR-ENC-ID`.
- Recuperação de documentos criados quando uma resposta se perde. Um envio incerto nunca
  volta a executar automaticamente o POST de criação, mesmo após esgotar tentativas.
- Página BO com autorização, consulta dos IDs Moloni, acompanhamento e nova verificação.
- Rotina opcional para obter PDFs de faturas fechadas, preservando anexos manuais.

## Ficheiros para FTP

Novos:

- `core/webservices/moloni/integration.php`
- `core/webservices/moloni/config.example.php`
- `core/webservices/moloni/runner.php`
- `adminCP/encomendas/moloni.php`

Atualizados (enviar também):

- `core/loja.php`
- `adminCP/encomendas/list.php`
- `adminCP/encomendas/edita.php`
- `adminCP/encomendas/_edita.php`
- `adminCP/encomendas/edita2.php`

Os scripts antigos `api.php`, `api_clientes.php`, `api_produtos.php` e `api_encomendas.php`
foram preservados e **não são executados pelo novo adaptador**. Não os colocar em cron.
Os mapeamentos antigos substituídos no BO estão comentados como backup.
Os ficheiros `tests/*.php` servem apenas para testes locais e não precisam de FTP.

## Preparação no Moloni e no servidor

1. Criar/configurar a aplicação API para a 2repair. Não reutilizar às cegas o registo
   Clickfiel encontrado no dump. Definir o endereço de retorno:
   `https://www.2repair.pt/adminCP/encomendas/moloni.php`.
2. Copiar `config.example.php` para **`conf/moloni.local.php`** no servidor e preencher
   `developer_id`, `client_secret`, `company_id`, série, prazo de pagamento e mapeamentos.
   Manter `enabled=false`. O ficheiro privado está ignorado pelo Git; não enviar segredos
   por e-mail/chat nem colocar ficheiros de configuração de texto em pastas públicas.
3. Abrir **BO → Encomendas → Integração Moloni**. Instalar as tabelas pelo botão com esse
   nome. A instalação é explícita; simplesmente enviar ficheiros não altera a BD.
4. Autorizar a conta no botão do BO. A password é introduzida no próprio Moloni, não no site.
5. Usar “Consultar IDs Moloni” para confirmar empresa, série, impostos, pagamentos,
   famílias, unidades e países. A empresa deve corresponder ao NIF `509953026`.
   Uma série deve permitir notas de encomenda. Não alterar apenas o nome do documento.
6. Preencher `payment_method_map` com IDs do site → IDs Moloni. Nesta BD:
   `2` transferência; `13` Multibanco; `15` cartão; `16` pagamento em loja;
   `17` MB WAY; `18` FLOA 3x; `19` FLOA 4x; `20` PayPal; `21` contra reembolso.
7. Preencher `tax_map` (por exemplo, taxa `23` → ID IVA 23% da empresa). IVA zero exige
   também um motivo de isenção válido, a confirmar com a contabilidade. Não se presume
   que todas as operações a zero tenham o mesmo enquadramento.
8. Definir `shipping_product_id`: artigo de serviço Moloni para os portes. Se houver
   encargos adicionais, definir `charges_product_id`. Artigos sem referência podem ser
   mapeados explicitamente em `special_product_map`; caso contrário ficam para conferência.
9. Os IDs de país do site **não são IDs Moloni**: `165`, `232` e `233` já estão mapeados
   para Portugal (`1` no Moloni). Para França (`73` no site), consultar o ID Moloni e
   acrescentar a correspondência. As taxas IVA continuam a ser as guardadas na encomenda.
10. Se os artigos já existem, manter `create_products=false`. Para criar os que faltam,
    ativar a opção e preencher `category_id` e `unit_id`. Os novos artigos são criados sem
    gestão de stock no Moloni; não se sincronizam quantidades com a importação do site.
11. Definir `start_from` com a data/hora de início **Europe/Lisbon** e só então ativar
    `enabled=true`. Não usar uma data antiga sem verificar documentos já feitos manualmente.
    Encomendas anteriores à data ficam fora do envio automático.

Não foram criados ficheiros SQL nem executadas migrações na BD fornecida. A instalação
cria apenas `moloni_2repair_meta`, `moloni_2repair_jobs` e `moloni_2repair_entities`.

## Tarefa agendada

### Teste manual antes de ativar

Com `enabled=false`, o BO permite validar uma encomenda por pagar, sem alterar dados comerciais. Depois da validação apresenta a confirmação para criar uma Nota de Encomenda em rascunho, identificada como `2REPAIR-TESTE-ENC-ID`. A ação manual não exige `start_from`, não marca pagamento nem executa outras encomendas. Pode criar a ficha de cliente se necessário. Só admite `purchaseOrder` com estado 0. A confirmação expira após dez minutos e rejeita alterações na encomenda desde a validação. O bloqueio e as verificações de duplicação também se aplicam a testes; envios incertos são pesquisados antes de qualquer nova criação. Um registo normal existente não é substituído pelo teste. Documentos de teste devem ser conferidos no Moloni e não finalizados como operações reais.

Executar com a versão PHP do site, com `short_open_tag=On`, cURL, OpenSSL, ligação MySQL
e certificados CA válidos. O utilizador da BD precisa de CREATE na instalação e de
SELECT/INSERT/UPDATE nas tabelas do adaptador. O bloqueio usa `GET_LOCK` na mesma ligação.

Exemplos (substituir os caminhos pelos do servidor):

```sh
/caminho/php -d short_open_tag=1 /caminho/site/core/webservices/moloni/runner.php --check
/caminho/php -d short_open_tag=1 /caminho/site/core/webservices/moloni/runner.php --run
```

Agendar `--run` a cada cinco minutos. Se preferir instalar por CLI em vez do BO:

```sh
/caminho/php -d short_open_tag=1 /caminho/site/core/webservices/moloni/runner.php --install
```

`--check` verifica configuração local e presença da autorização; não comprova permissões
da empresa na API. O processamento confirma a empresa antes de criar documentos.
Não é necessário chamar a API no checkout nem nos callbacks de pagamento: a tarefa procura
encomendas concluídas e pagas, incluindo confirmações por callback e pelo BO.

## Conferência e falhas

Clientes com NIF real sao associados a uma ficha existente quando o NIF e o pais coincidem
e a correspondencia e unica, mesmo que o nome ou a morada sejam diferentes. A ficha existente
nao e alterada; os dados de faturacao usados pelo Moloni devem ser conferidos antes de finalizar
o documento. Se houver varias fichas, usa-se uma unica correspondencia exata de faturacao;
caso contrario o envio fica para conferencia. Clientes sem NIF mantem identidades separadas.

Confirmar uma encomenda piloto no Moloni: cliente, moradas, artigos, descontos, IVA,
portes e total. Depois aumentar o volume. O lote está limitado a 10 por execução por defeito.

- **Integrada:** documento identificado no Moloni. O rascunho pode ser conferido no Moloni.
- **Requer conferência:** dados incompletos, totais divergentes, configuração, artigo em falta
  ou resposta recusada. Corrigir a origem/configuração e clicar “Verificar novamente”.
- **Envio por confirmar:** o POST pode ter sido recebido, mas não houve confirmação.
  O worker pesquisa a referência antes de fazer outra operação. A repetição no BO mantém
  esse estado e não reenvia o documento. Se não existir no Moloni, é necessária conferência
  técnica antes de permitir uma nova criação; não apagar o registo da tabela para forçar.

Cancelamentos e devoluções posteriores não anulam nem apagam documentos Moloni automaticamente.
Devem ser conferidos no Moloni, sobretudo se já tiver ocorrido faturação.
Uma alteração de empresa, tipo ou série com trabalhos pendentes exige conferência dos registos;
não se reenviam automaticamente para outro destino.

## PDF da fatura

Uma **nota de encomenda não é uma fatura** e não é anexada ao campo `enc_Fatura`.
A opção está desligada na configuração inicial. Se futuramente se optar por criar
rascunhos `invoices`/`invoiceReceipts`, depois de fechados no Moloni pode ativar-se
`download_invoice_pdf=true`. O cron usa o ID persistido e obtém o PDF assinado.
Não fecha a fatura nem a envia por e-mail. A pasta `files/encomendas` tem de permitir escrita.
O download valida HTTPS, domínio, tamanho e assinatura `%PDF-`; não substitui anexos manuais.
Se a conta devolver outro domínio de PDF, conferi-lo antes de acrescentar a `pdf_hosts`.

## Estados de pagamento corrigidos

O BO passa a consultar `encomendas_estados.Pagamento_recebido` para confirmar pagamento,
em vez de tratar `8` (MB WAY aceite) e `15` (aguardar levantamento) como cancelamentos.
Envio sem confirmação de pagamento não transforma uma encomenda a cobrar numa encomenda paga.
Cancelamentos e recusas `19/22/23/24/25/26` libertam as quantidades; devoluções/RMA não repõem stock
automaticamente. Não se reescreveram estados ou stocks de encomendas antigas.

## Validação local

```sh
php tests/moloni_integration_test.php
php -d short_open_tag=1 tests/stock_encomendas_test.php
```

Os testes utilizam dados fictícios e transportes em memória, sem carregar `conf/conf.php`,
sem importar o dump e sem chamar a API real. É necessária uma validação final na conta Moloni.

Documentação consultada:

- https://www.moloni.pt/dev/autenticacao/
- https://www.moloni.pt/dev/documents/purchase-order/insert/
- https://www.moloni.pt/dev/documents/documents/getall/
- https://www.moloni.pt/dev/entities/customers/insert/
- https://www.moloni.pt/dev/products/products/insert/
- https://www.moloni.pt/dev/documents/documents/getpdflink/

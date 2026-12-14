# NACEX, tracking e avisos — 2repair

Preparação da integração com o webservice NACEX e correção do acompanhamento/avisos.
Compatível com PHP 5.6. A API e o envio central de emails estão **desligados por defeito**.
Não foram enviadas expedições reais, enviados emails, importado o dump ou alterada a BD
do servidor durante o desenvolvimento.

## Ficheiros para FTP

Enviar estes ficheiros em conjunto, preservando as pastas:

Novos:

- `core/expedicoes.php`
- `core/webservices/nacex/config.example.php`
- `core/webservices/nacex/runner.php`
- `adminCP/encomendas/nacex.php`

Atualizados:

- `core/core_files.php`
- `core/email.php`
- `core/loja.php`
- `core/special.php`
- `adminCP/encomendas/list.php`
- `adminCP/encomendas/funcoes.inc.php`
- `adminCP/encomendas/edita.php`

Os testes locais não precisam de FTP. As alterações Moloni anteriores continuam separadas;
não são dependências da integração NACEX. O código de tracking antigo foi preservado em
comentários `BACKUP NACEX`; o envio genérico anterior continua disponível para os restantes
estados, sujeito ao bloqueio central de emails.

## Instalação e utilização imediata

1. Abrir **BO → Encomendas → NACEX / Tracking / Avisos**.
2. Clicar em **Instalar tabelas de expedições e avisos**. Cria apenas:
   `shipping_2repair_meta`, `shipping_2repair_jobs` e `shipping_2repair_outbox` (InnoDB).
   Não altera tabelas comerciais nem configura o SMTP. Simplesmente fazer FTP não instala tabelas.
3. Abrir uma encomenda pelo número e guardar o tracking confirmado pela transportadora.
   O valor é gravado em **`Tracking_code` e `IDGuia`** numa única atualização.
4. Confirmar a expedição apenas quando a mercadoria tiver sido entregue à transportadora.
   Essa ação marca o estado 16 e prepara o aviso. Criar uma expedição na API, por si só,
   não marca a encomenda como enviada nem prepara um falso aviso de recolha efetuada.

O tracking também pode ser guardado no campo existente da listagem de encomendas. Uma
alteração de estado com esse campo vazio já não apaga o tracking guardado anteriormente.
A área do cliente e o resumo da encomenda usam a transportadora real do método de envio:
NACEX, GLS, CTT ou levantamento na loja. Não escolhem GLS/CTT apenas pelo código postal.

Se apenas um dos campos antigos estiver preenchido, é usado como alternativa. Se ambos
estiverem preenchidos com números diferentes, o cliente vê uma indicação de confirmação
pendente; o aviso automático não é enviado. Conferir o número no BO e gravar o correto.
Não se executa uma migração em massa que possa substituir tracking histórico válido.

## Emails desligados

O bloqueio está no ponto central `send_email()` e também em chamadas diretas a
`send_phpmailer_v2()`. Inclui avisos, confirmações de encomenda e recuperação de password
que utilizem essas funções. **Não são efetuadas tentativas SMTP enquanto o envio estiver
desligado.** A configuração SMTP existente não foi alterada.

Os **avisos de expedição** têm uma fila própria: ficam pendentes, sem contabilizar tentativas,
e só são marcados como enviados após confirmação do envio. As restantes mensagens antigas
do site não são colocadas automaticamente nesta fila de expedição.

O novo aviso inclui número da encomenda, transportadora, tracking e ligação de acompanhamento.
Os caminhos antigos de reenvio da expedição no BO encaminham para a fila, em vez de contornar
este mecanismo com o modelo antigo. Mensagens genéricas dos restantes estados continuam
submetidas ao bloqueio central.

Um evento é único por encomenda + transportadora + tracking. Alterações repetidas do estado
não criam o mesmo aviso duas vezes. Se o tracking mudar, o aviso anterior é conferido antes
de enviar e é preparado um evento correspondente ao novo número.

Um erro SMTP confirmado fica com nova tentativa dentro de 15 minutos, até ao limite configurado.
Se o processo terminar depois de começar o envio sem conseguir guardar a confirmação,
o aviso não é repetido automaticamente: conferir primeiro no servidor para evitar duplicados.

## Acessos e documentação ainda necessários da NACEX

Obter junto da agência / apoio de integrações:

- Utilizador e password do **webservice**, código de agência e número de cliente/abonado.
- Serviços contratados para pagamento antecipado, contra reembolso e Espanha, se aplicável.
- Códigos de serviço, tipo de embalagem e modalidade de cobrança.
- Identificação, morada, país, código postal, localidade e telefone do remetente.
- Documentação técnica e exemplos reais de pedido/resposta de `putExpedicion` para a conta.
- Confirmação do encoding, dos campos, da referência do cliente e de qual identificador
  representa o número público completo de acompanhamento (incluindo agência, quando necessário).
- Formato de ligação direta de tracking aprovado, caso se pretenda abrir um envio já preenchido.

A documentação pública confirma o endpoint HTTPS e o protocolo `method/user/pass/data`,
mas o contrato completo requer acesso. Por isso, **não foram inventadas posições de resposta
nem códigos de serviço**. Os nomes de campos no exemplo têm de ser conferidos com a agência
antes da ativação. Enquanto `contract_confirmed=false`, nenhum pedido de criação é transmitido.

## Configuração privada

Copiar `config.example.php` para **`conf/expedicoes.local.php`** no servidor e preencher
os acessos, remetente, serviços e mapeamentos. O ficheiro está ignorado pelo Git.
Não colocar a password em chat, no BO ou em ficheiros de texto públicos.

Neste projeto os métodos NACEX são 4, 6, 9, 10 e 11. Os métodos de entrega preparados
para criação são 4/6/9/10; 11 corresponde a recolha de equipamento e requer fluxo próprio.
CTT são 12/13; GLS são 5/7/8; levantamento na loja é 14.

Preencher `response_map` com os índices **confirmados** dos campos `remote_id` e `tracking`
na resposta separada por pipes (a primeira posição é zero), e `success_prefix` com o
indicador documentado de sucesso. A agência pode exigir ajustes no contrato: não ativar
apenas com utilizador/password sem conferir estes pontos.

O formulário BO recolhe volumes e peso total reais. Contra reembolso usa o total da encomenda;
os restantes serviços exigem pagamento confirmado. Encomendas anuladas ou já expedidas não
podem gerar uma segunda expedição por este fluxo.

Só depois de uma validação com a agência:

```php
'api_enabled' => true,
'contract_confirmed' => true,
'emails_enabled' => false,
```

As etiquetas e a sincronização dos estados logísticos não foram dadas como operacionais:
requerem os respetivos métodos e formatos na documentação da agência. O que está preparado
é a criação contratualmente configurável, associação do número de envio, tracking e avisos.

## Tracking público

A ligação NACEX inicial abre o **formulário oficial** e mostra o número que deve ser usado.
Não contém credenciais nem parâmetros não confirmados. `tracking_urls` permite configurar
uma ligação direta validada pela agência, com `{tracking}` substituído pelo número codificado
para URL. O destinatário não precisa de credenciais da conta do expedidor.

## Tarefa agendada

Usar a versão PHP do site, `short_open_tag=On`, cURL, OpenSSL, iconv, certificados CA válidos
e acesso MySQL. O utilizador da BD precisa de CREATE na instalação e SELECT/INSERT/UPDATE
nas tabelas da integração. O bloqueio usa `GET_LOCK` na mesma ligação.

```sh
/caminho/php -d short_open_tag=1 /caminho/site/core/webservices/nacex/runner.php --check
/caminho/php -d short_open_tag=1 /caminho/site/core/webservices/nacex/runner.php --run
```

Agendar `--run` a cada cinco minutos. Pode ficar agendado com API e emails desligados:
prepara os avisos, mas não transmite pedidos NACEX nem tenta SMTP.
É possível instalar por CLI com `--install`, como alternativa ao botão no BO.

Por defeito, a descoberta automática de avisos começa na data/hora de instalação. Não envia
retroativamente o histórico do dump. Ações explícitas no BO podem preparar um aviso de uma
encomenda antiga, pelo que a fila deve ser revista antes de ativar os emails.

## Falhas e duplicações

- Cada encomenda pode ter um único pedido NACEX nesta preparação.
- Antes de chamar o webservice, o pedido fica marcado como iniciado.
- Um timeout ou resposta não reconhecida fica por confirmar; o pedido não é repetido.
- Se a resposta confirmou identificador e tracking mas houve falha ao guardar na encomenda,
  o cron pode recuperar esses dados sem criar outro envio.
- Se o número já foi introduzido manualmente, o worker não cria uma nova expedição.
- Alterações/cancelamentos durante a comunicação ficam para conferência. Não se anulam
  expedições NACEX automaticamente; contactar a agência quando necessário.
- Pendências e erros são visíveis no BO. Envio incerto exige conferência, não apagar registos
  para forçar uma segunda criação.

## Ativar emails posteriormente

1. Resolver e testar o SMTP com destinatário autorizado.
2. Conferir a fila de avisos, números de envio e encomendas canceladas.
3. Só depois definir `emails_enabled=true` na configuração privada.
4. O cron passa a enviar os avisos pendentes e a registar os resultados.

## Testes locais

```sh
php tests/nacex_integration_test.php
php tests/email_disabled_test.php
php tests/moloni_integration_test.php
php -d short_open_tag=1 tests/stock_encomendas_test.php
```

São testes em memória, com contrato fictício explícito e sem acesso SMTP/NACEX ou à BD real.
Não comprovam que o contrato da agência coincida com o exemplo; essa validação continua pendente.

Referências públicas consultadas:

- https://www.nacex.eu/irServicioIntegraciones.do
- https://pda.nacex.com/nacex_ws/
- https://www.nacex.com/irSeguimiento.do

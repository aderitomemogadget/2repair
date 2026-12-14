# Layout RMA — instalação

Intervenção apenas visual. Os ficheiros de gravação, consultas, cálculos, permissões, notificações, impressões e assinaturas não foram alterados.

Enviar estes três ficheiros por FTP, mantendo os caminhos:

- `rmas/layout/header.inc.php` — acrescenta viewport e carrega o tema.
- `rmas/layout/rma-theme.css` — estilos comuns, listagens, dashboard, ficha e ecrãs auxiliares.
- `rmas/layout/rma-theme.js` — acrescenta legendas, títulos, identificação visual, deslocação das tabelas e menu em ecrãs estreitos. Reutiliza as ligações e os controlos existentes.

As classes legadas, em particular `submenu` e `branco`, mantêm-se intactas: o código existente compara os seus valores literalmente. Os dados, nomes/IDs dos campos, atributos dos formulários e handlers originais não são substituídos pelo tema. Nenhum novo comando de gravação ou envio foi criado.

A cópia anterior do cabeçalho está em `propostas/rmas/backup/header.inc.php.original`. Não é necessário enviar essa pasta por FTP. Para regressar à apresentação anterior, restaurar esse ficheiro como `rmas/layout/header.inc.php`; os dois ficheiros do tema deixam de ser carregados.

## Verificação realizada

- Sintaxe PHP do cabeçalho e sintaxe JavaScript do tema.
- Pré-visualização local isolada de dashboard, listagem e ficha, com funções de acesso a dados simuladas; nenhum acesso à base de dados ou endpoint PHP real.
- Conferência da quantidade, nomes, IDs originais, tipos, propriedades disabled/checked e handlers dos campos nomeados da ficha; as alterações visuais preservam o contrato original. IDs vazios que o Chosen preenche automaticamente não são tratados como alteração do tema.
- Navegação entre Resumo, Relatório e Histórico com o handler original, abertura de checklist, seleção de software e adição de linhas com os scripts originais dos separadores.
- Apresentação em largura de computador e de telemóvel. As tabelas/formulários densos conservam deslocação horizontal na área de conteúdo, sem retirar campos.

Depois do envio, atualizar a página com Ctrl+F5 e confirmar a apresentação com os dados/perfis reais. Não foram efetuadas gravações, envios de email/SMS ou geração de documentos de produção durante a verificação. Os PDFs e os dois processos de assinatura não carregam o cabeçalho alterado e conservam a sua apresentação atual.

## Carregamento sem mostrar o aspeto antigo

O cabeçalho prepara o estado de carregamento antes dos estilos/scripts antigos. A página só é revelada depois de o HTML estar disponível, o CSS do tema ter carregado e a preparação visual ter terminado. Entretanto aparece apenas um indicador de carregamento. O tema não volta a deslocar a folha de estilos após a montagem.

Se o CSS/JavaScript do tema falhar, o conteúdo volta a ficar acessível; há também uma recuperação ao fim de 10 segundos para evitar uma página permanentemente oculta. Sem JavaScript, o bloqueio visual não é ativado.

Verificado localmente na listagem e na ficha com o JavaScript atrasado 3 segundos e o CSS 0,8 segundos: nenhuma amostra de renderização mostrou o corpo antigo visível. Também foi simulada a falta do JavaScript do tema e confirmada a recuperação da visibilidade. Estes testes usam dados fictícios e não chamam os endpoints PHP reais.

Para esta correção basta atualizar `rmas/layout/header.inc.php` e `rmas/layout/rma-theme.js`. As versões imediatamente anteriores estão em `propostas/rmas/backup/header.inc.php.before-no-flash` e `propostas/rmas/backup/rma-theme.js.before-no-flash`.

## Confirmacao apos gravar

As paginas `pagina_trata.php` dos modulos RMA, quando apresentam o cabecalho RMA sem menu lateral, recebem um estilo de confirmacao dedicado: cabecalho claro e cartoes de mensagem/impressao alinhados, com largura maxima de 720 px. A mensagem, o botao OK e as opcoes de uma/duas folhas mantem os destinos e eventos originais. Nao foi alterado `pagina_trata.php` nem o processamento da gravacao.

Verificacao local com o HTML produzido pela funcao original `show_box_RMA`, dados ficticios e sem executar o processamento do pedido: os dois cartoes ficaram com a mesma largura/alinhamento e os tres eventos dos botoes mantiveram-se. Atualizar os tres ficheiros do tema/cabecalho por FTP. Backups desta fase: `propostas/rmas/backup/*.before-result-layout`.

## Espacamentos dos filtros da listagem

O tema identifica a celula das datas e as celulas vazias sem alterar campos ou eventos. As datas ocupam duas colunas, com intervalo proprio; os filtros passam a mais linhas quando a largura diminui. Foram removidos o contorno preto e os espacadores vazios do painel antigo, e uniformizadas as margens e as acoes de pesquisa/CSV.

Verificado em pre-visualizacao local com dados ficticios, incluindo largura de 1669 px e ecra estreito de 390 px: datas sem sobreposicao com Pagamento e sem deslocacao horizontal da pagina. Sintaxe PHP/JavaScript validada. Atualizar header.inc.php, rma-theme.css e rma-theme.js; cache do tema 20261214-4.

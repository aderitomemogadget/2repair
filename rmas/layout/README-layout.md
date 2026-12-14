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

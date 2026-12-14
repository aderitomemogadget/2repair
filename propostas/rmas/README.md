# Proposta de layout — Gestão de RMAs 2repair

## Âmbito e limites da análise

Proposta de interface baseada nos 22 ecrãs fornecidos. A pasta `/rmas/` não está neste checkout. O acesso público ao URL não permitiu consultar a aplicação. Foram consultados apenas `core/rma.php` e referências de `adminCP/encomendas/rma.php`, que são componentes relacionados e não substituem o código do sistema de assistências.

Nenhum ficheiro existente foi alterado. `index.html` é um protótipo independente, sem ligação ao servidor ou à base de dados, com dados fictícios. Não grava assistências, não envia emails/SMS e não imprime documentos reais. Os controlos servem para demonstrar navegação e organização; ações que exigem o sistema apresentam uma indicação de demonstração.

## Direção visual

- Menu lateral com nomes, substituindo a dependência dos pequenos ícones sem legenda.
- Barra superior com pesquisa global, mensagens e conta; botão de nova assistência no contexto de trabalho.
- Área de trabalho fluida: mais largura para listagens, formulários com largura de leitura controlada.
- Fundo claro, superfícies brancas, azul 2repair para ações principais; cores de estado limitadas a etiquetas. Não eliminar a informação atualmente transmitida pelas cores: confirmar o seu significado antes de mapear os estilos.
- Tabelas com cabeçalhos claros, seleção, ações identificadas, paginação e filtros avançados recolhíveis.
- Ficha com identificação do RMA sempre evidente, separadores existentes e barra de gravação acessível durante a deslocação.
- Observações internas identificadas em todas as vistas; opções de notificação explícitas, mantendo os valores atuais.
- Em tablet/telemóvel, navegação recolhível, formulários numa coluna e tabelas com deslocação horizontal. Sem ocultar ações ou campos.

## Ecrãs propostos

1. **Visão geral:** resumo de RMAs, clientes, marcas/modelos, localizações, descrições de técnico, estados e saldo SMS. Gráficos atuais com menor altura e últimas assistências acessíveis sem uma longa deslocação.
2. **Assistências:** pesquisa rápida, todos os filtros atuais na zona avançada, tabela mais legível, exportação CSV e ações em lote. Tracking de RMA distinguido de tracking da transportadora.
3. **Ficha de RMA:** manter Resumo, Relatório de reparação e Histórico. Agrupar cliente, equipamento, avaria, receção e notas em cartões. Impressões e assinaturas num menu de documentos. Gravar como ação principal persistente.
4. **Clientes e configuração:** padrão consistente de listagem e formulário para clientes, marcas/modelos, localizações, lojas, estados, descrições de técnico e utilizadores/grupos.

## Inventário a preservar e verificar na implementação

| Área | Funcionalidades identificadas | Apresentação proposta |
|---|---|---|
| Geral | Pesquisa global, mensagens, apontamentos/atalhos, sessão/logout e navegação por módulos | Barra superior e menu lateral com rótulos. Destinos dos ícones a confirmar no código |
| Dashboard | Contagens de assistências, clientes, marcas/modelos, localizações, descrições, estados, saldo SMS; entregues em € nos últimos 7 dias; registadas/concluídas em 7 dias e 12 meses; últimas 10 assistências | Indicadores e gráficos compactos, com os mesmos cálculos e ligações |
| Listagem RMA | Tracking, série/modelo/marca, IMEI, estado, origem, estados da listagem, empresa, cliente, telefone/email, datas, pagamento, localização; pesquisa, CSV, paginação, seleção e ações por linha/lote | Pesquisa imediata, filtros avançados e tabela com etiquetas. Confirmar todas as ações dos ícones |
| Cabeçalho da ficha | Estado, não enviar email, proveniência, utilizador; novo RMA, voltar, gravar e cancelar | Cabeçalho com referência, seletores e barra de ações |
| Receção | Pedido de orçamento, garantias de loja/fabricante/reparação, documento, expresso/entrega no dia/normal | Grupo «Receção e condições», sem alterar opções |
| Cliente | Pesquisa por telefone/email/NIF, associação ao cliente do site, nome/sobrenome/apelido, telefones, morada, código postal, email e indisponível, tipo de cliente, empresa e NIF | Cartão de cliente com associação claramente identificada |
| Equipamento | Marca, modelo, IMEI, número de série, referência do cliente, tracking RMA, desbloqueio, padrão e mostrar | Cartão de equipamento; valores de desbloqueio com controlo de visualização |
| Avaria | Todas as opções de software/hardware, pré-orçamento, descrição, condição física e texto, acessórios e notas internas | Secções recolhíveis, mantendo as listas completas e os valores gravados |
| Relatório | Orçamento e valor, opção de email, localização, descrição de técnico, novo IMEI, texto da intervenção, múltiplas imagens, notas internas | Cartões por tarefa, imagens com pré-visualização e controlos equivalentes |
| Peças e valores | Adicionar/remover linhas, quantidade, referência, descrição, preço sem IVA, total com IVA, não aceite/não pago | Tabela editável e resumo financeiro. Preservar integralmente regras/cálculos atuais |
| Documentos | Imprimir e assinar folha de receção; imprimir e assinar relatório de intervenção | Menu «Documentos», mantendo os quatro fluxos e os documentos atuais |
| Histórico | Utilizador, estado, data e hora | Histórico cronológico ou tabela, sem perder registos |
| Clientes | Filtros por campos, paginação/lote; ativo, tipo, nomes, email/username, email real, ação de reenvio de acesso, empresa, morada, cidade, código postal, telefones, NIF | Listagem e formulário unificados. Não copiar credenciais reais para protótipos; avaliar apresentação de acessos separadamente |
| Localizações | Pesquisa, visibilidade, ordem, nome, ligações a RMAs abertos/concluídos, criar, editar, eliminar e lote | Listagem e ficha. Corrigir apenas o rótulo visual «País» após confirmar significado do campo |
| Lojas | Pesquisa, visibilidade, ordem, nome, morada, contactos, website, abreviatura, código postal, fax e logótipo; operações individuais e em lote | Formulário por identificação/contactos/branding |
| Estados | Ativo, nível, cor, grupo, título, envio email/SMS, modo de leitura; dois corpos de email, SMS com contador, notas e variáveis de substituição | Separadores «Definição», «Email», «SMS» e «Variáveis». Preservar ambos os templates e todos os marcadores |
| Descrição de técnico | Pesquisa, ordem, nome, criar/editar e lote | Manter este módulo separado dos utilizadores até confirmar a sua função no código |
| Utilizadores | Pesquisa, ativação, grupo, criação/edição/remoção, ações em lote e gestão de grupos | Gestão de acessos com as permissões atuais |
| Marcas/modelos e outros módulos | Contagens e atalhos visíveis, mas formulários não fornecidos | Reservar entrada no menu; inventariar CRUD, dependências e permissões quando existir código |
| Ligações ao site | Consulta do estado e informação adicional em `core/rma.php`; RMA de encomendas no backoffice | Preservar contratos, referências e ligações. Não unificar estes fluxos sem confirmar como se relacionam |

## Antes de aplicar ao sistema

É necessária a pasta real `rmas` com os templates, CSS, JavaScript e componentes relevantes. As configurações privadas não são necessárias para desenhar o layout. O código permitirá levantar ações não visíveis nos ecrãs, permissões, campos condicionais, dependências de seletores, uploads, assinaturas, impressão e notificações.

A implementação deve reutilizar endpoints, nomes/IDs dos campos, validações, permissões e regras atuais. Aplicar a camada visual por etapas com backup da versão existente. Não alterar estados, stock, faturação, integrações nem ativar notificações como consequência do redesenho.

Validar em ambiente de teste: criar/editar um RMA, preservar valores ao mudar de separador, filtrar/exportar/paginar, operações em lote, associar cliente, marca/modelo, checklists, imagens, peças e IVA, assinaturas, impressão, histórico, modo de leitura e permissões. Confirmar notificações com o envio controlado no ambiente de teste; o protótipo não valida SMTP/SMS.

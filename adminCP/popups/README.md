# Popups — gestão no BO

Listagem, pesquisa por título, criação e edição, com integração exclusiva na homepage.

Enviar `adminCP/popups/`, `adminCP/layout/body.inc.php` e `files/popups/.htaccess`. A pasta `files/popups` precisa de permitir escrita pelo PHP. Os uploads aceitam JPG, PNG e WebP até 5 MB e 6000 × 6000 px; não aceitam SVG. Os nomes são gerados no servidor. As imagens antigas são conservadas ao substituir/retirar uma imagem.

Executar o CREATE TABLE enviado na conversa antes de usar o módulo. Não existe instalador automático nem ficheiro SQL no projeto. A tabela chama-se `site_popups` e os campos são `id`, `title`, `body`, `image`, `starts_at`, `ends_at`, `visible`, `audience`, `created_at`, `updated_at`, `created_by`, `updated_by`.

Datas/horas guardadas em horário Europe/Lisbon; fim exclusivo. Novos popups começam ocultos. O texto é simples, com HTML escapado. Público: `all` ou `logged_in`. Acesso autenticado e permissão 10 (conteúdos/páginas); gravações por POST com token de sessão.

Modo teste: `test_mode=1` restringe a apresentação a `test_user_id`, escolhido pelo email de uma conta de cliente ativa. Ignora visibilidade, período e público; exige login válido dessa conta no site. Conta BO não substitui conta de cliente. Ao desativar o teste, voltam a aplicar-se visibilidade, período e público. A seleção de conta é conservada.

Atualização: executar o ALTER TABLE enviado na conversa (sem ficheiro SQL no projeto). Acrescenta `test_mode` e `test_user_id`, ambos a zero por defeito, sem modificar os registos existentes.

Enviar também `core/site_popups.php`, `ajax/site_popup.php`, `layout/2repair/template_rodape.inc.php`, `layout/2repair/js/site-popups.js`, `layout/2repair/css/site-popups.css`. O rodapé verifica a homepage configurada em `pages`. A consulta personalizada ocorre por AJAX, sem cache e sem embutir conteúdo restrito no HTML partilhável da homepage. A conta é validada pelo mecanismo de login do site; não vem de parâmetros da chamada.

Um popup de cada vez: teste da conta atual tem prioridade, seguido do início mais recente e ID maior. Falha da consulta não interrompe o site. Texto simples, sem HTML; modal fecha com botão, Escape ou fundo e conserva foco/scroll.

Apresentação (`presentation`): `standard` (imagem por cima), `image_left` ou `image_right`. No telemóvel a imagem fica por cima; sem imagem não existe coluna vazia. Visualização (`display_frequency`): `always` em cada visita à homepage ou `once_session` apenas uma vez por popup e sessão do separador, marcada ao apresentar através de sessionStorage. Aplica-se também ao modo teste e funciona sem login; o público continua validado no servidor. Editar o conteúdo não limpa a marca de sessão. Novos campos usam `standard`/`once_session` por defeito. Executar o ALTER enviado na conversa antes de guardar no BO; a leitura no site mantém compatibilidade com a tabela anterior. Atualizar também o rodapé para carregar CSS/JS v2.

Validar no BO: criar aviso oculto, editar, carregar/substituir/retirar imagem, testar datas inválidas e fim anterior ao início, confirmar situações e público. No site: testar visitante, cliente escolhido, outro cliente, oculto, fora do período, apenas login, outras páginas e encerramento do modal.

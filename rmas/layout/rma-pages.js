/* 2repair — listagens e fichas. Executar depois do tema existente. */
(function () {
    'use strict';
    function enhance() {
        const body = document.body;
        if (!body || !body.classList.contains('rma-ui') || body.hasAttribute('data-ui')) return;
        const [file, folder] = location.pathname.split('/').reverse();
        const all = (selector, root = document) => Array.from(root.querySelectorAll(selector));
        const mark = (el, name, value = '') => { if (el) el.setAttribute('data-rma-' + name, value); };
        const shell = document.querySelector('table[data-rma-shell]');
        const kind = folder === 'messages' ? 'messages'
            : /^(list|listcontent|list_emp)\.php$/.test(file) ? 'list'
            : folder === 'sa_estados_rmas' ? 'state'
            : ['rmas', 'rmas_cliente'].includes(folder) ? 'repair' : 'edit';
        body.dataset.ui = kind;
        body.dataset.module = folder;
        body.dataset.view = file.split('.')[0];
        if (kind === 'state') return;

        const names = {
            rmas: ['Assistências','assistência'], rmas_cliente: ['Assistências de clientes','assistência'],
            localizacoes: ['Localizações','localização'], rma_lojas: ['Lojas','loja'],
            sa_marcas_modelos: ['Marcas e modelos',file === 'pagina_modelo.php' ? 'modelo' : 'marca'],
            gerir_marcas: ['Marcas','marca'], gerir_modelos: ['Modelos','modelo'],
            tipos_avarias: ['Tipos de avaria','tipo de avaria'], emprestimos: ['Empréstimos','empréstimo'],
            equip_substituicao: ['Equipamentos de substituição','equipamento'],
            sa_descricao_tecnico: ['Descrições técnicas','descrição técnica'], sa_estados_rmas: ['Estados de RMA','estado'],
            sa_clientes: ['Clientes','cliente'], clientes: ['Clientes','cliente'],
            grupos_clientes: ['Grupos de clientes','grupo de clientes'], grupos_users: ['Grupos de utilizadores','grupo de utilizadores'],
            users: ['Utilizadores','utilizador'], emails:['Endereços de e-mail','endereço de e-mail'],
            grupos: ['Grupos','grupo'], sa_linguas: ['Idiomas','idioma'], sa_pagamentos: ['Pagamentos','pagamento'],
            messages: ['Mensagens','mensagem']
        };
        const heading = document.querySelector('[data-rma-page-heading]');
        if (heading && names[folder]) {
            const title = heading.querySelector('h1');
            const desc = heading.querySelector('p');
            const [plural, singular] = names[folder];
            const action = shell && shell.closest('form');
            const url = new URL(action && action.action || location.href);
            const task = url.searchParams.get('task_form');
            const query = new URLSearchParams(location.search);
            const isEdit = kind === 'edit' || kind === 'repair';
            if (kind === 'list') title.textContent = file === 'list_emp.php' ? 'Empréstimos' : plural;
            if (isEdit) {
                const num = query.get('ID') || query.get('ID_MODELO') || query.get('zone_id');
                const verb = (task === 'apaga' || query.get('task') === 'apagar') ? 'Apagar '
                    : (task === 'duplicar' || query.get('duplicar') === '1') ? 'Duplicar '
                    : (task === 'insere' || num === '0') ? 'Criar ' : 'Editar ';
                if (kind !== 'repair' || !document.querySelector('[name="m_tracking"]')?.value) title.textContent = verb + singular;
                const prev = document.createElement('a');
                prev.textContent = '← ' + plural;
                prev.href = 'list.php';
                prev.className = 'rma-return';
                const badge = heading.querySelector('[data-rma-eyebrow]');
                if (badge) badge.replaceWith(prev);
                else title.before(prev);
                // A ligação para uma marca específica conserva a navegação contextual.
                const original = shell?.querySelector('.subtitulo_janela a[href="list.php"],.subtitulo_janela a[href^="pagina.php?ID="]');
                if (original && !original.hasAttribute('onclick')) {
                    const bar = original.closest('.subtitulo_janela');
                    if (original.getAttribute('href') !== 'list.php') {
                        prev.href = original.href;
                        prev.textContent = '← Voltar à marca';
                    }
                    if (bar && bar.querySelectorAll('a,button,input,textarea,select').length === 1 && bar.textContent.trim() === original.textContent.trim()) {
                        mark(bar,'duplicate-return');
                        if (bar.parentElement.childElementCount === 1 && bar.parentElement.parentElement.cells?.length === 1) mark(bar.parentElement.parentElement,'duplicate-return');
                    }
                }
                if (desc && kind !== 'repair') desc.hidden = true;
            }
            if (desc && desc.textContent === 'Gestão de assistências') desc.hidden = true;
        }

        // Adapta as tabelas exteriores sem mover campos nem mudar a ordem de submissão.
        all('table[data-rma-shell]').forEach(table => {
            const row = table.rows[0];
            if (!row || !row.cells.length) return;
            mark(row.cells[0], 'main-cell');
            if (row.cells.length === 2 && !row.cells[1].textContent.trim() && !row.cells[1].children.length) mark(row.cells[1], 'gutter');
            const tools = table.querySelector(':scope > tbody > tr > [data-rma-tools-cell]');
            if (!tools || !tools.querySelector('input:not([type=hidden]), select, button, a, textarea')) {
                if (tools) mark(tools, 'no-tools');
                return;
            }
            mark(table, 'has-tools');
            if (kind === 'repair' && tools.querySelectorAll('.botao').length > 2) {
                const toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'rma-tools-toggle';
                toggle.setAttribute('aria-expanded', 'false');
                toggle.textContent = 'Ações da assistência';
                toggle.addEventListener('click', () => {
                    const open = toggle.getAttribute('aria-expanded') !== 'true';
                    toggle.setAttribute('aria-expanded', String(open));
                });
                tools.prepend(toggle);
            }
            all('table', tools).forEach(panel => {
                if (!panel.querySelector('input:not([type=hidden]),select,button,textarea,a,[onclick]') && !panel.innerText.trim()) mark(panel, 'spacer');
            });
            all('td.titulo2', tools).forEach(td => {
                if (/^(fast tools|ferramentas)$/i.test(td.textContent.trim())) td.textContent = 'Ações';
            });
        });
        if (shell) {
            all('input.botao, button.botao', shell).forEach(btn => {
                const name = (btn.value || btn.textContent).trim();
                if (/^apagar|^eliminar|^remover/i.test(name)) mark(btn, 'danger');
                else if (/^(novo |nova |adicionar |inserir |criar |gravar )/i.test(name)) mark(btn, 'primary');
            });
        }

        if (kind === 'messages') {
            const frame = document.getElementById('ifrm');
            if (frame) {
                mark(frame.closest('td'), 'inbox');
                mark(frame.closest('tr'), 'mail-columns');
                const toolbar = document.querySelector('input[onclick*="send.php"]');
                if (toolbar) { mark(toolbar, 'primary'); toolbar.value = 'Nova mensagem'; }
                const links = all('a[target=ifrm][href*="list.php"]', shell || body);
                links.forEach(a => mark(a, 'mail-folder'));
            }
            const list = document.forms.mail;
            if (list) {
                const filter = list.querySelector('[name=filter]');
                if (filter) mark(filter.closest('td'), 'mail-filters');
                const subject = list.querySelector('a[href*="sort=Assunto"]');
                if (subject) mark(subject.closest('table'), 'mail-grid');
            }
            const compose = document.forms.sugira;
            if (compose) {
                all('select[multiple]',compose).forEach(sel => mark(sel.closest('table'), 'mail-addresses'));
                const send = compose.querySelector('[type=submit]');
                if (send) mark(send, 'primary');
            }
        }

        if (kind === 'list') {
            {
                const root = shell || body;
                const textOf = node => node ? node.textContent.replace(/\s+/g, ' ').trim() : '';
                const hasAction = 'input,select,button,a[href],img,textarea,[onclick]';
                const empty = node => !textOf(node) && !node.querySelector(hasAction) && !node.hasAttribute('onclick');
                const labelIfMissing = (element, label) => {
                    if (element && label && !element.hasAttribute('aria-label') && !element.hasAttribute('aria-labelledby')) {
                        element.setAttribute('aria-label', label);
                    }
                };
                // Os atalhos mantêm os destinos, os parâmetros de pesquisa e os eventos existentes.
                const keyboard = element => {
                    if (element.hasAttribute('tabindex') || element.querySelector('a,button,input,select')) return;
                    element.tabIndex = 0;
                    element.setAttribute('role', 'button');
                    element.addEventListener('keydown', function (e) {
                        if (e.target !== element || e.repeat || !['Enter', ' '].includes(e.key)) return;
                        e.preventDefault();
                        element.click();
                    });
                };
                function linkLabel(link, label, primary) {
                    if (textOf(link)) return;
                    const span = document.createElement('span');
                    span.textContent = label;
                    link.appendChild(span);
                    link.title = label;
                    mark(link, 'list-action');
                    if (primary) mark(link, 'list-primary');
                }
                // Em alguns módulos o próprio <img> executa a ação. Conservar esse nó e o seu onclick.
                function replaceIcon(image, label, primary) {
                    if (!image || image.closest('button,a') || image.hidden) return;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = label;
                    mark(button, 'list-action');
                    if (primary) mark(button, 'list-primary');
                    button.addEventListener('click', () => image.click());
                    image.parentNode.insertBefore(button, image);
                    image.hidden = true;
                }
                // A barra de criação destas listas é outra tabela .t3. Em RMA de cliente
                // o HTML antigo deixa linhas de conteúdo dentro dela em alguns browsers.
                if (folder === 'emprestimos' || folder === 'rmas_cliente') {
                    all('table.t3:not([data-rma-shell])', root).forEach(table => {
                        const first = table.rows[0]?.cells[0];
                        if (!first?.querySelector('input.botao[type=button]')) return;
                        mark(table, 'create-bar');
                        mark(first, 'create-control');
                        if (table.previousElementSibling?.tagName === 'BR') mark(table.previousElementSibling, 'spacer');
                        Array.from(table.rows).forEach(row => {
                            if (Array.from(row.cells).every(empty)) mark(row, 'spacer');
                            else Array.from(row.cells).forEach(cell => { if (empty(cell)) mark(cell, 'spacer'); });
                        });
                    });
                    all('table.r1, table.r2', root).forEach(table => {
                        if (table.rows.length === 1 && table.rows[0].cells.length === 1 &&
                            !table.querySelector(hasAction) && textOf(table)) mark(table, 'no-results');
                    });
                }
                all('input[name=m_pesquisa], select[name=flag], select[name=ACCOES]', root).forEach(field => {
                    const bar = field.closest('table');
                    if (!bar || bar.hasAttribute('data-rma-list') || bar.rows.length !== 1) return;
                    const search = field.name === 'm_pesquisa';
                    mark(bar, 'list-bar');
                    mark(field.closest('td'), 'bar-control');
                    if (search) mark(bar, 'search-bar');
                    labelIfMissing(field, search ? 'Pesquisar' : 'Ação para os registos selecionados');
                    Array.from(bar.rows[0].cells).forEach(cell => { if (empty(cell)) mark(cell, 'spacer'); });
                    if (!search) replaceIcon(bar.querySelector('img[onclick][src$="reload.png"]'), 'Aplicar ação');
                });
                all('input[name=filter],input[name=chk_all]', root).forEach(input => labelIfMissing(input, 'Selecionar todos'));
                all('table[data-rma-filters], #pesq_conf > table, #pesq_conf2 > table', root).forEach(table => {
                    if (!table.hasAttribute('data-rma-filters')) mark(table, 'report-filters');
                    all('td > b', table).forEach(label => {
                        const field = label.parentElement.querySelector('input:not([type=hidden]),select');
                        labelIfMissing(field, textOf(label));
                    });
                    all('td > a > img', table).forEach(image => {
                        const link = image.parentElement;
                        if (/export-csv\.png/i.test(image.src)) linkLabel(link, 'Exportar CSV');
                        else if (/search(-12)?\.png/i.test(image.src)) linkLabel(link, 'Pesquisar', true);
                        else if (link.title === 'Reset Pesquisa') linkLabel(link, 'Limpar');
                    });
                    all('img[onclick][src$="pdf.png"]', table).forEach(image => replaceIcon(image, 'Gerar PDF', true));
                });
                all('table[data-rma-pagination]', root).forEach(table => {
                    labelIfMissing(table, 'Paginação');
                    all('td', table).forEach(cell => {
                        if (empty(cell)) mark(cell, 'spacer');
                        else if (cell.hasAttribute('onclick')) keyboard(cell);
                        else if (/^\d+$/.test(textOf(cell))) {
                            mark(cell, 'page-current');
                            cell.setAttribute('aria-current', 'page');
                        }
                    });
                });
                // Algumas listagens antigas usam uma tabela por registo. Outras usam uma grelha com cabeçalhos e filtros.
                all('table.p1:not([data-rma-list])', root).forEach(table => {
                    if (table.closest('[data-rma-tools-cell]') || !table.rows.length) return;
                    const first = table.rows[0];
                    if (first.cells.length === 2 && empty(first.cells[0]) && table.rows.length === 1 &&
                        !first.querySelector(hasAction) && table.getAttribute('height') === '50px') {
                        mark(table, 'list-heading');
                    }
                    if (first.cells.length >= 4 && first.querySelector('.text-center') &&
                        (folder === 'emprestimos' || folder === 'rmas_cliente' || folder === 'rmas')) {
                        mark(table, 'list');
                        mark(first, 'table-header');
                        if (!table.parentElement.hasAttribute('data-rma-table-scroll')) {
                            const wrapper = document.createElement('div');
                            mark(wrapper, 'table-scroll');
                            table.parentNode.insertBefore(wrapper, table);
                            wrapper.appendChild(table);
                        }
                    }
                });
                all('table[data-rma-list]', root).forEach(table => {
                    const rows = Array.from(table.rows);
                    if (!rows.length) return;
                    const wrap = table.parentElement;
                    const heading = rows[0].hasAttribute('data-rma-table-header') ? rows[0] : null;
                    if (!heading && rows.length === 1) {
                        mark(wrap, 'single-record');
                        all('td', rows[0]).forEach(cell => {
                            if (empty(cell) || cell.querySelector('img[src*="/s6_"]')) mark(cell, 'spacer');
                            if (cell.querySelector('a.lista_links')) mark(cell, 'record-name');
                        });
                    }
                    if (heading) {
                        const cols = heading.cells;
                        // O cabeçalho antigo de assistências tem uma coluna a menos que os resultados.
                        if (folder === 'rmas' && cols.length === 11 && rows.some(r => r.cells.length === 12)) {
                            if (/^traking$/i.test(textOf(cols[1]))) cols[1].textContent = 'Tracking';
                            if (/^icons$/i.test(textOf(cols[10]))) cols[10].textContent = 'Detalhes';
                            const records = rows.slice(1).filter(row => row.cells.length === 12);
                            if (records.every(row => !row.cells[10].children.length &&
                                (!textOf(row.cells[10]) || textOf(row.cells[9]) === textOf(row.cells[10])))) {
                                [heading, ...records].forEach(row => mark(row.cells[10], 'duplicate-state'));
                            }
                            heading.insertCell().textContent = 'Ações';
                            records.forEach(row => {
                                mark(row.cells[1], 'record-id');
                                mark(row.cells[9], 'record-state');
                                mark(row.cells[11], 'record-actions');
                            });
                        }
                        if (folder === 'sa_estados_rmas' && cols.length === 8) {
                            cols[1].textContent = 'Nível';
                            cols[2].textContent = 'Cor';
                            cols[5].textContent = 'E-mail';
                            cols[6].textContent = 'SMS';
                        }
                        const labels = Array.from(cols, textOf);
                        const wide = labels.length > 8;
                        mark(wrap, wide ? 'list-wide' : 'list-regular');
                        rows.slice(1).forEach(row => {
                            if (row.id.startsWith('marcas_') || row.cells.length < 3) return;
                            const filters = row.querySelector('input[name=chk_all], input[name=filter]');
                            mark(row, filters ? 'column-filters' : 'record');
                            Array.from(row.cells).forEach((cell, index) => {
                                const check = cell.querySelector('input[type=checkbox]');
                                const label = check ? (filters ? 'Selecionar todos' : 'Selecionar') : labels[index];
                                if (label) cell.setAttribute('data-column', label);
                                if (empty(cell)) mark(cell, 'blank-cell');
                                if (filters) {
                                    labelIfMissing(cell.querySelector('input,select'), label);
                                    replaceIcon(cell.querySelector('img[onclick][title="Pesquisar"]'), 'Pesquisar', true);
                                    const link = cell.querySelector('a[title="pesquisar"]');
                                    if (link) linkLabel(link, 'Pesquisar', true);
                                }
                                if (cell.hasAttribute('onclick') && cell.title === 'Ver Modelos') {
                                    labelIfMissing(cell, cell.title);
                                    keyboard(cell);
                                }
                            });
                        });
                    }
                    all('input[type=checkbox]:not([name=chk_all])', table).forEach(box => labelIfMissing(box, 'Selecionar registo'));
                    all('input.ordem', table).forEach(field => labelIfMissing(field, 'Ordem'));
                });
            }
            // No último espaço livre de cada registo, expor a mesma ligação de edição já presente.
            if (['sa_clientes','sa_estados_rmas','sa_marcas_modelos','sa_descricao_tecnico','rmas'].includes(folder)) {
                all('tr[data-rma-record]', shell || body).forEach(row => {
                    if (folder === 'sa_estados_rmas') {
                        const swatch = row.cells[2]?.querySelector('div[style*="background"]');
                        if (swatch) {
                            swatch.parentElement.removeAttribute('data-rma-blank-cell');
                            mark(swatch, 'swatch');
                        }
                    }
                    const end = row.cells[row.cells.length - 1];
                    const anchor = row.querySelector('a.lista_links[href^="pagina.php?"]:not([onclick])');
                    if (!end || !anchor || end.hasAttribute('onclick') || !(end.hasAttribute('data-rma-record-actions') || end.hasAttribute('data-rma-blank-cell'))) return;
                    const dest = new URL(anchor.href);
                    if (dest.origin !== location.origin || dest.searchParams.has('task') || dest.searchParams.has('duplicar') || !/^[1-9]\d*$/.test(dest.searchParams.get('ID'))) return;
                    const edit = document.createElement('a');
                    edit.href = anchor.href;
                    edit.textContent = 'Editar';
                    mark(edit, 'edit-link');
                    end.removeAttribute('data-rma-blank-cell');
                    end.prepend(edit);
                });
            }
            if (file === 'listcontent.php') {
                const h = document.querySelector('body > table h2');
                if (h && h.textContent.trim() === 'Website Content') h.textContent = 'Conteúdo do site';
            }
        } else if (kind === 'edit') {
            // Fichas com campos distribuídos por tabelas de apresentação.
            // Conserva cada controlo no formulário, na célula e na ordem de submissão originais.
            (function () {
                if (!shell) return;
                const card = shell.querySelector('table.new_quadros');
                if (!card) return;

                function element(tag, label) {
                    const el = document.createElement(tag);
                    el.textContent = label;
                    return el;
                }

                // O texto legado e a ação de reenvio só aparecem após uma escolha explícita.
                const accessHelp = folder === 'sa_clientes' && card.querySelector('[data-access-help]');
            const plans = {
                    sa_clientes: ['Dados do cliente', {
                        Estado: ['Ativo', 4], Grupo_ID: ['Tipo de cliente', 8],
                        Nome: ['Nome', 4], Sobrenome: ['Sobrenome', 4], Apelido: ['Apelido', 4],
                        Username: ['E-mail de acesso', 8], tem_email: ['E-mail real', 4],
                        Empresa: ['Empresa', 12, 'Morada e contactos'], Morada: ['Morada', 12],
                        Cidade: ['Cidade', 8], Codigo_Postal: ['Código postal', 4],
                        Telefone: ['Telefone', 4], Telefone2: ['Telefone alternativo', 4], Nif: ['NIF', 4]
                    }],
                    sa_descricao_tecnico: ['Descrição técnica', { ordem: ['Ordem', 3], title: ['Nome', 9] }],
                    users: ['Dados do utilizador', {
                        Grupo_ID: ['Grupo', 6], m_Nome: ['Nome', 6],
                        Username: ['Utilizador', 6], Password: ['Palavra-passe', 6],
                        tecnico: ['Técnico', 6], Estado: ['Ativo', 6]
                    }],
                    grupos_users: ['Dados do grupo', { Descricao: ['Nome', 6], Loja: ['Loja', 6] }],
                    grupos: ['Dados do grupo', { Descricao: ['Nome', 12] }],
                    grupos_clientes: ['Grupo de clientes', { Descricao: ['Nome', 12] }],
                    emails: ['Dados de contacto', { Nome: ['Nome', 6], Email: ['E-mail', 6] }],
                    rma_lojas: ['Dados da loja', {
                        zone_order: ['Ordem', 3], zone_name: ['Nome', 9], zone_morada: ['Morada', 12],
                        zone_phone: ['Telefone', 4, 'Contactos da loja'], zone_email: ['E-mail', 4], zone_movel: ['Telemóvel', 4],
                        zone_web: ['Website', 6], zone_namesmall: ['Nome abreviado', 6],
                        zone_codpos: ['Código postal', 4], zone_fax: ['Fax', 4], zone_logo: ['Logótipo', 4]
                    }]
                };
                const brand = ['Dados da marca', { Ordem: ['Ordem', 3], marca: ['Marca', 9] }];
                const model = ['Dados do modelo', { Ordem: ['Ordem', 2], marca_id: ['Marca', 5], modelo: ['Modelo', 5] }];
                plans.sa_marcas_modelos = file === 'pagina_modelo.php' ? model : brand;
                plans.gerir_marcas = brand;
                plans.gerir_modelos = model;
                const locations = { localizacoes: 'Localização', equip_substituicao: 'Equipamento de substituição', tipos_avarias: 'Tipo de avaria' };
                if (locations[folder]) plans[folder] = [locations[folder], { zone_order: ['Ordem', 3], zone_name: ['Nome', 9] }];

                const back = card.querySelector('.subtitulo_janela a[href="list.php"]');
                const destinations = { localizacoes: 'Localizações', rma_lojas: 'Lojas', tipos_avarias: 'Tipos de avaria',
                    equip_substituicao: 'Equipamentos de substituição', sa_clientes: 'Clientes', emprestimos: 'Empréstimos',
                    sa_marcas_modelos: 'Marcas e modelos', sa_descricao_tecnico: 'Descrições técnicas' };
                if (back && destinations[folder]) back.textContent = '← ' + destinations[folder];

                if (folder === 'clientes' && card.querySelector('#dados7')) {
                    mark(card, 'edit-card');
                    const captions = { bts7: 'Conta', bts1: 'Cliente e faturação', bts2: 'Entrega', bts5: 'Encomendas' };
                    all('.cart_tit[id]', card).forEach(function (tab) {
                        const panel = document.getElementById('dados' + tab.id.slice(3));
                        if (!panel || !captions[tab.id]) return;
                        mark(tab.parentElement, 'customer-tabs');
                        tab.textContent = captions[tab.id];
                        tab.setAttribute('role','button');
                        tab.setAttribute('aria-controls',panel.id);
                        tab.tabIndex = 0;
                        tab.addEventListener('keydown', function (e) {
                            if (e.key !== 'Enter' && e.key !== ' ') return;
                            e.preventDefault();
                            tab.click();
                        });
                        function reflectPanel() {
                            const active = panel.style.display === 'block';
                            tab.setAttribute('aria-expanded', String(active));
                            panel.toggleAttribute('data-rma-current-panel', active);
                        }
                        reflectPanel();
                        new MutationObserver(reflectPanel).observe(panel, { attributes:true, attributeFilter:['style'] });
                    });
                    return;
                }

                if (folder === 'emprestimos') {
                    const grid = card.querySelector('#masterdiv > table.border1');
                    const summary = card.querySelector('#pinta1');
                    if (!grid || !summary) return;
                    // O onload legado chama showmenu_prod('sub1', 'pinta1') na única aba.
                    if (!grid.id && !document.getElementById('sub1')) grid.id = 'sub1';
                    mark(card, 'edit-card');
                    mark(grid, 'edit-grid');
                    mark(grid.tBodies[0], 'edit-layer');
                    summary.replaceChildren(element('h2', 'Equipamento'));
                    mark(summary.firstChild, 'edit-heading');
                    Array.from(grid.rows).forEach(function (row) {
                        if (row.cells.length !== 2) return;
                        mark(row, 'edit-field');
                        row.style.setProperty('--field-span', 6);
                        const name = row.cells[0];
                        const control = row.cells[1].querySelector('select, input[name="imei"]');
                        if (!control || !control.id) return;
                        const label = element('label', control.name === 'imei' ? 'IMEI' : name.textContent.trim());
                        label.htmlFor = control.id;
                        name.replaceChildren(label);
                    });
                    const submit = shell.querySelector('input[type="submit"][name="Submit"]');
                    if (submit) {
                        mark(submit.closest('table'), 'loan-actions');
                        if (!submit.hasAttribute('data-rma-danger')) mark(submit, 'primary');
                    }
                    return;
                }

                // Marcas com uma segunda listagem de modelos na própria ficha.
                const modelList = shell.querySelector('table.p1 a[href*="pagina_modelo.php?"]');
                if (modelList) {
                    const table = modelList.closest('table');
                    mark(table, 'model-list');
                    if (!table.caption) table.createCaption().textContent = 'Modelos da marca';
                }
                if (!plans[folder]) {
                    // As restantes fichas conservam as suas abas, editores e estruturas dinâmicas.
                    all('table', card).forEach(function (table) {
                        if (table.closest('.cke, #slidebottom, [data-rma-table-scroll]')) return;
                        const rows = Array.from(table.rows);
                        if (rows.some(row => row.cells.length > 3)) return;
                        const pairs = rows.filter(row => row.cells.length >= 2 &&
                            row.cells[0].textContent.trim() && !row.cells[0].children.length &&
                            row.cells[1].querySelector('input:not([type=hidden]), textarea, select'));
                        if (!pairs.length) return;
                        mark(table, 'property-table');
                        pairs.forEach(row => mark(row, 'property-row'));
                    });
                    return;
                }

                const [title, fields] = plans[folder];
                const grid = card.querySelector('#tab1 > table') ||
                    card.querySelector('.border1 > tbody > tr > td') ||
                    card.querySelector(':scope > tbody > tr:last-child > td:first-child');
                if (!grid) return;

                // Só substituir a apresentação dos quadros conhecidos e completos.
                const cells = new Map();
                const permissions = grid.querySelector('input[name^="modulos_"]');
                const modules = permissions && permissions.closest('table');
                if (modules) cells.set(modules.parentElement, { heading: 'Permissões dos módulos', span: 12 });
                if (accessHelp && grid.contains(accessHelp)) cells.set(accessHelp, { span: 12 });
                const controls = all('input[name]:not([type=hidden]),select[name],textarea[name]', grid);
                for (const control of controls) {
                    if (modules && modules.contains(control)) continue;
                    const slot = control.closest('td');
                    if (!fields[control.name] || !slot || slot === grid || cells.has(slot)) return;
                    const [label, span, heading] = fields[control.name];
                    cells.set(slot, { control, label, span, heading });
                }
                if (!cells.size) return;

                function associate(control, label) {
                    if (!control.id) control.id = 'rma-edit-' + control.name;
                    label.htmlFor = control.id;
                }
                function titleBefore(parent, text) {
                    const heading = element('h2', text);
                    mark(heading, 'edit-heading');
                    if (parent === grid) grid.prepend(heading);
                    else parent.parentNode.insertBefore(heading, parent);
                }
                mark(card, 'edit-card');
                mark(grid, 'edit-grid');
                titleBefore(grid, title);

                // Desdobrar apenas os níveis de tabelas usados para alinhar os campos.
                // O conteúdo de widgets Chosen, listas de permissões e botões fica intacto.
                function annotate(parent) {
                    Array.from(parent.children).forEach(function (child) {
                        if (cells.has(child)) return;
                        if (/^(TABLE|TBODY|TR|TD)$/.test(child.tagName) &&
                            Array.from(cells.keys()).some(cell => child.contains(cell))) {
                            mark(child, 'edit-layer');
                            annotate(child);
                        } else if (child.matches('td, tr, br, img') && !child.querySelector('input, select, textarea, a, button')) {
                            mark(child, 'edit-decoration');
                        }
                    });
                }
                annotate(grid);

                cells.forEach(function (spec, cell) {
                    mark(cell, 'edit-field');
                    cell.style.setProperty('--field-span', spec.span);
                    if (spec.heading) titleBefore(cell, spec.heading);
                    const control = spec.control;
                    if (!control) return;
                    const checkbox = control.type === 'checkbox';
                    let label = control.closest('label');
                    if (!label) {
                        label = element('label', spec.label);
                        cell.insertBefore(label, control);
                    } else if (!label.textContent.trim()) label.appendChild(document.createTextNode(spec.label));
                    associate(control, label);
                    if (checkbox) {
                        mark(cell, 'edit-toggle');
                        if (!label.contains(control)) {
                            Array.from(cell.childNodes).forEach(node => {
                                if (node.nodeType === 3 && node.textContent.trim() === 'SIM') node.remove();
                            });
                        }
                    }
                });

                const visible = card.querySelector('input[name="zone_visible"]');
                if (visible) {
                    const cell = visible.closest('td');
                    mark(cell, 'edit-toggle');
                    const label = element('label', 'Visível');
                    associate(visible, label);
                    const text = Array.from(cell.childNodes).find(node => node.nodeType === 3 && node.textContent.trim());
                    if (text) cell.replaceChild(label, text);
                    else cell.insertBefore(label, visible);
                }
                if (modules) {
                    mark(modules, 'permission-grid');
                    Array.from(modules.rows).forEach(function (row) {
                        const check = row.querySelector('input[name^="modulos_"]');
                        const name = row.cells[2];
                        if (!check || !name || name.children.length) return;
                        const label = element('label', name.textContent.trim());
                        associate(check, label);
                        name.replaceChildren(label);
                    });
                }
            })();
        } else if (kind === 'repair') {
            // Preservar a ordem dos controlos, os eventos originais e as classes lidas por showmenu_prod.
            {
                const master = document.getElementById('masterdiv');
                if (master) {
                    const detail = master.closest('form');
                    const tabButtons = all('td[id^="pinta"][onclick]', master);
                    const asButton = (target) => {
                        target.setAttribute('role', 'button');
                        target.tabIndex = 0;
                        target.addEventListener('keydown', (event) => {
                            if (event.target !== target || !['Enter', ' '].includes(event.key)) return;
                            event.preventDefault();
                            event.stopPropagation();
                            target.click();
                        });
                    };
                    const bindPanel = (button, panel, state) => {
                        asButton(button);
                        button.setAttribute('aria-controls', panel.id);
                        const reflect = () => button.setAttribute(state, String(panel.style.display !== 'none'));
                        reflect();
                        new MutationObserver(reflect).observe(panel, {attributes: true, attributeFilter: ['style']});
                    };
                    tabButtons.forEach((button) => {
                        const panel = document.getElementById(button.id.replace('pinta', 'sub'));
                        if (!panel) return;
                        mark(button.closest('table'), 'tabs');
                        bindPanel(button, panel, 'aria-pressed');
                        panel.setAttribute('aria-labelledby', button.id);
                        const names = {RESUMO: 'Resumo', 'RELATORIO REPARAÇÃO': 'Relatório de reparação',
                            'HISTÓRICO': 'Histórico', CLIENTE: 'Cliente', 'CARACTERÍSTICAS': 'Características'};
                        const label = button.textContent.trim();
                        if (!button.children.length && Object.prototype.hasOwnProperty.call(names, label)) button.textContent = names[label];
                    });
                    all('#software, #hardware', master).forEach((panel) => {
                        const toggle = panel.previousElementSibling;
                        if (toggle && toggle.hasAttribute('onclick')) {
                            mark(toggle, 'accordion-title');
                            bindPanel(toggle, panel, 'aria-expanded');
                        }
                    });
                    const status = master.querySelector(':scope > table.border1');
                    if (status) mark(status, 'status');
                    const captions = {
                        sub1: ['Cliente e condições de receção', 'Equipamento e avaria'],
                        sub2: ['Dados do cliente'], sub3: ['Relatório de reparação'],
                        sub4: ['Histórico da assistência'], sub5: ['Equipamento de empréstimo']
                    };
                    if (!master.querySelector('#sub4')) captions.sub1 = [folder === 'rmas_cliente' ? 'Dados da assistência' : 'Equipamento e avaria'];
                    all('.submenu', master).forEach((panel) => {
                        all(':scope > table.border1, :scope > table.rmas-cliente', panel).forEach((box, i) => {
                            mark(box, 'section');
                            const text = (captions[panel.id] || [])[i];
                            if (text && !box.caption) {
                                const caption = box.createCaption();
                                caption.textContent = text;
                                mark(caption, 'caption');
                            }
                        });
                    });
                    if (detail) {
                        const submit = detail.querySelector('input[type="submit"][name="Submit"]');
                        if (submit && submit.closest('table')) mark(submit.closest('table'), 'save-bar');
                    }
                    // As linhas têm um rótulo exterior e, muitas vezes, mais dois pares dentro da segunda célula.
                    // Identificar os pares permite alinhar rótulos e campos em grelha sem os tirar do formulário.
                    const fields = (row) => {
                        const cells = Array.from(row.cells);
                        if (cells.length !== 2 || !cells[0].textContent.trim() || cells[0].querySelector('table, label, select, textarea')) return;
                        const group = cells[1].querySelector(':scope > table');
                        let parts = cells;
                        if (group) {
                            if (group.rows.length !== 1 || group.id === 'tabela-reparacao') return;
                            parts = [cells[0], ...Array.from(group.rows[0].cells).filter((cell) => {
                                if (!cell.querySelector('img[src$="cm_fill.gif"]')) return true;
                                mark(cell, 'blank');
                                return false;
                            })];
                            mark(cells[1], 'nested');
                        }
                        mark(row, 'pairs');
                        row.style.setProperty('--pair-count', String(Math.max(1, Math.floor(parts.length / 2))));
                        parts.forEach((cell, index) => {
                            if (index % 2) {
                                mark(cell, 'field');
                                const field = cell.querySelector('input:not([type=hidden]):not([type=button]),textarea,select');
                                if (field && !field.labels?.length && !field.hasAttribute('aria-label')) {
                                    field.setAttribute('aria-label', parts[index - 1].textContent.trim().replace(/:$/, ''));
                                }
                            } else {
                                mark(cell, index === parts.length - 1 ? 'trailing' : 'field-label');
                            }
                        });
                    };
                    all('#sub1 > .border1 > tbody > tr > td > table, #sub2 > .border1 > tbody > tr > td > table, #sub1 > .rmas-cliente, #sub5 > .border1 > tbody > tr > td > table', master).forEach((box) => {
                        if (box.querySelector('#ndocumento, .label_radio, .frmSearch')) return;
                        const rows = Array.from(box.rows);
                        if (rows.length >= 2 && rows[0].cells.length === 3 && rows[1].cells.length === 3) {
                            mark(box, 'notes');
                            return;
                        }
                        rows.forEach(fields);
                    });
                    const parts = master.querySelector('#tabela-reparacao');
                    if (parts && parts.rows[0]) {
                        // O inventário clona o HTML da última linha. Os atributos de dados seguem os novos campos.
                        const headings = Array.from(parts.rows[0].cells, cell => cell.textContent.trim());
                        Array.from(parts.rows).slice(1).forEach((row) => {
                            Array.from(row.cells).forEach((cell, pos) => {
                                const heading = headings[pos];
                                if (!heading) return;
                                cell.setAttribute('data-rma-legend', heading);
                                const input = cell.querySelector('input');
                                if (input) input.setAttribute('aria-label', heading);
                            });
                        });
                    }
                }
            }
        }
    }
    // O tema partilhado instala os atributos data-rma antes deste script.
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhance);
    else enhance();
}());

/* Lista de clientes da assistência. Manter os elementos, destinos e eventos do formulário. */
(function () {
    'use strict';
    const icons = {
        search: 'M20 20l-4.8-4.8M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z',
        edit: 'M15 5l4 4M4 20l4.6-.9L20 7.7a2.8 2.8 0 0 0-4-4L4.9 15.4 4 20Z',
        email: 'M4 5h16a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 20 19H4a1.5 1.5 0 0 1-1.5-1.5v-11A1.5 1.5 0 0 1 4 5ZM3 6l9 7 9-7',
        phone: 'M7 3H4a1 1 0 0 0-1 1c0 9 8 17 17 17a1 1 0 0 0 1-1v-3l-5-3-2.5 2.5a15 15 0 0 1-6-6L10 8 7 3Z',
        more: 'M6 9l6 6 6-6'
    };
    function icon(type) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const path = document.createElementNS(svg.namespaceURI, 'path');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('class', 'client-icon');
        path.setAttribute('d', icons[type]);
        svg.append(path);
        return svg;
    }
    function span(cls, text = '') {
        const el = document.createElement('span');
        el.className = cls;
        el.textContent = text;
        return el;
    }
    function clientRow(row) {
        const cells = Array.from(row.cells);
        const values = cells.map(cell => cell.textContent.trim().replace(/\s+/g, ' '));
        const links = cells.map(cell => cell.querySelector('a.lista_links'));
        const box = cells[0].querySelector('input[type=checkbox]');
        const name = values.slice(1,4).filter(Boolean).join(' ');
        const display = name || ('Cliente ' + (box.value || '')).trim();
        const edit = cells[9].querySelector('[data-rma-edit-link]');
        box.setAttribute('aria-label', 'Selecionar ' + display);
        if (edit) {
            edit.prepend(icon('edit'));
            edit.setAttribute('aria-label', 'Editar ' + display);
        }
        // Os oito campos da listagem continuam ligados à ficha deste cliente.
        const words = (name || values[4]).match(/[\p{L}\p{N}]+/gu) || [];
        const initials = words.length ? words[0][0] + (words.length > 1 ? words[words.length-1][0] : '') : '–';
        const avatar = span('client-avatar', initials.toLocaleUpperCase('pt-PT'));
        avatar.setAttribute('aria-hidden','true');
        avatar.dataset.tint = String((initials.charCodeAt(0) + initials.charCodeAt(initials.length - 1)) % 4);
        const identity = span('client-id');
        const fullName = span('client-name');
        for (let i=1; i<=3; ++i) {
            if (!values[i]) continue;
            if (fullName.childNodes.length) fullName.append(' ');
            fullName.append(links[i]);
        }
        if (!name) {
            links[1].textContent = display;
            fullName.append(links[1]);
        }
        if (row.hasAttribute('data-rma-inactive')) fullName.append(span('client-inactive','Inativo'));
        identity.append(avatar, fullName);
        cells[1].replaceChildren(identity);
        for (const i of [4,5]) {
            if (values[i]) continue;
            cells[i].setAttribute('data-client-empty','');
            cells[i].replaceChildren(span('client-na','—'));
        }
        const contacts = span('client-contacts');
        for (const [type, indexes] of [['email',[6]], ['phone',[7,8]]]) {
            const present = indexes.filter(i => values[i]);
            if (!present.length) continue;
            const line = span('client-' + type);
            line.append(icon(type));
            const content = span('client-value');
            present.forEach(i => {
                if (content.childNodes.length) content.append(' · ');
                content.append(links[i]);
            });
            line.append(content);
            contacts.append(line);
        }
        if (!contacts.childNodes.length) {
            contacts.append(span('client-na','Sem contactos'));
            cells[6].setAttribute('data-client-empty','');
        }
        cells[6].replaceChildren(contacts);
        // Um único destino de edição no percurso de teclado, junto à seleção.
        if (edit) row.querySelectorAll('a.lista_links').forEach(link => { link.tabIndex = -1; });
        [2,3,7,8].forEach(i => cells[i].remove());
    }
    function setup() {
        const table = document.querySelector('body[data-module=sa_clientes][data-ui=list] #lista_paginas table[data-rma-list]');
        if (!table || table.hasAttribute('data-client-table')) return;
        const header = table.rows[0], filters = table.rows[1];
        const records = Array.from(table.rows).slice(2);
        const names = ['Nome','Sobrenome','Apelido','Empresa','Nif','Email','Telefone','Telefone2'];
        // Aplicar apenas ao formato conhecido. Uma versão diferente mantém a lista comum.
        if (header?.cells.length !== 10 || filters?.cells.length !== 10 ||
            !names.every((name,i) => filters.cells[i+1].querySelector('input[name="'+name+'"]')) ||
            !records.every(row => row.cells.length === 10 && row.cells[0].querySelector('input[type=checkbox]') &&
                Array.from(row.cells).slice(1,9).every(cell => cell.querySelector('a.lista_links')))) return;
        const select = filters.querySelector('label[for=chk_all]');
        const search = filters.querySelector('button[data-rma-list-action]');
        if (!select || !search) return;
        const wrap = table.parentElement;
        const cells = Array.from(filters.cells);
        const fields = ['Nome','Sobrenome','Apelido','Empresa','NIF','E-mail','Telefone 1','Telefone 2'];
        const more = document.createElement('button');
        more.className = 'client-toggle';
        more.type = 'button';
        const label = span('client-toggle-text');
        more.append(label, icon('more'));
        const secondary = [2,4,7,8];
        function expanded(show) {
            label.textContent = show ? 'Menos filtros' : 'Mais filtros';
            more.setAttribute('aria-expanded', String(show));
            secondary.forEach(i => { groups.get(i).hidden = !show; });
        }
        fields.forEach((text, i) => {
            const cell = cells[i+1], field = cell.querySelector('input');
            const fieldLabel = document.createElement('label');
            fieldLabel.htmlFor = field.id;
            fieldLabel.textContent = text;
            field.setAttribute('aria-label', text);
            cell.prepend(fieldLabel);
            field.addEventListener('keydown', e => {
                if (e.key !== 'Enter' || e.isComposing || e.defaultPrevented) return;
                e.preventDefault();
                if (!e.repeat) search.click();
            });
        });
        // Manter cada controlo no mesmo formulário. Evitar que a largura dos filtros
        // dite a largura das colunas dos registos ou quebre o texto dos botões.
        const controls = document.createElement('div');
        controls.className = 'client-filters';
        const searchArea = document.createElement('div');
        searchArea.className = 'client-search';
        searchArea.setAttribute('role','search');
        searchArea.setAttribute('aria-label','Clientes');
        const filterActions = document.createElement('div');
        filterActions.className = 'client-search-actions';
        search.prepend(icon('search'));
        filterActions.append(more, ...Array.from(cells[9].childNodes));
        const groups = new Map();
        [1,3,5,6,...secondary].forEach(i => {
            const group = document.createElement('div');
            group.className = 'client-field';
            group.id = 'client-filter-' + names[i-1];
            group.append(...Array.from(cells[i].childNodes));
            groups.set(i, group);
        });
        more.setAttribute('aria-controls', secondary.map(i => groups.get(i).id).join(' '));
        more.addEventListener('click', () => expanded(more.getAttribute('aria-expanded') !== 'true'));
        expanded(secondary.some(i => groups.get(i).querySelector('input').value.trim()));
        controls.append(...groups.values(), filterActions);
        searchArea.append(controls);
        wrap.before(searchArea);
        header.cells[0].replaceChildren(select);
        filters.remove();
        [8,7,3,2].forEach(i => header.cells[i].remove());
        const titles = ['', 'Cliente','Empresa','NIF','Contactos','Ações'];
        Array.from(header.cells).forEach((cell,i) => {
            if (i) cell.textContent = titles[i];
            cell.setAttribute('role','columnheader');
        });
        records.forEach(row => {
            clientRow(row);
            Array.from(row.cells).forEach((cell,i) => {
                cell.dataset.column = titles[i];
                cell.removeAttribute('data-rma-blank-cell');
            });
        });
        if (!records.length) {
            const empty = table.insertRow().insertCell();
            empty.className = 'client-no-match';
            empty.colSpan = titles.length;
            empty.textContent = 'Não foram encontrados clientes com estes filtros.';
        }
        table.setAttribute('aria-label','Clientes');
        table.setAttribute('data-client-table','');
        wrap.setAttribute('data-client-panel','');
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup);
    else setup();
}());

// Listas de configuração. O tema e rma-pages já prepararam os controlos e destinos.
(function () {
    'use strict';
    function ready() {
        const body = document.body;
        if (!body.matches('[data-ui=list][data-view=list]:is([data-module=sa_estados_rmas],[data-module=sa_descricao_tecnico])') ||
            body.hasAttribute('data-rma-catalogue')) return;
        const states = body.dataset.module === 'sa_estados_rmas';
        const form = document.getElementById('lista_paginas');
        const main = form?.querySelector('[data-rma-main-cell]');
        if (!main) return;
        const heading = form.querySelector('[data-rma-page-heading]');
        const table = main.querySelector('table[data-rma-list]');
        const columns = states ? ['check','order','colour','group','name','email','sms','edit'] : ['check','order','name','edit'];
        const rows = table ? Array.from(table.rows) : [];
        if (rows.some(row => row.cells.length !== columns.length)) return;
        body.dataset.rmaCatalogue = states ? 'states' : 'technical';

        function span(name, text) {
            const node = document.createElement('span');
            node.setAttribute('data-rma-' + name, '');
            node.textContent = text;
            return node;
        }
        function icon(kind) {
            const paths = {
                edit: 'M15 5l4 4 M4 20l5-1L21 7a2.8 2.8 0 0 0-4-4L5 15z',
                tick: 'M4 12l5 5L20 6',
                off: 'M5 12h14',
                search: 'M18 10a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0 M16 16l5 5',
                note: 'M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z M14 2v6h6 M8 12h8 M8 16h6'
            };
            const ns = 'http://www.w3.org/2000/svg';
            const image = document.createElementNS(ns, 'svg');
            image.setAttribute('viewBox','0 0 24 24');
            image.setAttribute('aria-hidden','true');
            image.setAttribute('data-rma-icon',kind);
            const path = document.createElementNS(ns, 'path');
            path.setAttribute('d', paths[kind]);
            image.appendChild(path);
            return image;
        }
        // Só deslocar o botão real se for a única ferramenta e continuar no mesmo formulário.
        const tools = form.querySelector('[data-rma-tools-cell]');
        const create = tools?.querySelector('input[type=button][data-rma-primary]');
        if (heading && create && create.form === form && !create.name &&
            tools.querySelectorAll('input,button,select,textarea,a,[onclick]').length === 1 &&
            /^inserir novo$/i.test(create.value.trim())) {
            const action = span('catalogue-create','');
            create.value = states ? 'Novo estado' : 'Nova descrição';
            action.appendChild(create);
            heading.appendChild(action);
            tools.setAttribute('data-rma-no-tools','');
            main.closest('[data-rma-shell]')?.removeAttribute('data-rma-has-tools');
        }
        if (!table) {
            const message = main.querySelector('table.r1 td[colspan]');
            if (message) message.closest('table').setAttribute('data-rma-no-results','');
            return;
        }
        const records = rows.filter(row => row.hasAttribute('data-rma-record') && !row.hasAttribute('data-rma-column-filters'));
        const title = heading?.querySelector('h1');
        if (title) {
            const count = span('catalogue-count', String(records.length));
            count.title = records.length === 1 ? '1 registo nesta página' : records.length + ' registos nesta página';
            title.appendChild(count);
        }
        table.setAttribute('role','table');
        table.setAttribute('aria-label',states ? 'Estados de RMA' : 'Descrições técnicas');
        table.setAttribute('data-rma-catalogue-grid','');
        table.parentElement.setAttribute('data-rma-catalogue-wrap','');
        rows.forEach(row => {
            row.setAttribute('role','row');
            const header = row.hasAttribute('data-rma-table-header');
            const filter = row.hasAttribute('data-rma-column-filters');
            Array.from(row.cells).forEach((cell, i) => {
                cell.dataset.rmaPart = columns[i];
                cell.setAttribute('role',header ? 'columnheader' : 'cell');
            });
            if (header) {
                row.cells[0].setAttribute('aria-label','Seleção');
                row.cells[states ? 4 : 2].textContent = states ? 'Estado' : 'Descrição';
                row.cells[columns.length - 1].textContent = 'Ações';
                return;
            }
            if (filter) {
                const search = row.querySelector('input[name=title]');
                const selectAll = row.querySelector('label[for=chk_all]');
                if (selectAll) selectAll.appendChild(span('catalogue-all','Selecionar todos'));
                if (search) {
                    search.placeholder = 'Pesquisar descrição';
                    search.setAttribute('aria-label','Pesquisar descrição');
                    search.parentNode.insertBefore(icon('search'),search);
                }
                return;
            }
            const name = row.cells[states ? 4 : 2].querySelector('a.lista_links');
            if (!name) return;
            const text = name.textContent.trim();
            const check = row.querySelector('input[type=checkbox]');
            const edit = row.querySelector('a[data-rma-edit-link]');
            if (check && text) check.setAttribute('aria-label', 'Selecionar ' + text);
            if (edit) {
                edit.prepend(icon('edit'));
                if (text) edit.setAttribute('aria-label', 'Editar ' + text);
            }
            if (!states) {
                name.prepend(icon('note'));
                return;
            }
            // Cor configurada no registo, independente da cor de alternância das linhas.
            const swatch = row.cells[2].querySelector('div');
            if (swatch) {
                const colour = swatch.style.backgroundColor;
                const marker = span('catalogue-swatch','');
                if (colour) {
                    name.style.setProperty('--state-colour',colour);
                    marker.title = 'Cor do estado ' + colour;
                } else marker.title = 'Sem cor definida';
                marker.setAttribute('role','img');
                marker.setAttribute('aria-label',marker.title);
                name.prepend(marker);
            }
            if (row.hasAttribute('data-rma-inactive')) name.parentElement.appendChild(span('catalogue-hidden','Oculto'));
            // O PHP emite "Envia Email" / "Envia SMS" quando ativo e uma ligação vazia quando inativo.
            ['E-mail','SMS'].forEach((channel, i) => {
                const cell = row.cells[5+i];
                const link = cell.querySelector('a.lista_links');
                if (!link || link.children.length) return;
                const original = link.textContent.trim();
                if (original && !/^envia (?:e-?mail|sms)$/i.test(original)) return;
                const enabled = !!original;
                cell.removeAttribute('data-rma-blank-cell');
                link.dataset.rmaNotify = enabled ? 'yes' : 'no';
                const status = enabled ? 'Sim' : 'Não';
                link.setAttribute('aria-label',channel + ', ' + status.toLowerCase() + '. Editar ' + text);
                link.replaceChildren(icon(enabled ? 'tick' : 'off'),span('catalogue-channel',channel),span('catalogue-status',status));
            });
        });
        if (!records.length) {
            table.parentElement.appendChild(span('catalogue-empty',states ? 'Sem estados para apresentar.' : 'Não foram encontradas descrições.'));
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',ready);
    else ready();
}());


/* Ler apenas os filtros existentes nestas duas listagens. */
(function () {
    function setupSearch() {
        const scope = document.querySelector('body[data-ui=list]:is([data-module=sa_clientes],[data-module=sa_descricao_tecnico])');
        const form = scope?.querySelector('#lista_paginas');
        if (!form) return;
        const names = scope.dataset.module === 'sa_clientes'
            ? ['Nome','Sobrenome','Apelido','Nif','Email','Telefone','Telefone2','Empresa'] : ['title'];
        const fields = names.map(name => form.querySelector('input[name="'+name+'"]'));
        if (fields.some(el => !el)) return;
        window.pesquisa = function () {
            const target = new URL('list.php', location.href);
            fields.forEach(input => {
                if (input.value.trim()) {
                    target.searchParams.set('p', '1');
                    target.searchParams.set(input.name, input.value.trim());
                }
            });
            location.assign(target.href);
        };
        form.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter' || !fields.includes(e.target) || e.defaultPrevented || e.isComposing) return;
            e.preventDefault();
            if (!e.repeat) window.pesquisa();
        });
        if (new URLSearchParams(location.search).get('p') === '1') {
            const link = document.createElement('a');
            link.className = 'rma-clear-search';
            link.href = 'list.php';
            link.textContent = 'Limpar filtros';
            const heading = document.querySelector('[data-rma-page-heading] p');
            if (heading) { heading.hidden = false; heading.append(' ',link); }
            else form.prepend(link);
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',setupSearch);
    else setupSearch();
}());

(function () {
    function sameGroups(){
        const table=document.querySelector('[data-rma-catalogue=states] table[data-rma-catalogue-grid]');
        if (!table) return;
        const rows=Array.from(table.querySelectorAll('tr[data-rma-record]'));
        if (rows.length && rows.every(row => {
            const group=row.querySelector('[data-rma-part=group]')?.textContent.trim();
            const name=row.querySelector('[data-rma-part=name] a.lista_links')?.textContent.trim();
            return group && group===name;
        })) {
            table.setAttribute('data-rma-same-group','');
            const title=table.querySelector('[data-rma-table-header] [data-rma-part=name]');
            if(title) title.textContent='Estado e grupo';
        }
    }
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',sameGroups);
    else sameGroups();
}());


/* Filas, pesquisa e ferramentas da listagem de assistências. */
(function () {
    'use strict';
    const symbols = {
        all: 'M8 5h13M8 12h13M8 19h13M3 5h.3M3 12h.3M3 19h.3',
        todo: 'M12 3a9 9 0 1 1 0 18 9 9 0 1 1 0-18M12 7v5l3 2',
        wait: 'M12 3a9 9 0 1 1 0 18 9 9 0 1 1 0-18M9.5 9v6M14.5 9v6',
        ready: 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4',
        done: 'M12 3a9 9 0 1 1 0 18 9 9 0 1 1 0-18M8 12l3 3 5-6',
        review: 'M12 3L2 20h20zM12 9v4m0 3v.2',
        plus: 'M12 4v16M4 12h16',
        search: 'M20 20l-4.8-4.8M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z',
        filters: 'M3 7h3m5 0h10M3 17h10m5 0h3M11 7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Zm7 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Z',
        arrow: 'M6 9l6 6 6-6',
        csv: 'M12 3v12M7 10l5 5 5-5M4 15v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4'
    };
    function icon(key) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
        const path = document.createElementNS(svg.namespaceURI,'path');
        svg.setAttribute('viewBox','0 0 24 24');
        svg.setAttribute('aria-hidden','true');
        svg.setAttribute('class','work-symbol');
        path.setAttribute('d', symbols[key]);
        svg.append(path);
        return svg;
    }
    function div(className) {
        const el = document.createElement('div');
        el.className = className;
        return el;
    }
    function moveCreate(form) {
        const heading = document.querySelector('[data-rma-page-heading]');
        const tools = form.querySelector('[data-rma-tools-cell]');
        const create = tools?.querySelector('input.botao[type=button][onclick*="pagina.php?ID=0&"]');
        if (!create || !heading || create.hidden || create.disabled) return;
        const target = div('work-create');
        target.append(icon('plus'), create);
        heading.append(target);
        heading.setAttribute('data-work-heading','');
        // Libertar a coluna lateral apenas quando não há outras ferramentas.
        if (!tools.querySelector('input:not([type=hidden]),a,button,select,textarea,[onclick]')) {
            tools.setAttribute('data-rma-no-tools','');
            tools.closest('[data-rma-shell]')?.removeAttribute('data-rma-has-tools');
        }
    }
    function addFilters(form, actions, panel, submit) {
        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'work-toggle';
        panel.id ||= 'work-advanced-filters';
        toggle.setAttribute('aria-controls',panel.id);
        const caption = panel.querySelector('caption');
        if (caption) caption.textContent = 'Filtros avançados';
        toggle.append(icon('filters'),'Filtros',icon('arrow'));
        actions.append(toggle);
        const fields = Array.from(panel.querySelectorAll('input[name^=f_],select[name^=f_],select[name=fila]'));
        const hasValue = () => fields.some(control => control.name === 'fila' ? control.value !== 'all' : control.value.trim() !== '');
        function expanded(show) {
            panel.hidden = !show;
            toggle.setAttribute('aria-expanded',String(show));
            toggle.toggleAttribute('data-work-filtered', hasValue());
        }
        toggle.addEventListener('click', () => expanded(panel.hidden));
        expanded(hasValue());
        const csv = panel.querySelector('img[src$="/export-csv.png"]')?.closest('a');
        if (!csv) return;
        const cell = csv.closest('td');
        csv.classList.add('work-export');
        csv.title = 'Exportar CSV';
        csv.setAttribute('aria-label','Exportar CSV');
        const text = csv.querySelector('span') || document.createElement('span');
        text.textContent = 'Exportar ';
        csv.prepend(icon('csv'));
        const label = document.createElement('span');
        label.append(text,'CSV');
        csv.append(label);
        actions.append(csv);
        if (cell && !cell.textContent.trim() && !cell.children.length) cell.hidden = true;
        // A exportação anterior pode ter deixado o código de CSV no campo oculto.
        form.addEventListener('submit', event => {
            const mode = form.querySelector('input#pesquisar');
            if (event.submitter === submit && mode && mode.value === '2') mode.value = '1';
        });
    }
    function init() {
        const form = document.querySelector('body[data-ui=list][data-module=rmas][data-view=list] form#lista_paginas');
        const queues = form?.querySelector('nav.work-queues');
        const search = form?.querySelector('.work-search');
        const field = search?.querySelector('input[name=top_search]');
        const submit = search?.querySelector('button[type=submit]');
        if (!queues || !field || !submit || queues.closest('.work-top')) return;
        moveCreate(form);
        const top = div('work-top');
        queues.before(top);
        top.append(queues,search);
        for (const link of queues.querySelectorAll('a[data-queue]')) {
            if (Object.hasOwn(symbols,link.dataset.queue)) link.prepend(icon(link.dataset.queue));
        }
        const quick = div('work-query');
        const actions = div('work-search-actions');
        search.setAttribute('role','search');
        search.setAttribute('aria-label','Pesquisar nas assistências');
        const submitText = document.createElement('span');
        submitText.textContent = submit.textContent.trim() || 'Pesquisar';
        submit.setAttribute('aria-label',submitText.textContent);
        submit.replaceChildren(icon('search'), submitText);
        quick.append(field, submit);
        const panel = form.querySelector('table[data-rma-filters]');
        if (panel) addFilters(form,actions,panel,submit);
        const clear = search.querySelector('.work-clear');
        if (clear) actions.append(clear);
        search.append(quick);
        if (actions.children.length) search.append(actions);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init);
    else init();
}());

// A grelha reutiliza as ligações e a seleção originais da listagem de assistências.
(function () {
    'use strict';
    const groups = {todo: 'Por tratar', wait: 'Em espera', ready: 'Para entrega', done: 'Tratadas', review: 'A verificar'};
    const columns = {0:'pick', 1:'ticket', 2:'device', 8:'client', 9:'state', 11:'actions'};
    const headings = {pick:'',ticket:'Assistência',device:'Equipamento',client:'Cliente',state:'Estado',actions:'Ações'};
    const symbols = {
        receipt: 'M6 3H18V22L15 20L12 22L9 20L6 22ZM9 8H15M9 12H15M9 16H13',
        report: 'M5 3H14L19 8V21H5ZM14 3V8H19M8 13H16M8 17H14',
        more: 'M5 12h.25M12 12h.25M19 12h.25',
        edit: 'M15 5l4 4M4 16l-1 5 5-1L21 7a2.83 2.83 0 0 0-4-4z',
        reopen: 'M4 4v6h6M4 10a8.5 8.5 0 1 1 1 7',
        repeat: 'M3 5v5h5M3 10a9 9 0 1 1 1 7M12 7v5l3 2',
        todo: 'M12 3a9 9 0 1 1 0 18 9 9 0 1 1 0-18M12 7v5l3 2',
        wait: 'M9 5v14M15 5v14',
        ready: 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4',
        done: 'M4 12l5 5L20 6',
        review: 'M12 3L2 20h20zM12 9v4m0 3v.2'
    };
    function icon(key) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
        const line = document.createElementNS(svg.namespaceURI,'path');
        svg.setAttribute('viewBox','0 0 24 24');
        svg.setAttribute('aria-hidden','true');
        line.setAttribute('d',symbols[key]);
        svg.append(line);
        return svg;
    }
    function span(key, text) {
        const el = document.createElement('span');
        el.dataset.workItem = key;
        el.textContent = text;
        return el;
    }
    function item(cell,key) {
        const el = cell.querySelector('a');
        if (el) el.dataset.workItem = key;
        return el;
    }
    function dateLink(cell, title) {
        const link = item(cell,'date');
        if (!link) return null;
        const full = link.textContent.trim();
        if (!full || full.startsWith('0000-00-00')) return null;
        link.title = title + ' · ' + full;
        link.textContent = full.replace(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d\d:\d\d)(?::\d\d)?)?$/, '$3/$2/$1 $4').trim();
        link.prepend(span('date-label', title + ' '));
        return link;
    }
    function prepare(row) {
        const head = row.hasAttribute('data-rma-table-header');
        Array.from(row.cells).forEach((cell,i) => {
            const name = columns[i];
            if (!name) {
                cell.hidden = true;
                return;
            }
            cell.removeAttribute('data-rma-blank-cell');
            cell.dataset.workPart = name;
            cell.setAttribute('role', head ? 'columnheader' : 'cell');
            if (head) {
                cell.textContent = headings[name];
                if (name === 'pick') cell.setAttribute('aria-label','Selecionar');
            }
        });
        row.setAttribute('role','row');
        row.dataset.workRow = head ? 'heading' : 'record';
        if (head) return;
        const [pick,ticket,device,serial,entry,last,origin,company,client,state,extra,actions] = row.cells;
        const code = item(ticket,'code');
        const ref = code.textContent.trim();
        const check = pick.querySelector('input[type=checkbox]');
        if (check) check.setAttribute('aria-label','Selecionar assistência ' + ref);
        const group = Object.hasOwn(groups,row.dataset.workGroup) ? row.dataset.workGroup : 'review';
        const age = Number(row.dataset.workAge);
        if (group !== 'done' && row.dataset.workAge && Number.isInteger(age) && age >= 0) {
            const ageLabel = span('age',age === 0 ? '< 1 dia' : age === 1 ? '1 dia' : age.toLocaleString('pt-PT') + ' dias');
            ageLabel.title = 'Tempo desde a entrada';
            if (age >= 7) ageLabel.dataset.older = '';
            ticket.append(ageLabel);
        }
        const dates = span('dates','');
        [dateLink(entry,'Entrada'), dateLink(last,'Última ação')].forEach(link => { if (link) dates.append(link); });
        if (dates.childElementCount) ticket.append(dates);
        const model = item(device,'model');
        if (model && !model.textContent.replace(/[\s/]/g,'')) model.textContent = 'Sem equipamento';
        const serialLink = item(serial,'serial');
        if (serialLink?.textContent.trim()) {
            serialLink.prepend(span('prefix','N.º série '));
            device.append(serialLink);
        }
        const customer = item(client,'customer');
        const business = item(company,'company');
        const source = item(origin,'origin');
        if (business?.textContent.trim()) {
            if (!customer?.textContent.trim()) { customer?.remove(); business.dataset.workItem = 'customer'; }
            client.append(business);
        } else if (customer && !customer.textContent.trim()) customer.textContent = 'Sem cliente';
        if (source?.textContent.trim()) {
            source.prepend(span('prefix','Origem '));
            client.append(source);
        }
        const status = item(state,'status');
        if (extra.textContent.trim() && extra.textContent.trim() !== status?.textContent.trim()) {
            state.append(span('details',extra.textContent.trim()));
        }
        const badge = span('group',groups[group]);
        badge.prepend(icon(group));
        state.prepend(badge);
        // Corrigir só a apresentação dos ícones. Manter cada URL, incluindo os dois tipos de PDF.
        for (const link of actions.querySelectorAll('a[href]')) {
            const src = link.querySelector('img')?.getAttribute('src')?.split('/').pop();
            const key = link.hasAttribute('data-rma-edit-link') ? 'edit' :
                ({'history.png':'repeat','reception.png':'receipt','obra.png':'report','open.png':'reopen'})[src];
            if (!key) continue;
            const label = {edit:'Editar',reopen:'Reabrir',repeat:'Reincidente',receipt:'Receção',report:'Relatório'}[key];
            const pdf = key === 'receipt' || key === 'report';
            const title = pdf ? (key === 'receipt' ? 'PDF da folha de receção' : 'PDF do relatório de intervenção') :
                key === 'repeat' ? 'Consultar assistências deste equipamento' : label + ' assistência';
            link.dataset.workAction = key;
            link.title = title;
            link.setAttribute('aria-label', title + ' · ' + ref);
            link.replaceChildren(pdf ? span('pdf','PDF') : icon(key), document.createTextNode(label));
            if (key === 'repeat') device.append(link);
        }
        for (const img of actions.querySelectorAll('img[src$="/dollar_green.png"],img[src$="/dollar_red.png"]')) {
            const paid = img.src.endsWith('/dollar_green.png');
            state.append(span(paid ? 'paid' : 'unpaid',paid ? 'Pago' : 'Não pago'));
            img.hidden = true;
        }
    }
    function details(row,ref,trigger) {
        const panel = document.createElement('dialog');
        panel.className = 'work-summary';
        panel.setAttribute('aria-labelledby','work-summary-title');
        const title = document.createElement('h2');
        title.id = 'work-summary-title';
        title.textContent = 'Assistência ' + ref;
        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = 'Fechar';
        close.autofocus = true;
        close.addEventListener('click',()=>panel.close());
        const header = document.createElement('div');
        header.append(title,close);
        const dl = document.createElement('dl');
        const add = (name,value) => {
            if (!value) return;
            const key = document.createElement('dt'), data = document.createElement('dd');
            key.textContent = name;
            data.textContent = value;
            dl.append(key,data);
        };
        const value = key => row.querySelector('[data-work-item="'+key+'"]')?.textContent.trim();
        add('Situação',value('group'));
        add('Estado',row.querySelector('[data-work-item=status]')?.title || value('status'));
        add('Entrada',value('entry'));
        add('Última ação',value('last'));
        add('Antiguidade',value('age'));
        add('Equipamento',value('model'));
        add('N.º de série',value('serial'));
        add('Cliente',value('customer'));
        add('Empresa',value('company'));
        add('Origem',value('origin'));
        add('Pagamento',value('paid') || value('unpaid'));
        add('Informação',value('details'));
        const ticket = row.querySelector('[data-work-item=code]');
        if (ticket?.hasAttribute('style') && ticket.style.backgroundColor) add('Notas',ticket.title);
        const actions = document.createElement('div');
        actions.className='summary-links';
        const labels = {edit:'Editar',receipt:'PDF de receção',report:'PDF do relatório',reopen:'Reabrir',repeat:'Ver reincidências'};
        for (const [action,label] of Object.entries(labels)) {
            const original = row.querySelector('[data-work-action="'+action+'"]');
            if (!original) continue;
            const a = document.createElement('a');
            a.href = original.href;
            a.textContent = label;
            a.addEventListener('click', event => {
                if (!event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey) {
                    event.preventDefault();
                    original.click();
                }
            });
            actions.append(a);
        }
        panel.append(header,dl,actions);
        panel.addEventListener('click',e => {
            if(e.target!==panel) return;
            const b = panel.getBoundingClientRect();
            if(e.clientX<b.left || e.clientX>b.right || e.clientY<b.top || e.clientY>b.bottom) panel.close();
        });
        panel.addEventListener('close',()=>{ panel.remove(); trigger.focus({preventScroll:true}); },{once:true});
        document.body.append(panel);
        panel.showModal();
    }
    function compact(row) {
        const head = row.dataset.workRow==='heading';
        const [pick,ticket,device,serial,entry,last,ageCell,company,client,state,exact,actions] = row.cells;
        for (const [cell,part,label] of [[serial,'serial','N.º de série'],[entry,'entry','Entrada'],[last,'last','Última ação'],[ageCell,'age','Tempo'],[exact,'exact','Estado']]) {
            cell.hidden = false;
            cell.removeAttribute('data-rma-duplicate-state');
            cell.removeAttribute('data-rma-blank-cell');
            cell.dataset.workPart=part;
            cell.setAttribute('role', head?'columnheader':'cell');
            cell.replaceChildren();
            if(head) cell.textContent=label;
        }
        if(head) {
            ticket.textContent='RMA';
            state.textContent='Situação';
            return;
        }
        const field = key => row.querySelector('[data-work-item="'+key+'"]');
        const code = field('code');
        const ref = code.textContent.trim();
        const age = field('age');
        if (age) ageCell.append(age);
        else ageCell.textContent='—';
        const series = field('serial');
        if(series){
            series.querySelector('[data-work-item=prefix]')?.remove();
            serial.append(series);
        } else serial.textContent='—';
        const dates = field('dates');
        for(const link of Array.from(dates?.children || [])) {
            const first = link.title.startsWith('Entrada');
            link.querySelector('[data-work-item=date-label]')?.remove();
            link.dataset.workItem=first?'entry':'last';
            (first ? entry : last).append(link);
        }
        dates?.remove();
        for(const cell of [entry,last]) if(!cell.children.length)cell.textContent='—';
        field('origin')?.querySelector('[data-work-item=prefix]')?.remove();
        const status = field('status'), badge = field('group');
        if (status) {
            const full=status.textContent.trim().replace(/\s+/g,' ');
            const short={
                'ENTRADA':'Entrada', 'EM REPARAÇÃO':'Em reparação', 'AGUARDA PEÇA':'Aguarda peça',
                'AGUARDA RESPOSTA DE ORÇAMENTO':'Aguarda resposta',
                'REPARADO / DISPONÍVEL PARA LEVANTAMENTO':'Reparado',
                'ENTREGUE / ENVIADO AO CLIENTE':'Entregue / enviado',
                'SEM REPARAÇÃO / DISPONÍVEL PARA LEVANTAMENTO':'Sem reparação',
                'ORÇAMENTO APROVADO PELO CLIENTE':'Orçamento aprovado',
                'ORÇAMENTO RECUSADO PELO CLIENTE':'Orçamento recusado'
            };
            status.textContent=short[full] || full;
            status.title=full;
            status.setAttribute('aria-label',full);
            badge.title=full;
            exact.append(status);
        }
        const payment=field('unpaid') || field('paid');
        if(payment) {
            payment.title=payment.textContent;
            payment.setAttribute('aria-label',payment.textContent);
            exact.append(payment);
        }
        for(const key of ['customer','model','serial']) {
            const text = field(key);
            if(!text)continue;
            text.querySelectorAll('br').forEach(n=>n.replaceWith(' '));
            text.title=text.textContent.trim();
        }
        for(const a of row.querySelectorAll('[data-work-action]')){
            const label=a.lastChild;
            if(label?.nodeType===Node.TEXT_NODE)label.replaceWith(span('button-text',label.textContent));
            const type = a.dataset.workAction;
            if(type==='receipt'||type==='report'){
                a.replaceChild(icon(type),a.firstChild);
            }
        }
        const more=document.createElement('button');
        more.type='button';
        more.className='work-more';
        more.title='Mais detalhes e ações';
        more.setAttribute('aria-label','Mais detalhes e ações de '+ref);
        more.setAttribute('aria-haspopup','dialog');
        more.append(icon('more'));
        more.addEventListener('click',()=>details(row,ref,more));
        actions.append(more);
    }
    function showRows() {
        if (!document.body.matches('[data-ui=list][data-module=rmas][data-view=list]')) return;
        for (const table of document.querySelectorAll('table[data-rma-list]:not([data-work-grid])')) {
            const [head,...rows] = table.rows;
            if (!head?.hasAttribute('data-rma-table-header') || !rows.length || head.cells.length !== 12) continue;
            if (rows.some(row => !row.matches('[data-rma-record][data-work-group]') || row.cells.length !== 12 ||
                !row.cells[1].querySelector('a') || !row.cells[11].querySelector('[data-rma-edit-link]'))) continue;
            table.dataset.workGrid = '';
            table.setAttribute('role','table');
            table.setAttribute('aria-label','Lista de assistências');
            prepare(head);
            rows.forEach(prepare);
            [head,...rows].forEach(compact);
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',showRows);
    else showRows();
}());


/* Listagens auxiliares. Os valores ficam na linha de origem, mesmo quando não cabem no ecrã. */
(function () {
    'use strict';
    function init() {
        const body = document.body;
        if (body.dataset.ui !== 'list' || body.hasAttribute('data-row-directory') ||
            (body.dataset.module === 'rmas' && body.dataset.view === 'list')) return;
        const module = body.dataset.module;
        body.setAttribute('data-row-directory','');
        const text = node => (node?.textContent || '').replace(/\s+/g,' ').trim();
        const all = (root,sel) => Array.from(root.querySelectorAll(sel));
        function label(node) {
            if (!node) return;
            node.querySelectorAll('br').forEach(br => br.replaceWith(' · '));
            if (text(node)) node.title = text(node);
        }
        function fields(row) {
            const cell = i => text(row.cells[i]);
            const value = sel => text(row.querySelector(sel));
            if (module === 'sa_clientes') return [
                ['Cliente',value('.client-name')], ['Empresa',cell(2)], ['NIF',cell(3)],
                ['E-mail',value('.client-email')], ['Telefone',value('.client-phone')],
                ['Situação',value('.client-inactive')]
            ];
            if (module === 'sa_estados_rmas') return [
                ['Estado',value('.directory-name')], ['Nível',cell(1)], ['Grupo',cell(3)],
                ['E-mail',value('[data-rma-part=email] [data-rma-catalogue-status]') || cell(5)],
                ['SMS',value('[data-rma-part=sms] [data-rma-catalogue-status]') || cell(6)],
                ['Visibilidade',value('[data-rma-catalogue-hidden]')]
            ];
            if (module === 'sa_descricao_tecnico') return [['Descrição',cell(2)],['Ordem',cell(1)]];
            if (module === 'clientes') {
                const end = row.cells.length - 1;
                return [['Cliente',cell(4)],['Registo',cell(2)],['Nascimento',cell(end-6)],['Sexo',cell(end-5)],['Newsletter',cell(end-4)]];
            }
            if (module === 'users') return [['Utilizador',cell(3)],['Grupo',cell(4)]];
            return [];
        }
        function details(row,trigger,title) {
            const panel = document.createElement('dialog');
            panel.className = 'work-summary';
            panel.setAttribute('aria-labelledby','directory-summary');
            const element = (tag,str) => {
                const el = document.createElement(tag);
                if (str) el.textContent = str;
                return el;
            };
            const header = element('div'), heading = element('h2',title);
            heading.id = 'directory-summary';
            const close = element('button','Fechar');
            close.type = 'button';
            close.autofocus = true;
            close.addEventListener('click',()=>panel.close());
            header.append(heading,close);
            const dl = element('dl');
            for (const [k,v] of fields(row)) {
                if (v && v !== '—') dl.append(element('dt',k),element('dd',v));
            }
            panel.append(header,dl);
            const edit = row.querySelector('a[data-rma-edit-link], [data-rma-record-name] a.lista_links[href^="pagina.php?"]:not([onclick])');
            if (edit) {
                const links = element('div'), link = element('a','Editar');
                links.className = 'summary-links';
                link.href = edit.href;
                links.append(link);
                panel.append(links);
            }
            panel.addEventListener('close',()=>{ panel.remove(); trigger.focus({preventScroll:true}); },{once:true});
            panel.addEventListener('click',e=>{ if (e.target === panel) panel.close(); });
            document.body.append(panel);
            panel.showModal();
        }
        function more(row,slot,title) {
            if (!slot) return;
            const button = document.createElement('button');
            button.className = 'directory-more';
            button.type = 'button';
            button.title = 'Mais detalhes';
            button.setAttribute('aria-label','Mais detalhes · '+(fields(row)[0][1] || title));
            button.setAttribute('aria-haspopup','dialog');
            button.textContent = '•••';
            button.addEventListener('click',()=>details(row,button,title));
            slot.append(button);
        }
        if (body.dataset.view === 'listcontent') all(body,'.moduletable table td>a').forEach(label);
        if (module === 'sa_clientes') {
            for (const row of all(body,'table[data-client-table] tr[data-rma-record]')) {
                const inactive = row.querySelector('.client-inactive');
                if (inactive) row.querySelector('.client-id').append(inactive);
                all(row,'.client-name, .client-value, td:nth-child(3) a, td:nth-child(4) a').forEach(label);
                more(row,row.cells[5],'Cliente');
            }
        }
        if (body.hasAttribute('data-rma-catalogue')) {
            for (const row of all(body,'[data-rma-catalogue-grid] tr[data-rma-record]')) {
                const name = row.querySelector('[data-rma-part=name] a.lista_links');
                if (!name) continue;
                const line = document.createElement('span');
                line.className = 'directory-name';
                for (const part of Array.from(name.childNodes)) {
                    if (!part.matches?.('[data-rma-icon],[data-rma-catalogue-swatch]')) line.append(part);
                }
                name.append(line);
                label(name);
                more(row,row.querySelector('[data-rma-part=edit]'),module === 'sa_estados_rmas' ? 'Estado de RMA' : 'Descrição técnica');
            }
        }
        if (module === 'sa_marcas_modelos') {
            for (const row of all(body,'[data-rma-list] tr[data-rma-record]')) {
                label(row.cells[3]?.querySelector('a.lista_links'));
                const trigger = row.querySelector('[title="Ver Modelos"]');
                const models = row.nextElementSibling;
                if (!trigger || !models?.id.startsWith('marcas_')) continue;
                trigger.setAttribute('aria-controls',models.id);
                trigger.setAttribute('aria-expanded',String(models.style.display !== 'none'));
                trigger.addEventListener('click',()=>{
                    trigger.setAttribute('aria-expanded',String(models.style.display !== 'none'));
                });
            }
        }
        if (module === 'clientes' || module === 'users') {
            for (const row of all(body,'[data-rma-single-record] table[data-rma-list]>tbody>tr')) {
                const name = row.querySelector('[data-rma-record-name]');
                if (!name) continue;
                const actions = document.createElement('td');
                actions.className = 'directory-actions';
                row.insertBefore(actions,row.querySelector('a.italico[href*="task=apagar"]')?.closest('td') || null);
                more(row,actions,module === 'clientes' ? 'Cliente' : 'Utilizador');
            }
        }
        if (module === 'emprestimos' || module === 'rmas_cliente' || body.dataset.view === 'list_emp') {
            all(body,'[data-rma-list] tr[data-rma-record] a.lista_links').forEach(label);
        }
        // Não percorrer os milhares de modelos para criar ajudas de texto.
        function reveal(e) {
            const link = e.target.closest?.('[data-rma-single-record] a.lista_links, tr[id^="marcas_"] a.lista_links, [data-rma-list] tr[data-rma-record] a.lista_links');
            if (link && !link.hasAttribute('data-rma-notify') && !link.hasAttribute('data-line-title') && link.scrollWidth > link.clientWidth) {
                label(link);
                link.setAttribute('data-line-title','');
            }
        }
        body.addEventListener('mouseover',reveal);
        body.addEventListener('focusin',reveal);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init);
    else init();
}());

/* Caixa de mensagens. Manter a navegação no iframe e as ações dos formulários existentes. */
(function () {
    'use strict';
    function el(tag,css,txt) {
        const node = document.createElement(tag);
        if (css) node.className = css;
        if (txt) node.textContent = txt;
        return node;
    }
    function glyph(type) {
        const paths = {
            inbox:'M3 13 6 4h12l3 9v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1ZM3 13h5l1 3h6l1-3h5',
            sent:'M21 3 3 10l7 3 4 8ZM10 13 21 3',
            bin:'M3 6h18M6 6l1 15h10l1-15M9 6V3h6v3m-5 4v7m4-7v7',
            compose:'M13 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8M17 4l3 3M9 15l4-1 9-9-3-3-9 9Z',
            envelope:'M3 5h18v14H3ZM3 6l9 7 9-7',
            search:'M18 10a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0M16 16l5 5'
        };
        const ns='http://www.w3.org/2000/svg';
        const svg=document.createElementNS(ns,'svg'), path=document.createElementNS(ns,'path');
        svg.setAttribute('class','mail-symbol');
        svg.setAttribute('viewBox','0 0 24 24');
        svg.setAttribute('aria-hidden','true');
        path.setAttribute('d',paths[type]);
        svg.append(path);
        return svg;
    }
    const folders = {inbox:'Recebidas',sent:'Enviadas',bin:'Apagadas'};
    const folderOf = url => ({sent:'sent',bin:'bin'}[url.searchParams.get('folder')] || 'inbox');
    function mailbox(frame) {
        const cols=frame.closest('[data-rma-mail-columns]');
        const heading=document.querySelector('[data-rma-page-heading]');
        const compose=document.querySelector('[data-rma-main-cell] input[onclick*="send.php"]');
        const items=document.querySelectorAll('a[data-rma-mail-folder]');
        if (!cols || !heading || !compose || items.length!==3) return;
        const nav=el('div','mail-tabs');
        nav.setAttribute('role','navigation');
        nav.setAttribute('aria-label','Pastas de mensagens');
        for (const old of items) {
            const folder=folderOf(new URL(old.href));
            const link=el('a','mail-tab');
            link.dataset.folder=folder;
            link.href=old.href;
            link.target=frame.name;
            link.append(glyph(folder),el('span','',folders[folder]));
            const count=old.textContent.match(/\((\d+)\)/);
            if (count) {
                const badge=el('span','mail-count',count[1]);
                badge.title='Mensagens por ler';
                link.append(badge);
            }
            nav.append(link);
        }
        const composeBar=compose.closest('table[background]');
        const composeControl=el('span','mail-new');
        composeControl.append(glyph('compose'),compose);
        compose.value='Nova mensagem';
        heading.append(composeControl);
        if (composeBar) composeBar.hidden=true;
        cols.cells[0].replaceChildren(nav);
        cols.classList.add('mail-workspace');
        heading.classList.add('mail-heading');
        frame.title='Mensagens internas';
        let observer;
        function sync() {
            observer?.disconnect();
            const doc=frame.contentDocument;
            if (!doc?.body || doc.URL==='about:blank') return;
            const url=new URL(doc.URL);
            const current=folderOf(url);
            const writing=url.pathname.endsWith('/send.php');
            for (const link of nav.children) {
                if (!writing && link.dataset.folder===current) link.setAttribute('aria-current','page');
                else link.removeAttribute('aria-current');
            }
            frame.title=writing ? 'Nova mensagem' : 'Mensagens · '+folders[current];
            const resize=()=>{
                const height=Math.ceil(doc.body.getBoundingClientRect().height);
                if (height>0) frame.style.height=(height+4)+'px';
            };
            resize();
            if ('ResizeObserver' in window) {
                observer=new ResizeObserver(resize);
                observer.observe(doc.body);
            }
        }
        frame.addEventListener('load',sync);
        sync();
    }
    function inbox(form) {
        const table=form.querySelector('table[data-rma-mail-grid]');
        const bar=form.querySelector('[data-rma-mail-filters]');
        if (!table || !bar) return;
        const folder=folderOf(new URL(location.href));
        const rows=Array.from(table.rows).filter(row=>row.querySelector('input[type=checkbox]'));
        form.classList.add('mail-list');
        if (!rows.length) {
            if (table.querySelector('td[onclick*="viewmsg.php"]')) return;
            const empty=el('div','mail-empty');
            const art=el('div','mail-art');
            art.append(glyph(folder==='inbox'?'envelope':folder));
            const captions={
                inbox:['Sem mensagens recebidas','As novas mensagens da equipa aparecem aqui.'],
                sent:['Sem mensagens enviadas','Aqui podes consultar as mensagens que enviaste.'],
                bin:['Sem mensagens apagadas','As mensagens que apagares aparecem aqui.']
            }[folder];
            empty.append(art,el('h2','',captions[0]),el('p','',captions[1]));
            form.classList.add('mail-blank');
            form.prepend(empty);
            return;
        }
        const head=table.rows[0];
        head.className='mail-head';
        table.dataset.folder=folder;
        const author=head.querySelector('a[href*="sort=ID_From"]');
        if (author) author.textContent='Remetente';
        const to=folder==='sent' && head.cells[2]?.querySelector('a');
        if (to && author && to.textContent.trim()==='Para') {
            const byRecipient=new URL(author.href);
            byRecipient.searchParams.set('sort','Enviado');
            to.href=byRecipient.href;
            to.title='Ordenar por destinatário';
        }
        const filter=bar.querySelector('select[name=filter]');
        const flag=bar.querySelector('select[name=flag]');
        const move=bar.querySelector('select[name=move]');
        for (const [select,name] of [[filter,'Selecionar'],[flag,'Marcar como'],[move,'Mover para']]) {
            if (select) {
                select.setAttribute('aria-label',name);
                select.options[0].textContent=name;
            }
        }
        const status=el('span','mail-selected');
        status.setAttribute('role','status');
        const submit=bar.querySelector('input[type=submit]');
        if (submit) {
            submit.setAttribute('data-rma-primary','');
            submit.setAttribute('aria-label','Aplicar às mensagens selecionadas');
            submit.value='Aplicar';
        }
        bar.append(status);
        function update() {
            const count=table.querySelectorAll('input[type=checkbox]:checked').length;
            status.textContent=count===1?'1 selecionada':count+' selecionadas';
        }
        if (filter) {
            filter.onchange=()=>{
                if (filter.value!=='1' && filter.value!=='2') return;
                for (const row of rows) row.querySelector('input[type=checkbox]').checked=filter.value==='1';
                filter.value='';
            };
        }
        form.addEventListener('change',update);
        update();
        rows.forEach(row=>{
            row.className='mail-item';
            const check=row.querySelector('input[type=checkbox]');
            const unread=!!row.querySelector('img[src$="unread.gif"]');
            if (unread) row.classList.add('mail-unread');
            const subject=row.cells[row.cells.length-2];
            if (!subject.textContent.trim()) subject.textContent='Sem assunto';
            const title=subject.textContent.trim();
            check.setAttribute('aria-label','Selecionar '+title);
            for (const c of Array.from(row.cells).slice(1)) {
                c.querySelectorAll('br').forEach(br=>br.replaceWith(' '));
                c.title=c.textContent.trim();
            }
            subject.setAttribute('role','link');
            subject.tabIndex=0;
            subject.setAttribute('aria-label',(unread?'Por ler · ':'')+title);
            subject.addEventListener('keydown',e=>{ if(e.key==='Enter') subject.click(); });
        });
    }
    function write(form) {
        const recipients=Array.from(form.querySelectorAll('select[multiple]'));
        const subject=form.querySelector('[name=assunto]'), message=form.querySelector('[name=mensagem]');
        const submit=form.querySelector('input[type=submit]');
        if (!recipients.length || !subject || !message || !submit) return;
        const layout=el('div','mail-draft');
        const heading=el('div','mail-compose-heading');
        heading.append(glyph('compose'),el('h2','','Nova mensagem'));
        const tools=el('div','mail-destinations');
        const names={id_interno:'Equipa interna',id_login:'Utilizadores',id_grupo:'Grupos',id_teams:'Equipas'};
        const total=el('span','mail-total');
        total.setAttribute('role','status');
        function update() {
            const n=recipients.reduce((sum,s)=>sum+Array.from(s.selectedOptions).filter(opt=>opt.value).length,0);
            total.textContent=n===1?'1 seleção':n+' seleções';
        }
        heading.append(total);
        recipients.forEach(select=>{
            const group=el('section','mail-address');
            const label=el('label','',names[select.id]||'Destinatários');
            label.htmlFor=select.id;
            const actions=el('div','mail-choose');
            const links=Array.from(form.querySelectorAll('a[onclick*="selectAll"]')).filter(a=>a.getAttribute('onclick').includes("'"+select.id+"'"));
            for (const a of links) {
                a.removeAttribute('style');
                a.addEventListener('click',update);
                actions.append(a);
            }
            const cap=el('div','mail-group-heading');
            cap.append(label,actions);
            select.addEventListener('change',update);
            group.append(cap);
            if (select.options.length>12) {
                const box=el('div','mail-recipient-search');
                const search=el('input');
                search.type='search';
                search.id='lookup-'+select.id;
                search.placeholder='Pesquisar '+label.textContent.toLowerCase();
                search.setAttribute('aria-label',search.placeholder);
                search.addEventListener('keydown',e=>{ if(e.key==='Enter')e.preventDefault(); });
                const clean=str=>str.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
                const options=Array.from(select.options,opt=>[opt,clean(opt.text)]);
                const none=el('p','mail-none','Sem resultados');
                none.hidden=true;
                search.addEventListener('input',()=>{
                    const term=clean(search.value);
                    let found=0;
                    for(const [opt,name] of options) {
                        opt.hidden=!!term && (!opt.value || !name.includes(term));
                        if (!opt.hidden && opt.value) ++found;
                    }
                    none.hidden=found>0 || !term;
                    actions.hidden=!!term;
                });
                box.append(glyph('search'),search);
                group.append(box,none);
            }
            group.append(select);
            tools.append(group);
        });
        layout.append(heading,tools);
        for (const [field,caption] of [[subject,'Assunto'],[message,'Mensagem']]) {
            const label=el('label','mail-label',caption);
            label.htmlFor=field.id;
            layout.append(label,field);
        }
        const bottom=el('div','mail-send');
        bottom.append(submit);
        layout.append(bottom);
        const original=form.querySelector(':scope>table');
        if (original) original.hidden=true;
        form.append(layout);
        document.body.classList.add('mail-writing');
        update();
    }
    function read(table) {
        const titles={reply:'Responder',apagar:'Apagar',previous:'Anterior',next:'Seguinte'};
        for(const link of table.querySelectorAll('td.toolbar a')) {
            const key=link.querySelector('img')?.alt;
            if (!titles[key]) continue;
            link.textContent=titles[key];
            link.className='mail-'+key;
        }
    }
    function init() {
        if (document.body.dataset.ui!=='messages') return;
        const frame=document.getElementById('ifrm'), viewer=document.querySelector('table.showmail');
        if (frame) mailbox(frame);
        else if (document.forms.mail) inbox(document.forms.mail);
        else if (document.forms.sugira) write(document.forms.sugira);
        else if (viewer) read(viewer);
    }
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',init);
    else init();
}());

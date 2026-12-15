/* Camada de apresentacao. Nao altera campos, formularios, pedidos ou handlers existentes. */
(function () {
    'use strict';
    function all(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }
    function mark(el, name, value) { if (el) el.setAttribute('data-rma-' + name, value || ''); }
    function text(tag, value) { var el = document.createElement(tag); el.textContent = value; return el; }
    function caption(table, title) {
        if (!table || table.caption) return;
        var el = document.createElement('caption'); el.textContent = title;
        mark(el, 'caption'); table.insertBefore(el, table.firstChild);
    }
    function ownInputs(table, selector) {
        return all(selector, table).filter(function (el) { return el.closest('table') === table; });
    }
    function init() {
        var top = document.querySelector('.topo');
        var nav = document.getElementById('navigation_horiz');
        // Janelas auxiliares e iframes sem menu recebem apenas o estilo dos controlos.
        document.body.classList.add('rma-ui');
        // A confirmacao de gravacao nao inclui menu: tem apresentacao propria.
        if (top && !nav && /\/rmas\/[^/]+\/pagina_trata\.php$/.test(location.pathname)) {
            mark(document.body, 'result');
            all('table.new_quadros').forEach(function (table) { mark(table, 'result-card'); });
            all('.topo .logout > div').forEach(function (el) {
                if (el.style.position === 'relative' && el.querySelector('div[style*="position:absolute"]')) mark(el, 'message-count');
            });
            all('.topo .logout > a').forEach(function (a) {
                var label = text('span', a.getAttribute('title') || ''); mark(label, 'top-label'); a.appendChild(label);
            });
            all('input.botao').forEach(function (button) {
                if ((button.value || '').trim() === 'OK') mark(button, 'primary');
            });
            return;
        }
        if (!nav || !top) { mark(document.body, 'auxiliary'); return; }
        mark(document.body, 'workspace');
        var path = location.pathname;
        var moduleName = path.split('/rmas/')[1] || '';
        var folder = moduleName.split('/')[0];
        var labels = { '': ['Visão geral', 'O trabalho da oficina, num só lugar.'],
            'index.php': ['Visão geral', 'O trabalho da oficina, num só lugar.'],
            'rmas': ['Assistências', 'Consulte e acompanhe os pedidos de reparação.'],
            'sa_clientes': ['Clientes', 'Identificação, contactos e dados dos clientes.'],
            'localizacoes': ['Localizações', 'Organização dos equipamentos na oficina.'],
            'rma_lojas': ['Lojas', 'Dados e contactos dos locais de atendimento.'],
            'sa_estados_rmas': ['Estados de RMA', 'Estados, mensagens e opções de comunicação.'],
            'sa_descricao_tecnico': ['Descrição de técnico', 'Registos utilizados nos relatórios de reparação.'],
            'sa_marcas_modelos': ['Marcas e modelos', 'Catálogo de equipamentos.'],
            'users': ['Utilizadores', 'Contas e grupos de acesso.'],
            'grupos_users': ['Grupos de utilizadores', 'Permissões e organização dos acessos.'],
            'messages': ['Mensagens', 'Comunicação interna da equipa.'],
            'emprestimos': ['Empréstimos', 'Equipamentos associados às assistências.'] };
        var page = labels[folder] || [folder.replace(/_/g, ' '), 'Gestão de assistências'];
        var detail = document.getElementById('rma_form');
        var tracking = detail && detail.querySelector('input[name="m_tracking"]');
        if (detail) {
            page = [tracking && tracking.value ? tracking.value : 'Nova assistência', 'Ficha de assistência · resumo, reparação e histórico'];
            mark(document.body, 'detail');
        }
        all('.dashboard-counts .item').forEach(function (item) {
            if (!item.textContent.trim() && !item.hasAttribute('onclick') && !item.querySelector('input,a,button')) mark(item.parentElement, 'empty-stat');
        });
        var brand = text('div', '2repair'); mark(brand, 'brand');
        brand.appendChild(text('small', 'GESTÃO DE ASSISTÊNCIAS')); nav.insertBefore(brand, nav.firstChild);
        var navNames = { 'HOME': 'Visão geral', 'RMAS': 'Assistências', 'CLIENTES': 'Clientes',
            'LOCALIZAÇÕES': 'Localizações', 'LOJAS': 'Lojas', 'ESTADOS RMAS': 'Estados de RMA', 'DESCRIÇÃO TÉCNICO': 'Descrição de técnico' };
        all('#navigation_horiz > ul > li > a').forEach(function (a) {
            var title = a.getAttribute('title') || '';
            var label = text('span', navNames[title] || title); mark(label, 'nav-label'); a.appendChild(label);
            var linkPath = new URL(a.href, location.href).pathname;
            if (linkPath === path || (folder && folder !== 'index.php' && linkPath.indexOf('/rmas/' + folder + '/') !== -1)) {
                mark(a, 'current'); a.setAttribute('aria-current', 'page');
            }
        });
        var footer = text('div', '2repair · Assistências'); mark(footer, 'nav-footer'); nav.appendChild(footer);
        var menu = text('button', '☰'); menu.type = 'button'; mark(menu, 'menu-toggle');
        menu.setAttribute('aria-label', 'Abrir ou fechar navegação'); menu.setAttribute('aria-controls', 'navigation_horiz'); menu.setAttribute('aria-expanded', 'false');
        top.querySelector('.admint1').insertBefore(menu, top.querySelector('.admint1').firstChild);
        menu.addEventListener('click', function () {
            var open = document.body.getAttribute('data-rma-menu-open') === 'true';
            mark(document.body, 'menu-open', open ? 'false' : 'true'); menu.setAttribute('aria-expanded', open ? 'false' : 'true');
        });
        all('.topo .logout > a').forEach(function (a) {
            var label = text('span', a.getAttribute('title') || ''); mark(label, 'top-label'); a.appendChild(label);
        });
        all('.topo .logout > div').forEach(function (el) {
            if (el.style.position === 'relative' && el.querySelector('div[style*="position:absolute"]')) mark(el, 'message-count');
        });
        var search = top.querySelector('input[name="top_search"]');
        if (search) { search.setAttribute('placeholder', 'Pesquisar RMA, cliente ou equipamento…'); search.setAttribute('aria-label', 'Pesquisa global de assistências'); }
        var shells = all('table.t3').filter(function (table) { return !table.parentElement.closest('table.t3'); });
        shells.forEach(function (shell) {
            mark(shell, 'shell');
            var row = shell.rows[0];
            if (row && row.cells.length >= 3) { mark(row.cells[0], 'main-cell'); mark(row.cells[1], 'gutter'); mark(row.cells[2], 'tools-cell'); }
        });
        if (shells[0]) {
            var heading = document.createElement('div'); mark(heading, 'page-heading');
            var eyebrow = text('div', 'ÁREA DE TRABALHO'); mark(eyebrow, 'eyebrow'); heading.appendChild(eyebrow);
            heading.appendChild(text('h1', page[0])); heading.appendChild(text('p', page[1]));
            shells[0].parentNode.insertBefore(heading, shells[0]);
        }
        // Mantem classes legadas intactas: os separadores comparam className literalmente.
        function updateTabs() {
            [['pinta1', 'sub1'], ['pinta3', 'sub3'], ['pinta4', 'sub4']].forEach(function (pair) {
                var button = document.getElementById(pair[0]), panel = document.getElementById(pair[1]);
                if (button && panel) mark(button, 'active', panel.style.display === 'block' ? 'true' : 'false');
            });
        }
        if (detail) {
            var master = document.getElementById('masterdiv');
            if (master) {
                mark(master.querySelector('table'), 'tabs');
                var status = document.getElementById('parent');
                if (status) { var statusTable = status.closest('table'); if (statusTable && statusTable.parentElement) mark(statusTable.parentElement.closest('table'), 'status'); }
                updateTabs();
                if (window.MutationObserver) {
                    var observer = new MutationObserver(updateTabs);
                    ['sub1', 'sub3', 'sub4'].forEach(function (id) { var el = document.getElementById(id); if (el) observer.observe(el, { attributes: true, attributeFilter: ['style'] }); });
                }
            }
            var summary = document.getElementById('sub1');
            if (summary) {
                all(':scope > table.border1', summary).forEach(function (table, index) {
                    mark(table, 'section'); caption(table, index === 0 ? 'Cliente e condições de receção' : 'Equipamento e avaria');
                });
            }
            ['sub3', 'sub4', 'sub5'].forEach(function (id) {
                var el = document.getElementById(id); if (!el) return;
                all(':scope > table', el).forEach(function (table) { mark(table, 'section'); });
            });
            var submit = detail.querySelector('input[type="submit"]');
            if (submit) mark(submit.closest('table'), 'save-bar');
            all('#software, #hardware', detail).forEach(function (el) { if (el.previousElementSibling) {
                var previous = el.previousElementSibling;
                // O cabecalho e o seu onclick originais permanecem no lugar.
                if (previous.tagName === 'DIV' && previous.hasAttribute('onclick')) mark(previous, 'accordion-title');
            } });
        }
        var filter = document.querySelector('input[name="f_tracking"]');
        if (filter) {
            var table = filter.closest('table'); mark(table, 'filters'); caption(table, 'Pesquisar assistências');
            mark(table.parentElement, 'filter-wrap');
            Array.prototype.forEach.call(table.rows, function (row) {
                if (row.closest('table') !== table) return;
                if (row.querySelector('input[name="f_data1"]')) mark(row, 'filter-dates-row');
                Array.prototype.forEach.call(row.cells, function (cell) {
                    if (!cell.textContent.trim() && !cell.querySelector('input,select,textarea,a,img,button')) mark(cell, 'filter-empty');
                    if (cell.querySelector('input[name="f_data1"]')) mark(cell, 'filter-dates');
                    if (cell.querySelector('a[onclick]') && !cell.querySelector('input,select,textarea')) mark(cell, 'filter-action');
                });
            });
        }
        all('[data-rma-tools-cell] table').forEach(function (table) {
            if (table.querySelector('input[type="button"], input[type="submit"]')) mark(table, 'tools');
        });
        all('[data-rma-tools-cell] tr').forEach(function (row) {
            if (!row.textContent.trim() && !row.querySelector('input,button,select,textarea,img')) mark(row, 'spacer');
        });
        all('table', shells[0] || document).forEach(function (table) {
            var checks = ownInputs(table, 'input[name^="chk_"]');
            if (!checks.length) return;
            mark(table, 'list');
            Array.prototype.forEach.call(table.rows, function (row) {
                if (row.cells.length < 3) return;
                var hasCheck = all('input[name^="chk_"]', row).some(function (el) { return el.closest('table') === table; });
                if (hasCheck && !row.querySelector('input:not([type="checkbox"]):not([type="hidden"]), select')) mark(row, 'record');
                var color = (row.getAttribute('bgcolor') || row.style.backgroundColor || '').toLowerCase().replace(/\s/g, '');
                // A cor pode vir do estado configurado, sobrepondo a antiguidade.
                // Conserva a cor efetiva sem inferir novas regras a partir dela.
                if (hasCheck && /^#[0-9a-f]{6}$/.test(color)) {
                    row.style.setProperty('--rma-row-color', color); mark(row, 'tinted');
                }
                if (color === '#9acd32' || color === 'rgb(154,205,50)') mark(row, 'age', 'recent');
                if (color === '#ffff99' || color === 'rgb(255,255,153)') mark(row, 'age', 'older');
                if (color === '#ffa500' || color === 'rgb(255,165,0)') mark(row, 'age', 'repeat');
                if (color === '#ff9999' || color === '#ff6666') mark(row, 'inactive');
                if (hasCheck || row.querySelector('input,select,textarea')) return;
                mark(row, 'table-header');
            });
            // Uma janela de deslocacao envolve a tabela, sem mover campos entre formularios.
            if (!table.parentElement.hasAttribute('data-rma-table-scroll')) {
                var wrap = document.createElement('div'); mark(wrap, 'table-scroll');
                table.parentNode.insertBefore(wrap, table); wrap.appendChild(table);
            }
        });
        if (/\/rmas\/(localizacoes|rma_lojas)\/pagina\.php$/.test(location.pathname)) {
            mark(document.body, 'location-editor');
            all('input.new_input[name^="zone_"]').forEach(function (input) {
                mark(input.closest('table'), 'location-field');
            });
        }
        if (/\/rmas\/sa_descricao_tecnico\/pagina\.php$/.test(location.pathname)) {
            mark(document.body, 'technician-editor');
            var technicianOrder = document.querySelector('input[name="ordem"]');
            if (technicianOrder) {
                var technicianTable = technicianOrder.closest('table');
                mark(technicianTable, 'technician-fields');
                all('tr', technicianTable).forEach(function (row) {
                    if (!row.textContent.trim() && !row.querySelector('input,select,textarea,button,a')) mark(row, 'spacer');
                });
            }
        }
        // Paginacao original: conserva os onclick e todos os filtros dos destinos.
        all('td[onclick*="list.php"][onclick*="pagina="]').forEach(function (cell) {
            var pager = cell.closest('table');
            if (!pager || pager.hasAttribute('data-rma-pagination')) return;
            mark(pager, 'pagination');
            var panel = pager.parentElement.closest('table.p1');
            if (panel) mark(panel, 'pagination-panel');
            all('td', pager).forEach(function (item) {
                if (item.querySelector('strong') && !item.hasAttribute('onclick')) {
                    mark(item, 'page-current'); item.setAttribute('aria-current', 'page');
                }
            });
        });
        // Apenas identifica visualmente os comandos originais. Nao cria novos submits.
        all('input.botao, button.botao').forEach(function (button) {
            var value = (button.value || button.textContent || '').toLowerCase();
            if (/gravar|criar|inserir novo|nova marca|novo modelo/.test(value)) mark(button, 'primary');
        });
    }
    function start() {
        try { init(); }
        finally {
            // Revelar apenas depois de preparar o aspeto e de carregar os estilos.
            if (window.rmaLayoutBoot) window.rmaLayoutBoot.ready();
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
}());


/* A barra mantém as opções, a ordem, os destinos e os eventos fornecidos pelo servidor. */
(function () {
    'use strict';
    const paths = {
        overview: 'M3 4a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zM14 4a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1zM3 16a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zM14 13a1 1 0 0 1 1-1h5a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1h-5a1 1 0 0 1-1-1z',
        repair: 'M14 3a6 6 0 0 0-5.8 7.6l-5 5a3.1 3.1 0 0 0 4.4 4.4l5-5A6.2 6.2 0 0 0 20 7l-4 4-3.5-3.5 4-4A6 6 0 0 0 14 3ZM5.5 17.8h.1',
        customers: 'M2.5 20v-1a5 5 0 0 1 5-5H11a5 5 0 0 1 5 5v1M13 7a3.75 3.75 0 1 1-7.5 0A3.75 3.75 0 1 1 13 7ZM16.5 3.6a3.6 3.6 0 0 1 0 6.8M18 14a5 5 0 0 1 3.5 4.8V20',
        location: 'M19.5 10c0 5.3-7.5 11.5-7.5 11.5S4.5 15.3 4.5 10a7.5 7.5 0 1 1 15 0Zm-5 0a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Z',
        shop: 'M3 9l2-5h14l2 5v1a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0ZM9 10l.8-6M15 10l-.8-6M4.5 13v7.5h15V13M10 20v-4h4v4',
        status: 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-13.2.2 2.9 2.9 5.8-6',
        notes: 'M8 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 3h6a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1ZM8.5 12h7M8.5 16h4',
        device: 'M7.5 2.5h9a2 2 0 0 1 2 2v15a2 2 0 0 1-2 2h-9a2 2 0 0 1-2-2v-15a2 2 0 0 1 2-2Zm3.5 16h2M10.5 5h3',
        models: 'M12 2.5 22 8l-10 5.5L2 8ZM2 12.5 12 18l10-5.5M2 17l10 5.5L22 17',
        email: 'M4 5h16a1.5 1.5 0 0 1 1.5 1.5v11A1.5 1.5 0 0 1 20 19H4a1.5 1.5 0 0 1-1.5-1.5v-11A1.5 1.5 0 0 1 4 5ZM3 6l9 7 9-7',
        module: 'M4 4h16v16H4zM4 10h16M10 10v10',
        menu: 'M3.5 5.5h17M3.5 12h17M3.5 18.5h17',
        close: 'M6 6l12 12M6 18 18 6'
    };
    function drawing(name, viewBox = '0 0 24 24') {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'rma-side-' + name);
        svg.setAttribute('viewBox', viewBox);
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        return svg;
    }
    function line(svg, d) {
        const path = document.createElementNS(svg.namespaceURI, 'path');
        path.setAttribute('d', d);
        svg.append(path);
    }
    function icon(name) {
        const svg = drawing('icon');
        line(svg, paths[name] || paths.module);
        return svg;
    }
    function emblem() {
        const svg = drawing('emblem','0 0 44 48');
        line(svg, 'M19 1.8a6 6 0 0 1 6 0l15 8.6a6 6 0 0 1 3 5.2v16.8a6 6 0 0 1-3 5.2l-15 8.6a6 6 0 0 1-6 0L4 37.6a6 6 0 0 1-3-5.2V15.6a6 6 0 0 1 3-5.2Z');
        line(svg, 'M1 27.5 43 15.6v16.8a6 6 0 0 1-3 5.2l-15 8.6a6 6 0 0 1-6 0L4 37.6a6 6 0 0 1-3-5.2Z');
        line(svg, 'M14 17.5 18.5 14h8l3.5 3.5v4l-3.5 3H17l-3 3v6h16');
        return svg;
    }
    function init() {
        const nav = document.querySelector('body.rma-ui #navigation_horiz');
        const brand = nav?.querySelector('[data-rma-brand]');
        if (!brand || nav.hasAttribute('data-rma-sidebar')) return;
        const menu = document.querySelector('[data-rma-menu-toggle]');
        const links = Array.from(nav.querySelectorAll(':scope > ul > li > a'));
        if (!links.length) return;
        nav.setAttribute('data-rma-sidebar','');
        nav.setAttribute('role','navigation');
        nav.setAttribute('aria-label','Gestão de assistências');
        const signature = document.createElement('span');
        signature.className = 'rma-side-signature';
        signature.textContent = '2repair';
        const sub = document.createElement('small');
        sub.textContent = 'Gestão de assistências';
        signature.append(sub);
        brand.replaceChildren(emblem(), signature);
        const modules = new Map([
            ['index.php','overview'], ['rmas','repair'], ['sa_rmas','repair'], ['rmas_cliente','repair'],
            ['clientes','customers'], ['sa_clientes','customers'], ['users','customers'], ['messages','email'],
            ['emprestimos','device'], ['equip_substituicao','device'], ['localizacoes','location'],
            ['rma_lojas','shop'], ['sa_estados_rmas','status'], ['sa_descricao_tecnico','notes'],
            ['sa_marcas_modelos','models'], ['gerir_marcas','models'], ['gerir_modelos','models']
        ]);
        const settings = new Set(['location','shop','status','notes','models']);
        let lastGroup;
        for (const link of links) {
            const label = link.querySelector('[data-rma-nav-label]');
            if (!label || !label.textContent.trim()) continue;
            const path = new URL(link.href, location.href).pathname;
            const key = path.match(/^\/rmas\/([^/]*)/i)?.[1]?.toLowerCase();
            const type = modules.get(key === '' ? 'index.php' : key) || 'module';
            const group = settings.has(type) ? 'Configuração' : 'Operação';
            if (group !== lastGroup) link.parentElement.setAttribute('data-rma-nav-group', group);
            lastGroup = group;
            if (type === 'overview' && /^\/rmas\/(index\.php)?$/i.test(location.pathname)) {
                link.setAttribute('data-rma-current', '');
                link.setAttribute('aria-current', 'page');
            }
            if (type === 'notes' && /^descrição (de )?técnico$/i.test(label.textContent.trim())) {
                label.textContent = 'Descrições técnicas';
            }
            link.prepend(icon(type));
            link.setAttribute('data-rma-nav-item','');
        }
        if (!menu) return;
        // Em ecrãs pequenos, o botão original continua a gerir o estado e aria-expanded.
        const narrow = window.matchMedia('(max-width:800px)');
        const isOpen = () => menu.getAttribute('aria-expanded') === 'true';
        const shade = document.createElement('div');
        shade.className = 'rma-side-shade';
        shade.setAttribute('aria-hidden','true');
        document.body.append(shade);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'rma-side-close';
        close.setAttribute('aria-label', 'Fechar navegação');
        close.append(icon('close'));
        brand.append(close);
        menu.replaceChildren(icon('menu'));
        function dismiss() {
            if (narrow.matches && isOpen()) menu.click();
        }
        function sync() {
            const opened = narrow.matches && isOpen();
            nav.inert = narrow.matches && !opened;
            if (opened) close.focus({preventScroll:true});
            else if (narrow.matches && nav.contains(document.activeElement)) menu.focus({preventScroll:true});
        }
        close.addEventListener('click', dismiss);
        shade.addEventListener('click', dismiss);
        menu.addEventListener('click', () => {
            sync();
            if (narrow.matches && !isOpen()) menu.focus({preventScroll:true});
        });
        nav.addEventListener('keydown', e => {
            if (!narrow.matches || !isOpen()) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                dismiss();
            }
            if (e.key !== 'Tab') return;
            const items = Array.from(nav.querySelectorAll('button:not(:disabled),a[href]')).filter(el => el.tabIndex >= 0 && el.getClientRects().length);
            const first = items[0], last = items[items.length-1];
            if ((e.shiftKey && e.target === first) || (!e.shiftKey && e.target === last)) {
                e.preventDefault();
                (e.shiftKey ? last : first).focus();
            }
        });
        narrow.addEventListener('change', () => {
            if (!narrow.matches && isOpen()) menu.click();
            sync();
        });
        sync();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
}());

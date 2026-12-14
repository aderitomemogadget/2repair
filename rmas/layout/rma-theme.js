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

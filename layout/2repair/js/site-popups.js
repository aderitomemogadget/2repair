(function () {
    'use strict';
    var script = document.currentScript;
    if (!script || !window.fetch) return;
    var endpoint = script.getAttribute('data-popup-endpoint');
    if (!endpoint) return;
    function show(popup) {
        if (!popup || document.getElementById('site-notice-popup')) return;
        var key = '2repair-popup:' + popup.id + ':' + popup.version;
        try { if (!popup.test_mode && sessionStorage.getItem(key)) return; } catch (e) {}
        var previous = document.activeElement, overflow = document.body.style.overflow;
        var overlay = document.createElement('div'); overlay.id = 'site-notice-popup';
        var dialog = document.createElement('section'); dialog.className = 'site-notice-dialog';
        dialog.setAttribute('role', 'dialog'); dialog.setAttribute('aria-modal', 'true'); dialog.setAttribute('aria-labelledby', 'site-notice-title');
        var close = document.createElement('button'); close.type = 'button'; close.className = 'site-notice-close'; close.setAttribute('aria-label', 'Fechar aviso'); close.textContent = '×';
        dialog.appendChild(close);
        if (popup.test_mode) { var badge = document.createElement('span'); badge.className = 'site-notice-test'; badge.textContent = 'Modo teste'; dialog.appendChild(badge); }
        if (popup.image) { var img = document.createElement('img'); img.src = popup.image; img.alt = ''; img.className = 'site-notice-image'; dialog.appendChild(img); }
        var title = document.createElement('h2'); title.id = 'site-notice-title'; title.textContent = popup.title; dialog.appendChild(title);
        if (popup.text) { var text = document.createElement('p'); text.className = 'site-notice-text'; text.textContent = popup.text; dialog.appendChild(text); }
        overlay.appendChild(dialog);
        function dismiss() {
            try { if (!popup.test_mode) sessionStorage.setItem(key, '1'); } catch (e) {}
            overlay.remove(); document.body.style.overflow = overflow;
            document.removeEventListener('keydown', onKey);
            if (previous && document.contains(previous) && previous.focus) previous.focus();
        }
        function onKey(e) {
            if (e.key === 'Escape') { e.preventDefault(); dismiss(); }
            if (e.key === 'Tab') { e.preventDefault(); close.focus(); }
        }
        close.addEventListener('click', dismiss);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) dismiss(); });
        document.addEventListener('keydown', onKey);
        document.body.appendChild(overlay); document.body.style.overflow = 'hidden'; close.focus();
    }
    fetch(endpoint, {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'application/json'}})
        .then(function (response) { if (!response.ok) return null; return response.json(); })
        .then(function (data) { if (data) show(data.popup); })
        .catch(function () { /* A homepage continua acessivel se o servico falhar. */ });
}());

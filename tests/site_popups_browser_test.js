// Isolated browser behavior: no network requests or real customer sessions.
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
const source = fs.readFileSync(require('path').join(__dirname, '../layout/2repair/js/site-popups.js'), 'utf8');
async function visit(popup, storage) {
    function element(tag) {
        return {tag, children: [], style: {}, events: {}, appendChild(child) { this.children.push(child); },
            setAttribute() {}, addEventListener(name, fn) { this.events[name] = fn; }, focus() {}, remove() { this.removed = true; }};
    }
    const body = element('body');
    const doc = {body, currentScript: {getAttribute: () => '/popup'}, createElement: element,
        getElementById: () => null, addEventListener() {}, removeEventListener() {}, contains: () => false};
    const fetch = async () => ({ok: true, json: async () => ({popup})});
    vm.runInNewContext(source, {document: doc, window: {fetch}, fetch,
        sessionStorage: {getItem: key => storage[key], setItem: (key, value) => { storage[key] = value; }}});
    await new Promise(resolve => setImmediate(resolve));
    return body.children[0];
}
(async () => {
    for (const test_mode of [false, true]) {
        const popup = {id: 1, title: 'Aviso', text: 'Texto', image: '/image.png', test_mode, display_frequency: 'once_session'};
        const storage = {};
        assert(await visit(popup, storage), 'First visit displays');
        assert.strictEqual(await visit(popup, storage), undefined, 'Reload does not repeat, including test mode');
        popup.display_frequency = 'always';
        assert(await visit(popup, storage), 'Always ignores previous once-session marker');
        assert(await visit(popup, storage), 'Always repeats');
        popup.display_frequency = 'once_session';
        assert(await visit(popup, {}), 'New session displays');
        popup.id = 2;
        assert(await visit(popup, storage), 'Another popup has its own marker');
    }
    for (const presentation of ['standard', 'image_left', 'image_right']) {
        const overlay = await visit({id: 3, title: 'Title', text: 'Text', image: '/image.png', presentation}, {});
        const dialog = overlay.children[0];
        assert.strictEqual(dialog.className.includes('site-notice-' + presentation), presentation !== 'standard');
        dialog.children[0].events.click();
        assert(overlay.removed, 'Close button dismisses modal');
    }
    const noImage = await visit({id: 4, title: 'Text only', presentation: 'image_left'}, {});
    assert.strictEqual(noImage.children[0].className, 'site-notice-dialog', 'No empty image column');
    console.log('OK: frequency, test mode, session reset, per-popup markers, layouts and dismissal.');
})().catch(error => { console.error(error); process.exitCode = 1; });

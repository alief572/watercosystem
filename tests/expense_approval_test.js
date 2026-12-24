// Run: node tests/expense_approval_test.js; EXPENSE_TEST_DB=1 also parses native PHP-rendered scripts.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const {spawnSync} = require('node:child_process');
const source = fs.readFileSync('assets/js/expense_approval.js', 'utf8');

function fixture(mode = 'edit', standalone = false) {
    const requests = [], confirmations = [], notices = [], configs = [], reloads = [], pages = [];
    function node(tag, attrs = {}, value = '') { return {tag, attrs, value, children: [], values: {}, handlers: new Map(), bindings: 0}; }
    const form = node('form', {'data-expense-base': '/expense/', 'data-expense-mode': mode});
    const id = node('input', {name: 'id'}, '7'), version = node('input', {name: 'approval_version'}, 'version');
    const submit = node('button'), approve = node('button', {'data-expense-action': 'approve'}), reject = node('button', {'data-expense-action': 'reject'});
    form.children.push(id, version, submit, approve, reject);
    const list = node('div'), area = node('div'), table = node('table', {'data-url': '/expense/data_expense_approval'}), document = node('document');
    const info = {page: 0, start: 0, recordsDisplay: 10};
    const api = {ajax: {reload(callback, reset) { reloads.push(reset); callback(); }},
        page(value) { pages.push(value); return {draw(value) { pages.push(value); }}; }};
    api.page.info = () => info;
    class Collection {
        constructor(nodes) { this.nodes = nodes; this.length = nodes.length; nodes.forEach((n, i) => { this[i] = n; }); }
        attr(key) { return this[0] && this[0].attrs[key]; }
        data(key, value) {
            if (value === undefined) return this[0] && this[0].values[key];
            this.nodes.forEach(n => { n.values[key] = value; }); return this;
        }
        prop(key, value) { this.nodes.forEach(n => { n[key] = value; }); return this; }
        val() { return this[0] && this[0].value; }
        find(selector) {
            return new Collection(this.nodes.flatMap(n => n.children).filter(n => selector === ':submit,[data-expense-action],[data-expense-back]' ? n.tag === 'button'
                : n.attrs.name === (selector.match(/^\[name="(.+)"\]$/) || [])[1]));
        }
        on(event, selector, callback) {
            this.nodes.forEach(n => { n.bindings++; n.handlers.set(event + ':' + (typeof selector === 'string' ? selector : ''), callback || selector); }); return this;
        }
        empty() { this.nodes.forEach(n => { n.html = ''; }); return this; }
        html(value) { this.nodes.forEach(n => { n.html = value; }); return this; }
        text(value) { this.nodes.forEach(n => { n.text = value; }); return this; }
        hide() { this.nodes.forEach(n => { n.hidden = true; }); return this; }
        show() { this.nodes.forEach(n => { n.hidden = false; }); return this; }
        DataTable(config) { configs.push(config); return api; }
    }
    function $(value) {
        if (typeof value === 'function') { value(); return; }
        if (value === '#frm_data') return new Collection([form]);
        if (value === '#expense-approval-list') return new Collection(standalone ? [] : [list]);
        if (value === '#tbl_expense_approval') return new Collection(standalone ? [] : [table]);
        if (value === '#form-data') return new Collection([area]);
        return new Collection(value ? [value] : []);
    }
    $.ajax = options => requests.push(options);
    function swal(options, callback) { if (typeof callback === 'function') confirmations.push(callback); else notices.push(options); }
    swal.showInputError = message => notices.push(message); swal.close = () => {};
    const window = {location: {href: ''}};
    const context = {window, document, jQuery: $, swal, encodeURIComponent, FormData: class {
        constructor(form) { this.form = form; this.values = {}; }
        append(key, value) { this.values[key] = value; }
    }};
    vm.createContext(context); vm.runInContext(source, context);
    return {requests, confirmations, notices, configs, reloads, pages, info, form, submit, approve, reject, area, list, window,
        submitForm() { form.handlers.get('submit.expenseApproval:')({preventDefault() {}}); },
        action(action) { form.handlers.get('click.expenseApproval:[data-expense-action]').call(action === 'approve' ? approve : reject); },
        back() { form.handlers.get('click.expenseApproval:[data-expense-back]')(); },
        open(url) { document.handlers.get('click.expenseApproval:[data-expense-open]').call(node('a', {href: url}), {preventDefault() {}}); },
        reloadScript() { vm.runInContext(source, context); }};
}
const edit = fixture();
assert.equal(edit.configs[0].serverSide, true); assert.equal(edit.configs[0].ajax.type, 'POST');
assert.equal(edit.configs[0].columns.length, 7);
assert.equal(edit.configs[0].columns[0].orderable, false); assert.equal(edit.configs[0].columns[6].orderable, false);
assert.deepEqual(Array.from(edit.configs[0].lengthMenu), [10, 25, 50, 100]);
edit.submitForm(); edit.submitForm(); assert.equal(edit.confirmations.length, 1);
edit.confirmations.shift()(false); assert.equal(edit.submit.disabled, false);
edit.submitForm(); edit.confirmations.shift()(true); edit.submitForm(); assert.equal(edit.requests.length, 1);
assert.equal(edit.requests[0].url, '/expense/save_edit'); assert.equal(edit.requests[0].data.form, edit.form);
edit.requests[0].error(); assert.equal(edit.submit.disabled, false);
edit.submitForm(); edit.confirmations.shift()(true); edit.requests[1].success({save: false, pesan: 'Stale'});
assert.equal(edit.submit.disabled, false); assert.equal(edit.notices.at(-1), 'Proses gagal');
edit.info.page = 2; edit.info.start = 20; edit.info.recordsDisplay = 20;
edit.submitForm(); edit.confirmations.shift()(true); edit.requests[2].success({save: true});
assert.deepEqual(edit.reloads, [false]); assert.deepEqual(edit.pages, ['previous', 'page']); assert.equal(edit.area.hidden, true);
const approval = fixture('approval'); approval.submitForm(); assert.equal(approval.confirmations.length, 0);
approval.action('approve'); approval.action('approve'); assert.equal(approval.confirmations.length, 1);
approval.confirmations.shift()(true); assert.equal(approval.requests[0].url, '/expense/approve/7');
assert.equal(approval.requests[0].data.values.approval_version, 'version');
approval.requests[0].success({save: false, pesan: 'Changed'}); approval.action('reject');
const reason = approval.confirmations.shift();
reason('  '); reason('x'.repeat(101)); assert.equal(approval.requests.length, 1);
reason('  Reason  '); assert.equal(approval.requests.length, 2);
assert.equal(approval.requests[1].url, '/expense/reject'); assert.equal(approval.requests[1].data.values.reason, 'Reason');
assert.equal(approval.requests[1].data.values.table, 'tr_expense');
approval.requests[1].error(); approval.action('reject'); approval.confirmations.shift()(false); assert.equal(approval.reject.disabled, false);
const view = fixture('view'); view.submitForm(); assert.equal(view.requests.length, 0);
const bindings = view.form.bindings; view.reloadScript(); assert.equal(view.form.bindings, bindings); assert.equal(view.configs.length, 1);
const open = fixture(); open.open('/expense/approval/1'); open.open('/expense/approval/2');
open.requests[0].success('Stale'); assert.equal(open.area.html, '');
open.requests[1].success('Current'); assert.equal(open.area.html, 'Current');
open.open('/expense/approval/3'); open.back(); open.requests[2].success('Too late'); assert.equal(open.area.html, '');
open.open('/expense/approval/4'); open.requests[3].error(); assert.equal(open.list.hidden, false);
const single = fixture('view', true); single.back(); assert.equal(single.window.location.href, '/expense/list_expense_approval');
if (process.env.EXPENSE_TEST_DB === '1') {
    const run = spawnSync('tmp/stock-booking-runtime/php/php.exe', ['-d', 'extension_dir=tmp/stock-booking-runtime/php/ext', '-d', 'extension=mysqli', 'tests/expense_approval_test.php'],
        {encoding: 'utf8', env: {...process.env, EXPENSE_RENDER_JSON: '1'}});
    assert.equal(run.status, 0, run.stdout + run.stderr);
    const rendered = JSON.parse(run.stdout.split('\n').find(line => line.startsWith('RENDER_JSON:')).slice('RENDER_JSON:'.length));
    let scripts = 0;
    for (const html of rendered) for (const match of html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)) {
        if (match[1].trim()) { new vm.Script(match[1]); scripts++; }
    }
    assert.ok(scripts >= 3); console.log('PASS: native PHP-rendered inline scripts parse without browser');
}
console.log('PASS: seven-column server-side table, isolated handlers, stale AJAX responses, form versions, duplicate guard, reject validation, retry/cancel and page retention');

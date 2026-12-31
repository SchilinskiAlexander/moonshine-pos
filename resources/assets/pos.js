/* Kasse (moonshine-pos): Auswahl, Mengen, Entwurf, Vorschau, Senden. Ohne Framework, CSP-tauglich. */
(function () {
    'use strict';

    const data = JSON.parse(document.getElementById('pos-data').textContent);
    const t = data.texts;
    const form = document.getElementById('pos-form');
    const DRAFT_KEY = 'moonshine-pos-draft';

    const els = {
        cart: document.getElementById('cart'),
        cartSection: document.getElementById('cart-section'),
        barCount: document.getElementById('bar-count'),
        cartCount: document.getElementById('cart-count'),
        products: document.getElementById('products'),
        search: document.getElementById('search'),
        total: document.getElementById('total'),
        previewBtn: document.getElementById('preview-btn'),
        errors: document.getElementById('errors'),
        sheet: document.getElementById('sheet'),
        sheetBody: document.getElementById('sheet-body'),
        sheetErrors: document.getElementById('sheet-errors'),
        sendBtn: document.getElementById('send-btn'),
        backBtn: document.getElementById('back-btn'),
    };

    const batches = new Map(data.batches.map((b) => [b.id, b]));
    /** @type {Map<number, number>} Charge => Menge, in Reihenfolge der Auswahl */
    const cart = new Map();

    const euro = new Intl.NumberFormat(document.documentElement.lang || 'de-DE', { style: 'currency', currency: 'EUR' });
    const money = (cents) => euro.format(cents / 100);

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const meta = (b) => [b.variant, b.batch ? t.batch + ' ' + b.batch : null].filter(Boolean).join(' · ');

    const maxFor = (b) => (data.allowNegative ? 9999 : Math.max(0, b.stock));

    const svg = (d) => `<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="${d}"/></svg>`;
    const ICON_PLUS = svg('M12 5v14M5 12h14');
    const ICON_MINUS = svg('M5 12h14');

    function stockBadge(b) {
        const left = b.stock - (cart.get(b.id) || 0);
        const cls = left <= 0 ? 'empty' : (left <= data.lowStock ? 'low' : '');

        return `<span class="badge stock ${cls}">${esc(t.left.replace(':count', left))}</span>`;
    }

    function add(id, delta) {
        const b = batches.get(id);

        if (!b) return;

        const next = Math.min(maxFor(b), Math.max(0, (cart.get(id) || 0) + delta));

        if (next === 0) cart.delete(id);
        else cart.set(id, next);

        render();
    }

    function renderCart() {
        let html = '';
        let count = 0;

        cart.forEach((qty, id) => {
            const b = batches.get(id);
            count += qty;
            html += `
                <div class="cart-line">
                    <div>
                        <span class="name">${qty} × ${esc(b.name)}</span>
                        <span class="meta">${esc([meta(b), b.price_label + ' / ' + b.unit].filter(Boolean).join(' · '))}</span>
                    </div>
                    <span class="sum">${money(b.price * qty)}</span>
                </div>`;
        });

        els.cartSection.hidden = cart.size === 0;
        els.cart.innerHTML = html;
        els.cartCount.textContent = count ? t.items.replace(':count', count) : '';
        els.barCount.textContent = count ? t.total + ' · ' + t.items.replace(':count', count) : t.total;
    }

    function renderProducts() {
        // Fokus merken: Liste wird neu gezeichnet, Tastatur soll am selben Knopf bleiben.
        const active = document.activeElement;
        const focusKey = active && els.products.contains(active)
            ? (active.dataset.add ? 'add:' + active.dataset.add : 'step:' + active.dataset.id + ':' + active.dataset.step)
            : null;

        const q = els.search.value.trim().toLowerCase();
        let html = '';

        data.batches.forEach((b) => {
            const haystack = [b.name, b.sku, b.variant, b.batch].join(' ').toLowerCase();

            if (q && !q.split(/s+/).every((word) => haystack.includes(word))) return;

            const qty = cart.get(b.id) || 0;
            const soldOut = !data.allowNegative && b.stock - qty <= 0;
            const side = qty
                ? `<div class="stepper" role="group" aria-label="${esc(t.quantity)} ${esc(b.name)}">
                        <button type="button" data-step="-1" data-id="${b.id}" aria-label="${esc(qty === 1 ? t.remove : t.less)}">${ICON_MINUS}</button>
                        <output>${qty}</output>
                        <button type="button" data-step="1" data-id="${b.id}" aria-label="${esc(t.more)}" ${qty >= maxFor(b) ? 'disabled' : ''}>${ICON_PLUS}</button>
                    </div>`
                : `<span class="plus">${ICON_PLUS}</span>`;

            html += `
                <div class="product${qty ? ' is-selected' : ''}${soldOut && !qty ? ' is-out' : ''}">
                    <button type="button" class="product-add" data-add="${b.id}" aria-label="${esc(t.add.replace(':name', b.name))}" ${soldOut ? 'disabled' : ''}></button>
                    <div class="product-info">
                        <span class="name">${esc(b.name)}</span>
                        <span class="meta">${esc(meta(b) || b.sku)}</span>
                        <span class="facts"><span class="price">${esc(b.price_label)}</span>${stockBadge(b)}</span>
                    </div>
                    <div class="product-side">${side}</div>
                </div>`;
        });

        els.products.innerHTML = html || `<p class="cart-empty">${esc(t.no_match)}</p>`;

        if (focusKey) {
            const [kind, id, step] = focusKey.split(':');
            const target = kind === 'add'
                ? els.products.querySelector(`[data-add="${id}"]`)
                : els.products.querySelector(`[data-id="${id}"][data-step="${step}"]`) || els.products.querySelector(`[data-add="${id}"]`);
            target?.focus();
        }
    }

    function total() {
        let sum = 0;
        cart.forEach((qty, id) => { sum += batches.get(id).price * qty; });

        return sum;
    }

    function valid() {
        return cart.size > 0
            && form.email.checkValidity() && form.email.value.trim() !== ''
            && form.querySelector('input[name=payment_method]:checked') !== null;
    }

    function render() {
        renderCart();
        renderProducts();
        els.total.textContent = money(total());
        els.previewBtn.disabled = !valid();
        saveDraft();
    }

    function payload() {
        const lines = [];
        cart.forEach((quantity, batch_id) => lines.push({ batch_id, quantity }));

        return {
            first_name: form.first_name.value.trim(),
            last_name: form.last_name.value.trim(),
            email: form.email.value.trim(),
            payment_method: form.querySelector('input[name=payment_method]:checked')?.value || '',
            note: form.note.value.trim(),
            lines,
        };
    }

    function saveDraft() {
        try {
            localStorage.setItem(DRAFT_KEY, JSON.stringify(payload()));
        } catch (e) { /* privater Modus: ohne Entwurf weiter */ }
    }

    function loadDraft() {
        try {
            const draft = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');

            if (!draft) return;

            form.first_name.value = draft.first_name || '';
            form.last_name.value = draft.last_name || '';
            form.email.value = draft.email || '';
            form.note.value = draft.note || '';

            const method = form.querySelector(`input[name=payment_method][value="${CSS.escape(draft.payment_method || '')}"]`);
            if (method) method.checked = true;

            (draft.lines || []).forEach((l) => {
                const b = batches.get(l.batch_id);
                if (b) cart.set(b.id, Math.min(maxFor(b), l.quantity));
            });
        } catch (e) { /* defekter Entwurf: ignorieren */ }
    }

    function showErrors(target, errors) {
        const messages = Object.values(errors || {}).flat();
        target.innerHTML = messages.length
            ? `<div class="alert alert-error" role="alert"><ul>${messages.map((m) => `<li>${esc(m)}</li>`).join('')}</ul></div>`
            : '';
    }

    async function post(url) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': data.csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload()),
        });

        if (response.status === 419 || response.status === 401) {
            throw { errors: { session: [t.session_expired] } };
        }

        const json = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw { errors: json.errors || { server: [json.message || t.server_error] } };
        }

        return json;
    }

    function busy(button, on, label) {
        button.disabled = on;
        button.innerHTML = on ? `<span class="spinner" aria-hidden="true"></span>${esc(label)}` : esc(label);
    }

    async function openPreview() {
        if (!valid()) return;

        showErrors(els.errors, null);
        busy(els.previewBtn, true, t.preview);

        try {
            const p = await post(data.urls.preview);
            const taxes = p.small_business
                ? `<tr class="tax"><td colspan="2">${esc(t.small_business)}</td></tr>`
                : p.taxes.map((x) => `<tr class="tax"><td>${esc(t.incl_tax.replace(':rate', x.rate))}</td><td>${esc(x.amount)}</td></tr>`).join('');

            els.sheetBody.innerHTML = `
                <h2 id="sheet-title">${esc(t.preview_title)}</h2>
                <div class="recipient">
                    ${p.customer ? `<strong>${esc(p.customer)}</strong>` : ''}
                    <span>${esc(p.email)}</span>
                </div>
                <table class="summary">
                    <tbody>
                        ${p.lines.map((l) => `
                            <tr>
                                <td><span class="line-name">${esc(l.quantity)} × ${esc(l.name)}</span>
                                    <span class="meta">${esc([l.variant, l.batch ? t.batch + ' ' + l.batch : null].filter(Boolean).join(' · '))}</span>
                                    <span class="meta">${esc(l.unit_price)} / ${esc(l.unit)}</span>
                                </td>
                                <td>${esc(l.total)}</td>
                            </tr>`).join('')}
                    </tbody>
                    <tfoot>
                        <tr class="grand"><td>${esc(t.total)}</td><td>${esc(p.total)}</td></tr>
                        ${taxes}
                        <tr class="tax"><td colspan="2">${esc(t.paid_with.replace(':method', p.payment))}</td></tr>
                    </tfoot>
                </table>`;

            showErrors(els.sheetErrors, null);
            els.sheet.hidden = false;
            els.sendBtn.focus();
        } catch (e) {
            showErrors(els.errors, e.errors);
            els.errors.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } finally {
            busy(els.previewBtn, false, t.preview);
            els.previewBtn.disabled = !valid();
        }
    }

    async function send() {
        busy(els.sendBtn, true, t.sending);
        els.backBtn.disabled = true;

        try {
            const result = await post(data.urls.store);
            try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* egal */ }
            window.location.href = result.redirect;
        } catch (e) {
            showErrors(els.sheetErrors, e.errors);
            busy(els.sendBtn, false, t.send);
            els.backBtn.disabled = false;
        }
    }

    function closeSheet() {
        els.sheet.hidden = true;
        els.previewBtn.focus();
    }

    // Ereignisse
    els.products.addEventListener('click', (e) => {
        const step = e.target.closest('[data-step]');
        if (step) return add(Number(step.dataset.id), Number(step.dataset.step));
        const button = e.target.closest('[data-add]');
        if (button) add(Number(button.dataset.add), 1);
    });

    els.search.addEventListener('input', renderProducts);
    form.addEventListener('input', () => { els.previewBtn.disabled = !valid(); saveDraft(); });
    form.addEventListener('change', () => { els.previewBtn.disabled = !valid(); saveDraft(); });
    form.addEventListener('submit', (e) => { e.preventDefault(); openPreview(); });
    els.previewBtn.addEventListener('click', openPreview);
    els.sendBtn.addEventListener('click', send);
    els.backBtn.addEventListener('click', closeSheet);
    els.sheet.addEventListener('click', (e) => { if (e.target === els.sheet && !els.sendBtn.disabled) closeSheet(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !els.sheet.hidden && !els.sendBtn.disabled) closeSheet(); });

    document.getElementById('reset-btn')?.addEventListener('click', () => {
        if (!window.confirm(t.reset_confirm)) return;
        cart.clear();
        form.reset();
        try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* egal */ }
        render();
    });

    loadDraft();
    render();
})();

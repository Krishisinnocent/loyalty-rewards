'use strict';

// Browser storage can be unavailable (private mode), so every use is guarded.
const store = {
    get(key) { try { return sessionStorage.getItem(key); } catch { return null; } },
    set(key, value) { try { sessionStorage.setItem(key, value); } catch { /* ignore */ } },
    remove(key) { try { sessionStorage.removeItem(key); } catch { /* ignore */ } },
};

const formatCode = (text) =>
    (text.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 12).match(/.{1,4}/g) || []).join('-');

// A scanned QR code opens /claim#code=XXXX. The part after "#" stays in the
// browser. Remember it so it survives the sign-in page.
const scanned = new URLSearchParams(location.hash.slice(1)).get('code');
if (scanned) {
    store.set('boxCode', formatCode(scanned));
    history.replaceState(null, '', location.pathname + location.search);
}

const claimInput = document.querySelector('#code[data-code]');
if (claimInput) {
    const waiting = store.get('boxCode');
    if (waiting) {
        claimInput.value = waiting;
        store.remove('boxCode');
        claimInput.focus();
    }
}

// Add hyphens while typing, keeping the cursor where the user left it.
document.querySelectorAll('input[data-code]').forEach((input) => {
    input.addEventListener('input', () => {
        const before = input.value.slice(0, input.selectionStart).replace(/[^A-Za-z0-9]/g, '').length;
        input.value = formatCode(input.value);
        const caret = before + Math.max(0, Math.ceil(before / 4) - 1);
        input.setSelectionRange(caret, caret);
    });
});

// Confirm risky actions, then stop double submissions.
document.addEventListener('submit', (event) => {
    const form = event.target;
    const button = event.submitter;
    const risky = form.dataset.confirm && !(button && button.value === 'fulfil');
    if (risky && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    // Disable after the browser has collected the form data.
    setTimeout(() => form.querySelectorAll('button').forEach((b) => { b.disabled = true; b.dataset.busy = '1'; }), 0);
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[data-busy]').forEach((b) => { b.disabled = false; delete b.dataset.busy; });
});

// Label table cells with their column name for the stacked phone layout.
document.querySelectorAll('main table').forEach((table) => {
    const headings = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach((row) => {
        [...row.cells].forEach((cell, index) => { cell.dataset.label = headings[index] || ''; });
    });
    table.classList.add('stack-rows');
});

// On narrow screens, start the chart at today and show the current menu item.
document.querySelectorAll('[data-chart] .scroll').forEach((box) => { box.scrollLeft = box.scrollWidth; });
const menu = document.querySelector('.sidebar nav');
const currentLink = menu?.querySelector('[aria-current]');
if (currentLink) menu.scrollLeft = currentLink.offsetLeft - menu.offsetLeft - 16;

// Chart tooltip, for mouse and keyboard.
document.querySelectorAll('[data-chart]').forEach((chart) => {
    const tip = chart.querySelector('.tip');
    chart.querySelectorAll('.column').forEach((column) => {
        const show = () => {
            const target = column.querySelector('.bar') || column.querySelector('.hit');
            const box = column.querySelector('.hit').getBoundingClientRect();
            const top = (column.querySelector('.bar') ? target.getBoundingClientRect().top : box.bottom) - 20;
            const origin = chart.getBoundingClientRect();
            tip.textContent = column.dataset.tip;
            tip.hidden = false;
            const half = tip.offsetWidth / 2;
            const centre = box.left + box.width / 2 - origin.left;
            tip.style.left = `${Math.min(Math.max(centre, half), origin.width - half)}px`;
            tip.style.top = `${Math.max(top - origin.top, tip.offsetHeight)}px`;
        };
        const hide = () => { tip.hidden = true; };
        column.addEventListener('mouseenter', show);
        column.addEventListener('focus', show);
        column.addEventListener('mouseleave', hide);
        column.addEventListener('blur', hide);
    });
});

// Printable labels: draw each QR code as SVG.
document.querySelectorAll('[data-qr]').forEach((holder) => {
    if (typeof qrcode !== 'function') return;
    const qr = qrcode(0, 'M');
    qr.addData(holder.dataset.qr);
    qr.make();
    const size = qr.getModuleCount();
    let squares = '';
    for (let row = 0; row < size; row++) {
        for (let col = 0; col < size; col++) {
            if (qr.isDark(row, col)) squares += `M${col + 4} ${row + 4}h1v1h-1z`;
        }
    }
    holder.innerHTML = `<svg viewBox="0 0 ${size + 8} ${size + 8}" shape-rendering="crispEdges" role="img" aria-label="QR code"><path d="${squares}"/></svg>`;
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

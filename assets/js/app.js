'use strict';
const App = (() => {
  const meta = n => document.querySelector(`meta[name="${n}"]`)?.content ?? '';
  const base = meta('base-url');
  const $ = (s, el = document) => el.querySelector(s);
  const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = v => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }) + ' ' + meta('currency');
  const date = v => {
    if (!v) return '—';
    const [y, m, d] = String(v).slice(0, 10).split('-');
    return `${d} ${['ဇန်', 'ဖေ', 'မတ်', 'ဧပြီ', 'မေ', 'ဇွန်', 'ဇူ', 'ဩဂုတ်', 'စက်', 'အောက်', 'နို', 'ဒီ'][m - 1]} ${y}`;
  };
  const today = () => { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
  const statusText = s => ({ Pending: 'စောင့်ဆိုင်းဆဲ', 'In Progress': 'ပြေးဆွဲနေဆဲ', Success: 'အောင်မြင်ပြီး', Cancelled: 'ပယ်ဖျက်ပြီး', Active: 'အသုံးပြုနေသည်', Deactivated: 'ပိတ်ထားသည်' }[s] || s);
    const badge = s => `<span class="badge ${esc(s.toLowerCase().replace(' ', '-'))}">${esc(statusText(s))}</span>`;
  const icons = () => window.lucide && window.lucide.createIcons();
  const key = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
  const html = (el, markup) => { el.innerHTML = markup; icons(); };
  const loading = el => { el.innerHTML = '<div class="loading" role="status" aria-label="ဖွင့်နေသည်"></div>'; };
  const empty = text => `<div class="empty">${esc(text)}</div>`;

  async function api(path, { params, body } = {}) {
    const query = params ? '?' + new URLSearchParams(params) : '';
    let res, data;
    try {
      res = await fetch(`${base}/api/${path}${query}`, {
        method: body ? 'POST' : 'GET',
        credentials: 'same-origin',
        headers: body ? { 'Content-Type': 'application/json', 'X-CSRF-Token': meta('csrf-token') } : {},
        body: body ? JSON.stringify(body) : undefined,
      });
      data = await res.json();
    } catch {
      throw new Error('ဆာဗာသို့ ချိတ်ဆက်၍ မရပါ။ အင်တာနက်ချိတ်ဆက်မှုကို စစ်ဆေးပြီး ထပ်မံကြိုးစားပါ။');
    }
    if (!data.ok) {
      if (res.status === 401 && data.login) location.href = data.login;
      throw new Error(data.error || 'တောင်းဆိုမှု မအောင်မြင်ပါ။');
    }
    return data;
  }

  function toast(message, isError = false) {
    const t = document.createElement('div');
    t.className = 'toast' + (isError ? ' error' : '');
    t.textContent = message;
    $('#toasts').append(t);
    setTimeout(() => t.remove(), isError ? 6000 : 3500);
  }
  // Shows a message after the next page load
  const flash = message => { try { sessionStorage.setItem('flash', message); } catch { /* optional */ } };

  /** Modal dialog. onConfirm receives the form values; throwing keeps the dialog open with the error. */
  function dialog({ title, body = '', confirm = 'အတည်ပြုရန်', cancel = 'နောက်သို့ပြန်ရန်', tone = 'primary', onConfirm }) {
    const d = document.createElement('dialog');
    d.innerHTML = `<form novalidate><h2>${esc(title)}</h2>${body}<p class="alert" data-error hidden></p>
      <div class="dialog-actions"><button type="button" class="btn ghost" data-close>${esc(cancel)}</button>
      <button class="btn ${tone}">${esc(confirm)}</button></div></form>`;
    document.body.append(d);
    d.addEventListener('close', () => d.remove());
    $('[data-close]', d).onclick = () => d.close();
    submit($('form', d), async values => { await onConfirm(values); d.close(); });
    d.showModal();
    // Focus "Go Back" on pure confirmations so an accidental Enter does nothing
    ($('input:not([readonly]),select,textarea', d) || $('[data-close]', d)).focus();
    icons();
    return d;
  }

  /** Validates, blocks double submission and shows errors inside the form. */
  function submit(form, handler) {
    let busy = false;
    form.addEventListener('submit', async ev => {
      ev.preventDefault();
      if (busy || !form.reportValidity()) return;
      busy = true;
      const buttons = form.querySelectorAll('button');
      const error = $('[data-error]', form);
      buttons.forEach(b => b.disabled = true);
      if (error) error.hidden = true;
      try {
        await handler(Object.fromEntries(new FormData(form)));
      } catch (e) {
        if (error) { error.textContent = e.message; error.hidden = false; error.scrollIntoView({ block: 'nearest' }); }
        else toast(e.message, true);
      } finally {
        busy = false;
        buttons.forEach(b => b.disabled = false);
      }
    });
  }

  /** Loads data into a container with spinner, error state and retry. Ignores out-of-date responses. */
  function loader(el, fetcher, render) {
    let seq = 0;
    return async function load(quiet = false) {
      const mine = ++seq;
      if (!quiet) loading(el);
      try {
        const data = await fetcher();
        if (mine !== seq) return;
        render(data);
        icons();
      } catch (e) {
        if (mine !== seq) return;
        html(el, `<div class="empty"><p>${esc(e.message)}</p><button type="button" class="btn primary">ထပ်မံကြိုးစားရန်</button></div>`);
        $('button', el).onclick = () => load();
      }
    };
  }

  /** Wires a filter form and pager to a list endpoint. */
  function list({ el, form, pager, path, render }) {
    let page = 1, timer;
    const values = () => Object.fromEntries([...new FormData(form)].filter(([, v]) => v !== ''));
    const load = loader(el, () => api(path, { params: { ...values(), page } }), data => {
      render(data);
      if (!pager) return;
      pager.innerHTML = data.pages > 1 ? `<div class="pager"><button type="button" class="btn ghost" data-go="-1" ${data.page <= 1 ? 'disabled' : ''}>ယခင်</button>
        <span class="muted">စာမျက်နှာ ${data.page} / ${data.pages} (စုစုပေါင်း ${data.total})</span>
        <button type="button" class="btn ghost" data-go="1" ${data.page >= data.pages ? 'disabled' : ''}>နောက်တစ်ခု</button></div>` : '';
      pager.querySelectorAll('[data-go]').forEach(b => b.onclick = () => { page = data.page + Number(b.dataset.go); load(); scrollTo(0, 0); });
    });
    const changed = () => { clearTimeout(timer); timer = setTimeout(() => { page = 1; load(); }, 350); };
    form.addEventListener('input', changed);
    form.addEventListener('reset', () => setTimeout(changed));
    form.addEventListener('submit', e => e.preventDefault());
    load();
    return load;
  }

  /** columns: [[label, row => html, isNumber]] */
  const table = (columns, rows, emptyText = 'မှတ်တမ်း မတွေ့ပါ။') => rows.length
    ? `<div class="table-wrap"><table><thead><tr>${columns.map(c => `<th${c[2] ? ' class="num"' : ''}>${esc(c[0])}</th>`).join('')}</tr></thead>
       <tbody>${rows.map(r => `<tr>${columns.map(c => `<td data-label="${esc(c[0])}"${c[2] ? ' class="num"' : ''}>${c[1](r)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`
    : empty(emptyText);

  // Expense categories: Driver enters the first group, Admin the second (keep in sync with includes/trips.php)
  const CATS = {
    Driver: [['toll', 'လမ်းကြေး'], ['food', 'စားစရိတ်'], ['fuel', 'ဆီ'], ['repair', 'ကားပြင်ဆင်စရိတ်'], ['labor', 'အလုပ်သမားခ'], ['other', 'အခြား']],
    Admin: [['driver', 'ယာဉ်မောင်း'], ['helper', 'စပယ်ယာ'], ['loading', 'ကုန်တင်ကုန်ချ']],
  };
  const catLabel = k => [...CATS.Driver, ...CATS.Admin].find(c => c[0] === k)?.[1] || k || '—';

  const row = (label, value, cls = '') => `<div${cls ? ` class="${cls}"` : ''}><dt>${label}</dt><dd>${value}</dd></div>`;
  const carText = t => t.CarNumber ? esc(t.CarNumber) + (t.CarType ? ` · ${esc(t.CarType)}` : '') : '—';

  /** admin = true shows money (price, expenses, net) and the driver; the driver view never sees the price. */
  const tripDetails = (t, admin = false) => `<dl class="card details">
    ${row('ခရီးစဉ်အမှတ်', esc(t.TripCode))}
    ${row('အခြေအနေ', badge(t.Status))}
    ${t.Location ? row('Location', esc(t.Location)) : ''}
    ${row('ပို့ဆောင်ရမည့်နေရာ', esc(t.Start))}
    ${row('သယ်ယူရမည့်နေရာ', esc(t.End))}
    ${row('ဖုန်းနံပါတ်', esc(t.PhoneNumber || '—'))}
    ${row('ရက်စွဲ', date(t.StartDate))}
    ${row('အချိန်', esc(t.StartTime || '—'))}
    ${t.EndDate ? row('ပြီးဆုံးရက်', date(t.EndDate)) : ''}
    ${t.Description ? row('အကြောင်းအရာ', esc(t.Description)) : ''}
    ${row('ကား', carText(t))}
    ${admin ? row('ယာဉ်မောင်း', t.DriverName ? esc(t.DriverName) : '—') : ''}
    ${t.CancelReason ? row('ပယ်ဖျက်ရသည့် အကြောင်းရင်း', esc(t.CancelReason)) : ''}
    ${admin
      ? row('ပမာဏ', money(t.Amount))
        + row('ယာဉ်မောင်းထည့်သော ကုန်ကျစရိတ်', money(t.DriverExpense))
        + row('စီမံခန့်ခွဲသူ ထည့်သော ကုန်ကျစရိတ်', money(t.AdminExpense))
        + row('ကုန်ကျစရိတ် စုစုပေါင်း', money(t.TotalExpense))
        + row('အသားတင်', money(t.Total), 'total') .replace('<dd>', `<dd class="${Number(t.Total) < 0 ? 'neg' : ''}">`)
      : row('ကျွန်ုပ်ထည့်သော ကုန်ကျစရိတ်', money(t.MyExpense))}</dl>`;

  /** Category + reason + amount. source decides the category list (Driver or Admin). */
  const expenseFields = (c = {}, source = 'Driver') => `<label>အမျိုးအစား<select name="category" required>
      <option value="">ရွေးချယ်ပါ</option>${CATS[source].map(([k, l]) => `<option value="${k}"${c.Category === k ? ' selected' : ''}>${l}</option>`).join('')}</select></label>
    <label>အကြောင်းအရင်း<input name="reason" maxlength="150" value="${esc(c.Title)}" placeholder="ဥပမာ - ရန်ကုန်-မန္တလေး လမ်းကြေး"></label>
    <label>ပမာဏ (${esc(meta('currency'))})<input name="amount" required inputmode="decimal" pattern="[0-9,]+(\\.[0-9]{1,2})?" value="${c.MinusAmount !== undefined ? esc(Number(c.MinusAmount)) : ''}"></label>`;

  document.addEventListener('DOMContentLoaded', () => {
    icons();
    try {
      const m = sessionStorage.getItem('flash');
      if (m) { sessionStorage.removeItem('flash'); toast(m); }
    } catch { /* optional */ }

    document.querySelectorAll('[data-logout]').forEach(b => b.addEventListener('click', () => dialog({
      title: 'အကောင့်ထွက်မှာ သေချာပါသလား။', confirm: 'အကောင့်ထွက်ရန်', tone: 'danger',
      onConfirm: async () => { location.href = (await api('auth/logout.php', { body: {} })).redirect; },
    })));

    // Mobile admin navigation: open/close the More menu.
    const moreToggle = $('.nav-more-toggle');
    const morePanel = $('#adminMoreMenu');
    if (moreToggle && morePanel) {
      const closeMore = () => {
        morePanel.hidden = true;
        moreToggle.setAttribute('aria-expanded', 'false');
      };
      moreToggle.addEventListener('click', ev => {
        ev.preventDefault();
        ev.stopPropagation();
        const willOpen = moreToggle.getAttribute('aria-expanded') !== 'true';
        morePanel.hidden = !willOpen;
        moreToggle.setAttribute('aria-expanded', String(willOpen));
      });
      morePanel.addEventListener('click', ev => {
        if (ev.target.closest('a')) closeMore();
      });
      document.addEventListener('click', ev => {
        if (!morePanel.hidden && !morePanel.contains(ev.target) && !moreToggle.contains(ev.target)) closeMore();
      });
      document.addEventListener('keydown', ev => {
        if (ev.key === 'Escape' && !morePanel.hidden) {
          closeMore();
          moreToggle.focus();
        }
      });
    }

    const login = $('#loginForm');
    if (login) submit(login, async v => { location.href = (await api('auth/login.php', { body: v })).redirect; });

    const pw = $('#passwordForm');
    if (pw) submit(pw, async v => { const r = await api('auth/change-password.php', { body: v }); pw.reset(); toast(r.message); });
  });

  return { $, esc, money, date, today, badge, icons, key, html, empty, api, toast, flash, dialog, submit, loader, list, table, tripDetails, expenseFields, catLabel, carText, base };
})();

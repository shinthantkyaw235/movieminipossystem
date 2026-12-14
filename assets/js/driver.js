'use strict';

/*
 * Driver app: sees only the trips Admin assigned to them.
 * Can record / edit / delete their own trip expenses, then mark the trip done or cancelled.
 */
document.addEventListener('DOMContentLoaded', () => {
  const { $, esc, money, date, badge, key, html, empty, api, toast, dialog, submit, loader, list, tripDetails, expenseFields, catLabel, carText, base } = App;
  const page = document.body.dataset.page;

  const tripCard = t => `
    <a class="card trip${t.Status === 'In Progress' ? ' live' : ''}" href="${esc(base)}/driver/trip-details.php?id=${Number(t.TripID)}">
      <header><strong>${esc(t.TripCode)}</strong>${badge(t.Status)}</header>
      <div class="route">${esc(t.Start)} <i data-lucide="arrow-right"></i> ${esc(t.End)}</div>
      ${t.Location ? `<div class="meta"><span>${esc(t.Location)}</span></div>` : ''}
      ${Number(t.IsCurrentDriver) === 0 ? '<div class="note">ဤခရီးစဉ်ကို အခြားယာဉ်မောင်းထံ လွှဲပြောင်းထားပြီး မှတ်တမ်းအဖြစ်သာ ကြည့်နိုင်ပါသည်။</div>' : ''}
      <div class="meta"><span>${carText(t)}</span><span>${date(t.StartDate)}</span></div>
      <div class="meta"><span>ကျွန်ုပ်ထည့်သော ကုန်ကျစရိတ် <b>${money(t.MyExpense)}</b></span></div>
    </a>`;

  // ===== Dashboard =====
  if ($('#activeTrips')) {
    loader($('#activeTrips'), () => api('driver/dashboard.php'), d => {
      html($('#activeTrips'), d.active.length ? d.active.map(tripCard).join('') : empty('လက်ရှိ သွားရမည့် ခရီးစဉ် မရှိသေးပါ။'));
      const s = d.stats;
      html($('#stats'), [
        ['ခရီးစဉ် စုစုပေါင်း', s.TotalTrips, '', 'truck'],
        ['ပြေးဆွဲနေဆဲ', s.InProgressTrips, 'In Progress', 'navigation'],
        ['အောင်မြင်ပြီး', s.SuccessTrips, 'Success', 'circle-check'],
        ['ပယ်ဖျက်ပြီး', s.CancelledTrips, 'ပယ်ဖျက်ပြီး', 'circle-x'],
      ].map(([l, n, f, i], x) => `<a class="stat${x === 0 ? ' wide' : ''}" href="${esc(base)}/driver/my-trips.php?status=${encodeURIComponent(f)}">
          <span><i data-lucide="${i}"></i>${l}</span><strong>${n}</strong></a>`).join(''));
    })();
  }

  // ===== My trips (assigned trips only) =====
  if (page === 'my-trips' && $('#trips')) {
    const form = $('#filters'), chips = $('#chips');
    const select = status => {
      form.elements.status.value = status;
      chips.querySelectorAll('button').forEach(b => b.classList.toggle('active', b.dataset.status === status));
    };
    select(new URLSearchParams(location.search).get('status') || '');
    list({ el: $('#trips'), form, pager: $('#pager'), path: 'driver/trips.php',
      render: d => html($('#trips'), d.rows.length ? d.rows.map(tripCard).join('') : empty('ခရီးစဉ် မတွေ့ပါ။')) });
    chips.addEventListener('click', e => {
      const b = e.target.closest('button');
      if (!b) return;
      select(b.dataset.status);
      form.dispatchEvent(new Event('input'));
    });
    form.addEventListener('reset', () => select(''));
  }

  // ===== Trip details =====
  const box = $('#trip');
  if (box) {
    const id = new URLSearchParams(location.search).get('id') || '';
    const load = loader(box, () => api('driver/trip.php', { params: { id } }), d => render(d.trip));
    const act = async (path, body) => {
      try { toast((await api(path, { body })).message); } finally { load(true); }
    };

    function render(t) {
      const running = t.Status === 'In Progress' && Number(t.IsCurrentDriver) === 1;
      html(box, `
        <h1>ခရီးစဉ် အသေးစိတ်</h1>
        ${running ? '<button type="button" class="btn primary block big trip-main-action" id="addExpense"><i data-lucide="plus"></i>ကုန်ကျစရိတ် ထည့်ရန်</button>' : ''}
        ${tripDetails(t)}
        <h2>ကျွန်ုပ်၏ ကုန်ကျစရိတ် (${t.expenses.length})</h2>
        <div class="card expense-list">
          ${t.expenses.length ? t.expenses.map(c => `
            <div class="expense">
              <div class="expense-info">
                <strong>${esc(catLabel(c.Category))}</strong>${c.Title ? ` · ${esc(c.Title)}` : ''}
                <small>${esc(c.CreatedAt)}</small>
              </div>
              <div class="expense-actions">
                <strong>- ${money(c.MinusAmount)}</strong>
                ${running ? `<button type="button" class="btn ghost small" data-exp="edit" data-id="${Number(c.ID)}">ပြင်ဆင်ရန်</button>
                  <button type="button" class="btn danger small" data-exp="delete" data-id="${Number(c.ID)}">ဖျက်ရန်</button>` : ''}
              </div>
            </div>`).join('') : '<div class="muted center">ကုန်ကျစရိတ် မရှိသေးပါ။</div>'}
        </div>
        ${running ? `<div class="card finish-card">
            <h2>ခရီးစဉ် အဆုံးသတ်ရန်</h2>
            <button type="button" class="btn success block big finish-action" data-do="complete"><i data-lucide="circle-check"></i>ပြီးဆုံးပါပြီ</button>
            <button type="button" class="btn danger block finish-action" data-do="cancel"><i data-lucide="circle-x"></i>ပယ်ဖျက်ရန်</button>
          </div>` : `<p class="note">${Number(t.IsCurrentDriver) === 0 ? 'ဤခရီးစဉ်ကို အခြားယာဉ်မောင်းထံ လွှဲပြောင်းထားပြီး မှတ်တမ်းအဖြစ်သာ ကြည့်နိုင်ပါသည်။' : 'ဤခရီးစဉ် အဆုံးသတ်ပြီးပါပြီ။ ပြင်ဆင်ခြင်း မလုပ်နိုင်တော့ပါ။ ပြင်လိုပါက စီမံခန့်ခွဲသူ ကို ဆက်သွယ်ပါ။'}</p>`}`);

      box.querySelectorAll('[data-exp]').forEach(button => button.addEventListener('click', () => {
        const e = t.expenses.find(c => Number(c.ID) === Number(button.dataset.id));
        if (!e || !running) return;
        if (button.dataset.exp === 'edit') {
          dialog({ title: 'ကုန်ကျစရိတ် ပြင်ဆင်ရန်', body: expenseFields(e, 'Driver'), confirm: 'သိမ်းဆည်းရန်',
            onConfirm: v => act('driver/expenses.php', { ...v, action: 'update', id: e.ID }) });
        } else {
          dialog({ title: 'ကုန်ကျစရိတ် ဖျက်မှာ သေချာပါသလား။', tone: 'danger', confirm: 'ဖျက်ရန်',
            body: `<p>${esc(catLabel(e.Category))}${e.Title ? ' · ' + esc(e.Title) : ''}: ${money(e.MinusAmount)}</p><p class="note">ပြန်ပြင်၍ မရပါ။</p>`,
            onConfirm: () => act('driver/expenses.php', { action: 'delete', id: e.ID }) });
        }
      }));

      $('#addExpense', box)?.addEventListener('click', () => {
        const requestKey = key();
        dialog({ title: 'ကုန်ကျစရိတ် ထည့်ရန်', body: expenseFields({}, 'Driver'), confirm: 'သိမ်းဆည်းရန်',
          onConfirm: v => act('driver/add-expense.php', { ...v, trip_id: t.TripID, request_key: requestKey }) });
      });

      box.querySelectorAll('[data-do]').forEach(button => button.addEventListener('click', () => {
        if (button.dataset.do === 'complete') {
          dialog({ title: 'ခရီးစဉ် ပြီးဆုံးပါပြီလား။', tone: 'success', confirm: 'ပြီးဆုံးပါပြီ',
            body: `<p><strong>${esc(t.TripCode)}</strong> · ${esc(t.Start)} → ${esc(t.End)}</p>
              <p class="note">ပြီးဆုံးကြောင်း မှတ်ပြီးပါက ကုန်ကျစရိတ်များကို ထပ်မံပြင်ဆင်၍ မရတော့ပါ။</p>`,
            onConfirm: () => act('driver/complete-trip.php', { trip_id: t.TripID }) });
        } else {
          dialog({ title: 'ခရီးစဉ်ကို ပယ်ဖျက်ရန် သေချာပါသလား။', tone: 'danger', confirm: 'ပယ်ဖျက်မည်',
            body: '<label>အကြောင်းရင်း (မဖြည့်လည်းရ)<input name="note" maxlength="200"></label>',
            onConfirm: v => act('driver/cancel-trip.php', { trip_id: t.TripID, note: v.note || '' }) });
        }
      }));
    }
    load();
  }
});

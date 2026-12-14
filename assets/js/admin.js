'use strict';
document.addEventListener('DOMContentLoaded', () => {
  const { $, esc, money, date, today, badge, key, html, api, toast, dialog, submit, loader, list, table, tripDetails, expenseFields, catLabel, carText, base } = App;
  const page = document.body.dataset.page;
  const tripLink = (id, code) => `<a href="${esc(base)}/admin/trip-details.php?id=${Number(id)}"><strong>${esc(code)}</strong></a>`;
  const tripColumns = [
    ['ခရီးစဉ်အမှတ်', t => tripLink(t.TripID, t.TripCode)],
    ['ခရီးစဉ်', t => `<strong>ပို့ဆောင်ရန်:</strong> ${esc(t.Start)}<br><strong>သယ်ယူရန်:</strong> ${esc(t.End)}${t.PhoneNumber ? `<br><small class="muted">ဖုန်း: ${esc(t.PhoneNumber)}</small>` : ''}${t.Location ? `<br><small class="muted">${esc(t.Location)}</small>` : ''}`],
    ['ရက်စွဲ / အချိန်', t => `${date(t.StartDate)}${t.StartTime ? `<br><small class="muted">${esc(t.StartTime)}</small>` : ''}`],
    ['ကား', t => t.CarNumber ? carText(t) : '<span class="muted">မသတ်မှတ်ရသေး</span>'],
    ['ယာဉ်မောင်း', t => t.DriverName ? esc(t.DriverName) : '<span class="muted">မသတ်မှတ်ရသေး</span>'],
    ['ပမာဏ', t => money(t.Amount), true],
    ['ကုန်ကျစရိတ်', t => money(t.TotalExpense), true], ['အသားတင်', t => money(t.Total), true],
    ['အခြေအနေ', t => badge(t.Status)],
    ['အသေးစိတ်', t => `<a class="btn ghost small" href="${esc(base)}/admin/trip-details.php?id=${Number(t.TripID)}">ကြည့်ရန် <i data-lucide="arrow-up-right"></i></a>`],
  ];
  const stat = (label, value, icon, wide = false) => `<div class="stat${wide ? ' wide' : ''}"><span><i data-lucide="${icon}"></i>${label}</span><strong>${value}</strong></div>`;
  const act = async (path, body, reload) => { try { toast((await api(path, { body })).message); } finally { reload(true); } };

  if (page === 'dashboard') {
    const statsBox = $('#stats');
    const financeBox = $('#finance');
    const paymentFinanceBox = $('#paymentFinance');
    const tripStatusAmountsBox = $('#tripStatusAmounts');
    const tripStatusCountsBox = $('#tripStatusCounts');
    const attentionBox = $('#attention');

    const amount = value => money(Number(value || 0));
    const statCard = (label, value, icon, wide = false) => `
      <div class="stat${wide ? ' wide' : ''}">
        <span><i data-lucide="${icon}"></i>${label}</span>
        <strong>${value}</strong>
      </div>`;
    const financeCard = (label, value, icon, note, tone = '') => `
      <article class="finance-card ${tone}">
        <div class="finance-card-top"><span>${label}</span><i data-lucide="${icon}"></i></div>
        <strong>${amount(value)}</strong><small>${note}</small>
      </article>`;

    const loadDashboard = async () => {
      try {
        const d = await api('admin/dashboard.php');
        const s = d.stats || {}, f = d.finance || {}, q = d.queues || {}, a = q.alerts || {};

        // Keep the exact visual sequence requested: success net, status values, then counts.
        html(statsBox,
          statCard('အောင်မြင်ပြီး ခရီးစဉ် အသားတင်', amount(f.SuccessTotal), 'wallet', true)
        );
        html(tripStatusAmountsBox,
          statCard('စောင့်ဆိုင်းဆဲ ခရီးစဉ် ပမာဏ', f.PendingAmount, 'clock-3') +
          statCard('ပြေးဆွဲနေဆဲ ခရီးစဉ် ပမာဏ', f.InProgressAmount, 'route') +
          statCard('ပယ်ဖျက်ပြီး ခရီးစဉ် ပမာဏ', f.CancelledAmount, 'circle-x')
        );
        html(tripStatusCountsBox,
          statCard('ခရီးစဉ် စုစုပေါင်း', Number(s.TotalTrips || 0).toLocaleString(), 'truck') +
          statCard('အောင်မြင်ပြီး ခရီးစဉ်', Number(s.SuccessTrips || 0).toLocaleString(), 'circle-check') +
          statCard('အသုံးပြုနေသော ယာဉ်မောင်း', `${Number(s.ActiveDrivers || 0).toLocaleString()} <small>/ ${Number(s.TotalDrivers || 0).toLocaleString()} ဦး စုစုပေါင်း</small>`, 'users') +
          statCard('စောင့်ဆိုင်းဆဲ ခရီးစဉ်', Number(s.PendingTrips || 0).toLocaleString(), 'clock-3') +
          statCard('ပြေးဆွဲနေဆဲ ခရီးစဉ်', Number(s.InProgressTrips || 0).toLocaleString(), 'route') +
          statCard('ပယ်ဖျက်ပြီး ခရီးစဉ်', Number(s.CancelledTrips || 0).toLocaleString(), 'circle-x')
        );

        const alertItems = [
          ['ယာဉ်မောင်း တစ်ဦးတည်းတွင် ဆောင်ရွက်နေသော ခရီးစဉ်များ', a.driverConflicts || 0],
          ['ကား တစ်စီးတည်းတွင် ဆောင်ရွက်နေသော ခရီးစဉ်များ', a.carConflicts || 0],
          ['ပိတ်ထားသော ယာဉ်မောင်း/ကား ဖြင့် ပြေးဆွဲနေမှု', a.inactiveAssignments || 0],
          ['၂၄ နာရီကျော် စောင့်ဆိုင်းဆဲ ဖြစ်နေမှု', a.stalePending || 0]
        ];
        if (attentionBox) {
          html(attentionBox, alertItems.map(([label, n]) => `<div class="stat"><span>${label}</span><strong>${Number(n).toLocaleString()}</strong></div>`).join(''));
        }

        html(paymentFinanceBox,
          financeCard('ယာဉ်မောင်းထည့်သော ကုန်ကျစရိတ်', f.DriverExpense, 'receipt', 'လမ်းကြေး၊ စားစရိတ်၊ ဆီ၊ ကားပြင်၊ အလုပ်သမားခ စသည်', 'finance-unreceived') +
          financeCard('စီမံခန့်ခွဲသူ ထည့်သော ကုန်ကျစရိတ်', f.AdminExpense, 'receipt-text', 'ယာဉ်မောင်း၊ စပယ်ယာ၊ ကုန်တင်ကုန်ချ', 'finance-unreceived')
        );

        html(financeBox,
          `<section class="finance-group" aria-label="အောင်မြင်ပြီး ခရီးစဉ် ငွေကြေး">
            <div class="finance-group-heading"><h3>အောင်မြင်ပြီး ခရီးစဉ်</h3><p>အောင်မြင်ပြီးသော ခရီးစဉ်များ၏ ဝင်ငွေ၊ ကုန်ကျစရိတ်နှင့် အသားတင်</p></div>
            <div class="finance-grid">${
              financeCard('ဝင်ငွေ', f.SuccessAmount, 'banknote', 'အောင်မြင်ပြီးခရီးစဉ် မူလတန်ဖိုး') +
              financeCard('ကုန်ကျစရိတ်', f.SuccessExpense, 'receipt', 'အောင်မြင်ပြီးခရီးစဉ် ကုန်ကျစရိတ်') +
              financeCard('အသားတင်', f.SuccessTotal, 'chart-no-axes-combined', 'အောင်မြင်ပြီးခရီးစဉ် အသားတင်', 'finance-net')
            }</div>
          </section>
          <section class="finance-group" aria-label="ပယ်ဖျက်ပြီး ခရီးစဉ် ငွေကြေး">
            <div class="finance-group-heading"><h3>ပယ်ဖျက်ပြီး ခရီးစဉ်</h3><p>ပယ်ဖျက်ထားသော ခရီးစဉ်များ၏ ပမာဏ၊ ကုန်ကျစရိတ်နှင့် အသားတင်</p></div>
            <div class="finance-grid">${
              financeCard('ဝင်ငွေ', f.CancelledAmount, 'wallet', 'ပယ်ဖျက်ပြီး ခရီးစဉ် မူလတန်ဖိုး') +
              financeCard('ကုန်ကျစရိတ်', f.CancelledExpense, 'receipt', 'ပယ်ဖျက်ပြီး ခရီးစဉ် ကုန်ကျစရိတ်') +
              financeCard('အသားတင်', f.CancelledTotal, 'chart-no-axes-combined', 'ပယ်ဖျက်ပြီး ခရီးစဉ် အသားတင်', 'finance-cancelled')
            }</div>
          </section>
          <section class="finance-group" aria-label="ခရီးစဉ်အားလုံး ငွေကြေး">
            <div class="finance-group-heading"><h3>ခရီးစဉ်အားလုံး</h3><p>မှတ်တမ်းတင်ထားသော ခရီးစဉ်အားလုံး၏ ငွေကြေးစုစုပေါင်း</p></div>
            <div class="finance-grid">${
              financeCard('ဝင်ငွေ', f.TotalAmount, 'wallet', 'ခရီးစဉ်အားလုံး၏ မူလတန်ဖိုး') +
              financeCard('ကုန်ကျစရိတ်', f.TotalExpense, 'receipt-text', 'ခရီးစဉ်အားလုံး၏ ကုန်ကျစရိတ်') +
              financeCard('အသားတင်', f.AllTotal, 'chart-line', 'ခရီးစဉ်အားလုံး၏ အသားတင်', 'finance-net')
            }</div>
          </section>`
        );
        if (window.lucide) window.lucide.createIcons();
      } catch (error) {
        const message = esc(error?.message || 'အကျဉ်းချုပ် အချက်အလက်များ ရယူ၍ မရပါ။');
        [statsBox, financeBox, paymentFinanceBox, tripStatusAmountsBox, tripStatusCountsBox, attentionBox].forEach(box => {
          if (box) html(box, `<div class="empty">${message}</div>`);
        });
      }
    };
    loadDashboard();
  }

  if ($('#drivers')) {
    let rows = [];
    const reload = list({ el: $('#drivers'), form: $('#filters'), path: 'admin/drivers.php', render: d => {
      rows = d.rows;
      html($('#drivers'), table([
        ['ယာဉ်မောင်းအမည်', r => esc(r.DriverName)], ['အသုံးပြုသူအမည်', r => esc(r.Username)], ['ခရီးစဉ်', r => Number(r.Trips), true],
        ['ဖွင့်သည့်ရက်', r => date(r.CreatedAt)], ['အခြေအနေ', r => Number(r.IsActive) ? '<span class="badge success">အသုံးပြုနေသည်</span>' : '<span class="badge cancelled">ပိတ်ထားသည်</span>'],
        ['လုပ်ဆောင်ချက်', r => `<div class="actions"><button class="btn ghost small" data-act="edit" data-id="${Number(r.ID)}">ပြင်ဆင်ရန်</button>
          <button class="btn ghost small" data-act="reset" data-id="${Number(r.ID)}">စကားဝှက် ပြန်သတ်မှတ်ရန်</button>
          <button class="btn ${Number(r.IsActive) ? 'danger' : 'success'} small" data-act="toggle" data-id="${Number(r.ID)}">${Number(r.IsActive) ? 'ပိတ်ရန်' : 'ဖွင့်ရန်'}</button></div>`],
      ], rows, 'ယာဉ်မောင်း မတွေ့ပါ။'));
    } });
    const send = body => act('admin/drivers.php', body, reload);
    const names = (r = {}) => `<label>ယာဉ်မောင်းအမည်<input name="driver_name" required maxlength="100" value="${esc(r.DriverName)}"></label>
      <label>အသုံးပြုသူအမည်<input name="username" required minlength="3" maxlength="50" autocapitalize="none" autocomplete="off" value="${esc(r.Username)}"></label>`;
    const passwords = `<label>စကားဝှက် (အနည်းဆုံး 8 လုံး)<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
      <label>စကားဝှက် ထပ်မံရိုက်ထည့်ပါ<input type="password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password"></label>`;
    $('#addDriver').onclick = () => dialog({ title: 'ယာဉ်မောင်း အသစ်ဖန်တီးရန်', body: names() + passwords, confirm: 'ဖန်တီးရန်',
      onConfirm: v => send({ ...v, action: 'create' }) });
    $('#drivers').addEventListener('click', e => {
      const b = e.target.closest('[data-act]');
      if (!b) return;
      const r = rows.find(x => Number(x.ID) === Number(b.dataset.id));
      if (b.dataset.act === 'edit') dialog({ title: 'ယာဉ်မောင်း အချက်အလက် ပြင်ဆင်ရန်', body: names(r), confirm: 'သိမ်းဆည်းရန်', onConfirm: v => send({ ...v, action: 'update', id: r.ID }) });
      if (b.dataset.act === 'reset') dialog({ title: `စကားဝှက် ပြန်သတ်မှတ်ရန် - ${r.DriverName}`, body: passwords, confirm: 'ပြန်သတ်မှတ်ရန်', onConfirm: v => send({ ...v, action: 'reset', id: r.ID }) });
      if (b.dataset.act === 'toggle') {
        const on = Number(r.IsActive) ? 0 : 1;
        dialog({ title: on ? 'အကောင့် ဖွင့်မှာ သေချာပါသလား။' : 'အကောင့် ပိတ်မှာ သေချာပါသလား။', tone: on ? 'success' : 'danger', confirm: on ? 'အကောင့်ဖွင့်ရန်' : 'အကောင့်ပိတ်ရန်',
          body: `<p>${esc(r.DriverName)}: ${on ? 'ယာဉ်မောင်းသည် အကောင့်ပြန်ဝင်နိုင်ပါမည်။' : 'ယာဉ်မောင်းကို အကောင့်မှ ထွက်စေပြီး ပြန်ဝင်ခွင့် ပိတ်ပါမည်။ ခရီးစဉ်မှတ်တမ်းများကို ဆက်လက်သိမ်းထားပါမည်။'}</p>`,
          onConfirm: () => send({ action: 'active', id: r.ID, active: on }) });
      }
    });
  }

  // ----- Cars -----
  if ($('#cars')) {
    let rows = [];
    const reload = list({ el: $('#cars'), form: $('#filters'), path: 'admin/cars.php', render: d => {
      rows = d.rows;
      html($('#cars'), table([
        ['ကားအမှတ်စဉ်', r => `#${Number(r.ID)}`], ['ကားနံပါတ်', r => `<strong>${esc(r.CarNumber)}</strong>`], ['ကားအမျိုးအစား', r => esc(r.CarType || '—')],
        ['ခရီးစဉ်', r => Number(r.Trips), true],
        ['အခြေအနေ', r => Number(r.IsActive) ? '<span class="badge success">အသုံးပြုနေသည်</span>' : '<span class="badge cancelled">ပိတ်ထားသည်</span>'],
        ['လုပ်ဆောင်ချက်', r => `<div class="actions"><button class="btn ghost small" data-act="edit" data-id="${Number(r.ID)}">ပြင်ဆင်ရန်</button>
          <button class="btn ${Number(r.IsActive) ? 'danger' : 'success'} small" data-act="toggle" data-id="${Number(r.ID)}">${Number(r.IsActive) ? 'ပိတ်ရန်' : 'ဖွင့်ရန်'}</button></div>`],
      ], rows, 'ကား မတွေ့ပါ။'));
    } });
    const send = body => act('admin/cars.php', body, reload);
    const fields = (r = {}) => `<label>ကားနံပါတ်<input name="car_number" required maxlength="30" autocapitalize="characters" autocomplete="off" value="${esc(r.CarNumber)}" placeholder="ဥပမာ - YGN 1A-2345"></label>
      <label>ကားအမျိုးအစား<input name="car_type" maxlength="60" autocomplete="off" value="${esc(r.CarType)}" placeholder="ဥပမာ - 6 ဘီး၊ ကုန်ကား၊ Hilux"></label>`;
    $('#addCar').onclick = () => dialog({ title: 'ကား အသစ်ထည့်ရန်', body: fields(), confirm: 'သိမ်းဆည်းရန်', onConfirm: v => send({ ...v, action: 'create' }) });
    $('#cars').addEventListener('click', e => {
      const b = e.target.closest('[data-act]');
      if (!b) return;
      const r = rows.find(x => Number(x.ID) === Number(b.dataset.id));
      if (!r) return;
      if (b.dataset.act === 'edit') dialog({ title: 'ကား ပြင်ဆင်ရန်', body: fields(r), confirm: 'သိမ်းဆည်းရန်', onConfirm: v => send({ ...v, action: 'update', id: r.ID }) });
      if (b.dataset.act === 'toggle') {
        const on = Number(r.IsActive) ? 0 : 1;
        dialog({ title: on ? 'ကားကို ပြန်ဖွင့်မှာ သေချာပါသလား။' : 'ကားကို ပိတ်မှာ သေချာပါသလား။', tone: on ? 'success' : 'danger', confirm: on ? 'ဖွင့်ရန်' : 'ပိတ်ရန်',
          body: `<p>${esc(r.CarNumber)}: ${on ? 'ခရီးစဉ်များတွင် ပြန်ရွေးနိုင်ပါမည်။' : 'ခရီးစဉ်အသစ်များတွင် မရွေးနိုင်တော့ပါ။ မှတ်တမ်းဟောင်းများ ကျန်ရှိပါမည်။'}</p>`,
          onConfirm: () => send({ action: 'active', id: r.ID, active: on }) });
      }
    });
  }

  // ----- Trip form (create + edit) -----
  const tripForm = (t = {}) => {
    const f = (label, name, value, type = 'text', req = true, extra = '') => `<label>${label}<input type="${type}" name="${name}" value="${esc(value ?? '')}"${req ? ' required' : ''} ${extra}></label>`;
    const location = ['မြို့တွင်း', 'နယ်ဝေး'].includes(t.Location) ? t.Location : 'မြို့တွင်း';
    return `<label>ခရီးစဉ်အမျိုးအစား<select name="location" required>
        <option value="မြို့တွင်း"${location === 'မြို့တွင်း' ? ' selected' : ''}>မြို့တွင်း</option>
        <option value="နယ်ဝေး"${location === 'နယ်ဝေး' ? ' selected' : ''}>နယ်ဝေး</option>
      </select></label>`
      + f('သယ်ယူရမည့်နေရာ', 'end', t.End, 'text', true, 'maxlength="100"')
      + f('ပို့ဆောင်ရမည့်နေရာ', 'start', t.Start, 'text', true, 'maxlength="100"')
      + f('ဖုန်းနံပါတ်', 'phone_number', t.PhoneNumber, 'tel', true, 'maxlength="30" inputmode="tel"')
      + f('ရက်စွဲ', 'start_date', t.StartDate || today(), 'date')
      + f('အချိန်', 'start_time', t.StartTime, 'text', true, 'maxlength="50" placeholder="ဥပမာ - မနက် ၈ နာရီ / 8:30 AM"')
      + f('အကြောင်းအရာ', 'description', t.Description, 'text', false, 'maxlength="255" placeholder="ဥပမာ - အိမ်ပြောင်း၊ ပစ္စည်းအမျိုးအစား"')
      + f(`ပမာဏ (${esc(document.querySelector('meta[name="currency"]')?.content || '')})`, 'amount', t.Amount !== undefined ? Number(t.Amount) : '', 'text', true, 'inputmode="decimal"');
  };

  if (page === 'trips' && $('#trips')) {
    const tripsEl = $('#trips');
    list({ el: tripsEl, form: $('#filters'), pager: $('#pager'), path: 'admin/trips.php',
      render: d => {
        // Reuse the project's existing full trip-details renderer and styling.
        // This keeps all existing trip data fields and the established visual design.
        const cards = d.rows.map(t => `
          <a class="trip-list-card-link" href="${esc(base)}/admin/trip-details.php?id=${Number(t.TripID)}" aria-label="${esc(t.TripCode || 'ခရီးစဉ်')} အသေးစိတ်">
            ${tripDetails(t, true)}
          </a>`).join('');
        html(tripsEl, cards || '<div class="empty">ခရီးစဉ် မတွေ့ပါ။</div>');
      } });

    $('#addTrip').onclick = () => {
      const requestKey = key();
      dialog({ title: 'ခရီးစဉ်အသစ် ဖန်တီးရန်', body: tripForm() + '<p class="note">ခရီးစဉ်အမှတ် ကို အလိုအလျောက် ထုတ်ပေးပါမည်။ ဖန်တီးပြီးနောက် ကားနှင့် ယာဉ်မောင်းကို ရွေးပေးပါ။</p>', confirm: 'ဖန်တီးရန်',
        onConfirm: async v => { const r = await api('admin/trips.php', { body: { ...v, action: 'create', request_key: requestKey } }); App.flash(r.message); location.href = r.redirect; } });
    };
  }

  // ----- Expenses (shared by the Expenses page and trip details) -----
  const sourceBadge = s => s === 'Admin' ? '<span class="badge pending">စီမံခန့်ခွဲသူ</span>' : '<span class="badge in-progress">ယာဉ်မောင်း</span>';
  const expenseColumns = [
    ['အမျိုးအစား', c => `<strong>${esc(catLabel(c.Category))}</strong>`],
    ['အကြောင်းအရင်း', c => esc(c.Title || '—')],
    ['ထည့်သွင်းသူ', c => `${sourceBadge(c.Source)} <small class="muted">${esc(c.CreatedBy)}</small>`],
    ['မှတ်တမ်းတင်သည့်ရက်', c => esc(c.CreatedAt)],
    ['ပမာဏ', c => money(c.MinusAmount), true],
    ['လုပ်ဆောင်ချက်', c => `<div class="actions"><button type="button" class="btn ghost small" data-exp="edit" data-id="${Number(c.ID)}">ပြင်ဆင်ရန်</button>
       <button type="button" class="btn danger small" data-exp="delete" data-id="${Number(c.ID)}">ဖျက်ရန်</button></div>`],
  ];
  function expenseActions(el, rows, reload, rowNavigation = false) {
    // Keep expense edit/delete controls working while allowing the rest of an
    // expense row (shown as a card on mobile) to open its parent trip.
    el.addEventListener('click', e => {
      const b = e.target.closest('[data-exp]');
      if (b && el.contains(b)) {
        const c = rows().find(x => Number(x.ID) === Number(b.dataset.id));
        if (!c) return;
        const send = body => act('admin/expenses.php', { ...body, id: c.ID }, reload);
        if (b.dataset.exp === 'edit') dialog({ title: 'ကုန်ကျစရိတ် ပြင်ဆင်ရန်', body: expenseFields(c, c.Source), confirm: 'သိမ်းဆည်းရန်', onConfirm: v => send({ ...v, action: 'update' }) });
        else if (b.dataset.exp === 'delete') dialog({ title: 'ကုန်ကျစရိတ် ဖျက်မှာ သေချာပါသလား။', tone: 'danger', confirm: 'ဖျက်ရန်',
          body: `<p>${esc(catLabel(c.Category))}${c.Title ? ' · ' + esc(c.Title) : ''}: ${money(c.MinusAmount)}</p><p class="note">ခရီးစဉ် အသားတင်ငွေကို ပြန်လည်တွက်ချက်ပါမည်။ ဤလုပ်ဆောင်ချက်ကို ပြန်ပြင်၍ မရပါ။</p>`,
          onConfirm: () => send({ action: 'delete' }) });
        return;
      }

      if (!rowNavigation || e.target.closest('a, button, input, select, textarea, label, [data-no-row-nav]')) return;
      const row = e.target.closest('tr.expense-clickable-row[data-expense-href]');
      if (row && el.contains(row)) window.location.assign(row.dataset.expenseHref);
    });

    if (rowNavigation) {
      el.addEventListener('keydown', e => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        if (e.target.closest('a, button, input, select, textarea, label')) return;
        const row = e.target.closest('tr.expense-clickable-row[data-expense-href]');
        if (!row || !el.contains(row)) return;
        e.preventDefault();
        window.location.assign(row.dataset.expenseHref);
      });
    }
  }

  if ($('#expenses')) {
    let rows = [];
    const reload = list({ el: $('#expenses'), form: $('#filters'), pager: $('#pager'), path: 'admin/expenses.php', render: d => {
      rows = d.rows;
      html($('#expenses'), `<p>ကုန်ကျစရိတ် <strong>${d.total}</strong> ခု · စုစုပေါင်း <strong>${money(d.sum)}</strong></p>`
        + table([['ခရီးစဉ်အမှတ်', c => tripLink(c.WaveID, c.TripCode)], ['ယာဉ်မောင်း', c => c.DriverName ? esc(c.DriverName) : '—'], ['အခြေအနေ', c => badge(c.Status)], ...expenseColumns], rows, 'ကုန်ကျစရိတ် မတွေ့ပါ။'));
      $('#expenses').querySelectorAll('tbody tr').forEach((row, index) => {
        const expense = rows[index];
        const tripId = Number(expense?.WaveID);
        if (!tripId) return;
        row.dataset.expenseHref = `${base}/admin/trip-details.php?id=${tripId}`;
        row.classList.add('expense-clickable-row');
        row.tabIndex = 0;
        row.setAttribute('role', 'link');
        row.setAttribute('aria-label', `ခရီးစဉ် ${expense.TripCode || ''} နှင့် ကုန်ကျစရိတ် အသေးစိတ်ကြည့်ရန်`);
      });
    } });
    expenseActions($('#expenses'), () => rows, reload, true);
  }

  // ----- Trip details: edit, choose car + driver, finish, expenses -----
  if (page === 'trips' && $('#trip')) {
    const box = $('#trip'), id = new URLSearchParams(location.search).get('id') || '';
    const load = loader(box, () => api('admin/trips.php', { params: { id } }), ({ trip: t }) => {
      const pending = t.Status === 'Pending', running = t.Status === 'In Progress', finished = t.Status === 'Success' || t.Status === 'Cancelled';
      html(box, `<div class="head"><h1>ခရီးစဉ် အသေးစိတ်</h1><div class="actions"><button type="button" class="btn ghost" id="editTrip"><i data-lucide="pencil"></i>ခရီးစဉ် ပြင်ဆင်ရန်</button></div></div>
        ${tripDetails(t, true)}
        <section class="card" style="margin:16px 0;padding:16px">
          <h2>ကားနှင့် ယာဉ်မောင်း</h2>
          ${pending ? `<p class="note">ကားနှင့် ယာဉ်မောင်း မသတ်မှတ်ရသေးပါ။ ရွေးပြီး အတည်ပြုလိုက်ပါက ယာဉ်မောင်းဆီ ခရီးစဉ် ပေါ်လာပါမည်။</p>
              <button type="button" class="btn primary block big" id="assign"><i data-lucide="send"></i>ကား / ယာဉ်မောင်း ရွေးပြီး အတည်ပြုရန်</button>` : ''}
          ${running ? `<p>${carText(t)} · <strong>${esc(t.DriverName)}</strong></p>
              <div class="actions"><button type="button" class="btn ghost" id="assign"><i data-lucide="repeat"></i>ကား / ယာဉ်မောင်း ပြောင်းရန်</button>
              </div>` : ''}
          ${finished ? `<p class="muted">ဤခရီးစဉ် ${t.Status === 'Success' ? 'ပြီးဆုံး' : 'ပယ်ဖျက်'}ပြီးပါပြီ။ မှားယွင်းမှုရှိပါက ပြန်ဖွင့်ပြီး ပြင်နိုင်ပါသည်။</p>
              <button type="button" class="btn ghost" id="reopen"><i data-lucide="rotate-ccw"></i>ပြန်ဖွင့်ရန်</button>` : ''}
          ${!finished ? `<div class="actions" style="margin-top:12px">
              ${running ? '<button type="button" class="btn success" id="complete"><i data-lucide="circle-check"></i>ပြီးဆုံးပါပြီ</button>' : ''}
              <button type="button" class="btn danger" id="cancelTrip"><i data-lucide="circle-x"></i>ပယ်ဖျက်ရန်</button></div>` : ''}
        </section>
        <div class="head"><h2>ကုန်ကျစရိတ် (${t.expenses.length})</h2><button type="button" class="btn primary" id="addExpense"><i data-lucide="plus"></i>ကုန်ကျစရိတ် ထည့်ရန်</button></div>
        <div id="tripExpenses">${table(expenseColumns, t.expenses, 'ကုန်ကျစရိတ် မှတ်တမ်း မရှိပါ။')}</div>
        <section class="card" style="margin:16px 0;padding:16px"><h2>ကား / ယာဉ်မောင်း သတ်မှတ်မှုမှတ်တမ်း</h2>
          ${table([['လုပ်ဆောင်ချက်', h => esc(h.Action)], ['ယာဉ်မောင်း', h => `${esc(h.OldDriverName || '—')} → ${esc(h.NewDriverName || '—')}`], ['ကား', h => `${esc(h.OldCarNumber || '—')} → ${esc(h.NewCarNumber || '—')}`], ['အကြောင်းပြချက်', h => esc(h.Reason || '—')], ['ပြုလုပ်သူ', h => esc(h.ChangedBy || '—')], ['ရက်စွဲ', h => esc(h.CreatedAt)]], t.assignment_history || [], 'သတ်မှတ်မှုမှတ်တမ်း မရှိသေးပါ။')}</section>`);

      expenseActions($('#tripExpenses'), () => t.expenses, load);
      const post = body => act('admin/trips.php', { ...body, id: t.TripID }, load);

      $('#editTrip').onclick = () => dialog({ title: `ခရီးစဉ် ပြင်ဆင်ရန် - ${t.TripCode}`, confirm: 'ပြင်ဆင်ချက် သိမ်းရန်',
        body: tripForm(t) + (finished ? `<label>ပြီးဆုံးရက်<input type="date" name="end_date" value="${esc(t.EndDate || '')}" required></label>` : '')
          + (t.Status === 'Cancelled' ? `<label>ပယ်ဖျက်ရသည့် အကြောင်းရင်း<input name="cancel_reason" maxlength="255" value="${esc(t.CancelReason || '')}"></label>` : '')
          + '<p class="note">ခရီးစဉ်အမှတ် ကို ပြောင်း၍ မရပါ။ ပြင်ဆင်မှုများကို မှတ်တမ်းတင်ထားပါမည်။</p>',
        onConfirm: v => post({ ...v, action: 'update' }) });

      $('#assign')?.addEventListener('click', async e => {
        const btn = e.currentTarget; btn.disabled = true;
        let o;
        try { o = await api('admin/options.php'); } catch (err) { toast(err.message, true); return; } finally { btn.disabled = false; }
        if (!o.cars.length || !o.drivers.length) { toast(!o.cars.length ? 'ကားများ စာမျက်နှာတွင် ကား အရင်ထည့်ပါ။' : 'ယာဉ်မောင်းများ စာမျက်နှာတွင် ယာဉ်မောင်း အရင်ထည့်ပါ။', true); return; }
        const opts = (list, sel, label) => `<option value="">ရွေးချယ်ပါ</option>` + list.map(x => `<option value="${Number(x.ID)}"${Number(x.ID) === Number(sel) ? ' selected' : ''}>${esc(label(x))}</option>`).join('');
        dialog({ title: running ? 'ကား / ယာဉ်မောင်း ပြောင်းရန်' : 'ကား / ယာဉ်မောင်း ရွေးပြီး အတည်ပြုရန်', confirm: running ? 'ပြောင်းလဲရန်' : 'အတည်ပြုမည်', tone: 'success',
          body: `<label>ကား (ကားနံပါတ် · အမျိုးအစား)<select name="car_id" required>${opts(o.cars, t.CarID, x => `${x.CarNumber}${x.CarType ? ' · ' + x.CarType : ''}`)}</select></label>
            <label>ယာဉ်မောင်း<select name="driver_id" required>${opts(o.drivers, t.DriverID, x => x.DriverName)}</select></label>
            ${running ? '<div class="note">လက်ရှိသတ်မှတ်ထားသော ကား/ယာဉ်မောင်းကို အလိုအလျောက် မပြောင်းပါ။ ပြောင်းလဲမှုကို အကြောင်းပြချက်နှင့် အတည်ပြုချက်ဖြင့်သာ ဆောင်ရွက်နိုင်ပြီး မှတ်တမ်းကျန်ရှိပါမည်။<label>ပြောင်းရသည့် အကြောင်းပြချက်<input name="assignment_reason" required minlength="5" maxlength="255" placeholder="ဥပမာ - ယာဉ်ပျက်၍ အစားထိုးသည်"></label><label class="check"><input type="checkbox" name="confirm_reassign" value="1" required> ဤခရီးစဉ်၏ ကား/ယာဉ်မောင်းကို ပြောင်းလဲရန် အတည်ပြုသည်</label></div>' : '<p class="note">အတည်ပြုပြီးနောက် ကားနှင့် ယာဉ်မောင်းကို ပုံမှန် ပြင်ဆင်မှုမှ တိုက်ရိုက်ပြောင်းလဲ၍ မရပါ။ သီးခြားအတည်ပြုလုပ်ငန်းစဉ်ဖြင့်သာ ပြောင်းနိုင်ပါမည်။</p>'}`,
          onConfirm: v => { if (!v.car_id || !v.driver_id) throw new Error('ကားနှင့် ယာဉ်မောင်း နှစ်ခုလုံး ရွေးပါ။'); return post({ ...v, confirm_reassign: running && v.confirm_reassign ? '1' : '0', action: 'assign' }); } });
      });
      $('#complete')?.addEventListener('click', () => dialog({ title: 'ခရီးစဉ် ပြီးဆုံးကြောင်း မှတ်သားမည်လား။', tone: 'success', confirm: 'ပြီးဆုံးပါပြီ',
        body: `<p><strong>${esc(t.TripCode)}</strong> · ${money(t.Amount)} - ကုန်ကျစရိတ် ${money(t.TotalExpense)} = <strong>${money(t.Total)}</strong></p>`,
        onConfirm: () => post({ action: 'complete' }) }));
      $('#cancelTrip')?.addEventListener('click', () => dialog({ title: 'ခရီးစဉ် ပယ်ဖျက်မှာ သေချာပါသလား။', tone: 'danger', confirm: 'ပယ်ဖျက်မည်',
        body: '<label>ပယ်ဖျက်ရသည့် အကြောင်းရင်း (မဖြည့်လည်းရ)<input name="note" maxlength="200"></label>',
        onConfirm: v => post({ action: 'cancel', note: v.note || '' }) }));
      $('#reopen')?.addEventListener('click', () => dialog({ title: 'ခရီးစဉ်ကို ပြန်ဖွင့်မလား။', confirm: 'ပြန်ဖွင့်ရန်',
        body: '<p>ပြီးဆုံးရက်နှင့် ပယ်ဖျက်အကြောင်းရင်းကို ဖယ်ပြီး ခရီးစဉ်ကို ဆက်လက်ဆောင်ရွက်နေသည့် အခြေအနေသို့ ပြန်ထားပါမည်။</p>',
        onConfirm: () => post({ action: 'reopen' }) }));
      $('#addExpense').addEventListener('click', () => {
        const requestKey = key();
        dialog({ title: 'ကုန်ကျစရိတ် ထည့်ရန်', body: expenseFields({}, 'Admin'), confirm: 'သိမ်းဆည်းရန်',
          onConfirm: v => act('admin/expenses.php', { ...v, action: 'create', trip_id: t.TripID, request_key: requestKey }, load) });
      });
    });
    load();
  }

  if ($('#report')) {
    const form = $('#filters');
    const link = () => { $('#csv').href = `${base}/api/admin/reports.php?${new URLSearchParams({ ...Object.fromEntries(new FormData(form)), format: 'csv' })}`; };
    list({ el: $('#report'), form, path: 'admin/reports.php', render: d => {
      const cols = Object.entries(d.columns).map(([k, [label, type]]) => [label,
        r => type === 'money' ? money(r[k]) : type === 'status' ? badge(r[k]) : esc(r[k] ?? '—'), type === 'money']);
      html($('#report'), table(cols, d.rows, 'ဤကာလအတွက် အချက်အလက် မရှိပါ။'));
    } });
    form.addEventListener('input', link);
    link();
  }

  // ----- Admin expense analytics: summaries only (no charts) -----
  const periodLabels = { day: 'ယနေ့', week: 'ယခုအပတ်', month: 'ယခုလ', halfyear: '၆ လ', year: 'ယခုနှစ်', all: 'အားလုံး' };
  const periodRangeText = data => data.from && data.to
    ? `${date(data.from)} မှ ${date(data.to)} အထိ · ကုန်ကျစရိတ် မှတ်တမ်းတင်သည့်ရက်အလိုက်`
    : 'စတင်အသုံးပြုသည့်နေ့မှ ယနေ့အထိ မှတ်တမ်းအားလုံး';
  const wirePeriods = (group, onChange, initial) => {
    const box = document.querySelector(`[data-period-group="${group}"]`);
    if (!box) return;
    box.addEventListener('click', e => {
      const button = e.target.closest('[data-period]');
      if (!button || !box.contains(button)) return;
      const period = button.dataset.period;
      box.querySelectorAll('[data-period]').forEach(b => {
        const active = b === button;
        b.classList.toggle('active', active);
        b.setAttribute('aria-pressed', String(active));
      });
      onChange(period);
    });
    return initial;
  };
  const analyticsStat = (label, value, note = '', type = 'money') => `<article class="analytics-stat"><span>${esc(label)}</span><strong>${type === 'count' ? Number(value || 0).toLocaleString() : money(value)}</strong>${note ? `<small>${esc(note)}</small>` : ''}</article>`;
  const categoryCard = (label, value, count) => `<article class="analytics-category-card"><span>${esc(label)}</span><strong>${money(value)}</strong><small>${Number(count || 0).toLocaleString()} ကြိမ်</small></article>`;
  const showAnalyticsError = (el, error) => html(el, `<div class="empty"><p>${esc(error?.message || 'အချက်အလက် ရယူ၍ မရပါ။')}</p><button type="button" class="btn primary" data-retry>ထပ်မံကြိုးစားရန်</button></div>`);

  if (page === 'expense-breakdown' && $('#expenseBreakdown')) {
    const box = $('#expenseBreakdown');
    let period = 'day';
    const categories = {
      Driver: [['toll', 'လမ်းကြေး'], ['food', 'စားစရိတ်'], ['fuel', 'ဆီ'], ['repair', 'ကားပြင်ဆင်စရိတ်'], ['labor', 'အလုပ်သမားခ'], ['other', 'အခြား']],
      Admin: [['driver', 'ယာဉ်မောင်း'], ['helper', 'စပယ်ယာ'], ['loading', 'ကုန်တင်ကုန်ချ']]
    };
    const load = async () => {
      html(box, '<div class="loading" role="status"></div>');
      try {
        const data = await api('admin/expense-analytics.php', { params: { view: 'summary', period } });
        const find = (source, category) => data.rows.find(r => r.Source === source && r.Category === category) || { Total: 0, ExpenseCount: 0 };
        html(box, `<div class="analytics-stats-grid">${analyticsStat('ကုန်ကျစရိတ် စုစုပေါင်း', data.grand_total, 'ယာဉ်မောင်းနှင့် စီမံခန့်ခွဲသူ အားလုံး')}${analyticsStat('ယာဉ်မောင်း ထည့်သွင်းမှု', data.source_totals.Driver, 'ယာဉ်မောင်း')}${analyticsStat('စီမံခန့်ခွဲသူ ထည့်သွင်းမှု', data.source_totals.Admin, 'စီမံခန့်ခွဲသူ')}</div>
          ${Object.entries(categories).map(([source, items]) => `<section class="analytics-section"><div class="analytics-section-heading"><h2>${source === 'Driver' ? 'ယာဉ်မောင်း ထည့်သော ကုန်ကျစရိတ်' : 'စီမံခန့်ခွဲသူ ထည့်သော ကုန်ကျစရိတ်'}</h2><strong>${money(data.source_totals[source] || 0)}</strong></div><div class="analytics-category-grid">${items.map(([key, label]) => { const r = find(source, key); return categoryCard(label, r.Total, r.ExpenseCount); }).join('')}</div></section>`).join('')}`);
        if ($('#expenseBreakdownRange')) $('#expenseBreakdownRange').textContent = periodRangeText(data);
      } catch (error) { showAnalyticsError(box, error); }
    };
    wirePeriods('expense-breakdown', next => { period = next; load(); }, period);
    box.addEventListener('click', e => { if (e.target.closest('[data-retry]')) load(); });
    load();
  }

  if (page === 'car-repair-costs' && $('#carRepairAnalytics')) {
    const box = $('#carRepairAnalytics'), select = $('#repairCarSelect');
    let period = 'day', carsLoaded = false;
    const load = async () => {
      html(box, '<div class="loading" role="status"></div>');
      try {
        const data = await api('admin/expense-analytics.php', { params: { view: 'car-repair', period, car_id: select.value } });
        if (!carsLoaded) {
          select.innerHTML = '<option value="">ကားရွေးချယ်ပါ</option>' + data.cars.map(c => `<option value="${Number(c.ID)}">${esc(c.CarNumber)}${c.CarType ? ` · ${esc(c.CarType)}` : ''}${Number(c.IsActive) ? '' : ' (ပိတ်ထားသည်)'}</option>`).join('');
          carsLoaded = true;
        }
        if ($('#repairRange')) $('#repairRange').textContent = periodRangeText(data);
        if (!data.selected_car) {
          html(box, `<div class="empty">${data.cars.length ? 'ကားတစ်စီးကို ရွေးချယ်ပြီး ပြင်ဆင်စရိတ်ကို ကြည့်ပါ။' : 'ကားစာရင်း မရှိသေးပါ။ ကားများစာမျက်နှာမှ ကားထည့်ပါ။'}</div>`);
          return;
        }
        const carLabel = `${data.selected_car.CarNumber}${data.selected_car.CarType ? ' · ' + data.selected_car.CarType : ''}`;
        html(box, `<div class="analytics-selected-title"><h2>${esc(carLabel)}</h2><span>ကားပြင်ဆင်စရိတ်</span></div>
          <div class="analytics-stats-grid">${analyticsStat('ပြင်ဆင်စရိတ် စုစုပေါင်း', data.total, carLabel)}${analyticsStat('ပါဝင်သော ခရီးစဉ်', data.trip_count, 'ခရီးစဉ်', 'count')}${analyticsStat('ကုန်ကျစရိတ် မှတ်တမ်း', data.expense_count, 'မှတ်တမ်း', 'count')}</div>
          <section class="analytics-section"><div class="analytics-section-heading"><h2>ခရီးစဉ်အလိုက် ပြင်ဆင်စရိတ်</h2></div>${table([
            ['ခရီးစဉ်အမှတ်', t => `<a href="${esc(base)}/admin/trip-details.php?id=${Number(t.TripID)}"><strong>${esc(t.TripCode)}</strong></a>`],
            ['ရက်စွဲ', t => date(t.StartDate)], ['လမ်းကြောင်း', t => `${esc(t.Start || '—')} → ${esc(t.End || '—')}`],
            ['ယာဉ်မောင်း', t => esc(t.DriverName || '—')], ['ပြင်ဆင်စရိတ်', t => money(t.RepairExpense), true], ['မှတ်တမ်း', t => Number(t.ExpenseCount).toLocaleString()]
          ], data.trips, 'ဤကားအတွက် ရွေးချယ်ထားသောကာလအတွင်း ကားပြင်ဆင်စရိတ် မရှိပါ။')}</section>`);
      } catch (error) { showAnalyticsError(box, error); }
    };
    wirePeriods('car-repair-costs', next => { period = next; load(); }, period);
    select.addEventListener('change', load);
    box.addEventListener('click', e => { if (e.target.closest('[data-retry]')) load(); });
    load();
  }

  if (page === 'labor-costs' && $('#laborAnalytics')) {
    const box = $('#laborAnalytics');
    let period = 'month';
    const load = async () => {
      html(box, '<div class="loading" role="status"></div>');
      try {
        const data = await api('admin/expense-analytics.php', { params: { view: 'labor', period } });
        const categories = Object.values(data.categories);
        html(box, `<div class="analytics-stats-grid analytics-stats-grid-labor">${analyticsStat('အလုပ်သမားစရိတ် စုစုပေါင်း', data.grand_total, 'စီမံခန့်ခွဲသူ ထည့်သွင်းထားသော အလုပ်သမားစရိတ်များ')}</div>
          <section class="analytics-section"><div class="analytics-section-heading"><h2>အမျိုးအစားအလိုက် စုစုပေါင်း</h2></div><div class="analytics-category-grid">${categories.map(c => categoryCard(c.label, c.total, c.expense_count)).join('')}</div></section>`);
        if ($('#laborRange')) $('#laborRange').textContent = periodRangeText(data);
      } catch (error) { showAnalyticsError(box, error); }
    };
    wirePeriods('labor-costs', next => { period = next; load(); }, period);
    box.addEventListener('click', e => { if (e.target.closest('[data-retry]')) load(); });
    load();
  }

  const profile = $('#profileForm');
  if (profile) submit(profile, async v => toast((await api('admin/profile.php', { body: v })).message));
});

// Popup / drawer dùng chung: [data-open="id"] mở <dialog id>, [data-close] hoặc bấm nền tối để đóng;
// form[data-endpoint] gửi JSON, thành công thì hiện khối .done của dialog.
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const store = {
  get: k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } },
  set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} },
};

$$('[data-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.open)?.showModal()));
$$('dialog').forEach(d => {
  $$('[data-close]', d).forEach(b => b.addEventListener('click', () => d.close()));
  d.addEventListener('click', e => { if (e.target === d) d.close(); });
});
if (location.hash === '#them-du-an') document.getElementById('add')?.showModal();

$$('form[data-endpoint]').forEach(form => {
  const dlg = form.closest('dialog'), done = dlg.querySelector('.done'), err = form.querySelector('.err');
  const field = k => form.elements.namedItem(k);
  const remember = form.hasAttribute('data-remember');
  // Nhớ tên + SĐT nhà thầu trên máy này để điền sẵn lần sau (bản thiết kế dùng nút "Đăng nhập" cho việc này).
  const me = remember && store.get('vt-contractor');
  if (me) ['name', 'phone'].forEach(k => { if (!field(k).value) field(k).value = me[k] || ''; });

  dlg.addEventListener('close', () => { if (!done.hidden) { done.hidden = true; form.hidden = false; } });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    err.hidden = true;
    if (!form.reportValidity()) return;
    const btn = form.querySelector('[type=submit]'), label = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Đang gửi…';
    try {
      const r = await fetch(form.dataset.endpoint, {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(Object.fromEntries(new FormData(form))),
      });
      const j = await r.json().catch(() => ({}));
      if (!j.ok) throw new Error(j.error || '');
      if (remember) store.set('vt-contractor', {name: field('name').value, phone: field('phone').value});
      done.querySelector('[data-ref]').textContent = j.ref;
      form.hidden = true;
      done.hidden = false;
      form.dispatchEvent(new CustomEvent('sent', {bubbles: true}));
    } catch (x) {
      err.textContent = x.message || 'Chưa gửi được, vui lòng gọi hotline.';
      err.hidden = false;
    } finally {
      btn.disabled = false;
      btn.textContent = label;
    }
  });
});

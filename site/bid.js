// Popup / drawer dùng chung: [data-open="id"] mở <dialog id>, [data-close] hoặc bấm nền tối để đóng;
// form[data-endpoint] gửi JSON, thành công thì hiện khối .done của dialog.
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const store = {
  get: k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } },
  set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} },
  del: k => { try { localStorage.removeItem(k); } catch {} },
};

// Tham gia gói thầu phải đăng nhập trước: chưa đăng nhập thì mở popup Đăng nhập, xong tự mở lại popup tham gia (đã điền sẵn).
let afterLogin = '';
$$('[data-open]').forEach(b => b.addEventListener('click', () => {
  const id = b.dataset.open;
  if (id === 'join' && !store.get('vt-contractor')) {
    afterLogin = id;
    document.getElementById('login')?.showModal();
    return;
  }
  document.getElementById(id)?.showModal();
}));
document.getElementById('login')?.addEventListener('close', () => { if (!store.get('vt-contractor')) afterLogin = ''; });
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
  if (me) ['name', 'phone', 'email'].forEach(k => { if (field(k) && !field(k).value) field(k).value = me[k] || ''; });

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
      if (remember) {
        store.set('vt-contractor', {name: field('name').value, phone: field('phone').value, email: field('email') ? field('email').value : ''});
        paintUser();
      }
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

// Đăng nhập theo bản thiết kế: chỉ tên + SĐT, không mật khẩu, lưu trên máy người xem để điền sẵn form tham gia.
// <html data-logged> bật/tắt các phần [data-guest] / [data-member] (bid.css).
// force (vừa đăng nhập / đăng xuất): ghi đè ô tên, SĐT, email của form tham gia bằng tài khoản hiện tại.
function paintUser(force = false) {
  const u = store.get('vt-contractor');
  document.documentElement.toggleAttribute('data-logged', !!u);
  $$('[data-user-name]').forEach(e => { e.textContent = u?.name || ''; });
  $$('[data-user-phone]').forEach(e => { e.textContent = u?.phone || ''; });
  $$('[data-user-initial]').forEach(e => { e.textContent = u ? u.name.trim().split(/\s+/).pop()[0].toUpperCase() : ''; });
  $$('form[data-remember]').forEach(f => ['name', 'phone', 'email'].forEach(k => {
    const el = f.elements.namedItem(k);
    if (el && (force || (u && !el.value))) el.value = u?.[k] || '';
  }));
}
paintUser();

$$('form[data-login]').forEach(form => {
  const err = form.querySelector('.err');
  form.addEventListener('submit', e => {
    e.preventDefault();
    const name = form.elements.namedItem('name').value.trim();
    const digits = form.elements.namedItem('phone').value.replace(/\D/g, '');
    const msg = name.length < 2 ? 'Vui lòng nhập tên công ty / cá nhân.'
      : !/^0\d{9}$/.test(digits) ? 'Số điện thoại không hợp lệ (10 số, bắt đầu bằng 0).' : '';
    err.textContent = msg;
    err.hidden = !msg;
    if (msg) return;
    store.set('vt-contractor', {name, phone: digits.replace(/(\d{4})(\d{3})(\d{3})/, '$1 $2 $3')});
    form.reset();
    form.closest('dialog').close();
    paintUser(true);
    if (afterLogin) document.getElementById(afterLogin)?.showModal();
    afterLogin = '';
  });
});
$$('[data-logout]').forEach(b => b.addEventListener('click', () => {
  store.del('vt-contractor');
  b.closest('details').open = false;
  paintUser(true);
}));

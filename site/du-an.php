<?php
// Chi tiết 1 dự án mời thầu (thiết kế B): /du-an/{id}-{slug}/ (rewrite trong Apache và _router.php).
require __DIR__ . '/_data.php';
require __DIR__ . '/_layout.php';

$b = bid((int)($_GET['id'] ?? 0));
if (!$b) {
    http_response_code(404);
    page_head('Không tìm thấy dự án | Vua Thầu', 'Dự án không còn mời thầu trên Vua Thầu.', '/');
    echo '<div class="wrap empty-page"><h1>Dự án không còn mời thầu</h1><p>Dự án đã gỡ hoặc đường dẫn chưa đúng.</p><a class="btn btn-navy" href="/">Xem các dự án đang mời thầu</a></div>';
    page_foot();
    exit;
}
if (($_GET['slug'] ?? '') !== $b['slug']) {
    header('Location: ' . bid_url($b), true, 301);
    exit;
}

$st = status($b);
$target = $st === 'sap' ? opens_at($b) : closes_at($b);
$cd = countdown($target);
$v = fn($k) => ($b[$k] ?? '') !== '' ? h($b[$k]) : '<span class="na">Chưa có thông tin</span>';
$date = fn($k) => vn_date($b[$k] ?? '') ?: 'Chưa xác định';
$photos = $b['photos'] ?? [];
$files = $b['files'] ?? [];
$canJoin = $st === 'dang';
$join = $canJoin ? '<button class="ask" type="button" data-open="join">Tham gia để xem' . ICON_NEXT . '</button>' : '<span class="na">Đã đóng thầu</span>';
// Liên hệ khách hàng không bao giờ ra trang (xem SPEC.md): chưa đăng nhập -> "Đăng nhập để xem", đã đăng nhập -> "Tham gia để xem",
// đã tham gia -> ghi chú Vua Thầu sẽ liên hệ.
$hidden = fn() => ($canJoin ? '<span data-guest><button class="ask" type="button" data-open="login">Đăng nhập để xem' . ICON_NEXT . '</button></span>'
        . '<span data-member data-hidden>' . $join . '</span>' : $join)
    . '<span class="sent-note" data-joined hidden>Đã gửi yêu cầu · Vua Thầu sẽ liên hệ</span>';
$joinBtn = fn($cls) => $canJoin
    ? '<button class="btn btn-gold ' . $cls . '" type="button" data-open="join">Tham gia gói thầu →</button>'
    : '<button class="btn btn-gold ' . $cls . '" type="button" disabled>' . STATUS[$st] . '</button>';

$timeline = [['Ngày mở thầu', 'openDate'], ['Ngày đóng thầu', 'deadline'], ['Khởi công', 'startDate'], ['Hoàn công', 'finishDate']];
$today = date('Y-m-d');

page_head($b['title'] . ' | Dự án mời thầu | Vua Thầu',
    mb_substr(implode(' · ', array_filter([bid_cat($b), $b['province'] ?? '', 'Giá trị ' . value_short($b['valueVnd'] ?? 0), 'Đóng thầu ' . vn_date($b['deadline'])])), 0, 160),
    bid_url($b));
?>
<section class="hero hero-detail">
  <div class="hero-deco" aria-hidden="true"></div>
  <div class="wrap hero-in">
    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="https://vuathau.com.vn/">Trang chủ</a><span>/</span><a href="/">Dự án mời thầu</a><span>/</span><span aria-current="page"><?= h($b['title']) ?></span>
    </nav>
    <div class="d-hero">
      <div class="d-hero-text">
        <div class="d-kicker"><span class="gold"><?= h(bid_cat($b)) ?></span><span class="sep"></span><span><?= status_dot($st) ?></span></div>
        <h1><?= h($b['title']) ?></h1>
        <span class="d-city"><?= h(implode(' · ', array_filter([($b['code'] ?? '') ? 'Mã dự án ' . $b['code'] : '', $b['province'] ?? '']))) ?></span>
      </div>
      <div class="d-clock" data-id="<?= (int)$b['id'] ?>">
        <div class="d-clock-hd">
          <div><span class="eyebrow"><?= $st === 'sap' ? 'THỜI ĐIỂM MỞ THẦU' : 'THỜI ĐIỂM ĐÓNG THẦU' ?></span>
            <b><?= h(vn_date($st === 'sap' ? $b['openDate'] : $b['deadline'])) ?></b></div>
          <span><?= $st === 'dong' ? 'Đã kết thúc' : 'Còn lại' ?></span>
        </div>
        <div class="d-timer" data-target="<?= $target ?>">
          <?php foreach (['ngày', 'giờ', 'phút', 'giây'] as $i => $l): ?>
          <div><b><?= $i ? sprintf('%02d', $cd[$i]) : $cd[$i] ?></b><span><?= $l ?></span></div>
          <?php endforeach ?>
        </div>
        <div class="d-clock-actions">
          <?= $joinBtn('btn-lg grow') ?>
          <button class="save" type="button" data-save aria-pressed="false" aria-label="Lưu dự án" title="Lưu dự án">☆</button>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="wrap d-main">
  <nav class="d-tabs" aria-label="Mục lục dự án">
    <div>
      <a href="#thong-tin">Thông tin</a><a href="#mo-ta">Mô tả</a><a href="#thoi-gian">Thời gian</a>
      <a href="#hinh-anh">Hình ảnh</a><a href="#tep">Tệp đính kèm</a><a href="#ket-qua">Kết quả</a>
    </div>
  </nav>

  <div class="d-cols">
    <div class="d-body">
      <section id="thong-tin" class="box box-info">
        <h2 class="box-hd"><span class="num">1</span>Thông tin dự án</h2>
        <span class="grp">Khách hàng</span>
        <dl class="kv">
          <div><dt>Mã dự án</dt><dd><?= $v('code') ?></dd></div>
          <div><dt>Tên khách hàng</dt><dd><?= $v('customer') ?></dd></div>
          <div><dt>Tên dự án</dt><dd><?= h($b['title']) ?></dd></div>
          <div><dt>Số điện thoại</dt><dd><?= $hidden() ?></dd></div>
          <div><dt>Email</dt><dd><?= $hidden() ?></dd></div>
          <div><dt>Vị trí Google Maps</dt><dd><?= $hidden() ?></dd></div>
        </dl>
        <span class="grp grp-sep">Địa chỉ</span>
        <dl class="kv">
          <div><dt>Tỉnh / Thành phố</dt><dd><?= $v('province') ?></dd></div>
          <div><dt>Phường / Xã</dt><dd><?= $v('ward') ?></dd></div>
        </dl>
        <span class="grp grp-sep">Dự án</span>
        <dl class="kv">
          <div><dt>Loại dự án</dt><dd><?= $v('projectType') ?></dd></div>
          <div><dt>Giai đoạn hiện tại</dt><dd><?= $v('stage') ?></dd></div>
          <div><dt>Hạng mục quan tâm</dt><dd class="chips"><?php foreach ($b['categories'] ?? [] as $c): ?><span class="chip"><?= h($c) ?></span><?php endforeach ?></dd></div>
          <div><dt>Quy mô dự án</dt><dd><?= $v('scale') ?></dd></div>
          <div><dt>Giá trị ước tính</dt><dd><?= h(value_full($b['valueVnd'] ?? 0)) ?></dd></div>
        </dl>
      </section>

      <section id="mo-ta" class="box">
        <h2 class="box-hd"><span class="num">2</span>Mô tả dự án</h2>
        <?php $d = trim($b['description'] ?? ''); ?>
        <div class="prose"><?= $d !== '' ? desc_html($d) : '<p class="na">Chưa có mô tả.</p>' ?></div>
      </section>

      <section id="thoi-gian" class="box">
        <h2 class="box-hd"><span class="num">3</span>Thời gian dự án</h2>
        <ol class="timeline">
          <?php foreach ($timeline as [$label, $k]): $done = ($b[$k] ?? '') !== '' && $b[$k] <= $today; ?>
          <li class="<?= $done ? 'done' : '' ?>"><span class="mark"><?= $done ? '✓' : '' ?></span><span class="tl-k"><?= $label ?></span>
            <b class="<?= ($b[$k] ?? '') === '' ? 'na' : '' ?>"><?= h($date($k)) ?></b></li>
          <?php endforeach ?>
        </ol>
      </section>

      <section id="hinh-anh" class="box">
        <h2 class="box-hd"><span class="num">4</span>Hình ảnh đính kèm <span class="count">(<?= count($photos) ?>)</span></h2>
        <?php if ($photos): ?>
        <div class="photos">
          <?php foreach ($photos as $p): ?><a href="<?= h($p['url']) ?>" target="_blank" rel="noopener"><img loading="lazy" src="<?= h($p['url']) ?>" alt="<?= h($p['caption'] ?? '') ?>"></a><?php endforeach ?>
        </div>
        <?php else: ?><p class="na">Chưa có hình ảnh đính kèm.</p><?php endif ?>
      </section>

      <section id="tep" class="box">
        <h2 class="box-hd"><span class="num">5</span>Tệp đính kèm</h2>
        <?php if ($files): ?>
        <ul class="files"><?php foreach ($files as $fl): ?><li><span><?= h($fl['name']) ?></span><?= $join ?></li><?php endforeach ?></ul>
        <?php else: ?><p class="na">Chưa có tệp đính kèm.</p><?php endif ?>
      </section>

      <section id="ket-qua" class="box">
        <h2 class="box-hd"><span class="num">6</span>Thông báo kết quả</h2>
        <?= trim($b['result'] ?? '') !== '' ? '<div class="prose">' . desc_html($b['result']) . '</div>' : '<p class="na">Chưa có thông báo kết quả.</p>' ?>
      </section>
    </div>

    <aside class="d-side">
      <div class="box side">
        <span class="side-t">Giá trị gói thầu ước tính</span>
        <span class="side-v"><?= h(value_full($b['valueVnd'] ?? 0)) ?></span>
        <dl class="side-dates">
          <div><dt>Mở thầu</dt><dd><?= h($date('openDate')) ?></dd></div>
          <div><dt>Đóng thầu</dt><dd><?= h($date('deadline')) ?></dd></div>
        </dl>
        <?= $joinBtn('btn-block') ?>
      </div>
      <div class="box side">
        <span class="side-t">Tìm hiểu thêm về dự án</span>
        <p>Nhận cập nhật hồ sơ, thay đổi tiến độ và kết quả.</p>
        <a class="btn btn-outline" href="<?= tel() ?>">Hotline <?= HOTLINE ?></a>
      </div>
    </aside>
  </div>
</div>

<?php if ($canJoin): ?>
<dialog id="join" class="modal" aria-labelledby="join-title">
  <div class="modal-hd">
    <div><h2 id="join-title">Đăng ký tham gia gói thầu</h2><p>Điền thông tin để tham gia gói thầu này</p></div>
    <button class="x" type="button" data-close aria-label="Đóng">✕</button>
  </div>
  <form class="modal-body" data-endpoint="/api/join.php" data-remember novalidate>
    <span class="modal-sub">Thông tin nhà thầu</span>
    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
    <label>Tên nhà thầu / nhà cung cấp *<input name="name" required minlength="2" maxlength="150" autocomplete="organization"></label>
    <label>Email<input name="email" type="email" maxlength="120" placeholder="email@congty.vn" autocomplete="email"></label>
    <label>Số điện thoại *<input name="phone" type="tel" required pattern="[0-9 .+]{10,16}" placeholder="09xx xxx xxx" autocomplete="tel" inputmode="tel"></label>
    <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <p class="err" role="alert" hidden></p>
    <button class="btn btn-navy btn-block btn-lg" type="submit">Gửi thông tin</button>
    <p class="fine">Vua Thầu dùng thông tin này để liên hệ và gửi hồ sơ gói thầu cho bạn.</p>
  </form>
  <div class="modal-body done" role="status" hidden>
    <span class="tick">✓</span>
    <h3>Đã gửi thông tin</h3>
    <p>Vua Thầu sẽ liên hệ để xác nhận hồ sơ năng lực của bạn. Mã hồ sơ <b data-ref></b>.</p>
    <button class="btn btn-navy" type="button" data-close>Đóng</button>
  </div>
</dialog>
<?php endif ?>
<?php require __DIR__ . '/_add-form.php'; ?>

<script>
addEventListener('DOMContentLoaded', () => {
  const id = document.querySelector('.d-clock').dataset.id;

  // Đếm ngược mỗi giây.
  const timer = document.querySelector('.d-timer'), cells = timer.querySelectorAll('b');
  const tick = () => {
    const s = Math.max(0, Math.floor(timer.dataset.target - Date.now() / 1000));
    [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60]
      .forEach((n, i) => { cells[i].textContent = i ? String(n).padStart(2, '0') : n; });
  };
  tick();
  setInterval(tick, 1000);

  // Tab: tô tab của khối đang xem.
  const tabs = $$('.d-tabs a');
  const spy = () => {
    let on = tabs[0];
    tabs.forEach(t => { if (document.querySelector(t.hash).getBoundingClientRect().top < 180) on = t; });
    tabs.forEach(t => t.toggleAttribute('aria-current', t === on));
  };
  addEventListener('scroll', spy, {passive: true});
  spy();

  // Lưu dự án: chỉ trên máy người xem.
  const save = document.querySelector('[data-save]');
  const paint = () => {
    const on = (store.get('vt-fav') || []).includes(id);
    save.setAttribute('aria-pressed', on);
    save.textContent = on ? '★' : '☆';
  };
  save.addEventListener('click', () => {
    const f = store.get('vt-fav') || [], i = f.indexOf(id);
    i < 0 ? f.push(id) : f.splice(i, 1);
    store.set('vt-fav', f);
    paint();
  });
  paint();

  // Đã tham gia gói này: thay "Tham gia để xem" bằng ghi chú, không mở số khách (xem SPEC.md).
  const joined = () => {
    $$('[data-hidden]').forEach(e => { e.hidden = true; });
    $$('[data-joined]').forEach(e => { e.hidden = false; });
  };
  if ((store.get('vt-joined') || []).includes(id)) joined();
  document.addEventListener('sent', e => {
    if (!e.target.closest('#join')) return;
    store.set('vt-joined', [...new Set([...(store.get('vt-joined') || []), id])]);
    joined();
  });
});
</script>
<?php page_foot();

<?php
// Khung chung của bid.vuathau.com.vn theo bản thiết kế "Mời thầu" (Claude Design, 02/12/2026).
const ICON_PHONE = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFB21E" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
const ICON_NEXT = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

function tel(): string { return 'tel:' . str_replace(' ', '', HOTLINE); }

function page_head(string $title, string $desc, string $path): void { ?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<link rel="canonical" href="<?= h(SITE . $path) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Vua Thầu">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= h(SITE . $path) ?>">
<meta property="og:image" content="<?= SITE ?>/logo.png">
<link rel="icon" href="/favicon.png" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="/bid.css?v=5">
</head>
<body>
<header class="hd">
  <div class="wrap hd-in">
    <a href="/" class="hd-logo"><img src="/logo.png" alt="Vua Thầu" width="144" height="48"></a>
    <nav class="hd-nav" aria-label="Điều hướng chính">
      <a href="https://vuathau.com.vn/nha-thau/">Dành cho nhà thầu</a>
      <a href="/" aria-current="page">Mời thầu</a>
    </nav>
    <a class="hd-tel" href="<?= tel() ?>" aria-label="Gọi hotline <?= HOTLINE ?>"><?= ICON_PHONE ?><span><?= HOTLINE ?></span></a>
    <button class="hd-btn" type="button" data-open="login" data-guest>Đăng nhập</button>
    <details class="hd-user" data-member>
      <summary><span class="ava" data-user-initial></span><span class="hd-user-name" data-user-name></span><span class="caret">▼</span></summary>
      <div class="hd-user-menu">
        <div><b data-user-name></b><span data-user-phone></span></div>
        <button type="button" data-logout>Đăng xuất</button>
      </div>
    </details>
  </div>
</header>
<main>
<?php }

function page_foot(): void { ?>
</main>
<footer class="ft">
  <div class="wrap ft-in">
    <div class="ft-brand">
      <img src="/logo.png" alt="Vua Thầu" width="156" height="52">
      <p>Nền tảng kết nối nhà thầu</p>
      <a class="ft-tel" href="<?= tel() ?>">Hotline: <?= HOTLINE ?></a>
    </div>
    <nav class="ft-col" aria-label="Vua Thầu">
      <span>Vua Thầu</span>
      <a href="https://vuathau.com.vn/">Trang chủ</a>
      <a href="/">Dự án mời thầu</a>
    </nav>
    <nav class="ft-col" aria-label="Dành cho nhà thầu">
      <span>Dành cho nhà thầu</span>
      <a href="https://vuathau.com.vn/nha-thau/">Đăng ký đối tác</a>
      <a href="/#them-du-an">Đăng tải dự án</a>
    </nav>
  </div>
  <div class="wrap ft-copy">© <?= date('Y') ?> Vua Thầu. All rights reserved.</div>
</footer>
<dialog id="login" class="modal" aria-labelledby="login-title">
  <div class="modal-hd modal-hd-navy">
    <div><img src="/logo.png" alt="Vua Thầu" width="96" height="32"><h2 id="login-title">Đăng nhập</h2><p>Nhập tên và số điện thoại để tiếp tục</p></div>
    <button class="x" type="button" data-close aria-label="Đóng">✕</button>
  </div>
  <form class="modal-body" data-login novalidate>
    <label>Tên công ty / cá nhân *<input name="name" required minlength="2" maxlength="150" placeholder="Công ty TNHH..." autocomplete="organization"></label>
    <label>Số điện thoại *<input name="phone" type="tel" required placeholder="09xx xxx xxx" autocomplete="tel" inputmode="numeric"></label>
    <p class="err" role="alert" hidden></p>
    <button class="btn btn-navy btn-block btn-lg" type="submit">Đăng nhập</button>
    <p class="fine">Chưa cần mật khẩu. Lần đầu đăng nhập sẽ tự tạo tài khoản.</p>
  </form>
</dialog>
<script src="/bid.js?v=5" defer></script>
</body>
</html>
<?php }

function status_dot(string $st): string { return '<span class="dot dot-' . $st . '"></span>' . STATUS[$st]; }

// Thẻ dự án ở trang danh sách.
function bid_card(array $b): void {
    $st = status($b); ?>
<a class="card<?= $st === 'dong' ? ' card-closed' : '' ?>" href="<?= h(bid_url($b)) ?>">
  <div class="card-band"><span><?= h(bid_cat($b)) ?></span><span class="card-st"><?= status_dot($st) ?></span></div>
  <h2 class="card-title"><?= h($b['title']) ?></h2>
  <div class="card-meta"><?php if (!empty($b['province'])): ?><span>📍 <?= h($b['province']) ?></span><?php endif ?><span>Giá trị: <strong><?= h(value_short($b['valueVnd'] ?? 0)) ?></strong></span></div>
  <div class="card-dates">
    <div><span>Phát hành</span><b><?= h(vn_date(substr($b['publishedAt'] ?? '', 0, 10)) ?: '—') ?></b></div>
    <div><span>Kết thúc</span><b><?= h(vn_date($b['deadline'])) ?></b></div>
  </div>
  <span class="card-join">Tham gia<?= ICON_NEXT ?></span>
</a>
<?php }

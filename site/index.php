<?php
// Danh sách dự án mời thầu (thiết kế A). Lọc + phân trang bằng query string để chạy được cả khi tắt JS.
require __DIR__ . '/_data.php';
require __DIR__ . '/_layout.php';
const PER_PAGE = 9;

$all = bids();
$g = fn($k) => trim((string)($_GET[$k] ?? ''));
$f = ['tu' => $g('tu'), 'den' => $g('den'), 'dd' => $g('dd'), 'hm' => $g('hm'), 'tt' => $g('tt'), 'gia' => $g('gia')];

$uniq = function (callable $pick) use ($all) {
    $v = array_values(array_unique(array_filter(array_merge(...array_map(fn($b) => (array)$pick($b), $all)))));
    sort($v);
    return $v;
};
$cities = $uniq(fn($b) => $b['province'] ?? '');
$cats = $uniq(fn($b) => $b['categories'] ?? []);

$price = PRICES[$f['gia']] ?? null;
$list = array_values(array_filter($all, function ($b) use ($f, $price) {
    $pub = substr($b['publishedAt'] ?? '', 0, 10);
    $v = $b['valueVnd'] ?? 0;
    return ($f['tu'] === '' || $pub >= $f['tu']) && ($f['den'] === '' || $pub <= $f['den'])
        && ($f['dd'] === '' || ($b['province'] ?? '') === $f['dd'])
        && ($f['hm'] === '' || in_array($f['hm'], $b['categories'] ?? [], true))
        && ($f['tt'] === '' || status($b) === $f['tt'])
        && (!$price || ($v && $v >= $price[1] && $v < $price[2]));
}));
usort($list, fn($a, $b) => strcmp($b['publishedAt'] ?? '', $a['publishedAt'] ?? ''));

$pages = max(1, (int)ceil(count($list) / PER_PAGE));
$page = min($pages, max(1, (int)($_GET['trang'] ?? 1)));
$link = fn($p) => '/?' . http_build_query(array_filter($f + ['trang' => $p > 1 ? $p : '']));

page_head('Dự án đang mời thầu | Vua Thầu',
    'Danh sách công trình đang mời thầu trên Vua Thầu: xem quy mô, hạng mục, địa điểm và gửi hồ sơ năng lực để nhận mời báo giá.', '/');
?>
<section class="hero">
  <div class="hero-deco" aria-hidden="true"></div>
  <div class="wrap hero-in">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="https://vuathau.com.vn/">Trang chủ</a><span>/</span><span aria-current="page">Dự án mời thầu</span></nav>
    <div class="hero-row">
      <div class="hero-text">
        <span class="eyebrow">MỜI THẦU</span>
        <h1>Dự án đang mời thầu</h1>
        <p>Xem quy mô, hạng mục, địa điểm và gửi hồ sơ năng lực để nhận mời báo giá.</p>
      </div>
      <button class="btn btn-gold btn-lg" type="button" data-open="add"><span class="plus">+</span>Thêm dự án</button>
    </div>
  </div>
</section>

<div class="wrap list">
  <form class="filters" method="get" action="/" role="search">
    <label>Từ ngày<input type="date" name="tu" value="<?= h($f['tu']) ?>" data-auto></label>
    <label>Đến ngày<input type="date" name="den" value="<?= h($f['den']) ?>" data-auto></label>
    <label>Địa điểm<select name="dd" data-auto>
      <option value="">Tất cả địa điểm</option>
      <?php foreach ($cities as $c): ?><option<?= $f['dd'] === $c ? ' selected' : '' ?>><?= h($c) ?></option><?php endforeach ?>
    </select></label>
    <label>Hạng mục<select name="hm" data-auto>
      <option value="">Tất cả hạng mục</option>
      <?php foreach ($cats as $c): ?><option<?= $f['hm'] === $c ? ' selected' : '' ?>><?= h($c) ?></option><?php endforeach ?>
    </select></label>
    <label>Trạng thái<select name="tt" data-auto>
      <option value="">Tất cả trạng thái</option>
      <?php foreach (STATUS as $k => $l): ?><option value="<?= $k ?>"<?= $f['tt'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?>
    </select></label>
    <label>Giá trị gói thầu<select name="gia" data-auto>
      <option value="">Tất cả</option>
      <?php foreach (PRICES as $k => [$l]): ?><option value="<?= $k ?>"<?= $f['gia'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?>
    </select></label>
    <noscript><button class="btn btn-navy">Lọc</button></noscript>
  </form>

  <div class="list-head">
    <span><strong><?= count($list) ?></strong> dự án phù hợp</span>
    <?php if (array_filter($f)): ?><a href="/" class="link-btn">Xoá bộ lọc</a><?php endif ?>
  </div>

  <?php if ($list): ?>
  <div class="grid">
    <?php foreach (array_slice($list, ($page - 1) * PER_PAGE, PER_PAGE) as $b) bid_card($b); ?>
  </div>
  <?php else: ?>
  <div class="empty"><?= $all ? 'Không có dự án phù hợp với bộ lọc.' : 'Chưa có dự án đang mời thầu. Gọi ' . HOTLINE . ' để được báo khi có gói thầu mới.' ?></div>
  <?php endif ?>

  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="Phân trang">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
    <a href="<?= h($link($p)) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
    <?php endfor ?>
    <a class="pager-next" href="<?= h($link($page % $pages + 1)) ?>">Tiếp →</a>
  </nav>
  <?php endif ?>
</div>

<?php require __DIR__ . '/_add-form.php'; ?>
<script>
document.querySelectorAll('[data-auto]').forEach(el => el.addEventListener('change', () => el.form.submit()));
</script>
<?php page_foot();

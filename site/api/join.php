<?php
// Nhà thầu bấm "Tham gia gói thầu" trên trang chi tiết.
require __DIR__ . '/_notify.php';

$f = input();
$b = bid((int)($f['id'] ?? 0));
if (!$b) fail(404, 'Dự án không còn mời thầu.');
if (status($b) !== 'dang') fail(410, 'Gói thầu này hiện không nhận đăng ký (' . mb_strtolower(STATUS[status($b)]) . ').');

$name = field($f, 'name', 150);
$phone = phone($f);
if (mb_strlen($name) < 2 || !$phone) fail(422, 'Vui lòng nhập tên nhà thầu và số điện thoại hợp lệ (10 số, bắt đầu bằng 0).');

$ref = ref('VT-BID-');
notify("Nhà thầu tham gia: {$b['title']}", [
    "Mã hồ sơ: $ref",
    "Dự án: {$b['title']} ({$b['code']})",
    "Nhà thầu: $name",
    "Số điện thoại: $phone",
], SITE . bid_url($b));
echo json_encode(['ok' => true, 'ref' => $ref]);

<?php
// Chủ đầu tư gửi dự án mới từ drawer "Thêm dự án" (sale xác nhận rồi mới nhập vào Pro để đăng).
require __DIR__ . '/_notify.php';

$f = input();
$name = field($f, 'name', 100);
$phone = phone($f);
$email = field($f, 'email', 120);
if (mb_strlen($name) < 2 || !$phone) fail(422, 'Vui lòng nhập tên khách hàng và số điện thoại hợp lệ (10 số, bắt đầu bằng 0).');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail(422, 'Email chưa hợp lệ.');

$date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k] ?? '') ? date('d/m/Y', strtotime($f[$k])) : '';
$ref = ref('VT-DA-');
$rows = [
    "Mã yêu cầu: $ref",
    "Khách hàng / Chủ đầu tư: $name",
    "Số điện thoại: $phone",
    'Email: ' . $email,
    'Tên dự án: ' . field($f, 'project'),
    'Loại hình: ' . field($f, 'type', 60),
    'Giá trị dự án: ' . field($f, 'value', 60),
    'Tỉnh / thành phố: ' . field($f, 'province', 60),
    'Hạng mục mời thầu: ' . field($f, 'category', 60),
    'DT khuôn viên / xây dựng / tổng sàn (m²): ' . implode(' / ', array_map(fn($k) => field($f, $k, 12) ?: '—', ['land', 'build', 'floor_area'])),
    'Số tầng: ' . field($f, 'floors', 6),
    'Khởi công / hoàn công: ' . ($date('start') ?: '—') . ' / ' . ($date('finish') ?: '—'),
    'Mở thầu / đóng thầu: ' . ($date('open') ?: '—') . ' / ' . ($date('close') ?: '—'),
];
// Bỏ dòng trống cho card gọn.
$rows = array_values(array_filter($rows, fn($r) => !preg_match('/: (—( \/ —)*)?$/u', $r)));
notify('Dự án mời thầu mới: ' . (field($f, 'project') ?: $name), $rows, '', $email);
echo json_encode(['ok' => true, 'ref' => $ref]);

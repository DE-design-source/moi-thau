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
$pair = fn(string ...$v) => array_filter($v) ? implode(' / ', array_map(fn($x) => $x ?: '—', $v)) : '';
$project = field($f, 'project');
$ref = ref('VT-DA-');
notify("[Dự án mời thầu mới] " . ($project ?: $name), 'Có chủ đầu tư gửi dự án mời thầu:', [
    'Khách hàng' => $name,
    'Email' => $email,
    'Điện thoại' => $phone,
    'Tên dự án' => $project,
    'Loại hình' => field($f, 'type', 60),
    'Giá trị dự án' => field($f, 'value', 60),
    'Tỉnh / thành phố' => field($f, 'province', 60),
    'Hạng mục mời thầu' => field($f, 'category', 60),
    'DT khuôn viên / xây dựng / tổng sàn (m²)' => $pair(field($f, 'land', 12), field($f, 'build', 12), field($f, 'floor_area', 12)),
    'Số tầng' => field($f, 'floors', 6),
    'Khởi công / hoàn công' => $pair($date('start'), $date('finish')),
    'Mở thầu / đóng thầu' => $pair($date('open'), $date('close')),
    'Mã yêu cầu' => $ref,
], '', 'orange', $email);
echo json_encode(['ok' => true, 'ref' => $ref]);

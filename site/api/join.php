<?php
// Nhà thầu bấm "Tham gia gói thầu" trên trang chi tiết -> nhóm Lark "Đăng ký thầu" + email,
// rồi ghi vào thẻ "Mời thầu" của khách hàng trong Pro (danh sách "Nhà thầu đăng ký").
require __DIR__ . '/_notify.php';

$f = input();
$b = bid((int)($f['id'] ?? 0));
if (!$b) fail(404, 'Dự án không còn mời thầu.');
if (status($b) !== 'dang') fail(410, 'Gói thầu này hiện không nhận đăng ký (' . mb_strtolower(STATUS[status($b)]) . ').');

$name = field($f, 'name', 150);
$phone = phone($f);
$email = field($f, 'email', 120);
if (mb_strlen($name) < 2 || !$phone) fail(422, 'Vui lòng nhập tên nhà thầu và số điện thoại hợp lệ (10 số, bắt đầu bằng 0).');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail(422, 'Email chưa hợp lệ.');

$ref = ref('VT-BID-');
$url = SITE . bid_url($b);
notify("[Đăng ký thầu] $name — {$b['title']}", 'Có nhà thầu/NCC đăng ký tham gia gói thầu:', [
    'Tên' => $name,
    'Email' => $email,
    'Điện thoại' => $phone,
    'Gói thầu' => [$b['title'], $url],
    'Mã dự án' => $b['code'] ?? '',
    'Mã hồ sơ' => $ref,
], $url, 'blue', $email);
pro_register((int)$b['id'], $name, $phone, $ref);
echo json_encode(['ok' => true, 'ref' => $ref]);

// POST /public/bids/:id/registrations của Pro (khoá BID_SYNC_KEY, env). Lỗi thì bỏ qua: Lark + email đã có đủ thông tin.
function pro_register(int $id, string $name, string $phone, string $ref): void {
    $key = getenv('BID_SYNC_KEY');
    if (!$key) return;
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 5, 'ignore_errors' => true,
        'header' => "Content-Type: application/json\r\nX-Bid-Key: $key\r\n",
        'content' => json_encode(['name' => $name, 'phone' => $phone, 'ref' => $ref, 'source' => 'Vua Thầu'], JSON_UNESCAPED_UNICODE)]]);
    $r = @file_get_contents(pro_api() . "/public/bids/$id/registrations", false, $ctx);
    if ($r === false || !str_contains($http_response_header[0] ?? '', ' 200')) error_log("pro_register $id $ref: " . ($http_response_header[0] ?? 'no response'));
}

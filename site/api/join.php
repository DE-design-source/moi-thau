<?php
// Nhà thầu bấm "Tham gia gói thầu" trên trang chi tiết -> nhóm Lark "Đăng ký thầu" + email,
// rồi ghi vào thẻ "Mời thầu" của khách hàng trong Pro (danh sách "Nhà thầu đăng ký"; Pro tự ghi 1 dòng vào Lark Sheet).
require __DIR__ . '/_notify.php';

$f = input();
$b = bid((int)($f['id'] ?? 0));
if (!$b) fail(404, 'Dự án không còn mời thầu.');
if (status($b) !== 'dang') fail(410, 'Gói thầu này hiện không nhận đăng ký (' . mb_strtolower(STATUS[status($b)]) . ').');

$name = field($f, 'name', 150);
$phone = phone($f);
if (mb_strlen($name) < 2 || !$phone) fail(422, 'Vui lòng nhập tên nhà thầu và số điện thoại hợp lệ (10 số, bắt đầu bằng 0).');

$ref = ref('VT-BID-');
$url = SITE . bid_url($b);
notify("[Đăng ký thầu] $name — {$b['title']}", 'Có nhà thầu/NCC đăng ký tham gia gói thầu:', [
    'Tên' => $name,
    'Điện thoại' => $phone,
    'Gói thầu' => [$b['title'], $url],
    'Mã dự án' => $b['code'] ?? '',
    'Mã hồ sơ' => $ref,
], $url, 'blue');
pro_register((int)$b['id'], $name, $phone, $ref);
echo json_encode(['ok' => true, 'ref' => $ref]);

// POST /public/bids/:id/registrations của Pro (khoá BID_SYNC_KEY, env). Lỗi thì vào hàng chờ gửi lại (_outbox.php).
function pro_register(int $id, string $name, string $phone, string $ref): void {
    if (!getenv('BID_SYNC_KEY')) return;
    send_or_queue(['kind' => 'pro', 'path' => "/public/bids/$id/registrations",
        'body' => json_encode(['name' => $name, 'phone' => $phone, 'ref' => $ref, 'source' => 'Vua Thầu'], JSON_UNESCAPED_UNICODE)]);
}

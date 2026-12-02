<?php
// Phần chung của các form (lấy từ vuathau.com.vn site/api/_lib.php): đọc JSON, chống spam, gửi mail.
// MAIL_TO (env, nhiều địa chỉ cách nhau dấu phẩy) — để trong env server, không ghi vào repo công khai.
const FROM = '=?UTF-8?B?VnVhIFRo4bqndQ==?= <no-reply@vuathau.com.vn>'; // "Vua Thầu"
const PHONE_RE = '/^(0|\+84)\d{9,10}$/';
date_default_timezone_set('Asia/Ho_Chi_Minh');
header('Content-Type: application/json; charset=utf-8');

function fail(int $code, string $msg) { http_response_code($code); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit; }

// Trả body JSON; dừng request khi không phải POST, JSON hỏng, dính honeypot hoặc gửi lại quá nhanh.
function input(): array {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST only');
    $f = json_decode(file_get_contents('php://input'), true);
    if (!is_array($f)) fail(400, 'Dữ liệu không hợp lệ.');
    if (!empty($f['website'])) { echo json_encode(['ok' => true, 'ref' => 'VT-000000']); exit; } // honeypot: giả vờ thành công
    // ponytail: chống spam theo IP bằng file trong tmp, đổi sang rate limiter thật nếu spam lọt qua
    if (is_file(lock()) && time() - filemtime(lock()) < 30) fail(429, 'Bạn vừa gửi, vui lòng thử lại sau ít phút.');
    return $f;
}

function lock(): string { return sys_get_temp_dir() . '/moithau-form-' . md5($_SERVER['REMOTE_ADDR'] ?? ''); }

// Một dòng, giới hạn độ dài (không để CR/LF lọt vào header hay bố cục mail).
function field(array $f, string $k, int $max = 200): string {
    return trim(preg_replace('/[\r\n\t]+/', ' ', mb_substr((string)($f[$k] ?? ''), 0, $max)));
}

// Gửi mail tới MAIL_TO, trả false khi lỗi hoặc chưa cấu hình (còn kênh Lark).
function deliver(string $subject, array $lines, string $replyTo = ''): bool {
    $to = getenv('MAIL_TO');
    if (!$to) return false;
    $lines[] = 'Thời gian: ' . date('d/m/Y H:i');
    $lines[] = 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? '');
    $headers = "From: " . FROM . ($replyTo ? "\r\nReply-To: $replyTo" : '')
        . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', implode("\n", $lines) . "\n", $headers);
}

function ref(string $prefix): string { return $prefix . strtoupper(bin2hex(random_bytes(3))); }

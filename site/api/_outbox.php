<?php
// Hàng chờ gửi lại cho card Lark và đăng ký sang Pro: gửi lỗi (mất mạng, bên kia lỗi) thì job thành 1 file trong OUTBOX_DIR,
// cron chạy `php api/_outbox.php` vài phút một lần để gửi lại, cũ trước mới sau. Job chỉ có loại + đường dẫn + body:
// webhook và khoá lấy từ env lúc gửi, không nằm trên đĩa. Lỗi quá 3 ngày thì thôi gửi, đổi đuôi thành .dead (còn nguyên file).
// ponytail: không chống trùng; gửi được nhưng mất phản hồi (quá 5s) thì lần gửi lại tạo bản thứ hai, Pro chống trùng theo ref nếu cần.

const OUTBOX_GIVE_UP = 3 * 86400;

function outbox(): string { return getenv('OUTBOX_DIR') ?: sys_get_temp_dir() . '/moithau-outbox'; }

// Gửi ngay, lỗi thì xếp hàng. true = đã gửi hoặc đã vào hàng chờ.
function send_or_queue(array $job): bool {
    if (send($job)) return true;
    $dir = outbox();
    $file = $dir . '/' . date_create()->format('Ymd-His-u-') . bin2hex(random_bytes(4)) . '.json';
    $ok = (is_dir($dir) || @mkdir($dir, 0770, true))
        && @file_put_contents("$file.tmp", json_encode($job, JSON_UNESCAPED_UNICODE)) !== false && rename("$file.tmp", $file);
    error_log("outbox: {$job['kind']} lỗi, " . ($ok ? 'xếp hàng ' . basename($file) : 'KHÔNG ghi được hàng chờ: ' . $job['body']));
    return $ok;
}

// $job = ['kind' => 'lark'|'pro', 'path' => '/public/bids/ID/registrations' (pro), 'body' => chuỗi JSON]
function send(array $job): bool {
    $pro = $job['kind'] === 'pro';
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 5, 'ignore_errors' => true,
        'header' => "Content-Type: application/json\r\n" . ($pro ? 'X-Bid-Key: ' . getenv('BID_SYNC_KEY') . "\r\n" : ''),
        'content' => $job['body']]]);
    $r = @file_get_contents($pro ? pro_api() . $job['path'] : (string)getenv('LARK_WEBHOOK'), false, $ctx);
    if ($pro) return $r !== false && str_contains($http_response_header[0] ?? '', ' 200');
    $r = json_decode((string)$r, true);
    return ($r['code'] ?? $r['StatusCode'] ?? -1) === 0;
}

function outbox_flush(): void {
    $dir = outbox();
    $lock = @fopen("$dir/.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return; // thư mục chưa có (chưa từng lỗi) hoặc lần chạy trước chưa xong
    foreach (glob("$dir/*.json") ?: [] as $f) { // tên bắt đầu bằng thời gian (tới micro giây) nên glob ra đúng thứ tự cũ -> mới
        $job = json_decode((string)file_get_contents($f), true);
        if (is_array($job) && send($job)) { unlink($f); error_log('outbox: đã gửi lại ' . basename($f)); }
        elseif (time() - filemtime($f) > OUTBOX_GIVE_UP) { rename($f, "$f.dead"); error_log('outbox: thôi gửi ' . basename($f)); }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['argv'][0] ?? '') === __FILE__) {
    require __DIR__ . '/../_data.php';
    outbox_flush();
}

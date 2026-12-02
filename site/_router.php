<?php
// Chỉ dùng khi chạy thử bằng `php -S ... -t site site/_router.php`: làm thay rewrite + chặn file "_*" của Apache.
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/du-an/(\d+)-?([a-z0-9-]*)/?$#', $p, $m)) {
    $_GET += ['id' => $m[1], 'slug' => $m[2]];
    require __DIR__ . '/du-an.php';
    return true;
}
if (preg_match('#(^|/)_#', $p)) { http_response_code(403); return true; }
return false;

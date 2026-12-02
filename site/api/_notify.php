<?php
// Dùng chung cho join.php / add.php: card Lark + email. Thành công khi ít nhất 1 kênh gửi được.
require __DIR__ . '/_lib.php';
require __DIR__ . '/../_data.php';

function notify(string $title, array $rows, string $url, string $replyTo = ''): void {
    $larked = lark($title, array_merge($rows, ['Thời gian: ' . date('d/m/Y H:i')]), $url);
    $mailed = deliver("[Vua Thầu] $title", array_merge($rows, $url ? ['', "Link: $url"] : []), $replyTo);
    if (!$larked && !$mailed) fail(500, 'Chưa gửi được, vui lòng gọi ' . HOTLINE . ' hoặc thử lại sau.');
    touch(lock());
}

// Webhook bot nhóm Lark (env LARK_WEBHOOK). Nội dung người dùng nhập đi dạng plain_text, không phải lark_md.
function lark(string $title, array $rows, string $url): bool {
    $hook = getenv('LARK_WEBHOOK');
    if (!$hook) return false;
    $elements = [['tag' => 'div', 'text' => ['tag' => 'plain_text', 'content' => implode("\n", $rows)]]];
    if ($url) $elements[] = ['tag' => 'action', 'actions' => [['tag' => 'button', 'type' => 'primary', 'url' => $url,
        'text' => ['tag' => 'plain_text', 'content' => 'Xem trang dự án']]]];
    $body = json_encode(['msg_type' => 'interactive', 'card' => ['config' => ['wide_screen_mode' => true],
        'header' => ['template' => 'orange', 'title' => ['tag' => 'plain_text', 'content' => $title]],
        'elements' => $elements]], JSON_UNESCAPED_UNICODE);
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 5, 'ignore_errors' => true,
        'header' => "Content-Type: application/json\r\n", 'content' => $body]]);
    $r = json_decode((string)@file_get_contents($hook, false, $ctx), true);
    return ($r['code'] ?? $r['StatusCode'] ?? -1) === 0;
}

function phone(array $f): string {
    $p = preg_replace('/[\s.]/', '', field($f, 'phone', 20));
    return preg_match(PHONE_RE, $p) ? $p : '';
}

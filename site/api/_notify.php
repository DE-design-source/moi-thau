<?php
// Dùng chung cho join.php / add.php: card Lark (theo mẫu card nhóm "Đăng ký thầu" của Dezon) + email.
// Thành công khi ít nhất 1 kênh gửi được.
require __DIR__ . '/_lib.php';
require __DIR__ . '/../_data.php';

// $fields: [nhãn => giá trị], giá trị rỗng bị bỏ, giá trị [chữ, url] thành link. Tự thêm "Nguồn: Vua Thầu" + thời gian.
function notify(string $title, string $intro, array $fields, string $url, string $template, string $replyTo = ''): void {
    $fields = array_filter($fields + ['Nguồn' => 'Vua Thầu'], fn($v) => $v !== '');
    $md = $intro . "\n";
    $mail = [$intro, ''];
    foreach ($fields as $k => $v) {
        $md .= "\n**$k:** " . (is_array($v) ? '[' . md($v[0]) . '](' . $v[1] . ')' : md($v));
        $mail[] = "$k: " . (is_array($v) ? "$v[0] — $v[1]" : $v);
    }
    $md .= "\n**Thời gian:** " . date('d/m/Y H:i');
    $larked = lark($title, $template, $md, $url);
    $mailed = deliver("[Vua Thầu] $title", $mail, $replyTo);
    if (!$larked && !$mailed) fail(500, 'Chưa gửi được, vui lòng gọi ' . HOTLINE . ' hoặc thử lại sau.');
    touch(lock());
}

// Bỏ ký tự điều khiển lark_md (<at …>, [link](…), **đậm**, `code`) khỏi chữ người dùng nhập.
function md(string $s): string { return trim(preg_replace('/[<>\[\]*`\\\\]/u', '', $s)); }

// Webhook bot nhóm Lark (env LARK_WEBHOOK).
function lark(string $title, string $template, string $md, string $url): bool {
    $hook = getenv('LARK_WEBHOOK');
    if (!$hook) return false;
    $elements = [['tag' => 'div', 'text' => ['tag' => 'lark_md', 'content' => $md]]];
    if ($url) $elements[] = ['tag' => 'action', 'actions' => [['tag' => 'button', 'type' => 'default', 'url' => $url,
        'text' => ['tag' => 'plain_text', 'content' => 'Xem trang dự án']]]];
    $body = json_encode(['msg_type' => 'interactive', 'card' => ['config' => ['wide_screen_mode' => true],
        'header' => ['template' => $template, 'title' => ['tag' => 'plain_text', 'content' => $title]],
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

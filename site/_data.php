<?php
// Dự án mời thầu: đọc API công khai của Pro ({"ok":true,"result":[...]}, hợp đồng trong SPEC.md), cache BID_TTL giây.
// Pro lỗi thì dùng bản cache cũ và chỉ thử lại sau BID_TTL. BID_SOURCE (env) trỏ được sang file JSON mẫu khi chạy thử.
date_default_timezone_set('Asia/Ho_Chi_Minh');
const BID_TTL = 300;
const SITE = 'https://bid.vuathau.com.vn';
const HOTLINE = '0986 481 239';
const STATUS = ['dang' => 'Đang mời thầu', 'sap' => 'Sắp mở thầu', 'dong' => 'Đã đóng thầu'];
// Khoảng giá ở bộ lọc: [nhãn, từ, đến) tính bằng đồng.
const PRICES = ['duoi-800tr' => ['Dưới 800 triệu', 0, 8e8], '800tr-2ty' => ['800 triệu – 2 tỷ', 8e8, 2e9],
                '2-5ty' => ['2 – 5 tỷ', 2e9, 5e9], 'tren-5ty' => ['Trên 5 tỷ', 5e9, INF]];

// Gốc API của Pro (env PRO_API để trỏ nơi khác).
function pro_api(): string { return rtrim(getenv('PRO_API') ?: 'https://pro.dezon.vn/api/v1', '/'); }

// Ảnh Pro trả dạng "/files/..." (kho công khai của Pro) -> nối gốc của PRO_API; dạng khác thì bỏ.
function pro_media(string $url): string {
    if (!str_starts_with($url, '/files/')) return '';
    $u = parse_url(pro_api());
    return ($u['scheme'] ?? 'https') . '://' . ($u['host'] ?? 'pro.dezon.vn') . (isset($u['port']) ? ':' . $u['port'] : '') . $url;
}

function bids(): array {
    static $list;
    if ($list !== null) return $list;
    $src = getenv('BID_SOURCE') ?: pro_api() . '/public/bids';
    $cache = sys_get_temp_dir() . '/vuathau-bids-' . md5($src) . '.json';
    if (!is_file($cache) || time() - filemtime($cache) >= BID_TTL) {
        $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: bid.vuathau.com.vn\r\n"]]);
        $j = json_decode((string)@file_get_contents($src, false, $ctx), true);
        if (is_array($j['result'] ?? null)) file_put_contents($cache, json_encode($j['result'], JSON_UNESCAPED_UNICODE), LOCK_EX);
        elseif (is_file($cache)) touch($cache); // giữ bản cũ, không gọi lại Pro ở mọi request
    }
    $list = is_file($cache) ? (json_decode(file_get_contents($cache), true) ?: []) : [];
    return $list = array_values(array_filter($list, fn($b) => !empty($b['id']) && !empty($b['deadline'])));
}

function bid(int $id): ?array {
    foreach (bids() as $b) if ((int)$b['id'] === $id) return $b;
    return null;
}

// Mở thầu từ đầu ngày openDate, đóng thầu hết ngày deadline (giờ Việt Nam);
// closed = sale đã chuyển khách sang "Chọn thầu" / "Không chọn" ở tab Mời thầu của Pro.
function opens_at(array $b): int { return empty($b['openDate']) ? 0 : strtotime($b['openDate'] . ' 00:00:00'); }
function closes_at(array $b): int { return strtotime($b['deadline'] . ' 23:59:59'); }
function status(array $b, ?int $now = null): string {
    $now ??= time();
    if (!empty($b['closed'])) return 'dong';
    return opens_at($b) > $now ? 'sap' : (closes_at($b) > $now ? 'dang' : 'dong');
}

// [ngày, giờ, phút, giây] còn lại tới $ts.
function countdown(int $ts, ?int $now = null): array {
    $s = max(0, $ts - ($now ?? time()));
    return [intdiv($s, 86400), intdiv($s % 86400, 3600), intdiv($s % 3600, 60), $s % 60];
}

function value_short($v): string {
    if (!$v) return 'Liên hệ';
    if ($v < 1e9) return round($v / 1e6) . ' triệu';
    return str_replace('.', ',', rtrim(rtrim(number_format($v / 1e9, 1, '.', ''), '0'), '.')) . ' tỷ';
}
function value_full($v): string { return $v ? number_format($v, 0, '.', ',') . ' VNĐ' : 'Chưa xác định'; }

function vn_date(string $iso): string { return $iso ? date('d/m/Y', strtotime($iso)) : ''; }
function bid_url(array $b): string { return '/du-an/' . (int)$b['id'] . '-' . $b['slug'] . '/'; }
function bid_cat(array $b): string { return $b['categories'][0] ?? ($b['projectType'] ?? ''); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Mô tả sale gõ trong Pro: dòng "1. …" thành tiêu đề, dòng "- …" thành gạch đầu dòng, còn lại là đoạn văn.
function desc_html(string $text): string {
    $out = ''; $inList = false;
    foreach (preg_split('/\R/u', trim($text)) as $line) {
        $line = trim($line);
        $li = preg_match('/^[-•*+]\s*(.+)$/u', $line, $m);
        if ($inList && !$li) { $out .= '</ul>'; $inList = false; }
        if ($line === '') continue;
        if ($li) { $out .= ($inList ? '' : '<ul>') . '<li>' . h($m[1]) . '</li>'; $inList = true; }
        elseif (preg_match('/^\d+[.)]\s/u', $line)) $out .= '<h3>' . h($line) . '</h3>';
        else $out .= '<p>' . h($line) . '</p>';
    }
    return $out . ($inList ? '</ul>' : '');
}

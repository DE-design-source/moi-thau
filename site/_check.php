<?php
// Tự kiểm phần logic thuần: php site/_check.php (in "ok" hoặc dừng ở dòng sai).
require __DIR__ . '/api/_notify.php'; // kéo theo _lib.php + _data.php
function check(bool $ok, string $what): void { if (!$ok) { fwrite(STDERR, "SAI: $what\n"); exit(1); } }

$b = ['id' => 7, 'slug' => 'nha-pho', 'openDate' => '2026-12-15', 'deadline' => '2027-03-22'];
check(status($b, strtotime('2026-12-14 23:59:59')) === 'sap', 'trước ngày mở thầu = sắp mở');
check(status($b, strtotime('2026-12-15 00:00:00')) === 'dang', 'từ đầu ngày mở thầu = đang mời');
check(status($b, strtotime('2027-03-22 23:59:00')) === 'dang', 'còn mở trong ngày đóng thầu');
check(status($b, strtotime('2027-03-23 00:00:00')) === 'dong', 'đóng sau ngày đóng thầu');
check(status(['deadline' => '2027-03-22', 'openDate' => ''], strtotime('2026-01-01')) === 'dang', 'không có ngày mở = đang mời');
check(status($b + ['closed' => true], strtotime('2027-01-01')) === 'dong', 'sale đã chọn thầu = đóng');

check(countdown(100, 100) === [0, 0, 0, 0], 'hết giờ');
check(countdown(111 * 86400 + 2 * 3600 + 5 * 60 + 9, 0) === [111, 2, 5, 9], 'đếm ngược');
check(countdown(0, 50) === [0, 0, 0, 0], 'quá hạn không âm');

check(value_short(2.6e9) === '2,6 tỷ' && value_short(12e9) === '12 tỷ' && value_short(6.2e8) === '620 triệu', 'giá trị gọn');
check(value_short(0) === 'Liên hệ' && value_full(1.2e9) === '1,200,000,000 VNĐ' && value_full(null) === 'Chưa xác định', 'giá trị đủ');
check(bid_url($b) === '/du-an/7-nha-pho/' && vn_date('2027-03-22') === '22/03/2027' && vn_date('') === '', 'đường dẫn, ngày');

check(desc_html("1. Hiện trạng\n- Nhà 3 tầng\n- Ngõ <3m>\nGhi chú") === '<h3>1. Hiện trạng</h3><ul><li>Nhà 3 tầng</li><li>Ngõ &lt;3m&gt;</li></ul><p>Ghi chú</p>', 'mô tả');
check(desc_html("- a\n\n- b") === '<ul><li>a</li></ul><ul><li>b</li></ul>', 'dòng trống tách danh sách');

putenv('BID_SOURCE=' . __DIR__ . '/_sample.json');
check(count(bids()) === 11 && bid(123)['title'] === 'Thiết kế Trường Cao đẳng Cơ Điện Hà Nội', 'đọc JSON mẫu');
check(bid(999) === null, 'id không có');
check(md("Ryan <at id=all></at> [x](http://e) **b** `c`") === "Ryan at id=all/at x(http://e) b c", "lọc lark_md");
check(pro_media('/files/docs/a.jpg') === 'https://pro.dezon.vn/files/docs/a.jpg' && pro_media('img_v3_x') === '' && pro_media('https://x.vn/a.jpg') === '', 'đường dẫn ảnh Pro');
check(desc_html("+ Tầng 1\n+ Tầng 2") === '<ul><li>Tầng 1</li><li>Tầng 2</li></ul>', 'gạch đầu dòng dấu +');
echo "ok\n";

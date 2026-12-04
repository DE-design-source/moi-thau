# Mời thầu — bid.vuathau.com.vn

Trang **Dự án mời thầu** của Vua Thầu: danh sách + chi tiết dự án lấy từ Pro (dezon.tech, Kinh doanh → khách hàng bật
"Đăng mời thầu"), nút **Tham gia gói thầu** và **Thêm dự án** gửi card Lark + email cho team sale.
Yêu cầu, hợp đồng API và các điểm khác thiết kế: [SPEC.md](SPEC.md).

## Cấu trúc

```
site/                 DocumentRoot của bid.vuathau.com.vn (PHP 8.3 thuần, không framework)
  index.php           /                       danh sách, lọc + phân trang bằng query string
  du-an.php           /du-an/{id}-{slug}/     chi tiết (cần rewrite, xem SPEC.md mục bid-deploy)
  api/join.php        POST  nhà thầu tham gia gói thầu
  api/add.php         POST  chủ đầu tư gửi dự án mới
  api/_notify.php     card Lark (LARK_WEBHOOK) + email (MAIL_TO)
  api/_outbox.php     hàng chờ gửi lại card Lark / đăng ký Pro khi lỗi mạng; chạy CLI = gửi lại
  api/_lib.php        đọc JSON, chống spam 30 giây / IP, honeypot, gửi mail
  _data.php           đọc API Pro, cache 5 phút; hàm trạng thái, đếm ngược, định dạng
  _layout.php         header, footer, thẻ dự án
  _add-form.php       drawer "Thêm dự án"
  bid.css, bid.js     giao diện + popup / gửi form
  _sample.json        dữ liệu mẫu đúng hợp đồng API
  _check.php          tự kiểm logic thuần
  _router.php         thay rewrite của Apache khi chạy `php -S`
```

File bắt đầu bằng `_` không được phục vụ ra ngoài (Apache `<FilesMatch "^_">`, `_router.php` khi chạy thử).

## Chạy thử trên máy

Không cần cài PHP, dùng Docker:

```bash
docker run --rm -p 8091:8080 -v "$PWD/site:/app" -e BID_SOURCE=/app/_sample.json php:8.3-cli php -S 0.0.0.0:8080 -t /app /app/_router.php
```

Mở http://localhost:8091. Gửi form cần `LARK_WEBHOOK` hoặc `MAIL_TO`; thiếu cả hai thì form báo gọi hotline.

## Kiểm tra trước khi đẩy

```bash
docker run --rm -v "$PWD/site:/app" php:8.3-cli sh -c 'for f in $(find /app -name "*.php"); do php -l $f; done; php /app/_check.php'
```

## Biến môi trường

Xem [.env.example](.env.example): `LARK_WEBHOOK` (bot nhóm Lark), `MAIL_TO` (người nhận email),
`BID_SOURCE` (để trống = `https://dezon.tech/api/v1/public/bids`).

## Triển khai

Vhost [deploy/apache-bid.conf](deploy/apache-bid.conf) chạy trong container `vuathau-web` của repo `vua-thau`;
bước cập nhật và Cloudflare ở [SPEC.md](SPEC.md) mục **bid-deploy**.

Hàng chờ gửi lại: container mount `/opt/moi-thau/data` (chủ uid 33) vào `/var/lib/moithau`, `.env` có
`OUTBOX_DIR=/var/lib/moithau/outbox`, cron máy chủ `/etc/cron.d/moithau-outbox` chạy mỗi 2 phút:

```bash
docker exec -u www-data vuathau-web php /var/www/bid/api/_outbox.php
```

Job lỗi quá 3 ngày đổi đuôi `.json.dead` (không xoá). Log: lúc xếp hàng ở `docker logs vuathau-web`, lúc gửi lại ở `/var/log/moithau-outbox.log` (dòng `outbox:`).

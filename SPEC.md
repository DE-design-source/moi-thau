# Spec: bid.vuathau.com.vn — Dự án mời thầu

Trạng thái: **đã duyệt** (02/12/2026), đang làm. Cập nhật theo 2 trang UX/UI anh Hưng gửi cùng ngày
(Claude Design: trang danh sách "Mời thầu" + trang chi tiết "Dự án mời thầu").

## Mục tiêu

Team sale cần một trang công khai để đẩy các dự án đang có trong **Pro** (dezon.tech, Kinh doanh → khách hàng) ra cho
nhà thầu xem và bấm **Tham gia gói thầu**. Mỗi lượt tham gia → **email + thông báo Lark** để sale gọi lại chốt.

- Tính năng giống `dezon.vn/du-an-moi-thau/`, giao diện theo bản thiết kế:
  font **Be Vietnam Pro**; header/footer `#022A4E`; chữ chính navy `#002463`; nút vàng `#FFB21E` (hover `#FFC24D`);
  link `#1D4ED8`; chữ `#1F2328` / phụ `#5B6270` / mờ `#8A96A8`; viền `#E3E5EA`, viền ô nhập `#D0D4DB`;
  hero gradient xanh `#1A6FE8 → #001A5C`; thẻ bo 14px; hotline **0986 481 239**.

Người dùng: (1) nhà thầu, không đăng nhập; (2) sale trong Pro, bật/tắt đăng dự án; (3) chủ đầu tư gửi dự án mới (nút "Thêm dự án").

## Bản đồ phần việc

| Module id | Việc | Repo | Phụ thuộc |
|---|---|---|---|
| `pro-bid-publish` | Thêm trường mời thầu vào khách hàng + ô nhập trong form Pro + API công khai chỉ đọc | dezon-pro | — |
| `bid-pages` | 2 trang PHP render phía server: danh sách `/` và chi tiết `/du-an/{id}-{slug}/` | moi-thau | hợp đồng API bên dưới |
| `bid-join` | Popup tham gia gói thầu + drawer "Thêm dự án" → `api/join.php`, `api/add.php` → email + Lark | moi-thau | `bid-pages` |
| `bid-deploy` | VirtualHost `bid.vuathau.com.vn` trong container vuathau-web + DNS/Origin Rule Cloudflare | vua-thau (deploy) | — |

Thứ tự: `bid-pages` + `bid-join` làm trên **file JSON mẫu đúng hợp đồng API** (`site/_sample.json`),
song song `pro-bid-publish`; nối thật khi Pro deploy xong; `bid-deploy` cuối.

## Hợp đồng API (Pro → vuathau)

`GET https://dezon.tech/api/v1/public/bids` — không cần đăng nhập, chỉ khách hàng đang bật đăng, của công ty `ma = 'dezon'`.
Bọc theo chuẩn Pro: `{"ok": true, "result": [ ... ]}`. Ngày dạng `yyyy-mm-dd`, không có thì `""`.

```json
{
  "id": 123,
  "code": "VT-000123",
  "slug": "thiet-ke-truong-cao-dang-co-dien-ha-noi",
  "title": "Thiết kế Trường Cao đẳng Cơ Điện Hà Nội",
  "customer": "Mr. Đồng Văn Ngọc",
  "province": "Hà Nội",
  "ward": "Phường Bắc Từ Liêm",
  "projectType": "Trường học",
  "stage": "Tư vấn",
  "categories": ["Thiết kế"],
  "scale": "5 tầng, 3.200 m²",
  "valueVnd": 2600000000,
  "publishedAt": "2026-12-01T09:00:00+07:00",
  "openDate": "2026-12-01",
  "deadline": "2027-03-22",
  "startDate": "2027-05-01",
  "finishDate": "",
  "description": "1. Hiện trạng\n- …\n2. Nhu cầu\n- …",
  "result": "",
  "photos": [],
  "files": []
}
```

- Trạng thái tính ở vuathau: trước `openDate` = **Sắp mở thầu**; tới hết ngày `deadline` = **Đang mời thầu**; sau đó = **Đã đóng thầu**.
- `photos` (`[{url, caption}]`) và `files` (`[{name}]`) để rỗng ở đợt này (xem Câu hỏi mở 3).
- **Không bao giờ trả**: SĐT, email, địa chỉ chi tiết, ghi chú nội bộ, người phụ trách, file BOQ.

## pro-bid-publish (dezon-pro)

- Migration mới `0062_sales_leads_bid.sql` (số kế tiếp trên `origin/src_N`) thêm vào `sales_leads`:
  `bid_published boolean not null default false`, `bid_title`, `bid_province`, `bid_ward`, `bid_description`, `bid_result`
  (`text not null default ''`), `bid_open_date`, `bid_deadline`, `bid_start_date`, `bid_finish_date` (`date`),
  `bid_published_at timestamptz`. Cập nhật `db-map.json`, `schema.sql`.
- `PATCH /api/v1/sales/leads/:id` nhận thêm các khoá `bid*` tương ứng; bật đăng bắt buộc có tiêu đề, tỉnh/TP, hạn đóng thầu.
- Route mới `GET /api/v1/public/bids` (không middleware đăng nhập, `NoScope` + lọc công ty Dezon + `bid_published = true`).
- Giao diện: trang khách hàng thêm khối **"Đăng mời thầu (Vua Thầu)"** với các ô trên + link mở trang công khai khi đã bật.

## bid-pages

- Thư mục `site/` của repo này = DocumentRoot của `bid.vuathau.com.vn`. PHP thuần, không React, không thư viện mới.
- `site/_data.php`: lấy JSON từ Pro, cache 5 phút, Pro lỗi thì dùng cache cũ. Env `BID_SOURCE` trỏ file JSON mẫu khi chạy thử.
- **Danh sách `/`** (thiết kế A): hero gradient + breadcrumb + nút "+ Thêm dự án"; khung lọc nổi đè lên hero:
  Từ ngày / Đến ngày (ngày phát hành), Địa điểm, Hạng mục, Trạng thái, Giá trị gói thầu; "N dự án phù hợp" + Xoá bộ lọc;
  thẻ dự án (dải màu hạng mục + trạng thái, tên, địa điểm, giá trị, Phát hành / Kết thúc, nút Tham gia); 9 dự án / trang.
  Lọc + phân trang bằng query string, chạy được khi tắt JS.
- **Chi tiết `/du-an/{id}-{slug}/`** (thiết kế B): hero (hạng mục • trạng thái, tên, tỉnh) + khung đóng thầu có đếm ngược
  ngày/giờ/phút/giây, nút Tham gia, nút ☆ lưu (localStorage); thanh tab dính (Thông tin, Mô tả, Thời gian, Hình ảnh,
  Tệp đính kèm, Kết quả) cuộn tới 6 khối đánh số; cột phải dính: giá trị ước tính, mở/đóng thầu, nút Tham gia,
  "Tìm hiểu thêm về dự án" + hotline. Sai slug → 301; id không có → 404.
- Mô tả: dòng `1. …` thành tiêu đề, dòng `- …` thành gạch đầu dòng.
- `<title>`, meta description, Open Graph cho preview khi dán link vào Zalo/Lark.

## bid-join

- Popup **Đăng ký tham gia gói thầu**: Tên nhà thầu / nhà cung cấp*, Số điện thoại*; honeypot `website`.
  `POST /api/join.php`: server tự lấy dự án theo `id`, không tin dữ liệu dự án do client gửi; chặn dự án chưa mở / đã đóng.
- Drawer **Thêm dự án** (chủ đầu tư gửi dự án mới): 3 khối Thông tin khách hàng / Thông tin mời thầu / Tiến độ dự án như thiết kế,
  bỏ 2 ô tải file. `POST /api/add.php`.
- Cả hai: card Lark vào `LARK_WEBHOOK` + email tới `MAIL_TO` (cả hai là env của container, không commit).
  Thành công khi ít nhất 1 kênh gửi được; cả 2 lỗi → báo gọi hotline.
- Nhớ tên + SĐT nhà thầu trong localStorage để điền sẵn lần sau (thay cho nút "Đăng nhập" của thiết kế).

## bid-deploy

Chạy chung container `vuathau-web` (PHP 8.3 + Apache + msmtp, chỉ nhận IP Cloudflare) trên server Dezon, như vuathau.com.vn
(chi tiết server trong `DEPLOY.md` của repo `vua-thau`, không ghi vào repo công khai này):

- Clone repo này vào `/opt/moi-thau`; `docker-compose.yml` của vua-thau mount thêm `/opt/moi-thau/site:/var/www/bid:ro`
  và truyền `LARK_WEBHOOK`, `MAIL_TO` từ `deploy/.env` (gitignore).
- `apache.conf` của vua-thau: thêm VirtualHost `bid.vuathau.com.vn` (DocumentRoot `/var/www/bid`,
  `RewriteRule ^/du-an/(\d+)-?([a-z0-9-]*)/?$ /du-an.php?id=$1&slug=$2 [PT,QSA]`, `<FilesMatch "^_"> Require all denied`).
- Cloudflare: bản ghi `A bid` trỏ cùng origin với `vuathau.com.vn` (Proxied) + thêm `bid.vuathau.com.vn` vào Origin Rule cổng 8443.
- Cập nhật trang: `git -C /opt/moi-thau pull` (mount chỉ đọc, không cần khởi động lại).

## Lệnh

```bash
# repo này (không cần cài php: chạy bằng docker)
docker run --rm -p 8091:8080 -v "$PWD/site:/app" -e BID_SOURCE=/app/_sample.json php:8.3-cli php -S 0.0.0.0:8080 -t /app /app/_router.php
docker run --rm -v "$PWD/site:/app" php:8.3-cli sh -c 'for f in $(find /app -name "*.php"); do php -l $f; done; php /app/_check.php'

# dezon-pro (từ backend/)
go build ./... && go vet ./... && gofmt -l .
go test -count=1 ./internal/modules/sales/...
go run ./cmd/migrate --url=<database THỬ>
```

## Kiểm thử

- Go: API công khai chỉ trả dự án đã bật đăng, của Dezon, không lộ SĐT/email/địa chỉ/ghi chú; bật đăng thiếu trường bắt buộc → lỗi.
- PHP: `site/_check.php` (assert thuần): trạng thái theo ngày, đếm ngược, định dạng giá trị, bỏ dấu, mô tả, đọc JSON mẫu.
- Trình duyệt: chạy local với JSON mẫu, xem 375px và 1280px, gửi thử 2 form (Lark trỏ webhook giả).

## Ranh giới

- **Luôn**: chuỗi giao diện tiếng Việt; bí mật để trong env server; gofmt + go test trước khi báo xong.
- **Hỏi trước**: chạy migration trên database thật, deploy Pro, deploy vuathau, đổi Cloudflare, commit/push.
- **Không bao giờ**: commit webhook / mật khẩu SMTP; trả thông tin liên hệ khách hàng ra API công khai;
  đụng bảng Pro khác ngoài `sales_leads`; đụng thư mục `nghiem-thu/` (đang có thay đổi dở của người khác).

## Tiêu chí xong

1. Sale bật "Đăng mời thầu" cho 1 khách hàng trong Pro → tối đa 5 phút sau dự án hiện ở `bid.vuathau.com.vn`; tắt → biến mất.
2. `curl https://dezon.tech/api/v1/public/bids` không chứa SĐT, email, địa chỉ chi tiết, ghi chú.
3. 2 trang đúng bố cục thiết kế A/B; đếm ngược đúng; ngoài thời gian mời thầu thì khoá nút tham gia.
4. Gửi form tham gia / thêm dự án → email + card Lark trong vài giây.
5. 375px không cuộn ngang; lọc danh sách chạy được khi tắt JS.

## Khác với thiết kế (có chủ ý)

1. **SĐT / Email / Google Maps của khách**: thiết kế mở ra ngay trên trang sau khi nhà thầu bấm tham gia. Làm vậy thì số thật
   phải nằm sẵn trong trang/API, ai xem mã nguồn cũng lấy được, và sale mất vai trò kết nối. Bản này giữ ẩn:
   sau khi tham gia, các ô đó ghi "Đã gửi yêu cầu, Vua Thầu sẽ liên hệ".
2. **Đăng nhập**: thiết kế chỉ lưu tên + SĐT trong trình duyệt, không có tài khoản thật → bỏ nút, chỉ nhớ để điền sẵn form.
3. **Lọc giá trị**: dùng ô chọn khoảng giá có sẵn (Dưới 800 triệu / 800 triệu – 2 tỷ / 2 – 5 tỷ / Trên 5 tỷ), không có ô nhập tự do.
4. **Khu vực (Miền Bắc/Trung/Nam)** dưới Tỉnh/TP: bỏ.

## Câu hỏi mở (đang chọn mặc định, sửa nếu khác)

1. **Hotline** bản thiết kế là 0986 481 239, vuathau.com.vn đang dùng 0931 168 749 → bid dùng **0986 481 239**.
2. **Footer** thiết kế có 12 link (Mẫu thiết kế, Blog, Pháp lý…) chưa có trang đích → chỉ giữ logo, hotline, link về vuathau.com.vn.
3. **Hình ảnh / tệp đính kèm** từ Pro: ảnh khách gửi có thể lẫn giấy tờ cá nhân → đợt này để trống, đợt sau thêm ô chọn
   "ảnh công khai" trong Pro.
4. Lượt tham gia có cần ghi ngược vào Pro (lịch sử chăm sóc của khách hàng) không? → mặc định **không**, chỉ email + Lark.

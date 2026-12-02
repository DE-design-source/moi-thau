# Spec: bid.vuathau.com.vn — Dự án mời thầu

Trạng thái: **đã duyệt** (02/12/2026); trang bid đã chạy ở https://bid.vuathau.com.vn, Pro chờ gộp PR #5. Cập nhật theo 2 trang UX/UI anh Hưng gửi cùng ngày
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
| `bid-deploy` | Vhost bid trong container vuathau-web + bản ghi DNS Cloudflare | moi-thau + vua-thau | — |

Thứ tự: `bid-pages` + `bid-join` làm trên **file JSON mẫu đúng hợp đồng API** (`site/_sample.json`),
song song `pro-bid-publish`; nối thật khi Pro deploy xong; `bid-deploy` cuối.

## Hợp đồng API (Pro → bid)

Đợt 2 (02/12/2026, theo anh Hưng): nguồn là **tab "Mời thầu" có sẵn của Pro** (`pro.dezon.vn/kinh-doanh` → Mời thầu),
tức các khách hàng sale đã gạt công tắc "Mời thầu" (`kdOptions.moiThau` của công ty Dezon). Không có công tắc đăng riêng.

`GET https://pro.dezon.vn/api/v1/public/bids` — không cần đăng nhập. Bọc `{"ok": true, "result": [ ... ]}`. Ngày `yyyy-mm-dd`, không có thì `""`.

```json
{
  "id": 134, "code": "VT-000134", "slug": "nha-pho-quang-huy",
  "title": "Nhà phố – Quang Huy", "customer": "Quang Huy", "province": "Hà Nội", "ward": "Phường Hai Bà Trưng",
  "projectType": "Nhà phố", "stage": "Báo giá", "bidStage": "Đã mời thầu", "closed": false,
  "categories": ["Thiết kế kiến trúc"], "scale": "200 – 500 m²", "valueVnd": 1200000000,
  "publishedAt": "2026-12-02T10:53:00+07:00", "openDate": "2026-12-02", "deadline": "2027-01-01",
  "startDate": "", "finishDate": "", "description": "1. Hiện trạng\n- …", "result": "", "photos": [], "files": []
}
```

- `title` = tiêu đề sale nhập, không có thì "Loại công trình – Tên khách". `publishedAt` = lúc gạt Mời thầu.
- `openDate` mặc định ngày gạt; `deadline` mặc định **ngày gạt + 30 ngày**; sale sửa trong thẻ Mời thầu.
- `closed = true` khi giai đoạn ở tab Mời thầu là **Chọn thầu** hoặc **Không chọn** → bid ghi "Đã đóng thầu", khoá tham gia.
  Còn lại: trước `openDate` = Sắp mở thầu, tới hết ngày `deadline` = Đang mời thầu, sau đó = Đã đóng thầu.
- **Không bao giờ trả**: SĐT, email, địa chỉ chi tiết, ghi chú nội bộ, concept, người phụ trách, file BOQ.

`POST https://pro.dezon.vn/api/v1/public/bids/{id}/registrations` — chỉ máy chủ bid gọi, header `X-Bid-Key` = `BID_SYNC_KEY`
(cùng giá trị ở `.env` của Pro và `/opt/moi-thau/deploy/.env`; Pro để trống = tắt). Body `{name, phone, ref, source: "Vua Thầu"}`.
Pro lưu vào bảng `sales_bid_registrations` và hiện trong thẻ "Mời thầu" của khách: "Nhà thầu đăng ký: 1. Tên · SĐT · Nguồn · thời gian".

## pro-bid-publish (dezon-pro, PR #5 `feat/bid-public-api` → `src_N`)

- Migration `0062`: 9 cột `bid_*` trên `sales_leads` (tiêu đề, tỉnh, phường, mô tả, kết quả, ngày mở / đóng / khởi công / hoàn công)
  + bảng `sales_bid_registrations`.
- Thẻ "Mời thầu" ở trang khách hàng: danh sách nhà thầu đăng ký + khối "Thông tin đăng trên Vua Thầu" (các ô trên) + link trang công khai.
- Production đang chạy code N28 chưa có trên GitHub: người giữ N28 gộp PR vào `src_N` rồi deploy như thường lệ.

## bid-pages

- Thư mục `site/` của repo này = DocumentRoot của `bid.vuathau.com.vn`. PHP thuần, không React, không thư viện mới.
- `site/_data.php`: lấy JSON từ Pro (`PRO_API`, mặc định `https://pro.dezon.vn/api/v1`), cache 5 phút, Pro lỗi thì dùng cache cũ.
  Env `BID_SOURCE` trỏ file JSON mẫu khi chạy thử.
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
- Card Lark theo mẫu nhóm "Đăng ký thầu" của Dezon (tiêu đề `[Đăng ký thầu] Tên — Gói thầu`, nhãn in đậm, **Nguồn: Vua Thầu**).
- Tham gia thành công → ghi về Pro (`POST /public/bids/{id}/registrations`, khoá `BID_SYNC_KEY`); lỗi thì bỏ qua, ghi log.
- **Đăng nhập** theo thiết kế: chỉ tên + SĐT, không mật khẩu, lưu trên trình duyệt; dùng để điền sẵn form tham gia.
  Chưa đăng nhập: ô liên hệ khách ghi "Đăng nhập để xem"; đã đăng nhập: "Tham gia để xem"; đã tham gia: "Vua Thầu sẽ liên hệ".

## bid-deploy

Chạy chung container `vuathau-web` (repo `vua-thau`) trên server Dezon, cùng cổng 8443 sau Cloudflare, tách theo tên miền:

- Repo này clone ở `/opt/moi-thau`. `vua-thau/deploy/docker-compose.yml` mount `site/` thành `/var/www/bid` và
  `deploy/apache-bid.conf` thành vhost `bid.vuathau.com.vn` (rewrite `/du-an/…`, chặn file `_*`, chỉ nhận IP Cloudflare);
  `LARK_WEBHOOK`, `MAIL_TO`, `BID_SYNC_KEY` đọc từ `/opt/moi-thau/deploy/.env` (không commit, mẫu ở `.env.example`).
- Cloudflare: bản ghi `A bid` (Proxied); Origin Rule có sẵn chuyển mọi request sang cổng 8443, không cần rule mới.
- Cập nhật trang: `git -C /opt/moi-thau pull` (mount chỉ đọc, không cần khởi động lại).
  Sửa `apache-bid.conf` hoặc `.env`: `cd /opt/vuathau/deploy && docker compose up -d --force-recreate`.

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

- Go: API công khai chỉ trả khách trong tab Mời thầu của Dezon, không lộ SĐT/email/địa chỉ/ghi chú; mặc định tiêu đề / ngày;
  `closed` theo giai đoạn; POST đăng ký: sai / thiếu khoá → 403, khách ngoài tab Mời thầu → 404.
- PHP: `site/_check.php` (assert thuần): trạng thái theo ngày + `closed`, đếm ngược, định dạng giá trị, mô tả, lọc lark_md, đọc JSON mẫu.
- Trình duyệt: chạy local với JSON mẫu, xem 375px và 1280px, gửi thử 2 form (Lark trỏ webhook giả).

## Ranh giới

- **Luôn**: chuỗi giao diện tiếng Việt; bí mật để trong env server; gofmt + go test trước khi báo xong.
- **Hỏi trước**: chạy migration trên database thật, deploy Pro, deploy vuathau, đổi Cloudflare, commit/push.
- **Không bao giờ**: commit webhook / mật khẩu SMTP; trả thông tin liên hệ khách hàng ra API công khai;
  đụng bảng Pro khác ngoài `sales_leads`; đụng thư mục `nghiem-thu/` (đang có thay đổi dở của người khác).

## Tiêu chí xong

1. Sale gạt "Mời thầu" cho 1 khách hàng trong Pro → tối đa 5 phút sau dự án hiện ở `bid.vuathau.com.vn`; tắt → biến mất.
2. `curl https://pro.dezon.vn/api/v1/public/bids` không chứa SĐT, email, địa chỉ chi tiết, ghi chú.
6. Nhà thầu tham gia → hiện trong thẻ "Mời thầu" của khách trong Pro.
3. 2 trang đúng bố cục thiết kế A/B; đếm ngược đúng; ngoài thời gian mời thầu thì khoá nút tham gia.
4. Gửi form tham gia / thêm dự án → email + card Lark trong vài giây.
5. 375px không cuộn ngang; lọc danh sách chạy được khi tắt JS.

## Khác với thiết kế (có chủ ý)

1. **SĐT / Email / Google Maps của khách**: thiết kế mở ra sau khi nhà thầu tham gia; anh Hưng chốt (02/12) **giữ ẩn, sale kết nối**:
   số thật không bao giờ nằm trong trang/API công khai.
2. **Đăng nhập**: làm theo thiết kế nhưng không có tài khoản phía máy chủ (chỉ lưu trên trình duyệt).
3. **Lọc giá trị**: dùng ô chọn khoảng giá có sẵn (Dưới 800 triệu / 800 triệu – 2 tỷ / 2 – 5 tỷ / Trên 5 tỷ), không có ô nhập tự do.
4. **Khu vực (Miền Bắc/Trung/Nam)** dưới Tỉnh/TP: bỏ.

## Câu hỏi mở (đang chọn mặc định, sửa nếu khác)

1. **Hotline** bản thiết kế là 0986 481 239, vuathau.com.vn đang dùng 0931 168 749 → bid dùng **0986 481 239**.
2. **Footer** thiết kế có 12 link (Mẫu thiết kế, Blog, Pháp lý…) chưa có trang đích → chỉ giữ logo, hotline, link về vuathau.com.vn.
3. **Hình ảnh / tệp đính kèm** từ Pro: ảnh khách gửi có thể lẫn giấy tờ cá nhân → đợt này để trống, đợt sau thêm ô chọn
   "ảnh công khai" trong Pro.
4. Lượt tham gia ghi ngược vào thẻ "Mời thầu" của khách trong Pro (đợt 2, đã chốt).

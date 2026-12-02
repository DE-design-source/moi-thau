<?php
// Drawer "Thông tin mời thầu" (nút "+ Thêm dự án"): chủ đầu tư gửi dự án mới -> api/add.php -> email + Lark.
// Bỏ 2 ô tải file của bản thiết kế: file/ảnh gửi qua Zalo khi Vua Thầu gọi xác nhận.
const ADD_TYPES = ['Căn hộ', 'Duplex / Penthouse', 'Nhà phố', 'Biệt thự', 'Khách sạn', 'Văn phòng', 'Showroom / Cửa hàng',
                   'Nhà hàng / Cà phê', 'Nhà liền kề / Shophouse'];
const ADD_CATS = ['Thiết kế', 'Thi công', 'Thiết kế thi công trọn gói', 'Cung cấp thiết bị'];
// 34 tỉnh / thành phố sau sắp xếp 2025.
const PROVINCES = ['Hà Nội', 'TP. Hồ Chí Minh', 'Hải Phòng', 'Đà Nẵng', 'Cần Thơ', 'Huế', 'An Giang', 'Bắc Ninh', 'Cà Mau',
    'Cao Bằng', 'Đắk Lắk', 'Điện Biên', 'Đồng Nai', 'Đồng Tháp', 'Gia Lai', 'Hà Tĩnh', 'Hưng Yên', 'Khánh Hòa', 'Lai Châu',
    'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Nghệ An', 'Ninh Bình', 'Phú Thọ', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị', 'Sơn La',
    'Tây Ninh', 'Thái Nguyên', 'Thanh Hóa', 'Tuyên Quang', 'Vĩnh Long'];

function opts(string $placeholder, array $list): string {
    return '<option value="">' . h($placeholder) . '</option>' . implode('', array_map(fn($o) => '<option>' . h($o) . '</option>', $list));
}
?>
<dialog id="add" class="drawer" aria-labelledby="add-title">
  <div class="drawer-hd">
    <div><span class="eyebrow eyebrow-muted">VUA THẦU</span><h2 id="add-title">Thông tin mời thầu</h2><p>Nhập thông tin để mời thầu trên Vua Thầu</p></div>
    <button class="x" type="button" data-close aria-label="Đóng">✕</button>
  </div>
  <form class="drawer-body" data-endpoint="/api/add.php" novalidate>
    <details class="sec" open>
      <summary>Thông tin khách hàng</summary>
      <div class="sec-grid">
        <label class="full">Tên khách hàng / Chủ đầu tư *<input name="name" required minlength="2" maxlength="100" placeholder="Nguyễn Văn A" autocomplete="name"></label>
        <label>Email<input name="email" type="email" maxlength="120" placeholder="email@domain.com" autocomplete="email"></label>
        <label>Số điện thoại *<input name="phone" type="tel" required pattern="[0-9 .+]{10,16}" placeholder="09xx xxx xxx" autocomplete="tel" inputmode="tel"></label>
      </div>
    </details>
    <details class="sec" open>
      <summary>Thông tin mời thầu</summary>
      <div class="sec-grid">
        <label class="full">Tên dự án<input name="project" maxlength="200" placeholder="VD: Nhà phố 3 tầng Quận 7"></label>
        <label>Loại hình dự án<select name="type"><?= opts('Chọn loại hình', ADD_TYPES) ?></select></label>
        <label>Giá trị dự án<input name="value" maxlength="60" placeholder="VD: 2 tỷ"></label>
        <label>Tỉnh / thành phố<select name="province"><?= opts('Chọn tỉnh / thành phố', PROVINCES) ?></select></label>
        <label>Hạng mục mời thầu<select name="category"><?= opts('Chọn hạng mục', ADD_CATS) ?></select></label>
        <label>Diện tích khuôn viên (m²)<input name="land" type="number" min="0" step="any" inputmode="decimal"></label>
        <label>Diện tích xây dựng (m²)<input name="build" type="number" min="0" step="any" inputmode="decimal"></label>
        <label>Số tầng<input name="floors" type="number" min="0" step="1" inputmode="numeric"></label>
        <label>Tổng diện tích sàn (m²)<input name="floor_area" type="number" min="0" step="any" inputmode="decimal"></label>
      </div>
    </details>
    <details class="sec">
      <summary>Tiến độ dự án</summary>
      <div class="sec-grid">
        <label>Ngày dự tính khởi công<input name="start" type="date"></label>
        <label>Ngày dự tính hoàn công<input name="finish" type="date"></label>
        <label>Ngày mở thầu<input name="open" type="date"></label>
        <label>Ngày đóng thầu<input name="close" type="date"></label>
      </div>
    </details>
    <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <p class="err" role="alert" hidden></p>
    <button class="btn btn-navy btn-block btn-caps" type="submit">Gửi thông tin mời thầu</button>
    <p class="fine">Bản vẽ, hình ảnh hiện trạng gửi qua Zalo khi chuyên viên Vua Thầu gọi xác nhận.</p>
  </form>
  <div class="drawer-body done" role="status" hidden>
    <span class="tick">✓</span>
    <h3>Đã nhận thông tin mời thầu</h3>
    <p>Chuyên viên Vua Thầu sẽ liên hệ để xác nhận trước khi đăng dự án. Mã yêu cầu <b data-ref></b>.</p>
    <button class="btn btn-navy" type="button" data-close>Đóng</button>
  </div>
</dialog>

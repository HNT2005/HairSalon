# Hệ thống quản lý Hair Salon (PHP + MySQL, MVC nhiều tầng)

Cài đặt theo báo cáo *Phân tích và thiết kế hệ thống quản lý Hair Salon* (14 ca sử dụng UC01–UC14).

## Kiến trúc nhiều tầng (MVC)

```
View (app/Views)              Giao diện PHP template, không chứa nghiệp vụ
  ↑
Controller (app/Controllers)  Nhận request, gọi Service, chọn View  (Boundary/Control)
  ↓
Service (app/Services)        Tầng NGHIỆP VỤ: quy tắc đặt lịch, thanh toán, hoa hồng, ...
  ↓
Repository (app/Repositories) Tầng DỮ LIỆU: toàn bộ câu SQL (PDO, prepared statements)
  ↓
Model (app/Models)            Thực thể: NguoiDung ← KhachHang, NhanVien ← LeTan/ThoCatToc/QuanLy,
                              LichHen, DichVu, HoaDon, ... (đúng biểu đồ lớp lĩnh vực)
Core (app/Core)               Router, Request, Session (+CSRF), View, Database, Controller/Model cơ sở
```

Luật phụ thuộc: Controller chỉ gọi Service; Service chỉ gọi Repository; chỉ Repository chạm CSDL.

| Ca sử dụng | Controller | Service |
|---|---|---|
| UC01, UC02 Đăng ký / Đăng nhập (khóa sau 5 lần sai) | AuthController | AuthService |
| UC03 Đặt lịch (khách, hoặc lễ tân đặt hộ / khách vãng lai) | BookingController, ReceptionController | BookingService |
| UC04 Đổi/hủy (khách phải trước ≥ 60 phút) | AccountController, ReceptionController | BookingService |
| UC05 Tiếp đón (check-in, trễ > 15 phút → Vắng mặt) | ReceptionController | BookingService |
| UC06 Thực hiện dịch vụ (bắt đầu, thêm dịch vụ, hoàn thành → hóa đơn) | StylistController | TreatmentService |
| UC07 Thanh toán (sản phẩm mua kèm, khuyến mãi, cổng thanh toán) | ReceptionController | BillingService |
| UC08 Lịch sử, đánh giá | AccountController | ReviewService |
| UC09 Dịch vụ · UC10 Nhân viên, ca làm · UC11 Kho · UC12 Khuyến mãi · UC13 Thống kê · UC14 Thông báo | AdminController | CatalogService · StaffService · InventoryService · PromotionService · ReportService · NotificationService |

## Cài đặt với XAMPP / MySQL

1. Chép thư mục `hairsalon` vào `htdocs`. Bật Apache + MySQL, bật `mod_rewrite`.
2. Tạo CSDL: import `database/schema.sql` bằng phpMyAdmin (hoặc `mysql -u root < database/schema.sql`).
3. Sửa kết nối nếu cần trong `app/Config/config.php` (mặc định `root`, mật khẩu rỗng, CSDL `hairsalon`).
4. Nạp dữ liệu mẫu: mở trình duyệt `http://localhost/hairsalon/database/install.php?confirm=yes&seed=1&no-schema=1` (hoặc dòng lệnh: `php database/install.php --seed --no-schema`)
5. Mở `http://localhost/hairsalon/public/`

Chạy nhanh bằng PHP built-in server (không cần Apache): `php -S localhost:8000 -t public`
Chạy thử không cần MySQL: `php database/install.php --sqlite --seed` rồi `HAIRSALON_DB_DRIVER=sqlite php -S localhost:8000 -t public`

## Tài khoản dùng thử (số điện thoại / mật khẩu)

| Vai trò | Tài khoản |
|---|---|
| Quản lý | 0900000001 / admin123 |
| Lễ tân | 0900000002 / letan123 |
| Thợ | 0900000011, 0900000012, 0900000013 / tho12345 |
| Khách | 0911111111 / khach123 |

Mã khuyến mãi mẫu: `GIAM10` (còn hạn), `HETHAN` (hết hạn). Cổng thanh toán giả lập: để trống mã giao dịch hoặc nhập `FAIL` để mô phỏng giao dịch lỗi.

## Đối chiếu yêu cầu phi chức năng

- Bảo mật: mật khẩu băm `password_hash`; phân quyền theo vai trò ở Router; CSRF token mọi POST; PDO prepared statements; escape đầu ra. HTTPS cấu hình ở máy chủ khi triển khai.
- Tin cậy: đặt lịch/đổi lịch/thanh toán chạy trong giao dịch CSDL; MySQL dùng `SELECT ... FOR UPDATE` trên hàng thợ để chống đặt trùng. Sao lưu hằng ngày: cấu hình `mysqldump` + cron/Task Scheduler.
- Dễ dùng: đặt lịch 4 bước, giao diện responsive dùng được trên điện thoại.
- Mở rộng: tách tầng; cổng email và cổng thanh toán là interface (`EmailGateway`, `PaymentGateway`) để thay bản thật.

## Thông báo (F7 / UC14): Email + thông báo trong hệ thống

- Mỗi sự kiện (đặt, đổi, hủy, nhắc lịch) tạo một **thông báo trong hệ thống** (khách xem ở mục *Thông báo*, có số chưa đọc trên menu) và gửi thêm **email** nếu khách có email.
- Khách khai báo email khi đăng ký hoặc cập nhật ở mục *Tài khoản*.
- Mặc định (demo) email được ghi vào `storage/logs/mail.log`. Gửi thật: đặt `mail.driver` = `'mail'` trong `app/Config/config.php` (cần cấu hình SMTP/sendmail cho PHP) hoặc viết `EmailGateway` mới (PHPMailer, SendGrid…).
- Email gửi lỗi được ghi `ThatBai` và tự gửi lại ở lần chạy nhắc lịch kế tiếp.

## Nhắc lịch tự động

Trang *Quản lý → Thông báo* có nút "Gửi nhắc lịch ngay". Để chạy định kỳ: `php cli/send_reminders.php` (cron / Task Scheduler, ví dụ mỗi giờ).

## Điểm bổ sung so với báo cáo

- `LichHen.ghiChu`: lưu ghi chú của thợ khi hoàn thành (bên cạnh `KhachHang.ghiChuSoThich`).
- Hoa hồng = doanh thu **dịch vụ** của hóa đơn đã thanh toán × `tyLeHoaHong` của thợ (không tính sản phẩm bán kèm).
- Khách vãng lai do lễ tân tạo có mật khẩu tạm = số điện thoại.

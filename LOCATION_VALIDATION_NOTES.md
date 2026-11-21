# Ghi chú Thiết kế Location Validation (US-10a) — PrivateHire Cars MVP

> **Trạng thái:** Chờ triển khai (Đã chốt phương án dùng cho Functional Prototype Demo)

---

## 1. Phương án đã chốt

Sử dụng **Database địa chỉ London nội bộ** (bảng `locations`) thay vì gọi Google Maps API hay OSM API ngoài:
- Đảm bảo ổn định 100% khi demo (không phụ thuộc mạng/rate-limit).
- Khách hàng vẫn nhập tự do (**free-text**), không bắt buộc nhập postcode hay chọn cứng từ dropdown.
- Vẫn đáp ứng đủ logic nghiệp vụ cho cả 2 dịch vụ và tính được khoảng cách/thời gian ước tính (AC5).

---

## 2. Cấu trúc bảng `locations` đề xuất

| Cột | Kiểu dữ liệu | Mô tả |
| :--- | :--- | :--- |
| `id` | `INT / PRIMARY KEY` | Mã địa điểm |
| `label` | `VARCHAR(255)` | Tên hiển thị chuẩn (vd: `The Savoy, Strand, London`) |
| `keywords` | `VARCHAR(255)` | Từ khoá tìm kiếm viết thường (vd: `savoy,strand,wc2r,charing cross`) |
| `postcode_outcode` | `VARCHAR(10)` | Mã vùng ngắn (vd: `WC2R`, `TW6`) |
| `lat` | `DECIMAL(9,6)` | Vĩ độ (dùng tính khoảng cách Haversine cho AC5) |
| `lng` | `DECIMAL(9,6)` | Kinh độ |
| `is_supported` | `TINYINT(1)` | `1` = Trong vùng phục vụ London, `0` = Ngoài vùng (dùng test báo lỗi AC3) |

### Gợi ý dữ liệu seed mẫu cho Demo:
- **Trong vùng phục vụ (`is_supported = 1`):**
  - `Heathrow Airport Terminal 2`, `Heathrow Airport Terminal 5`
  - `Gatwick Airport (South Terminal)`
  - `London King's Cross Station`
  - `London Victoria Station`
  - `The Savoy, Strand, London`
  - `Canary Wharf, London`
  - `Oxford Street, London`
  - `10 Downing Street, Westminster, London`
- **Ngoài vùng phục vụ (`is_supported = 0`, để demo case lỗi AC3):**
  - `Manchester Piccadilly Station`
  - `Birmingham New Street Station`

---

## 3. Logic Validate cần cài đặt

1. **Chuẩn hoá & Tìm kiếm linh hoạt (tránh lỗi gõ thiếu dấu phẩy khi demo):**
   - Chuẩn hoá chuỗi nhập (`trim`, `strtolower`, gộp khoảng trắng thừa).
   - Truy vấn `LIKE` theo `label` hoặc `keywords` (ví dụ gõ `"savoy"` vẫn match được `"The Savoy, Strand, London"`).
   - *(Tuỳ chọn UX)* Gắn `<datalist>` gợi ý nhẹ khi khách gõ, nhưng vẫn giữ ô nhập tự do.
2. **Kiểm tra tồn tại & Vùng phục vụ:**
   - Không khớp bản ghi nào → Chặn và báo: *"Address not recognised. Please enter a valid London street, station, or landmark."*
   - Khớp bản ghi nhưng `is_supported = 0` → Chặn và báo: *"Location is outside our supported London service area."*
3. **Rule theo Loại dịch vụ (Service Type):**
   - **Hire with Driver (`chauffeur.php`):** Chặn nếu `pickup_location_id === dropoff_location_id`.
   - **Hire without Driver (`hero-ev.php` → `booking.php`):** Cho phép điểm đón và điểm trả trùng nhau.
4. **Hành trình & Bảo vệ báo giá (AC5 & AC6):**
   - Tính khoảng cách ước tính giữa `pickup (lat, lng)` và `dropoff (lat, lng)` bằng công thức **Haversine** → suy ra thời gian di chuyển dự kiến.
   - Nếu khách đổi lại địa chỉ sau khi đã tính báo giá (`calculate_quote`), bắt buộc kiểm tra/tính lại báo giá trước khi xác nhận đặt xe.

---

## 4. Các file liên quan trong project cần cập nhật sau

- `includes/DataConnection.php` & `includes/DataFunction.php`: Hiện đang trống → cần viết hàm kết nối PDO (`getDbConnection()`) và helper tìm/validate địa điểm.
- `templates/hero-ev.html.php`: Form Self-Drive hiện mới có ngày/giờ, cần bổ sung ô nhập `pickup` & `return_location` (và gắn `id="formSelfDrive"` để khớp với `assets/JS/hero-ev.js`).
- `chauffeur.php` & `templates/chauffeur.html.php`: Gắn bước validate địa chỉ + hiển thị khoảng cách/thời gian ước tính khi tính quote (`calculate_quote`).
- `booking.php`: Nhận đúng `pickup` / `dropoff` từ form thay vì gán cứng `'Same Station'`.

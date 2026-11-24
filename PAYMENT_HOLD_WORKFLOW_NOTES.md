# Ghi chú Workflow: Khóa xe 10 phút & Thanh toán (US-11a, US-17a/b, US-19)

## 1. Vấn đề đang lệch giữa Sơ đồ Draw.io và Nghiệp vụ mong muốn
- **Trên sơ đồ Draw.io hiện tại:**
  - Ô `Hold vehicle 10 mins with countdown (US-11a)` đang nằm **TRƯỚC** ô `Payment successful?`.
  - Nghĩa là ngay khi khách vào Step 3 / chọn phương thức thanh toán, hệ thống đã khóa xe 10 phút rồi mới xét thanh toán thành công hay thất bại.
- **Nghiệp vụ nhóm mong muốn:**
  - Khách vào Step 3 chọn phương thức thanh toán (**chưa khóa xe**).
  - Khi khách bấm **Thanh toán** → xét `Payment successful?`:
    - **Thành công (`Yes`):** Chuyển thẳng sang `CONFIRMED` và màn hình Hóa đơn trực tuyến (`booking-confirmed.php` — US-19), không cần khóa 10 phút.
    - **Thất bại (`No`):** Lúc này mới kích hoạt **khóa xe 10 phút + đồng hồ đếm ngược** (`PENDING_PAYMENT`) để giữ xe cho khách thử thanh toán lại / đổi phương thức mà không bị người khác đặt trùng.

## 2. Lưu ý về mặt nghiệp vụ kỹ thuật (để giải trình khi QC / bảo vệ)
- Nếu không khóa xe trước khi bấm thanh toán, về lý thuyết trong lúc khách đang thao tác ở Step 3, người khác vẫn có thể đặt mất xe đó.
- Tuy nhiên với **MVP** (khách chọn thẻ VISA/PayPal lưu sẵn và bấm Pay ngay), giải pháp hợp lý là: **kiểm tra lại `isVehicleAvailable()` ngay khoảnh khắc bấm Pay**; nếu xe vẫn trống mới xử lý thanh toán, và nếu thanh toán thất bại mới khóa 10 phút.

## 3. Việc cần đồng bộ khi chốt lại
1. **Trên Draw.io:** Dời ô `Hold vehicle 10 mins with countdown (US-11a)` xuống **nhánh `No`** của `Payment successful?` (cùng với `Booking stays Pending Payment`).
2. **Trong code (`booking.php` & `templates/booking.html.php`):** Nếu chốt theo hướng *chỉ khóa 10 phút khi thanh toán thất bại*, bỏ đoạn tự động tạo `PENDING_PAYMENT` khi vừa load GET Step 3 ở `booking.php`.

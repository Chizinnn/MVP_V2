# 📋 TÀI LIỆU QUY CHUẨN THIẾT KẾ & PHÁT TRIỂN MVP (MVP GUIDELINES)
> **Dự án:** Hệ thống Đặt xe Trực tuyến - PrivateHire Cars (London)  
> **Học phần:** COMP1807 - Agile Development with SCRUM  
> **Phiên bản:** 1.0 (Áp dụng cho Sprint 1 & MVP Release)  
> **Single Source of Truth (SSOT):** Mọi thành viên trong nhóm (PO, Scrum Master, Dev, Tester/QC) đều căn cứ vào file này.

---

## 🎯 1. TỔNG QUAN BỐI CẢNH & MỤC TIÊU MVP

* **Bối cảnh Case Study:** Công ty taxi hợp đồng PrivateHire Cars tại London thành lập từ năm 2012, sở hữu đội xe 150+ chiếc.
* **Vấn đề cốt lõi:** Tổng đài (Call Centre với 15+ nhân viên) đang bị quá tải nghiêm trọng, quy trình đặt xe qua điện thoại tốn thời gian và kém hiệu quả.
* **Mục tiêu của MVP:** Xây dựng ứng dụng web đặt xe trực tuyến tinh gọn (Lean Web Booking Portal), giúp khách hàng tự lấy báo giá và hoàn tất đặt xe trong 60 giây, giảm tải 70% áp lực cho tổng đài.
* **Mô hình Hybrid:** Vừa hỗ trợ đặt trực tuyến 100%, vừa giữ hotline tổng đài làm kênh hỗ trợ khẩn cấp.

---

## 🎨 2. HỆ THỐNG BẢNG MÀU CHUẨN HÓA (LEAN DESIGN SYSTEM)

Áp dụng quy tắc **60 - 30 - 10** với các class mặc định của **Tailwind CSS** để tối ưu tốc độ lập trình và tránh lãng phí Story Points:

| Vai trò | Tên màu | Mã HEX | Tailwind Class | Ứng dụng cụ thể |
| :--- | :--- | :--- | :--- | :--- |
| **Primary (60%)** | **Midnight Slate** | `#0F172A` | `text-slate-900`<br>`bg-slate-900` | Toàn bộ chữ nội dung, tiêu đề H1/H2, thanh điều hướng (Navbar), tạo cảm giác uy tín và tương phản cao. |
| **Surface (30%)** | **Clean Light** | `#FFFFFF`<br>`#F8FAFC` | `bg-white`<br>`bg-slate-50` | Nền tổng thể trang (`slate-50`) và nền các khung thẻ Form đặt xe (`white`). Sạch sẽ, dễ nhìn. |
| **Accent / CTA (10%)** | **Emerald Green** | `#059669`<br>(Hover: `#047857`) | `bg-emerald-600`<br>`hover:bg-emerald-700` | **Nút hành động chính:** "Lấy báo giá ngay", "Xác nhận đặt xe & Thanh toán". Tạo tâm lý "Đèn xanh - An toàn - Đi ngay". |
| **Borders** | **Border Slate** | `#E2E8F0` | `border-slate-200` | Đường viền ngăn cách các ô nhập liệu (Input), phân tách các thẻ chọn dòng xe. |
| **Muted Text** | **Neutral Grey** | `#64748B` | `text-slate-500` | Nhãn phụ, ghi chú số chỗ ngồi, thông tin dung lượng hành lý. |
| **Alert / Warning** | **Crimson Red** | `#EF4444` | `text-red-500` | Cảnh báo lỗi nhập liệu hoặc trạng thái hủy chuyến (`US-13`). |

### 🛑 Quy tắc "Negative Constraints" (Những điều CẤM trong MVP):
1. **CẤM làm Dark Mode trong Sprint 1:** Tránh phát sinh thêm biến CSS và tốn công kiểm thử.
2. **CẤM dùng hiệu ứng chuyển động phức tạp (Complex Animations/Gradients):** Chỉ dùng transition màu sắc cơ bản (`transition-colors duration-150`).
3. **CẤM dùng chữ mờ dưới chuẩn WCAG AA:** Toàn bộ chữ trên nút bấm phải là màu trắng `#FFFFFF` trên nền `bg-emerald-600` (đảm bảo Contrast Ratio > 4.5:1).

---

## 💻 3. MẪU CẤU HÌNH TOKEN (DÀNH CHO DEV TEAM)

### A. Định nghĩa biến CSS (Dán vào file `globals.css` hoặc `style.css`):
```css
:root {
  --color-primary: #0F172A;        /* Slate 900 */
  --color-surface: #FFFFFF;        /* White */
  --color-bg: #F8FAFC;             /* Slate 50 */
  --color-cta: #059669;            /* Emerald 600 */
  --color-cta-hover: #047857;      /* Emerald 700 */
  --color-border: #E2E8F0;         /* Slate 200 */
  --color-muted: #64748B;          /* Slate 500 */
}
```

### B. Tailwind Config (Nếu dùng Tailwind custom theme):
```javascript
module.exports = {
  theme: {
    extend: {
      colors: {
        brand: {
          navy: '#0F172A',
          emerald: '#059669',
          'emerald-dark': '#047857',
        }
      }
    }
  }
}
```

---

## 📐 4. QUY CHUẨN GIAO DIỆN & TRẢI NGHIỆM (UI/UX LAYOUT)

MVP được xây dựng theo kiến trúc **"1 Màn hình trọng tâm" (Hero-Centric Booking)**:

### 1. Thanh điều hướng (Navbar):
* **Bên trái:** Logo chữ đơn giản `PrivateHire Cars` (Kèm nhãn phụ "London Fleet").
* **Ở giữa:** Menu liên kết nhanh (Dịch vụ, Bảng giá sân bay, Giới thiệu).
* **Bên phải:** Hotline tổng đài `020 7946 0990` + Nút `Đăng nhập / Tài khoản` (Chuẩn bị cho `US-02`).

### 2. Form Đặt Xe Trung Tâm (Hero Card):
Bao gồm tuần tự 3 khối thông tin không thể thiếu:
1. **Lộ trình:** Ô nhập Điểm đón (Pickup) + Ô nhập Điểm đến (Drop-off) + Ngày & Giờ khởi hành.
2. **Chọn Dòng Xe (3 Option chuẩn):**
   * **Standard Saloon:** 4 chỗ, 2 vali (Giá mẫu: £42.00) - Lựa chọn mặc định.
   * **Executive Car:** Mercedes E-Class, 3 chỗ, 2 vali (Giá mẫu: £60.00).
   * **MPV 7-Seater:** 6-7 chỗ, 5 vali (Giá mẫu: £75.00).
3. **Nút Hành Động Lớn (Primary CTA):**
   * Text: `"XÁC NHẬN ĐẶT XE & THANH TOÁN (TỔNG: £XX.XX)"`
   * Style: Nền xanh Emerald, chữ trắng, in hoa, đậm nét.

---

## 📊 5. MAPPING VỚI PRODUCT BACKLOG (USER STORIES TRONG MVP)

Mọi tính năng trên giao diện phải phục vụ trực tiếp cho các User Story đã được phê duyệt trong Sprint:

| Mã User Story | Tên User Story | Thành phần UI tương ứng |
| :--- | :--- | :--- |
| **US-05** | *Browse & Select Service Type* | Khối 3 Radio Card chọn xe (Standard, Executive, MPV) |
| **US-06** | *Create Online Booking Details* | Ô nhập địa chỉ Điểm đón, Điểm đến, Giờ đón |
| **US-07** | *Availability Check & Fare Quote* | Nhãn hiển thị giá tiền tự động tính toán tức thì |
| **US-08** | *Call Centre Phone Booking* | Hotline tổng đài trên Navbar làm kênh dự phòng |
| **US-09** | *Pay for Online Booking* | Nút bấm xác nhận chuyển hướng sang cổng thanh toán Thẻ / PayPal |
| **US-10** | *Booking Confirmation & SMS* | Trang Modal thông báo thành công sau khi nhấn nút |
| **US-13** | *Cancel Upcoming Booking* | Nút "Hủy chuyến" màu đỏ trên màn hình chi tiết mã đặt xe |

---

## ✅ 6. DEFINITION OF DONE (DOD) CHO PHẦN UI CỦA DEV TEAM

Một trang/component giao diện chỉ được tính là hoàn thành (Done) khi:
1. Đúng tuyệt đối mã màu quy định trong bảng tại Mục 2.
2. Nút CTA luôn dùng mã xanh Emerald `#059669` với chữ trắng.
3. Hoạt động tốt và hiển thị ngay ngắn trên cả màn hình Điện thoại (Mobile - 375px) và Máy tính (Desktop - 1280px).
4. Không có lỗi console hay gãy vỡ layout khi người dùng bấm chọn xe.

---
*Tài liệu được tạo tự động để phục vụ học phần COMP1807. Cập nhật lần cuối: 2026-11-04.*

# 📚 Homework Reminder System
> **🚀 Ready for 2026:** Hệ thống đã sẵn sàng và tương thích hoàn toàn với chương trình GDPT 2018 áp dụng cho mọi khối lớp cấp 2 từ năm học 2025-2026.

Hệ thống quản lý thời khóa biểu và giao bài tập hàng ngày thông minh, hỗ trợ AI và thông báo cho phụ huynh qua Zalo.

## ✨ Tính năng nổi bật

### 🤖 AI Smart Entry & Planner (Nhập liệu & Lập kế hoạch)
- Tự động phân tách bài tập từ văn bản tự do với Pipeline 4 giai đoạn.
- **AI Study Plan:** Tự động đề xuất kế hoạch học tập tối ưu dựa trên lượng bài tập và deadline.
- Nhận diện môn học thông minh qua tên viết tắt và hỗ trợ môn học ghép (Sử/Địa).
- Tự động tính toán hạn nộp (Deadline) dựa trên thời khóa biểu thực tế.

### 📸 Quét đề → Bài tập trực tuyến (AI Scan & Auto-grading)
- **Chụp đề / phiếu bài tập** (tối đa 3 ảnh): AI chép lại từng câu (trắc nghiệm, Đúng/Sai, trả lời ngắn, tự luận) và tự giải để gợi ý đáp án.
- **Chụp trang sách**: AI soạn 5–20 câu ôn tập bám sát bài học (nhận biết – thông hiểu – vận dụng).
- **Giáo viên duyệt trước khi đăng**: sửa câu hỏi/đáp án; câu AI chưa chắc được tô vàng. Công thức Toán hiển thị bằng KaTeX (`$...$`).
- **Hình minh hoạ cho từng câu**: AI chỉ ra vùng hình trong ảnh đề và hệ thống tự cắt; giáo viên chỉnh khung cắt, tải ảnh hoặc dán (Ctrl + V) vào câu hỏi.
- **AI giải đề có suy luận** (mặc định `google/gemini-3.8-flash`, suy luận mức medium qua OpenRouter: tự kiểm tra lại đáp án, chi phí thấp). Đổi model / mức suy luận bằng `AI_EXERCISE_MODEL`, `AI_EXERCISE_REASONING` trong `.env`.
- **Học sinh làm trên điện thoại** qua link lớp, có điểm và lời giải ngay sau khi nộp. Không công khai danh sách tên.
- **Chống dùng mã của bạn khác**: đăng nhập bằng mã 6 số + **PIN 4 số học sinh tự đặt** ở lần đầu; sai PIN 5 lần khoá 15 phút; giáo viên đặt lại PIN khi quên. Học sinh thấy "Lần trước vào" để tự phát hiện bị dùng trộm.
- **Phát hiện làm hộ**: ghi nhận thiết bị nộp bài; bảng kết quả cảnh báo khi một máy nộp cho nhiều học sinh hoặc nộp từ máy mới.
- **Bảng kết quả**: ai đã nộp/chưa nộp, điểm thang 10, tỉ lệ đúng từng câu và gợi ý "câu nên chữa lại trên lớp".
- Sửa đáp án sau khi học sinh đã nộp → **tự động chấm lại**. Link bài được tự thêm vào tin nhắn Zalo.
- Quản lý tại menu **Bài tập trực tuyến** (chỉ Admin/Giáo viên); danh sách học sinh dán từ Excel, có in phiếu mã để phát cho lớp.

### 📅 Quản lý bài tập & Preview
- **Nhóm theo môn học:** Giao diện tối ưu, gộp các tiết trùng môn để nhập liệu nhanh hơn.
- **Preview Modal:** Xem tổng hợp bài tập cần làm và đến hạn nộp cho các ngày trong tương lai.
- **Tách biệt hiển thị:** Phân biệt rõ giữa bài tập "được giao" và bài tập "đến hạn nộp".

### 💬 Kết nối Zalo & Public Portal
- **Zalo Message Template:** Tự động tạo tin nhắn báo cáo bài tập chuyên nghiệp, gộp môn học gọn gàng.
- **Public Portal:** Link chia sẻ công khai cho từng lớp học, không cần đăng nhập vẫn xem được bài tập.

### 🔐 Phân quyền & Quản lý
- Hỗ trợ vai trò: Admin, Giáo viên, Lớp trưởng/Lớp phó.
- Bảo toàn lịch sử: Chỉ cho phép sửa/xóa bài tập hiện tại và tương lai.

## 🛠 Công nghệ sử dụng
- **Framework:** Laravel 10+
- **Frontend:** Bootstrap 5, Select2, Flatpickr, SweetAlert2.
- **AI Integration:** OpenAI API (sử dụng API của OpenRouter)

## 🚀 Cài đặt nhanh
1. `composer install`
2. `npm install && npm run build`
3. `cp .env.example .env`
4. `php artisan key:generate`
5. `php artisan migrate --seed`
6. `php artisan serve`

---
*Phát triển bởi CBGV Nguyễn Thị Hường - lớp 7C - Trường TH và THCS Đông Mai*

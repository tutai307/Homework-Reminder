# Database Schema - Homework Reminder System

## Bảng và Quan hệ

### 1. `classes` - Lớp học
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID lớp học |
| name | string(50) | Tên lớp (VD: "10A1", "11B2") |
| school_year | string(20) | Năm học (VD: "2024-2025") |
| description | text (nullable) | Mô tả lớp |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

### 2. `subjects` - Môn học
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID môn học |
| name | string(100) | Tên môn (VD: "Toán", "Văn", "Anh") |
| code | string(20) (unique) | Mã môn (VD: "MATH", "LIT") |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

### 3. `timetables` - Thời khóa biểu
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID thời khóa biểu |
| class_id | bigint (FK) | ID lớp học |
| weekday | tinyint | Thứ trong tuần (1=Thứ 2, 2=Thứ 3, ..., 7=Chủ nhật) |
| subject_id | bigint (FK) | ID môn học |
| period | tinyint | Tiết học (1, 2, 3, ...) |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

**Indexes:**
- Unique: `class_id`, `weekday`, `period`

### 4. `homework` - Bài tập hàng ngày
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID bài tập |
| class_id | bigint (FK) | ID lớp học |
| date | date | Ngày bài tập |
| notes | text (nullable) | Ghi chú chung |
| created_by | bigint (FK users) | Người tạo |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

**Indexes:**
- Index: `class_id`, `date`
- Unique: `class_id`, `date`

### 5. `homework_items` - Chi tiết bài tập
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID mục bài tập |
| homework_id | bigint (FK) | ID bài tập (homework) |
| subject_id | bigint (FK) | ID môn học |
| content | text | Nội dung bài tập |
| due_date | date (nullable) | Hạn nộp (nếu khác ngày chính) |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

**Indexes:**
- Index: `homework_id`, `subject_id`

### 6. `tests` - Kiểm tra
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID kiểm tra |
| class_id | bigint (FK) | ID lớp học |
| subject_id | bigint (FK) | ID môn học |
| date | date | Ngày kiểm tra |
| type | enum | Loại: 'oral' (miệng), '15min' (15 phút), '45min' (45 phút) |
| content | text (nullable) | Nội dung/đề bài |
| created_by | bigint (FK users) | Người tạo |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

**Indexes:**
- Index: `class_id`, `date`, `type`

### 7. `users` - Người dùng (Laravel default)
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID người dùng |
| name | string(255) | Tên người dùng |
| email | string(255) (unique) | Email |
| password | string(255) | Mật khẩu |
| role | enum | Vai trò: 'admin', 'teacher' |
| created_at | timestamp | Ngày tạo |
| updated_at | timestamp | Ngày cập nhật |

### 8. `students` - Học sinh (làm bài trực tuyến)
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID học sinh |
| class_id | bigint (FK) | Lớp |
| name | string(100) | Họ tên |
| access_code | string(10) | Mã cá nhân 6 số để làm bài (unique theo lớp) |
| pin_hash | string (nullable) | PIN 4 số học sinh tự đặt (đã hash) |
| last_login_at, previous_login_at | timestamp (nullable) | Lần vào gần nhất / lần trước đó |

### 8b. `student_devices` - Thiết bị học sinh đã dùng
| Field | Type | Description |
|-------|------|-------------|
| student_id | bigint (FK) | Học sinh |
| device_hash | string(64) | SHA-256 của cookie thiết bị (unique theo học sinh) |
| user_agent | string (nullable) | Trình duyệt |
| first_seen_at, last_seen_at | timestamp | Lần đầu / lần cuối thấy thiết bị |

### 9. `exercises` - Bài tập trực tuyến
| Field | Type | Description |
|-------|------|-------------|
| id | bigint (PK) | ID bài tập |
| class_id | bigint (FK) | Lớp |
| subject_id | bigint (FK, nullable) | Môn học |
| title | string | Tên bài tập |
| instructions | text (nullable) | Lời dặn học sinh |
| due_date | date (nullable) | Hạn nộp (hết ngày) |
| status | string | `draft` / `published` / `closed` |
| created_by | bigint (FK users, nullable) | Người tạo |

### 10. `exercise_questions` - Câu hỏi
| Field | Type | Description |
|-------|------|-------------|
| exercise_id | bigint (FK) | Bài tập |
| position | smallint | Thứ tự câu |
| type | string | `multiple_choice` / `true_false` / `short_answer` / `essay` (không chấm) |
| content | text | Nội dung (hỗ trợ LaTeX `$...$`) |
| options | json (nullable) | Phương án trắc nghiệm |
| correct_answer | text (nullable) | Chữ cái đúng / `true`,`false` / các đáp án ngắn ngăn cách bằng `\|` |
| explanation | text (nullable) | Lời giải hiện sau khi nộp |
| points | decimal | Điểm của câu |

### 11. `exercise_submissions` - Bài nộp
| Field | Type | Description |
|-------|------|-------------|
| exercise_id, student_id | bigint (FK) | Unique: mỗi học sinh nộp một lần |
| answers | json | question_id => câu trả lời |
| results | json | question_id => {answer, correct, earned} |
| score, max_score | decimal | Điểm đạt / điểm tối đa |
| correct_count | smallint | Số câu đúng |
| submitted_at | timestamp | Thời điểm nộp |
| device_hash, ip_address, user_agent | string (nullable) | Thiết bị nộp bài |
| from_new_device | boolean | Nộp từ máy mới xuất hiện của học sinh (cảnh báo làm hộ) |

---

## Quan hệ (Relationships)

### Classes
- `hasMany` Timetables
- `hasMany` Homework
- `hasMany` Tests

### Subjects
- `hasMany` Timetables
- `hasMany` HomeworkItems
- `hasMany` Tests

### Timetables
- `belongsTo` Class
- `belongsTo` Subject

### Homework
- `belongsTo` Class
- `belongsTo` User (created_by)
- `hasMany` HomeworkItems

### HomeworkItems
- `belongsTo` Homework
- `belongsTo` Subject

### Tests
- `belongsTo` Class
- `belongsTo` Subject
- `belongsTo` User (created_by)

### Users
- `hasMany` Homework (created_by)
- `hasMany` Tests (created_by)

---

## Ghi chú thiết kế

1. **Timetable**: Một lớp có thể có nhiều môn trong một thứ, phân biệt bằng `period` (tiết học)
2. **Homework**: Mỗi lớp chỉ có một bản ghi bài tập cho mỗi ngày, chi tiết được lưu trong `homework_items`
3. **Tests**: Tách riêng khỏi homework để quản lý dễ dàng hơn
4. **Subjects**: Bảng riêng để dễ quản lý và mở rộng
5. **Date fields**: Sử dụng `date` type cho các trường ngày (không cần giờ)


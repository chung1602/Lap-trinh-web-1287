# DSC-W2-T02 — Kênh, thành viên, tin nhắn (DSC-MF-01/02) và hồ sơ AI-01

**Truy vết:** DSC-FR-01/02, DSC-MF-01/02, DSC-AC-01/02, DSC-RQ-CORE-01/02; quyết định G0-01..03, G0-06.

## Phạm vi

- 5 bảng `discuss_*`, service quyền/kênh/tin, 16 route dưới `/modules/discuss`, giao diện S01–S07.
- `/modules/discuss` mở màn hình Thảo luận thay vì chuyển sang `/examples` (trang mẫu vẫn còn).
- Hồ sơ AI-01: [week2/ai01](ai01/README.md). Bàn giao: [HANDOFF_PHAT.md](HANDOFF_PHAT.md).

## Đối chiếu yêu cầu

| Yêu cầu | Tình trạng |
| --- | --- |
| MF-01 bước 1–4, AC-01, RQ-CORE-01 (kênh, thành viên) | Đạt. Thread summary/attachment qua link cũ chưa kiểm được vì MF-03/06 chưa có |
| MF-01 bước 5 (thông báo thành viên) | **Chưa đạt**: mới phát sự kiện, chờ MF-04 hiển thị |
| MF-02 bước 1, 3, 4, AC-02, RQ-CORE-02 | Đạt |
| MF-02 bước 2 (độ dài và nội dung được phép) | Một phần: có độ dài, chưa có quy tắc nội dung |
| MF-02 bước 5 (trạng thái gửi/đã đọc) | Một phần: có trạng thái gửi và lưu mốc đã đọc, chưa hiển thị "đã đọc" (chưa có chính sách) |
| Bàn giao cho Phát | Đã soạn, trễ mốc 29/12 |
| AI-01 W2 | Đã soạn hồ sơ và manifest mẫu; chưa xin được phép, chưa có dữ liệu |
| PR riêng theo MF, từ fork | **Chưa làm**: Hải thực hiện khi nộp |

## Cách chạy lại

```bash
docker compose --profile mysql exec -T app php artisan migrate
docker compose --profile mysql exec -T app php Modules/Discuss/Tests/verify.php
```

`verify.php` mặc định dùng SQLite trong bộ nhớ (cần extension `pdo_sqlite`). Image Docker hiện không cài thêm extension này; bản image PHP chính thức thường có sẵn nhưng chưa được kiểm trong container. Nếu thiếu, dùng `DSC_TEST_DB=mysql` với một CSDL trống riêng (xem đầu file).

## Kết quả đã chạy (01/01/2027, môi trường ngoài Docker, PHP 8.3)

| Kiểm tra | Kết quả |
| --- | --- |
| `Tests/verify.php` trên SQLite, MariaDB, PostgreSQL 16 (gồm tắt module, ID quá lớn) | 64/64 mỗi loại |
| `Tests/race.php` trên MariaDB, PostgreSQL: 8 tiến trình gửi cùng `request_key` (1 và 2 kênh) | mỗi lượt đúng 1 tin |
| `Tests/race.php`: sửa/thu hồi trong lúc đang bị xóa khỏi kênh | bị chặn 404 |
| Nâng cấp CSDL MariaDB đã seed (chưa có người dùng) lên bản này | giữ nguyên quyền và module, thêm 5 bảng |
| Trình duyệt Chromium: tạo kênh, trả lời, mất phản hồi rồi gửi lại, sửa, thu hồi, người ngoài, xóa thành viên | đạt |
| `tests/Training/verify.php` (MariaDB) | 580 assertion đạt |

**Chưa chạy:** Docker Compose của dự án, MySQL 8, SQL Server, nâng cấp CSDL có dữ liệu người dùng thật.

Kiểm tra đồng thời (xóa sạch CSDL được chỉ định, chỉ dùng CSDL trống riêng):

```bash
DSC_TEST_DB=mysql DSC_TEST_DATABASE=<csdl_trong> php Modules/Discuss/Tests/race.php
```

## Cần Leader duyệt (đặc tả và G0 chưa nói rõ)

1. Thành viên quay lại chỉ thấy tin gửi **sau** khi quay lại, kể cả tin họ từng đọc trước khi bị xóa.
2. "Đổi vai trò" được hiểu là chuyển quyền chủ kênh (chỉ có một chủ). Chủ kênh không bị xóa trước khi chuyển quyền.
3. Đổi public → private cũng cần chủ kênh và lý do.
4. Kênh lưu trữ chặn gửi và sửa, vẫn cho thu hồi.
5. Loại kênh chỉ có `channel`; tin tối đa 4000 ký tự (`Config/options.php`).
6. Route thêm ngoài bảng thiết kế: `GET /users` (trả id, tên người có quyền Discuss), `POST /channels/{id}/join`.
7. Thêm cột `history_from_message_id` để thực hiện G0-02.
8. Kênh công khai hiện trong danh sách của mọi người có quyền Discuss.

## Chưa làm

- Thông báo cho thành viên (MF-04 dùng sự kiện đã phát).
- API lưu trữ/mở lại kênh và tìm kiếm (MF-05).
- Train/tích hợp AI-01; thu thập dữ liệu thật.

## Lỗi ngoài phạm vi, chặn cả ứng dụng

`Modules/Studio/Providers/ModuleServiceProvider.php` chỉ có một dòng ghi chú, không có class, nên Laravel báo `Class "Modules\Studio\Providers\ModuleServiceProvider" not found` và không khởi động. Khi chạy kiểm tra ở trên, file này được tạm cất đi. PR này **không** sửa file đó; cần chủ phân hệ Studio hoặc Leader xử lý.

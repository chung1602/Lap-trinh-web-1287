# DSC-W2-T03 — Hợp đồng dữ liệu với T02 và ca kiểm thử (29/12/2026)

- **Phụ trách:** Phan Đình Phát. **Cần xác nhận:** Mai Nguyễn Nam Hải (hợp đồng), Nguyễn Minh Chung (review).
- **Trạng thái:** đề xuất, chưa được xác nhận; chưa có code, chưa chạy ca nào.
- **Truy vết:** DSC-MF/AC-03/04, DSC-RQ-CORE-03/04; G0-01, G0-03, G0-06.
- **Fixture:** [t03_fixtures.json](t03_fixtures.json) (dữ liệu giả).

## 1. T03 cần từ T02 (theo MF01/MF02)

| Dữ liệu / hàm | Dùng để |
| --- | --- |
| `discuss_channels.id`, `privacy`, `status` | Kiểm tra quyền đọc; kênh `archived` không nhận đính kèm mới |
| `discuss_channel_members` (`user_id`, `role`, `removed_at`) | Xác định người nhận và người được tải |
| `discuss_messages.id`, `channel_id`, `sender_id`, `thread_root_id`, `version`, `recalled_at` | Gắn file, mention, che tin đã thu hồi |
| Service `canRead(userId, channelId)` (tên đề xuất) | Một chỗ kiểm tra quyền, không đi qua Gate (G0-01) |
| Sự kiện "tin đã lưu" phát **sau commit**, kèm `message_id` và `mentioned_user_ids` | Tạo thông báo |

## 2. Phía Documents (chưa tích hợp)

Đề xuất interface `DocumentAccess::canView(userId, documentId)`, dùng bản giả đọc từ fixture. Mặc định **từ chối** khi không xác định được quyền. PR phải ghi rõ đây là bản giả.

## 3. Quy tắc đề xuất

- `event_key = mention:{message_id}`, unique cùng `recipient_id`. Sửa tin thêm người mới thì chỉ người mới nhận.
- Job chỉ nhận ID, kiểm tra lại quyền lúc chạy; preview dựng lúc đọc.
- Tin đã thu hồi: không hiện preview (G0-03).
- File tối đa 20 MB (G0-06, đề xuất nhóm).

## 4. Hai ca bắt buộc và ca liên quan

| Ca | Chuẩn bị | Thao tác | Kết quả mong đợi | Thực tế |
| --- | --- | --- | --- | --- |
| A | User 2 là thành viên kênh, không có quyền tài liệu 501 | Tải đính kèm 901 | Bị từ chối (404), không lộ tên file | Chưa chạy |
| A2 | User 1 tải được; sau đó rút quyền tài liệu | Mở lại **đúng URL cũ** | 404 | Chưa chạy |
| B | Mention user 2, job đã vào queue | Đặt `removed_at` rồi mới chạy worker | Không tạo thông báo, không lộ nội dung | Chưa chạy |
| B2 | Cùng sự kiện mention | Chạy job hai lần | Một thông báo | Chưa chạy |
| B3 | Thông báo đã tạo, sau đó user 2 bị xóa khỏi kênh | Mở danh sách thông báo | Nội dung bị che | Chưa chạy |

## 5. Câu hỏi cho T02

1. ID kênh/tin là bigint tự tăng đúng không?
2. Client gửi `mentioned_user_ids`, hay server tự đọc từ nội dung?
3. Tên class và chữ ký của hàm kiểm tra membership?
4. Khi nào bàn giao migration channel/message?

# Bàn giao MF-01/02 cho MF-03/04 (DSC-W2-T02 → DSC-W2-T03)

Hạn trong kế hoạch là 29/12/2026; tài liệu được soạn ngày 01/01/2027.

## ID và bảng

- Kênh: `discuss_channels.id`. Tin: `discuss_messages.id`. Luồng: `thread_root_id` (null nghĩa là tin gốc).
- Attachment/mention nên tham chiếu `message_id` và `message.version`.

## Kiểm tra quyền phía server

Dùng `Modules\Discuss\Services\ChannelAccess`, gọi lại tại thời điểm tải file, dựng preview hoặc chạy job. Không dùng Gate/Policy cho nội dung kênh và không cache kết quả.

```php
$access = app(\Modules\Discuss\Services\ChannelAccess::class);
[$channel, $message] = $access->visibleMessage($user, $messageId); // 404 nếu không được đọc
$access->requireMember($user, $channel);                           // 403 nếu thao tác ghi mà chưa tham gia
```

`visibleMessage` đã xét kênh riêng và mốc lịch sử của người quay lại. Nó **không** che tin đã thu hồi: phải tự kiểm tra `recalled_at` trước khi đưa nội dung, file hoặc preview ra ngoài. Nó cũng không kiểm tra quyền file nguồn (RQ-CORE-03).

## Sự kiện (phát sau khi commit, không mang nội dung)

| Sự kiện | Trường |
| --- | --- |
| `Events\MessageChanged` | `messageId`, `channelId`, `version`, `action`: `sent`, `edited`, `recalled` |
| `Events\MembershipChanged` | `channelId`, `userId`, `actorId`, `action`: `added`, `removed`, `joined`, `role_changed` |

Thông báo cho thành viên mới (MF-01 bước 5) **chưa có**: MF-04 lắng nghe `MembershipChanged` để làm. Đăng ký listener trong `boot()` của provider Discuss.

## Phần còn phụ thuộc quyết định

| Nội dung | Trạng thái |
| --- | --- |
| Quyền kênh, lịch sử, sửa/thu hồi, guest | Đã có G0-01..04 (Leader duyệt 28/12/2026) |
| Hạn mức file 20 MB | G0-06, đề xuất nhóm, có thể đổi |
| Chuyển action draft thành task | G0-05 đã duyệt; tích hợp Project còn TBD |
| Tích hợp Documents | Hợp đồng TBD, ghi pending |

## Fixture giả

Dữ liệu: [handoff.fixture.json](handoff.fixture.json).

| Vai | Quyền | Kỳ vọng với kênh riêng |
| --- | --- | --- |
| A (chủ kênh) | `access Discuss` | Đọc, gửi, quản lý thành viên |
| B (thành viên) | `access Discuss` | Đọc, gửi; không quản lý thành viên |
| C (người ngoài) | `access Discuss` | 404 với kênh, tin, luồng |

Cách tạo bằng code: xem `makeUser()` và phần đầu của `Tests/verify.php`.

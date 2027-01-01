# DSC-AI-01 / MF-06 — Hồ sơ Tuần 2

**Phụ trách:** Mai Nguyễn Nam Hải. Bổ sung cho [AI01_PLAN.md](../../week1/AI01_PLAN.md). **Chưa thu thập dữ liệu thật, chưa train.**

| File | Nội dung |
| --- | --- |
| [manifest.sample.json](manifest.sample.json) | Manifest mẫu, các giá trị chưa có để `null` |
| [examples.sample.jsonl](examples.sample.jsonl) | 4 ví dụ nhãn **tự viết** để minh họa; không tính vào dataset, không dùng làm test |
| [consent-form.draft.md](consent-form.draft.md) | Phiếu đồng ý nháp, chờ Leader duyệt |

## Trạng thái nguồn và quyền

| Nguồn | Giấy phép / phạm vi dùng | Trạng thái 01/01/2027 |
| --- | --- | --- |
| Luồng thảo luận thật của thành viên tự nguyện (ưu tiên 1) | Đồng ý bằng văn bản, ẩn danh, lưu ngoài Git (G0-07) | Hướng đã được Leader duyệt. **Chưa được thu thập**: phiếu đồng ý chưa duyệt |
| AMI Corpus (bổ sung, tiếng Anh) | CC BY, ghi công | Được duyệt làm dữ liệu bổ sung; chưa tải |
| Dữ liệu tổng hợp | Chỉ train/stress test | Chưa tạo |

## Cách chia theo thread

1. Đơn vị nhóm là `group_id` = luồng hoặc cuộc họp gốc. Mọi `cutoff`, bản dịch, biến thể của một nhóm ở cùng một tập.
2. Chia theo nhóm **trước** augmentation: mục tiêu 490 train / 105 validation / 105 test mẫu (xem AI01_PLAN mục 5).
3. Ghi danh sách `group_id` mỗi tập và checksum vào manifest. Kiểm tra không có `group_id` nào ở hai tập.

## Ca thiếu nguồn

- `answerable=false`, `bullets=[]`, ghi `missing_reason`: ví dụ chỉ có câu hỏi không ai trả lời, hoặc quyết định nằm trong tin đã thu hồi.
- Ít nhất 20% test phải là ca thiếu hoặc mâu thuẫn nguồn.

## Việc còn chặn gate G1

Duyệt phiếu đồng ý; có người cung cấp hội thoại; người gán thứ hai (Phát, theo G0-07); đo xem thu được bao nhiêu mẫu tiếng Việt.

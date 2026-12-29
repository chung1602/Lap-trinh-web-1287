# DSC-AI-02 — Kế hoạch dữ liệu, nhãn và đánh giá (Tuần 1)

- **Phụ trách:** Phan Đình Phát.
- **Truy vết:** DSC-FR-07, DSC-MF-07, DSC-AC-07, DSC-AI-02-RQ-01..10, DATA-01..04, EXP-01..04.
- **Trạng thái:** kế hoạch đề xuất. **Hướng dữ liệu đã được Leader duyệt (G0-07, 28/12/2026); chưa có phiếu đồng ý, chưa thu thập, chưa có model.**

## 1. Bài toán

Input: thread văn bản, mention user IDs, timestamp/múi giờ, danh sách project có quyền.
Output: action draft, owner_id hoặc unknown, due_at hoặc null, message IDs làm bằng chứng, confidence, trạng thái abstained khi không đủ căn cứ.

## 2. Nguồn dữ liệu dự kiến

| Nguồn đề xuất | Dùng cho | Điều kiện trước khi dùng | Trạng thái |
| --- | --- | --- | --- |
| Thread do thành viên tự nguyện cung cấp, đã ẩn danh | Train/val/test | Consent bằng văn bản, xóa PII | OPEN |
| Dataset hội thoại công khai có action item | Train hoặc đối chiếu | Kiểm tra giấy phép, độ khớp task, mapping sang ERP; chưa chọn bộ nào | OPEN |
| Dữ liệu tổng hợp | Chỉ bổ sung train, stress test, fixture | Gắn cờ synthetic | Không dùng làm toàn bộ test |

Không đưa dữ liệu vào pipeline khi quyền chưa được xác nhận. Không gửi dữ liệu ra dịch vụ ngoài. Không đủ dữ liệu thì dừng ở G0.

## 3. Manifest (đề xuất)

dataset_id, version, nguồn/chủ sở hữu, giấy phép/consent, thời điểm thu thập, khoảng thời gian, đơn vị mẫu (thread), schema, checksum, số mẫu trước/sau làm sạch, phân bố nhãn, phần bị loại và lý do, split_hashes, người xác nhận quyền.

## 4. Hướng dẫn nhãn (đề xuất)

| Nhãn | Định nghĩa |
| --- | --- |
| action_span | Đoạn chữ mô tả việc cần làm |
| owner | user ID chịu trách nhiệm, hoặc unknown. Được mention chưa chắc là owner |
| due | Ngày giờ chuẩn hóa theo múi giờ, hoặc null; giữ cả cụm gốc |
| status | proposed / agreed / cancelled / done |
| evidence | message IDs chứng minh |

- Câu hỏi chưa phải cam kết thì không gán agreed.
- Việc bị đổi owner/hạn: lấy giá trị tại cutoff, giữ tin cũ trong evidence.
- Tối thiểu 20% mẫu test có hai người gán độc lập; báo cáo agreement và cách xử lý bất đồng.

## 5. Quy mô, split, chống rò rỉ

- Sàn: 500 thread, ≥1.000 action instances, ≥100 thread test, có thread không có action.
- Lưu ý: tỷ lệ mặc định 70/15/15 trên 500 thread chỉ cho 75 thread test. **Đề xuất 60/20/20 (300/100/100)**, ghi vào protocol trước khi train.
- Chia theo thread/cuộc trao đổi, chia trước augmentation; mọi feature có cutoff; không chỉnh ngưỡng bằng test.
- Ca khó, mỗi nhóm có mẫu và kết quả mong đợi: ngày tương đối; giao người không được mention; đổi deadline; việc đã hủy; câu hỏi chưa phải cam kết; thêm ca kết hợp ít nhất hai điều kiện.

## 6. Model, baseline, ablation

- Đề xuất: fine-tune một encoder tiếng Việt (backbone và giấy phép: TBD) cho span + relation + status; chuẩn hóa ngày bằng bước xử lý theo múi giờ.
- Baseline 1: rule mention/date parser. Baseline 2: structured model đóng băng. Cùng split và input.
- Ablation: (a) bỏ ngữ cảnh reply, chỉ dùng từng tin; (b) đóng băng encoder, chỉ học head; (c) tùy chọn: bỏ mention IDs.
- Chạy 3 seed; lưu config, checkpoint checksum. Chạy nội bộ, không gọi API ngoài.

## 7. Đánh giá (ngưỡng đề bài, chưa phải kết quả đo)

| Metric | Ngưỡng |
| --- | --- |
| Action span F1 | ≥ 0,80 |
| Owner exact match, due-date exact match (trên action có trường) | ≥ 0,80 |
| False task trên thread không có action | ≤ 5% |
| So với baseline mạnh nhất (metric chính: action span F1, đề xuất) | Hơn ≥ 5 điểm phần trăm |

Báo cáo kèm CI 95% bootstrap theo thread, kết quả theo từng ca khó, coverage khi abstain, ≥20 lỗi được phân tích.

## 8. Gate

| Gate | Điều kiện qua | Trạng thái |
| --- | --- | --- |
| G0 | Quyền dữ liệu, protocol, ngưỡng, phần cứng được duyệt | OPEN |
| G1 | Dataset, hướng dẫn nhãn, manifest, split, leakage audit, agreement | Chưa bắt đầu |
| G2 | Code, checkpoint, baseline, ablation, báo cáo | Chưa bắt đầu |
| G3 | API/UI/queue, ≥30 ca tích hợp, quyền/version/idempotency, model down | Chưa bắt đầu |
| G4 | Demo end-to-end, tái lập từ checkout sạch, bằng chứng chạy nội bộ | Chưa bắt đầu |

## 9. Cập nhật W2 (đề xuất, chờ review)

**Nguồn theo G0-07:** (1) hội thoại thành viên tự nguyện cung cấp, có phiếu đồng ý (mục đích, thời hạn, quyền rút), đã ẩn danh; (2) AMI Corpus (CC BY theo sổ G0) để bổ sung tiếng Anh, không thay tiếng Việt; (3) dữ liệu tổng hợp chỉ cho train/stress test. Người gán nhãn thứ hai: Mai Nguyễn Nam Hải.

**Trạng thái xin phép:** mẫu phiếu chưa được duyệt, chưa xin ai, chưa thu thập.

**Schema nhãn:**

| Trường | Giá trị |
| --- | --- |
| thread_id, cutoff_message_id | Thread và thời điểm chốt nhãn |
| action_text, action_span | Nội dung việc; `message_id`, vị trí đầu/cuối |
| assignee_id | user ID hoặc `unknown` |
| due_at, due_text | ISO 8601 hoặc `null`; cụm chữ gốc |
| status | `proposed` / `agreed` / `cancelled` / `done` |
| evidence_message_ids | Ít nhất một tin |

**Ca khó (dữ liệu giả minh họa, không tính vào dataset):**

| Ca | Hội thoại | Nhãn đúng tại cutoff |
| --- | --- | --- |
| Đổi hạn | m1: "An gửi báo cáo thứ Sáu nhé" / m2: "Ok" / m3: "Dời sang thứ Hai" | Một action, hạn thứ Hai, evidence m1–m3 |
| Hủy việc | m1: "Bình chuẩn bị demo" / m2: "Thôi, không demo nữa" | status `cancelled`, không tạo draft mới |
| Chưa rõ người | m1: "Cần ai đó sửa lỗi đăng nhập" | assignee `unknown`, due `null` |

**Split:** theo thread, mọi phiên bản và bản augmentation của một thread nằm cùng một tập; đề xuất 60/20/20; lưu hash từng tập.

**Manifest mẫu (chưa có dữ liệu):**

```json
{
  "dataset_id": "dsc-ai02-actions",
  "version": "0.0-template",
  "source": "tbd",
  "license_or_consent": "pending",
  "collected_from": null,
  "collected_to": null,
  "unit": "thread",
  "count_threads": 0,
  "checksum": null,
  "split_hashes": { "train": null, "val": null, "test": null },
  "approved_by": null
}
```

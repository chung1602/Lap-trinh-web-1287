# Discuss — G0 và điểm cần xác nhận

**Trạng thái:** G0 đã được Leader duyệt ngày 28/12/2026 (xem mục quyết định bên dưới). Các giá trị nơi đặc tả không cung cấp là **quyết định của Leader** theo mục 8 [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md) — không trình bày như quy định có sẵn của thầy. Nếu giảng viên/chủ nghiệp vụ yêu cầu khác sau này, cập nhật lại bảng và đánh dấu ngày thay đổi.

**Nguồn chuẩn:** [REQUIREMENTS.md](../REQUIREMENTS.md), nhất là mục 6, 9, 10, 12 và 13.

## Các điểm G0 cần xác nhận và nhóm tracking

| ID | Điểm cần xác nhận | Căn cứ trong yêu cầu | Quyết định duyệt 28/12/2026 | Trạng thái / người xác nhận |
| --- | --- | --- | --- | --- |
| G0-01 | Privacy của kênh và quyền truy cập chi tiết | Mục 5, DSC-MF-01, DSC-RQ-CORE-01; mục 11 yêu cầu xác nhận privacy | Privacy gồm 2 giá trị `private`/`public`. Kênh private: chỉ thành viên đang hiệu lực đọc được; người ngoài nhận 404 (không lộ tồn tại) qua URL trực tiếp. Kênh public: mọi người có `access Discuss` đọc được; tham gia cần thao tác rõ ràng. Quyền đọc nội dung kiểm tra bằng service membership, không đi qua Gate (né bypass Super Admin — rủi ro đã ghi trong MF01_CHANNELS.md). | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: DSC-AC-01, RQ-CORE-01; đề xuất MF01 mục "Quy tắc xử lý" |
| G0-02 | Chính sách lịch sử khi thêm/rời kênh và retention | Mục 9; mục 11 yêu cầu xác nhận retention | Tin nhắn và channel events giữ vĩnh viễn trong kỳ đồ án (không auto-delete). Thành viên bị xóa: mất quyền đọc nội dung mới và lịch sử qua API từ thời điểm xóa (`removed_at`); tin vẫn còn trong DB để phục vụ audit/AI theo quyền khi có. Thành viên quay lại: đọc được tin phát sinh sau khi quay lại; tin trong khoảng vắng mặt không tự mở (chủ kênh có thể mời lại vào luồng cụ thể khi cần). | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: mục 9 (retention phải chốt trước triển khai); RQ-CORE-01 |
| G0-03 | Quyền sửa/thu hồi tin và thời hạn lưu | Mục 5, DSC-RQ-CORE-02; mục 9 và 11 | Sửa: chỉ tác giả, không giới hạn thời gian trong kỳ đồ án, mỗi lần sửa tăng `version` và lưu revision. Thu hồi: tác giả hoặc chủ kênh; thu hồi set `recalled_at`, nội dung bị che nhưng không xóa dòng. Thu hồi giữ tính vòng đời: summary/search/notification không trích tin đã thu hồi. | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: RQ-CORE-02 (quyền edit/delete kiểm tra ở server, history theo policy); quy tắc mục 5 về thu hồi |
| G0-04 | External guest | Mục 11, các điểm cần xác nhận G0 | Trong phạm vi đồ án: **không hỗ trợ external guest**. Mọi thành viên kênh là người dùng nội bộ có tài khoản ERP và `access Discuss`. Nếu bài tập sau này yêu cầu guest, thêm như thay đổi yêu cầu có truy vết. | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: mục 11 (điểm cần xác nhận); yêu cầu đặc tả không nêu tác nhân guest |
| G0-05 | Chuyển action draft thành task và người xác nhận | Mục 11, DSC-RQ-CORE-04, DSC-AI-02-RQ-08 | Action draft chỉ chuyển thành task khi **owner được đề xuất** (hoặc chủ kênh nếu draft không rõ owner) **chấp nhận** trong UI duyệt draft; từ chối phải có lý do. Tích hợp Project theo hợp đồng TBD khi owner phân hệ sẵn sàng; nếu chưa tích hợp, draft chấp nhận vẫn ghi trạng thái và audit, task tạo sau. Mention không tự thành giao việc (RQ-CORE-04). | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: AI-02-RQ-08 (xác nhận con người bắt buộc), RQ-CORE-04 |
| G0-06 | Chi tiết phân quyền, biểu mẫu và policy chưa được đặc tả | Mục 9: cần chủ nghiệp vụ phê duyệt trước triển khai/nghiệm thu | Vai trò kênh: `owner` + `member` (đề xuất MF01). Tạo kênh: người dùng có `access Discuss` được tạo kênh trong phạm vi đồ án; giới hạn theo đơn vị postponed (lõi chưa có khái niệm đơn vị). Quyền sửa/thu hồi theo G0-03; hạn mức file: tối đa 20 MB/tệp trong kỳ đồ án (đề xuất nhóm, chưa có nguồn). Các quy tắc khác phát sinh được review tại PR, không tự đặt lấp chỗ trống. | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: mục 9; đề xuất thiết kế MF01–MF04 |
| G0-07 (theo dõi nhóm) | Nguồn dữ liệu, quyền sử dụng và phạm vi lưu/đưa dữ liệu vào pipeline AI-01/02 | DSC-AI-01/02-RQ-01/03/09; mục 9–11. Nhóm gom các yêu cầu này thành một dòng theo dõi, không phải mã G0 nguyên văn trong đặc tả. | **Hướng dữ liệu:** ưu tiên 1 là luồng thảo luận thật do thành viên tự nguyện cung cấp, có phiếu đồng ý bằng văn bản (mục đích, thời hạn, quyền rút), đã ẩn danh; ưu tiên 2 là AMI Corpus (CC BY) làm dữ liệu bổ sung/đối chiếu tiếng Anh, không thay thế tiếng Việt; dữ liệu tổng hợp chỉ vào train/stress test, không vào test. Dữ liệu thô và bảng ánh xạ ẩn danh lưu ngoài Git. Không gửi dữ liệu ra dịch vụ ngoài. Hardware: dùng máy/Colab của nhóm, chốt model cụ thể (ViT5-base hoặc LoRA Qwen2.5-1.5B) theo kết quả thử trước W3. Người gán nhãn thứ hai: Phan Đình Phát (AI-01) và Mai Nguyễn Nam Hải (AI-02) chéo nhau. | APPROVED — Nguyễn Minh Chung (Leader), 28/12/2026, căn cứ: AI01_PLAN mục 2/6/7, AI02_PLAN mục 2/4/6; DATA-01 |

G0-01..06 tổng hợp các điểm cần xác nhận được nêu trong đặc tả; G0-07 là dòng tracking do nhóm thêm để theo dõi điều kiện nguồn/quyền AI. Không thêm giá trị privacy, role, thời hạn, route hay mã lỗi vào cột quyết định nếu chưa có xác nhận.

## Phạm vi báo cáo Tuần 1 (21–27/12/2026)

- Rà yêu cầu và truy vết DSC-MF-01..05 tới FR, AC và RQ-CORE; rà kế hoạch dữ liệu/quyền AI-01/02.
- Chuẩn bị bản nháp ERD, thiết kế màn hình/API/dữ liệu theo mục 10; mọi chi tiết do nhóm đề xuất phải ghi rõ là đề xuất và có căn cứ.
- Lập tiêu chí kiểm tra từ AC/RQ; không tự thêm policy nghiệp vụ.
- Ghi trạng thái Docker chỉ khi có kết quả chạy thực tế.

## Cổng review

- [x] G0-01..07 được xác nhận hoặc vẫn được ghi rõ `OPEN`. Leader duyệt G0-01..07 ngày 28/12/2026 (bảng trên); các quyết định là của Leader, chưa qua chủ nghiệp vụ bên ngoài nhóm.
- [x] Mỗi phần thiết kế được truy vết tới yêu cầu; điểm đặc tả không nêu được đánh dấu `TBD` hoặc “đề xuất của nhóm”.
- [x] ERD/API không trình bày tên cột, route, payload, response hay mã HTTP do người viết tự suy ra như yêu cầu của thầy. ERD là khái niệm; route/schema trong MF là đề xuất của nhóm.
- [x] Mỗi AC liên quan có tiêu chí kiểm tra và bằng chứng dự kiến trong tài liệu MF/AI đã review.
- [x] Báo cáo tuần ghi đúng PR, người phụ trách, phần hoàn thành và phần còn lại; URL PR chưa có thì ghi rõ chưa lưu.

### Kết quả rà soát Leader — 27/12/2026

- **G0:** G0-01..07 đã được rà và ghi trạng thái. Privacy, lịch sử/retention, sửa/thu hồi, guest, người duyệt action, policy chi tiết và quyền dữ liệu AI đều chưa có xác nhận được cung cấp; giữ `OPEN`. **Được duyệt lại ngày 28/12/2026 — xem mục quyết định bên dưới.**
- **ERD:** review bản khái niệm DSC-MF-01..05; đã ghi rõ truy vết MF-05/RQ-CORE-05 về phạm vi tìm kiếm, quyền hiện tại và trạng thái lưu trữ. Không chốt schema vật lý.
- **MF-05:** DSC-AC-05 yêu cầu kênh lưu trữ không nhận tin mới trừ khi được mở lại theo quyền. RQ-CORE-05 còn yêu cầu search theo quyền thành viên, cutoff/provenance cho summary, và không làm mất retention/history khi archive. Search ngoài quyền phải trả rỗng; nội dung đã xóa/thu hồi không được trích summary. Cách triển khai cụ thể vẫn thuộc thiết kế sau G0.
- **Docker:** Compose đã chạy 7/7 service; `db_mysql` Healthy; app cổng 8080, MySQL cổng 3307. Đây là kiểm tra môi trường, không phải kiểm thử chức năng Discuss.

## Báo cáo tiến độ tối Chủ nhật

| Người | Đầu việc | Evidence (PR/file/kết quả) | Cơ sở tiến độ |
| --- | --- | --- | --- |
| Nguyễn Minh Chung (Leader) | G0 review, ERD/MF-05, Docker, tổng hợp | APPROVAL.md; discuss_erd.puml; DSC-W1-T01; Docker Compose 7/7 | Checklist task 4/4; báo cáo giảng viên còn chờ nộp; G0 business decisions vẫn OPEN |
| Mai Nguyễn Nam Hải | DSC-MF-01/02, AI-01 planning | MF01_CHANNELS.md; MF02_MESSAGES.md; AI01_PLAN.md; branch `docs/discuss-mf01-mf02` @ `3d38adf`; merged vào `docs/discuss-mf-week1` tại `d43ddb6` | Checklist task 4/4; quyền dữ liệu AI-01 vẫn OPEN |
| Phan Đình Phát | DSC-MF-03/04, AI-02 planning | MF03_MF04.md; AI02_PLAN.md; PR #2 merge commit `60bb956` | Checklist task 4/4; quyền dữ liệu AI-02 vẫn OPEN |

Tiến độ được ghi theo checklist và evidence trong [sprint report](week1/reports/sprint-report.md). Không coi dữ liệu/model AI hoặc các policy G0 đang `OPEN` là đã hoàn thành.

## Quyết định G0 của Leader — 28/12/2026

- **Người duyệt:** Nguyễn Minh Chung (Leader) theo mục 8 [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md) — cổng G0 cần được Leader/chủ nhiệm duyệt.
- **Kết quả:** G0-01..07 APPROVED với nội dung trong bảng quyết định ở đầu file. Căn cứ: đặc tả Discuss, tài liệu MF/AI Tuần 1 đã review, nguồn tham khảo (Odoo 18 Discuss/Chatter/Intelligent recap) đã nêu ở mục 11 đặc tả.
- **Phạm vi hiệu lực:** áp dụng cho kỳ đồ án này. Các giá trị là **quyết định của Leader**, không phải quy trình có sẵn từ giảng viên; khi giảng viên/chủ nghiệp vụ yêu cầu khác, cập nhật bảng với ngày thay đổi và thông báo nhóm trong PR kế tiếp.
- **Tác động:** mở khóa triển khai phần phụ thuộc G0-01..06 (MF-01..05) và G0-07 (thu thập dữ liệu AI theo hướng đã chốt). Việc thu thập dữ liệu thật chỉ bắt đầu sau khi mẫu phiếu đồng ý được duyệt trong đợt PR kế tiếp.
- **Giá trị chưa có nguồn:** hạn mức file 20 MB/tệp (G0-06) là đề xuất nhóm, không có dẫn chứng nguồn nghiệp vụ; đã ghi rõ trong quyết định và có thể điều chỉnh khi review PR.

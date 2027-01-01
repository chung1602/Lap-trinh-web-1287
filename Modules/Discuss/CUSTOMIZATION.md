# Khai báo custom Discuss — Tuần 1 (G0)

- **Trạng thái:** Bản nháp để nhóm thảo luận; chưa phải policy đã được duyệt.
- **Thời gian:** 21/12/2026–27/12/2026.
- **Phụ trách:** Nguyễn Minh Chung (Leader) điều phối G0/MF-05/tích hợp; Mai Nguyễn Nam Hải: DSC-MF-01/02 và DSC-AI-01; Phan Đình Phát: DSC-MF-03/04 và DSC-AI-02.
- **Truy vết:** DSC-FR-01..05, DSC-MF-01..05, DSC-AC-01..05, DSC-RQ-CORE-01..05, DSC-AI-01/02.
- **Căn cứ:** [REQUIREMENTS.md](REQUIREMENTS.md), mục 5–6 và 12.
- **Kế hoạch 5 tuần:** [roadmap-5-weeks.md](Docs/roadmap-5-weeks.md); đây là kế hoạch nhóm, chưa phải bằng chứng hoàn thành.

## Phạm vi tuần này

- Rà các quyết định G0 còn mở và ghi người xác nhận hoặc để `OPEN`.
- Chuẩn bị ERD và thiết kế màn hình/API/dữ liệu cho MF-01..05 theo mục 10; phần nhóm đề xuất phải truy vết và ghi rõ chưa được duyệt.
- Lập tiêu chí kiểm tra theo AC cho MF-01..05; chi tiết ở tài liệu MF, không tạo testcase task riêng.
- Lập kế hoạch nguồn/quyền/manifest/nhãn cho AI-01/02. Chưa thu thập hoặc đưa dữ liệu thật vào repo khi quyền chưa được xác nhận.
- Xác minh môi trường Docker theo README dự án; chỉ ghi kết quả nếu đã chạy thực tế.
- Tuần 1 chỉ phân tích và thiết kế; chưa tạo migration, chưa tuyên bố luồng nghiệp vụ hoặc model AI đã hoàn tất.

## Phân công và bằng chứng cần nộp

| Người phụ trách | Phạm vi | Bằng chứng cần nộp |
| --- | --- | --- |
| Nguyễn Minh Chung (Leader) | G0, DSC-MF-05, tích hợp và review | [APPROVAL.md](Docs/APPROVAL.md), ERD được nhóm review, kết quả Docker có thể tái hiện |
| Mai Nguyễn Nam Hải | DSC-MF-01/02; kế hoạch dữ liệu và đánh giá DSC-AI-01 | [MF01_CHANNELS.md](Docs/week1/MF01_CHANNELS.md), [MF02_MESSAGES.md](Docs/week1/MF02_MESSAGES.md), AI-01 plan có truy vết; nội dung được owner review |
| Phan Đình Phát | DSC-MF-03/04; kế hoạch dữ liệu và đánh giá DSC-AI-02 | [MF03_MF04.md](Docs/week1/MF03_MF04.md), AI-02 plan có truy vết; nội dung được owner review |

% tiến độ báo cáo là tỷ lệ đầu việc đã hoàn thành và có thể review trên tổng đầu việc đã giao; không phải tỷ lệ phân chia nhân lực. Chỉ tính bằng chứng đã có trên branch/PR hoặc kết quả chạy được.

## Điểm chưa được phép tự quyết

Các điểm G0 được nêu trong đặc tả được tổng hợp tại [APPROVAL.md](Docs/APPROVAL.md). Không thêm quyết định hoặc chi tiết API/schema ngoài nguồn; phần nhóm tự thiết kế phải đánh dấu là đề xuất và chờ review.

## Migration, route và kiểm thử

- Tuần 1 chỉ thiết kế; chưa thêm bảng nghiệp vụ.
- Nếu nhóm duyệt triển khai sau G0, migration/service/route đặt trong `Modules/Discuss/` theo hướng dẫn custom; provider phải nạp `Database/Migrations`.
- Kiểm tra ACL ở server trên từng kênh và tin nhắn; không dựa vào việc ẩn nút trên giao diện.
- Chưa chạy kiểm thử runtime trong thay đổi tài liệu này.

---

# Khai báo custom — DSC-W2-T02 (Mai Nguyễn Nam Hải)

- **Thời gian:** 28/12/2026–02/01/2027.
- **Xác nhận đã đọc:** CUSTOMIZATION_GUIDE.md, đặc tả kiến trúc ERP.Core, REQUIREMENTS.md (chung + Discuss), STUDENT_EXAMPLES.md, APPROVAL.md (G0 duyệt 28/12/2026), MF01_CHANNELS.md, MF02_MESSAGES.md.
- **Kế hoạch:** [week2-plan.md](Docs/week2/plans/week2-plan.md) DSC-W2-T02; nhánh `feat/discuss-w2-channels-messages` từ fork.
- **FR, MF, AC liên quan:** DSC-FR-01/02, DSC-MF-01/02, DSC-AC-01/02, DSC-RQ-CORE-01/02.
- **Phần mềm tham khảo:** Odoo 18 Discuss (team_communication.html, discuss.html) — dùng làm căn cứ đối tượng/thao tác; policy theo quyết định G0 của Leader.
- **Phần giữ nguyên từ nguồn / phần cần chủ nghiệp vụ xác nhận:** logic membership ở server, chống gửi lặp theo RQ-CORE-02; giá trị privacy/role đã chốt tại G0-01/G0-06 (APPROVAL.md).
- **Phạm vi đợt này:** migration bảng `discuss_channels`, `discuss_channel_members`, `discuss_channel_events`, `discuss_messages`, `discuss_message_revisions`; service kiểm tra membership; API kênh/thành viên và tin nhắn (bảng route theo MF01/MF02 mục API); giao diện tối thiểu S01–S07. **Chưa triển khai:** MF-05, AI-01.
- **Route, method, request/response, lỗi:** theo bảng API đã ghi trong [MF01_CHANNELS.md](Docs/week1/MF01_CHANNELS.md) và [MF02_MESSAGES.md](Docs/week1/MF02_MESSAGES.md); middleware `auth`, `can:access Discuss`, `module.active:Discuss`.
- **Vai trò, permission, phạm vi bản ghi:** permission có sẵn `access Discuss`; vai trò kênh `owner`/`member` theo G0-06; phạm vi bản ghi qua service membership kiểm tra tại thời điểm đọc (không qua Gate — G0-01).
- **Bảng dữ liệu, khóa, trạng thái, index:** theo mục Dữ liệu MF01/MF02; tiền tố `discuss_`, string thay ENUM, `noActionOnDelete()`, unique `(sender_id, request_key)`, index `(channel_id, id)` v.v.
- **Migration mới / phục hồi:** migration đặt `Modules/Discuss/Database/Migrations` do provider nạp; thử trên DB mới và DB có dữ liệu cũ; `down()` không thay kế hoạch phục hồi.
- **Service, event/job, queue:** gửi sự kiện sau commit cho MF-04; chưa thêm queue mới (dùng `default` khi có job); idempotency qua unique `(sender_id, request_key)` với quy tắc 409 khi hash khác.
- **Config/env mới:** không có secret; nếu cần hằng số nghiệp vụ đặt trong `Config/options.php` namespace riêng.
- **Module/API nội bộ phụ thuộc:** không; dữ liệu dùng chung nằm trong module Discuss.
- **Kiểm tra ánh xạ AC:** MF01-T01..T04, MF02-T01..T05 theo ma trận trong từng doc; kết quả ghi trong PR.
- **Triển khai, smoke test, khôi phục:** lệnh theo mục 10 CUSTOMIZATION_GUIDE; smoke test bằng tài khoản có/không quyền.
- **AI-01:** cập nhật hồ sơ nguồn–giấy phép–nhãn theo AI01_PLAN; nộp manifest mẫu; chưa thu thập dữ liệu thật trong đợt này.
- **Review/Leader/PR:** Leader Nguyễn Minh Chung; PR từ fork.

### Cập nhật khi hiện thực (01/01/2027, chờ Leader review)

- Bổ sung so với khai báo: route `GET /users`, `POST /channels/{id}/join`; cột `history_from_message_id`; `/modules/discuss` mở màn hình Thảo luận.
- Các diễn giải chưa có trong G0 và kết quả kiểm tra: [PR_DSC-W2-T02.md](Docs/week2/PR_DSC-W2-T02.md).
- Code được viết ngày 01/01/2027, sau mốc 30–31/12 của kế hoạch.

---

# Khai báo custom — DSC-W2-T03 (Phan Đình Phát)

- **Thời gian:** 28/12/2026–02/01/2027.
- **Xác nhận đã đọc:** CUSTOMIZATION_GUIDE.md, đặc tả kiến trúc ERP.Core, REQUIREMENTS.md (chung + Discuss), STUDENT_EXAMPLES.md, APPROVAL.md (G0 duyệt 28/12/2026), MF03_MF04.md, AI02_PLAN.md.
- **Kế hoạch:** [week2-plan.md](Docs/week2/plans/week2-plan.md) DSC-W2-T03; nhánh `feat/discuss-w2-files-mentions` từ fork.
- **FR, MF, AC liên quan:** DSC-FR-03/04, DSC-MF-03/04, DSC-AC-03/04, DSC-RQ-CORE-03/04.
- **Phần mềm tham khảo:** Odoo 18 Chatter/Discuss — căn cứ đối tượng/thao tác; policy theo quyết định G0 của Leader.
- **Phần giữ nguyên / cần xác nhận:** kiểm tra quyền nguồn khi tải file (RQ-CORE-03), người nhận hợp lệ và preview theo quyền (RQ-CORE-04); hạn mức file 20 MB là quyết định G0-06 chưa có nguồn, có thể điều chỉnh khi review.
- **Phạm vi đợt này:** migration bảng `discuss_attachments`, `discuss_mentions`, `discuss_notifications`, `discuss_action_drafts`; API attachment/notification (bảng route theo MF03_MF04 mục B); thẻ file và danh sách thông báo. **Chưa triển khai:** tích hợp Documents thật (hợp đồng TBD, ghi pending), tạo task từ action draft (G0-05: chấp nhận ghi trạng thái, chưa tạo task Project), AI-02.
- **Route, method, request/response, lỗi:** theo mục B của [MF03_MF04.md](Docs/week1/MF03_MF04.md); mỗi lần tải kiểm tra lại membership **và** quyền nguồn.
- **Vai trò, permission, phạm vi bản ghi:** `access Discuss`; quyền chia sẻ file kiểm tra cả hội thoại và nguồn; notification lọc theo người nhận, preview dựng lại lúc đọc sau khi kiểm tra quyền (AC-04).
- **Bảng dữ liệu, khóa, index:** unique `(message_id, mentioned_user_id)` và `(event_key, recipient_id)` chống nhân đôi; chỉ tham chiếu Documents, không sao chép file.
- **Migration mới / phục hồi:** như mục migration của Hải; thử trên DB mới và DB cũ.
- **Service, event/job, queue:** dispatch sau commit; chạy worker thật trên queue có worker nhận; job nhận ID, không serialize file/credential; idempotency theo `event_key`.
- **Config/env mới:** không có secret; hạn mức file nếu cấu hình được đặt trong `Config/options.php`.
- **Module/API nội bộ phụ thuộc:** Documents (chưa tích hợp — ghi pending trong PR); hợp đồng với phần channel/message của Hải theo fixture bàn giao 29/12.
- **Kiểm tra ánh xạ AC:** MF03-T01..T04, MF04-T01..T05 theo ma trận; cả hai ca idempotency và rút quyền trước worker; kết quả ghi trong PR.
- **Triển khai, smoke test, khôi phục:** lệnh theo mục 10 CUSTOMIZATION_GUIDE; test chính URL cũ sau khi rút quyền.
- **AI-02:** cập nhật schema nhãn action–owner–due và tin nguồn theo AI02_PLAN; thêm ca deadline đổi/việc hủy/chưa rõ owner; manifest mẫu; chưa thu thập dữ liệu thật trong đợt này.
- **Review/Leader/PR:** Leader Nguyễn Minh Chung; PR từ fork.

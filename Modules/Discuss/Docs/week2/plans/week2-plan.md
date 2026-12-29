# Discuss — Phân công W2 | 28/12/2026–03/01/2027

**Mục tiêu:** bắt đầu bốn luồng nghiệp vụ theo phạm vi được duyệt. Mốc nội bộ ưu tiên là demo kênh riêng → gửi/trả lời → thử lại khi mất phản hồi → kiểm tra với người ngoài kênh. W2 không phải hạn nghiệm thu cả 5 MF hoặc huấn luyện 2 model. Tất cả đầu việc bắt đầu **Planned / 0%**; bảng giao việc: [CSV](week2-plan.csv).

**Căn cứ:** [roadmap W2/W3](../../roadmap-5-weeks.md), [kết quả W1](../../week1/reports/sprint-report.md), [sổ quyết định G0](../../APPROVAL.md), [đặc tả Discuss §§3–13](../../../REQUIREMENTS.md), [quy định custom §§3–5, 11](../../../../../CUSTOMIZATION_GUIDE.md), [chuẩn AI §§3–8](../../../../../AI_REQUIREMENTS_STANDARD.md), [giới hạn của ví dụ có sẵn](../../../Examples/README.md). Các ngày review dưới đây là **mốc nhóm đề xuất**, không phải hạn riêng do thầy đặt.

### DSC-W2-T01 — Nguyễn Minh Chung | G0, tích hợp, chuẩn bị MF-05

1. **28–29/12:** đối chiếu bản W1 trên nhánh lớp–ca với commit đã nộp; cập nhật trạng thái theo bằng chứng. Trong sổ G0, ưu tiên privacy/thành viên, lịch sử sau khi rời kênh, sửa–thu hồi, quyền nguồn tệp/preview; theo dõi cả guest, duyệt action và quyền dữ liệu AI. Ghi người có thẩm quyền, quyết định, ngày, căn cứ; thiếu xác nhận vẫn `OPEN`.
2. **Trước khi bất kỳ thành viên nào viết code:** Hải và Phát xác nhận đã đọc hướng dẫn custom, kiến trúc, yêu cầu chung, yêu cầu Discuss và workflow mẫu. Mỗi người khai báo phần mình trong [CUSTOMIZATION.md](../../../CUSTOMIZATION.md) theo mục 4; Chung review nguồn (phiên bản, trang và hành vi), FR/MF/RQ/AC, quyền bản ghi, route, bảng–khóa–index, migration/phục hồi, queue và cách test. Ghi vào PR tài liệu: phạm vi được làm, phần bị chặn và người xác nhận. Chung thống nhất người sở hữu mỗi migration, kiểm tra scanner nạp provider/route, kiểm chứng quyền fork/PR và lưu bằng chứng quyền ghi repo gốc; nếu thiếu quyền quản trị, nhờ người quản lý repo xác minh, không tự báo đã khóa.
3. **30/12–02/01:** review PR theo từng MF. Với migration, thử trên DB mới và DB thử có dữ liệu phiên bản cũ; đối chiếu dữ liệu trước/sau, kiểm tra backup/phục hồi chứ không chỉ chạy `down()`. Thử endpoint với tài khoản thường và khi tắt module. Lưu lệnh/kết quả; chuẩn bị ca W3 cho **DSC-AC-05**: kênh archive không nhận tin mới, search không trả lịch sử ngoài quyền. Không ghi MF-05 hoàn thành trong W2.
4. **Tối 03/01:** tích hợp phần đạt; ghi báo cáo MD/CSV theo mẫu W1: từng người làm gì, % theo bằng chứng, link PR/commit, lệnh và kết quả, blocker và người xử lý. Chỉ Leader nộp lên repo thầy theo đúng mã lớp–ca sau khi xác minh remote/nhánh; ghi hash nộp thực tế.

### DSC-W2-T02 — Mai Nguyễn Nam Hải | Kênh, tin nhắn, AI-01

1. **29/12:** bàn giao cho Phát hợp đồng channel/message/thread ID và kiểm tra membership phía server, kèm fixture giả gồm chủ kênh, thành viên và người ngoài. Ghi rõ phần nào còn phụ thuộc G0.
2. **30–31/12, sau khi được duyệt:** PR **DSC-FR/MF/AC-01, RQ-CORE-01** cho tạo kênh/quản lý thành viên. Chứng minh thành viên được phép mở kênh; người ngoài không mở được bằng URL trực tiếp, kể cả khi biết ID.
3. **01–02/01, sau khi được duyệt:** PR **DSC-FR/MF/AC-02, RQ-CORE-02** cho gửi và trả lời đúng thread. Test gửi lại cùng yêu cầu sau mất phản hồi: chỉ có một tin; kiểm tra tác giả, thread và quyền ở server. Bàn giao lệnh test, kết quả và commit để Chung chạy lại.
4. **02/01:** cập nhật hồ sơ **AI-01 / MF-06**: nguồn–giấy phép–phạm vi dùng, ví dụ nhãn tóm tắt có `message_id`, cách chia theo thread và ca thiếu nguồn. Đối chiếu [kế hoạch AI-01](../../week1/AI01_PLAN.md); nộp manifest mẫu và trạng thái xin phép, không tính fixture là dataset.

### DSC-W2-T03 — Phan Đình Phát | Tệp, thông báo, AI-02

1. **29/12:** thống nhất với Hải dữ liệu cần cho attachment/document version và sự kiện mention. Dùng fixture giả để chuẩn bị hai ca độc lập: thành viên kênh không có quyền tài liệu; người nhận mất quyền sau khi sự kiện đã vào hàng đợi.
2. **30–31/12, sau khi được duyệt:** PR **DSC-FR/MF/AC-03, RQ-CORE-03**. Liên kết tệp không tự cấp quyền nguồn; test tải khi được phép, sau đó rút quyền và thử lại **chính URL cũ**. Không thay kiểm tra download bằng ẩn nút.
3. **01–02/01, sau khi được duyệt:** PR **DSC-FR/MF/AC-04, RQ-CORE-04**. Mention đúng người, truy được sự kiện, không tự tạo task. Dispatch sau commit; chạy worker thật trên queue đã có worker nhận. Ca 1: xử lý lại cùng sự kiện không sinh hai thông báo. Ca 2: rút quyền sau khi xếp hàng, trước khi worker chạy; preview không lộ nội dung. Lưu kết quả cả hai ca. Ví dụ mẫu không tính là MF-04 hoàn chỉnh.
4. **02/01:** cập nhật hồ sơ **AI-02 / MF-07**: nguồn/quyền, schema nhãn action–assignee–deadline và tin nguồn; thêm ca deadline đổi, việc bị hủy hoặc chưa rõ người nhận. Ghi cách chia theo thread, manifest mẫu và trạng thái xin phép theo [kế hoạch AI-02](../../week1/AI02_PLAN.md).

### Nếu G0 chưa được duyệt

Ở mốc **29/12**, Chung đánh dấu từng phần `được làm / chờ ai, đến khi nào hỏi lại`. Nhóm vẫn soạn hợp đồng nháp, fixture giả, test theo AC đã đặc tả và kiểm tra hạ tầng. Không tự chọn thời hạn retention, quyền guest, cách sửa/thu hồi hoặc quy tắc duyệt action. Không thu thập hội thoại hay train nếu chưa có quyền; không gọi AI bên thứ ba. Báo riêng **hồ sơ đã chuẩn bị** và **gate chưa đạt**. Nếu chưa demo được, báo đúng ca chưa chạy và nguyên nhân.

### Cách nhận bài

- **Hải và Phát:** commit/push nhánh chức năng trên **fork riêng của từng người**, mở PR nhỏ theo MF về nhánh tích hợp nhóm do Chung chỉ định. Không push trực tiếp vào repo gốc của thầy. Mỗi PR ghi xác nhận đã đọc, mã yêu cầu, nguồn, phạm vi, migration, đầu vào, kết quả mong đợi/thực tế và cách chạy lại. Khai báo nháp sẵn trong [CUSTOMIZATION.md](../../../CUSTOMIZATION.md); review và bổ sung trước khi code.
- **Chung:** review diff cuối, yêu cầu sửa trên fork, chạy lại trên môi trường thử và squash merge PR đạt; giữ thông tin đóng góp. Chỉ Leader tích hợp/nộp bản đã review lên repo thầy đúng lớp–ca. Không dùng credential Leader trên máy thành viên.
- **02/01:** demo tích hợp trên Docker bằng dữ liệu giả. Ưu tiên kênh/tin nhắn; nếu phần tích hợp của Phát còn chờ Hải, Phát bàn giao đặc tả và kịch bản test độc lập, ghi rõ AC nào chưa chạy end-to-end.
- **03/01:** mỗi người có 4 mục trong task; `% = số mục hoàn tất có bằng chứng được review / 4 × 100`. Mục bị chặn hoặc chỉ có thiết kế không được tính là code/test đạt. Không ghi đè báo cáo W1, không đưa thay đổi Docker ngoài phạm vi vào PR.
- **Làm việc liên tục 28/12–03/01, không có ngày nghỉ lễ:** 30–31/12 và 01/01 vẫn giữ mốc PR như đã xếp; nếu một người chậm, báo Chung ngày đó thay vì tự dồn mốc.
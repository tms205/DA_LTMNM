# Thư mục Sơ đồ Đã Kiểm định & Đồng bộ Codebase (`SoDo_DaChinhSua/`)

Thư mục này chứa toàn bộ **14 sơ đồ** (13 sơ đồ đã kiểm định/chỉnh sửa + 1 UML Class Diagram mới bổ sung) được đối chiếu trực tiếp với mã nguồn Laravel 13 tại repository hiện tại.

## Định dạng tệp đi kèm cho từng sơ đồ
Mỗi sơ đồ gồm 3 định dạng đồng bộ:
1. **`*.mmd`** — Mã nguồn **Mermaid** thuần văn bản, có thể chỉnh sửa trực tiếp trên [Mermaid Live Editor](https://mermaid.live), VS Code hoặc GitHub.
2. **`*.html`** — Mã nguồn HTML + SVG vector có thể mở bằng trình duyệt Chrome/Edge hoặc chỉnh sửa trong bất kỳ trình soạn thảo nào.
3. **`*.png`** — Ảnh xuất độ phân giải cao (scale 2×) được nhúng trực tiếp vào `BaoCaoNhom04_DaDoiChieuCodebase.docx`.

## Danh mục 14 sơ đồ
| STT | Mã tệp | Số hình trong báo cáo | Trạng thái kiểm định |
|---:|---|---|---|
| 1 | `fig_1_1_business_process` | Hình 1.1 | Giữ & cập nhật chú thích `PhieuPhat::tinhTienPhat()` |
| 2 | `fig_2_1_usecase_overview` | Hình 2.1 | Đã sửa mũi tên UML `<<include>>`, tách quyền `auth` chung & sửa nhãn Scheduler |
| 3 | `fig_2_2_usecase_reader` | Hình 2.2 | Đã sửa hướng mũi tên `<<extend>>` / `<<include>>`, phương thức xác thực đăng ký |
| 4 | `fig_2_3_usecase_admin` | Hình 2.3 | Đã sửa liên kết `Tự động khóa > 20 ngày` về `Quản lý Mượn – Trả`, nhãn nhắc hạn |
| 5 | `fig_2_4_loan_state` | Hình 2.4 | Đã sửa bổ sung luồng tại quầy, trả tại quầy, 2 nhánh `rejectReturn()` & Final Node |
| 6 | `fig_2_5_seq_borrow` | Hình 2.5 | Đã sửa phạm vi `lockForUpdate()`, thêm khung `alt`, đúng tên Controller/Service |
| 7 | `fig_2_6_act_return_fine` | Hình 2.6 | Đã sửa bỏ sai lệch "tự mở khóa khi nộp phạt", bổ sung nhánh ngoại lệ & thông báo chung |
| 8 | `fig_2_7_seq_auth_otp` | Hình 2.7 | Đã sửa đúng tên Controller (`RegisterController`, `GoogleOtpPasswordResetController`), URL & Session plaintext |
| 9 | `fig_3_1_architecture` | Hình 3.1 | Đã cập nhật số chỉ số Dashboard (7/14), `three/`, `motion/`, 10 + 7 bảng |
| 10 | `fig_3_2_class_diagram` | Hình 3.2 | **Bổ sung mới:** UML 2.x Class Diagram (8 Models + 6 Services) |
| 11 | `fig_3_3_erd` | Hình 3.3 | Đã sửa đủ 100% cột tách riêng, sửa `thongbao.notifiable_id` thành `IDX`, đủ 2 FK `users ↔ phieuphat` |
| 12 | `fig_3_4_sitemap` | Hình 3.4 | Đã sửa phân tách chuẩn 4 nhóm middleware trong `routes/web.php` |
| 13 | `fig_5_1_phpunit_chart` | Hình 5.1 | Đã xác minh khớp `171/171` tests (`734` assertions, `26` tệp) |
| 14 | `fig_5_2_contribution_chart` | Hình 5.2 | Đã sửa số chỉ số Dashboard & ghi chú rõ chưa xác minh qua git blame |

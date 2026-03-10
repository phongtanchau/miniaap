# Checklist – Việc đã làm (Miniapp Gọi thợ)

| Mục | File liên quan |
|-----|----------------|
| **1. Database** – Lưu trữ dữ liệu, cấu trúc tiếng Việt không dấu (bảng, trường) | `cong_viec`<br>`nguoi_dung`<br>`danh_muc_dich_vu`<br>`hoa_don`<br>`chi_tiet_hoa_don`<br>`danh_gia`<br>`tho_danh_muc`<br>`cong_viec_log`<br>`bang_gia_cong_viec`<br>`vat_tu_kho`<br>`vat_tu_tho` |
| **2. Dev / Đăng nhập** – Giả lập đăng nhập với các vai trò (admin, khach, tho) | `controllers/DevController.php`<br>`views/dev/dev_panel.php`<br>`core/Middleware.php`<br>`core/Router.php` |
| **3. Luồng khách** – Gọi thợ, theo dõi quá trình, thanh toán, đánh giá | `controllers/JobController.php`<br>`views/customer/job_create.php`<br>`views/customer/job_bill.php`<br>`controllers/CustomerController.php`<br>`views/customer/customer_jobs.php`<br>`core/Router.php` |
| **4. Luồng thợ** – Xem danh sách việc, thực hiện việc, báo cáo hoàn thành | `controllers/WorkerController.php`<br>`views/worker/worker_jobs.php`<br>`views/worker/worker_finish_form.php`<br>`core/Router.php` |
| **5. Luồng admin** – Quản lý giao việc, xử lý thanh toán, quản lý danh mục | `controllers/AdminController.php`<br>`views/admin/admin_jobs.php`<br>`views/admin/admin_assign.php`<br>`core/Router.php` |

---
*Cập nhật theo phiên làm việc. Bổ sung mục hoặc file khi làm tiếp.*

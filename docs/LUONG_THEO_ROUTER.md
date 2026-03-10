# Luồng theo Router.php – Miniapp Gọi thợ

Tài liệu này lần theo `core/Router.php` để liệt kê từng route đã làm và cách chạy thử theo từng luồng.

---

## 1. Bảng route → controller/method

| Route | Controller | Method | Middleware | Mô tả ngắn |
|-------|------------|--------|------------|------------|
| `home` | PostController | home | — | Trang chủ công khai |
| `post.detail` | PostController | postDetail | — | Chi tiết bài (nếu dùng) |
| `job.create` | JobController | create | khach | Form gọi thợ |
| `job.store` | JobController | store | khach | POST tạo đơn |
| `job.success` | JobController | success | khach | Trang thành công (ít dùng) |
| `job.bill` | JobController | bill | khach | Hóa đơn dự kiến sau khi tạo đơn |
| `customer.jobs` | CustomerController | jobs | khach | Danh sách đơn của khách |
| `invoice.show` | InvoiceController | show | — | Xem hóa đơn (theo quyền) |
| `invoice.confirmPaid` | InvoiceController | confirmPaid | admin | Admin xác nhận đã thanh toán |
| `worker.jobs` | WorkerController | jobs | tho | Danh sách việc của thợ |
| `worker.updateStatus` | WorkerController | updateStatus | tho | Thợ cập nhật trạng thái |
| `worker.decline` | WorkerController | decline | tho | Thợ từ chối việc |
| `worker.finish` | WorkerController | finishForm | tho | Form báo cáo hoàn thành |
| `worker.finishSave` | WorkerController | finishSave | tho | POST lưu báo cáo + tạo hóa đơn |
| `admin.dashboard` | AdminController | dashboard | admin | Tổng quan admin |
| `admin.jobs` | AdminController | jobs | admin | Danh sách công việc |
| `admin.assign` | AdminController | assign | admin | Giao việc cho thợ |
| `admin.assign.save` | AdminController | assignSave | admin | POST lưu giao việc |
| `dev.panel` | DevController | panel | — | Panel dev đăng nhập giả lập |
| `dev.login` | DevController | login | — | GET đăng nhập (id + role) |
| `dev.logout` | DevController | logout | — | Đăng xuất |

**Ghi chú URL:** Ứng dụng dùng `?route=<tên_route>`. Nếu bật `RewriteRule` trong `.htaccess` thì có thể dùng dạng `/<tên_route>` (tùy cấu hình).

---

## 2. Các luồng chính và thứ tự test

### Luồng 0: Dev – Đăng nhập giả lập (bắt buộc trước khi test khách/thợ/admin)

- **Mục đích:** Giả lập đăng nhập với vai trò `admin`, `khach`, `tho`.
- **URL:**
  - Panel: `?route=dev.panel`
  - Đăng nhập: `?route=dev.login&id=<user_id>&role=<admin|khach|tho>`
  - Đăng xuất: `?route=dev.logout`
- **File:** `controllers/DevController.php`, `views/dev/dev_panel.php`, `core/Middleware.php`
- **Cách test:** Vào `dev.panel` → chọn user → bấm Login (link đã có sẵn id + role). Sau đó mới test các route có middleware.

---

### Luồng 1: Công khai (không cần đăng nhập)

- **home:** `?route=home`  
  - Trang chủ, lấy `danh_muc_dich_vu` và `cong_trinh`.  
  - File: `PostController::home`, `views/public/home.php`.  
  - Lưu ý: View dùng `ten_danh_muc`, `mo_ta`. Bảng `danh_muc_dich_vu` trong code khác dùng cột `ten`; nếu bảng của bạn là `ten` thì sửa view thành `$dv['ten']`, hoặc thêm alias `ten AS ten_danh_muc` trong query. Bảng `cong_trinh` có thể chưa tồn tại → cần migration hoặc bỏ block “Công trình” nếu lỗi.
- **post.detail:** `?route=post.detail` (nếu có dùng).

---

### Luồng 2: Khách (middleware `khach`)

Cần đăng nhập vai trò **khach** qua Dev panel.

1. **Danh sách đơn:** `?route=customer.jobs`  
   - Xem đơn, link “Gọi thợ”, “Hóa đơn dự kiến”, “Xem hóa đơn”.  
   - File: `CustomerController::jobs`, `views/customer/customer_jobs.php`.

2. **Tạo đơn:** `?route=job.create`  
   - Chọn danh mục → hiện công việc cụ thể từ `bang_gia_cong_viec` → chọn ít nhất 1 việc, có thể tick Trọn gói, số lượng.  
   - File: `JobController::create`, `views/customer/job_create.php`.

3. **POST tạo đơn:** Form submit → `?route=job.store` (POST).  
   - Lưu `cong_viec` + nhiều dòng `cong_viec_chi_tiet` (job_id, trong_goi, so_luong).  
   - Redirect: `?route=job.bill&id=<cong_viec_id>`.

4. **Hóa đơn dự kiến:** `?route=job.bill&id=<id>`  
   - Tính tiền theo công thức (trọn gói / không trọn gói, % giảm từ việc thứ 2).  
   - File: `JobController::bill`, `views/customer/job_bill.php`.

5. **Xem hóa đơn thật:** `?route=invoice.show&id=<hoa_don_id>`  
   - Sau khi thợ báo cáo xong mới có hóa đơn.  
   - File: `InvoiceController::show`, `views/invoice/show.php`.

**Thứ tự test luồng khách:**  
Dev login khach → customer.jobs → job.create → điền form, chọn việc → submit (job.store) → job.bill → (sau khi có hóa đơn) invoice.show.

---

### Luồng 3: Thợ (middleware `tho`)

Cần đăng nhập vai trò **tho** qua Dev panel.

1. **Danh sách việc:** `?route=worker.jobs`  
   - Việc đã giao: nhận việc, từ chối, bắt đầu, đang làm, báo cáo hoàn thành.  
   - File: `WorkerController::jobs`, `views/worker/worker_jobs.php`.

2. **Cập nhật trạng thái:** POST `?route=worker.updateStatus`  
   - Body: `job_id`, `status` (ví dụ DA_GIAO → DANG_DI_CHUYEN → DANG_LAM → BAO_CAO / CHO_THANH_TOAN).  
   - File: `WorkerController::updateStatus`.

3. **Từ chối việc:** POST `?route=worker.decline`  
   - Body: `job_id`.  
   - File: `WorkerController::decline`.

4. **Form báo cáo hoàn thành:** `?route=worker.finish&id=<cong_viec_id>`  
   - Nhập việc đã làm, vật tư, phát sinh, upload ảnh.  
   - File: `WorkerController::finishForm`, `views/worker/worker_finish_form.php`.

5. **Lưu báo cáo + tạo hóa đơn:** POST `?route=worker.finishSave`  
   - Tạo/cập nhật `hoa_don`, `chi_tiet_hoa_don`, chuyển trạng thái.  
   - Redirect: `?route=worker.jobs`.  
   - File: `WorkerController::finishSave`.

**Thứ tự test luồng thợ:**  
Dev login tho → worker.jobs → (với việc DA_GIAO) updateStatus DANG_DI_CHUYEN → DANG_LAM → worker.finish → điền form → worker.finishSave → worker.jobs (kiểm tra trạng thái / hóa đơn).

---

### Luồng 4: Admin (middleware `admin`)

Cần đăng nhập vai trò **admin** qua Dev panel.

1. **Tổng quan:** `?route=admin.dashboard`  
   - Thống kê MOI, DA_GIAO/DANG_LAM, HOAN_TAT.  
   - File: `AdminController::dashboard`, `views/admin/admin_dashboard.php`.

2. **Danh sách công việc:** `?route=admin.jobs`  
   - Cột trạng thái, thợ, “Giao việc”, “Hóa đơn”, có hiển thị “Có trọn gói”.  
   - File: `AdminController::jobs`, `views/admin/admin_jobs.php`.

3. **Giao việc:** `?route=admin.assign&id=<cong_viec_id>`  
   - Chọn thợ theo danh mục (`tho_danh_muc`), submit form.  
   - File: `AdminController::assign`, `views/admin/admin_assign.php`.

4. **Lưu giao việc:** POST `?route=admin.assign.save`  
   - Body: `job_id`, `tho_id`.  
   - Redirect: `?route=admin.jobs`.  
   - File: `AdminController::assignSave`.

5. **Xem hóa đơn:** `?route=invoice.show&id=<hoa_don_id>` (cùng InvoiceController).

6. **Xác nhận đã thanh toán:** POST `?route=invoice.confirmPaid`  
   - Body: `hoa_don_id`.  
   - File: `InvoiceController::confirmPaid`.

**Thứ tự test luồng admin:**  
Dev login admin → admin.dashboard → admin.jobs → admin.assign (chọn việc MOI) → assign.save → (sau khi thợ tạo hóa đơn) invoice.show → confirmPaid.

---

## 3. Chạy thử ứng dụng

### Yêu cầu

- PHP (ví dụ 7.4+), extension `mysqli`.
- MySQL/MariaDB: đã tạo database, chạy migration (trong `docs/`: `migration_phuong_an_moi.sql`, `migration_cau_hinh_gia.sql`, `migration_thanh_toan.sql` nếu có).
- Cấu hình DB trong `app/config.php`: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.

### Chạy server (máy local)

Trong thư mục gốc project (chứa `index.php`):

```bash
php -S localhost:8000
```

Mở trình duyệt:

- Trang chủ: `http://localhost:8000/?route=home`
- Dev panel: `http://localhost:8000/?route=dev.panel`

Nếu dùng thư mục con (ví dụ `miniapp`):

```bash
cd "i:\My Drive\miniapp"
php -S localhost:8000
```

Truy cập: `http://localhost:8000/?route=dev.panel` (hoặc `?route=home`).

### Thứ tự test nhanh toàn luồng

1. **Chuẩn bị:** Đảm bảo DB có dữ liệu mẫu: `nguoi_dung` (ít nhất 1 admin, 1 khach, 1 tho), `danh_muc_dich_vu`, `bang_gia_cong_viec`, `tho_danh_muc` (thợ thuộc danh mục).
2. **Dev:** `?route=dev.panel` → Login as **khach**.
3. **Khách:** `customer.jobs` → `job.create` → chọn danh mục + ít nhất 1 công việc cụ thể → Submit → xem `job.bill&id=...`.
4. **Dev:** Logout → Login as **admin**.
5. **Admin:** `admin.jobs` → `admin.assign&id=<id_đơn_vừa_tạo>` → chọn thợ → Save.
6. **Dev:** Logout → Login as **tho** (đúng thợ vừa giao).
7. **Thợ:** `worker.jobs` → Cập nhật trạng thái (DANG_DI_CHUYEN → DANG_LAM) → `worker.finish&id=...` → điền form → Submit (`worker.finishSave`).
8. **Admin:** Login lại admin → `admin.jobs` → “Hóa đơn” → `invoice.show` → (tùy chọn) `invoice.confirmPaid`.

---

## 4. File tham chiếu nhanh

| Nhóm | File |
|------|------|
| Định tuyến | `core/Router.php`, `index.php` |
| Phân quyền | `core/Middleware.php` |
| Dev | `controllers/DevController.php`, `views/dev/dev_panel.php` |
| Khách | `controllers/JobController.php`, `controllers/CustomerController.php`, `views/customer/*.php` |
| Thợ | `controllers/WorkerController.php`, `views/worker/*.php` |
| Admin | `controllers/AdminController.php`, `views/admin/*.php` |
| Hóa đơn | `controllers/InvoiceController.php`, `views/invoice/show.php` |
| Công khai | `controllers/PostController.php`, `views/public/home.php` |

---

*Tài liệu sinh ra từ `core/Router.php` và các controller/view tương ứng. Cập nhật khi thêm/sửa route.*

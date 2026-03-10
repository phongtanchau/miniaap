# Phương án mới: Danh mục chính – Công việc cụ thể – Trọn gói – Công thức tiền

Tài liệu này mô tả phương án đã chọn và các thay đổi cần làm (ảnh hưởng tới phần đã code). Làm từng bước để tránh đổ vỡ.

---

## 1. Cấu trúc danh mục & công việc

- **Danh mục chính:** Xây nhà mới, Sửa nhà cũ, Điện, Nước, Nội thất, Ngoại thất… (bảng hiện có `danh_muc_dich_vu` có thể dùng làm “danh mục chính”).
- **Công việc cụ thể:** Trong từng danh mục chính có nhiều **loại việc nhỏ**, mỗi loại có **tiền công cụ thể** (bảng `bang_gia_cong_viec` – cần ràng buộc rõ: mỗi dòng thuộc 1 danh mục chính, có đơn giá).

**Cần rõ trong DB:**  
`bang_gia_cong_viec.danh_muc_id` = thuộc danh mục chính nào; mỗi dòng = 1 “công việc cụ thể” với đơn giá.

---

## 2. Luồng khách gọi thợ (thay đổi form tạo đơn)

- Khách chọn **danh mục chính** → hệ thống hiện **menu công việc cụ thể** (list từ `bang_gia_cong_viec` theo `danh_muc_id`).
- Khách chọn **một hoặc nhiều** công việc chính + **một hoặc nhiều** công việc cụ thể.
- Với **từng công việc cụ thể**, khách có thể tích **“Trọn gói”** (bao gồm vật tư).  
  → Nếu tích trọn gói: sau này admin sẽ liên hệ tư vấn chọn vật tư; giá bán vật tư (do admin quản lý) đã tính kèm tiền công và phí.

**Ảnh hưởng:**

- **Bảng `cong_viec`:** Hiện 1 job = 1 `danh_muc_id` + 1 tiêu đề. Cần lưu thêm **danh sách công việc cụ thể** (nhiều dòng) kèm: có trọn gói hay không, số lượng (sau thợ báo cáo mới chốt hoặc khách chọn sẵn).
- **Cách lưu:** Thêm bảng **`cong_viec_chi_tiet`** (hoặc tương tự):  
  `cong_viec_id`, `bang_gia_cong_viec_id`, `trong_goi` (0/1), `so_luong` (mặc định 1), …  
  → Một đơn gọi thợ = 1 `cong_viec` + nhiều dòng `cong_viec_chi_tiet`.
- **View `job_create` (form gọi thợ):** Đổi flow: chọn danh mục → load và hiện list công việc cụ thể → checkbox từng việc + checkbox “Trọn gói” từng dòng (hoặc theo nhóm) → submit lưu `cong_viec` + `cong_viec_chi_tiet`.

---

## 3. Admin thấy đơn có trọn gói

- Khi admin xem đơn (danh sách công việc / chi tiết đơn), nếu có **ít nhất một** công việc cụ thể được chọn **trọn gói** → hiển thị rõ “Có trọn gói – cần tư vấn vật tư”.
- Admin **tự liên hệ khách** (ngoài hệ thống hoặc qua SĐT có sẵn) để tư vấn chọn vật tư.  
  → Phần này chủ yếu **hiển thị + ghi chú**, không bắt buộc đổi DB nhiều; có thể thêm trạng thái/ghi chú “Đã tư vấn vật tư” nếu sau này cần.

---

## 4. Thợ báo cáo hoàn thành (form thợ)

Thợ báo cáo kèm:

- **Việc đã làm** + **số lượng** (vd: Lắp bóng đèn × 3).
- **Vật tư** (từ kho) + số lượng.
- **Việc phát sinh** + số lượng.
- **Vật tư ngoài** + số lượng.

**Ảnh hưởng:**

- Form hiện tại đã có: vật tư kho, vật tư ngoài, công việc phát sinh; thiếu **gắn rõ từng thứ với số lượng** và **danh sách “việc chính” đã làm + số lượng**.
- Nên lưu:
  - **Việc chính đã làm:** từ `cong_viec_chi_tiet` (đã chọn lúc khách đặt) + cập nhật **số lượng thực** khi thợ báo cáo (vd: đặt 1, làm 3 bóng → lưu 3).
  - **Vật tư / phát sinh / vật tư ngoài:** giữ bảng `chi_tiet_hoa_don` (đã có loại, mô tả, số lượng, đơn giá, thành tiền).

Có thể cần bảng trung gian hoặc cột bổ sung để “công việc chính đã làm” (từ đơn) map sang từng dòng trong hóa đơn (để tính đúng công thức bên dưới).

---

## 5. Công thức tính tiền (thay đổi logic giá)

- **Việc có “bao vật tư” (trọn gói):**  
  Giá bán vật tư (do admin cấu hình) **đã bao gồm** tiền công + phí.  
  → Chỉ cần: **đơn giá (đã bao) × số lượng**.

- **Việc không bao vật tư:**  
  Tiền công tính theo công thức:  
  **Việc 1:** `giá_việc_1 × số_lượng_1`  
  **Việc 2 trở đi:** `giá_việc_i × số_lượng_i × (1 - %_giảm)`  
  Trong đó **% giảm tiền công việc 2 trở đi** do admin quản lý trong backend (đã có hướng dùng `cau_hinh` hoặc bảng cấu hình).

**Ảnh hưởng:**

- **WorkerController / finishSave (và mọi chỗ tạo hóa đơn):**  
  Không còn tính “một dòng tiền công chính” từ một dòng `bang_gia_cong_viec` nữa.  
  Thay bằng:  
  - Duyệt danh sách **công việc cụ thể** của đơn (từ `cong_viec_chi_tiet` hoặc tương đương).  
  - Với từng việc: nếu **trọn gói** → tính theo giá vật tư (đã bao) × số lượng; nếu **không trọn gói** → tính theo công thức (việc 1 đủ giá, việc 2+ nhân với hệ số (1 - %)).
- **Bảng giá / cấu hình:**  
  - Giá “trọn gói” có thể là: giá vật tư kèm công (lưu ở bảng vật tư hoặc bảng giá riêng).  
  - % giảm công việc thứ 2, 3, … lưu trong `cau_hinh` (vd: `ty_le_giam_cong_viec_tu_2`).

---

## 6. Các bước triển khai gợi ý (để ít ảnh hưởng dồn một lúc)

| Bước | Nội dung | Ảnh hưởng chính |
|------|----------|------------------|
| 1 | Chuẩn hóa DB: bảng `cong_viec_chi_tiet` (cong_viec_id, bang_gia_cong_viec_id, trong_goi, so_luong); bổ sung cột/cấu hình “giá trọn gói” / % giảm công nếu cần | DB, migration |
| 2 | Form **gọi thợ**: chọn danh mục chính → hiện list công việc cụ thể → chọn nhiều việc + tích “Trọn gói” từng việc → lưu cong_viec + cong_viec_chi_tiet | JobController, job_create view |
| 3 | Admin: danh sách đơn + chi tiết đơn; nếu có dòng trọn gói → hiển thị “Có trọn gói – liên hệ tư vấn vật tư” | admin_jobs, admin assign/chi tiết đơn |
| 4 | Form **thợ hoàn thành**: báo cáo theo từng việc (đã làm + số lượng), vật tư (số lượng), phát sinh (số lượng), vật tư ngoài (số lượng) | WorkerController, worker_finish_form |
| 5 | **Tính tiền khi tạo hóa đơn:** theo công thức trọn gói (giá × số lượng) và không trọn gói (việc 1 × sl + việc 2+ × sl × (1 - %)) | finishSave, có thể tách hàm tính giá |

Bạn có thể làm lần lượt từ bước 1 → 5; mỗi bước xong test rồi mới sang bước tiếp. Phần hóa đơn VietQR và hiển thị tiền vật tư / tiền công / tổng có thể giữ, chỉ đổi **cách tính** tiền công và trọn gói bên trong.

---

*Tài liệu này dùng làm checklist và tham chiếu khi chỉnh code; có thể bổ sung chi tiết bảng, tên cột, hoặc ví dụ SQL khi bắt tay vào từng bước.*

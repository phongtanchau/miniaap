# Cấu hình giá & cách tính

## 1. Vật tư

- **Vật tư thợ mang theo (từ kho):** Hệ thống tính theo **giá bán** (`vat_tu_kho.gia_ban`) × số lượng. Không thuế.
- **Vật tư mua ngoài:** Thành tiền = (số lượng × đơn giá) × (1 + **thuế %**). Thuế % lấy từ cấu hình admin (`cau_hinh.thue_phan_tram`).
- **Dự phòng bảo hành %:** Sau này admin cấu hình; có thể áp dụng trên tổng hóa đơn hoặc từng phần (giao diện admin sẽ cập nhật thường xuyên).

---

## 2. Tiền công (tự tính từ bảng giá)

- Nguồn: **Bảng giá công** (`bang_gia_cong_viec`) theo **loại việc** (danh mục).
- Công thức dự kiến: **Tiền công = (Đơn giá gốc × hệ số số lượng) × (1 + phí quản lý %) × (1 + thuế %)** + (sau này: phụ phí khoảng cách xa gần).
- Admin sau này cập nhật: đơn giá từng loại, phí quản lý %, thuế %, quy tắc khoảng cách.

### Mô hình "1 bóng vs nhiều bóng" (công việc theo số lượng)

Để tính tiền công hiệu quả khi cùng loại việc (vd: lắp bóng đèn) nhưng 1 bóng hay nhiều bóng:

- **Cách 1 – Theo đơn vị (cái):** Trong bảng giá, đánh dấu đơn vị = **cái**. Đơn giá = giá **mỗi cái**.  
  → Tiền công = đơn giá × **số lượng** (vd: 5 bóng = 5 × 30.000đ).  
  → Phù hợp khi giá gần như tuyến tính theo số lượng.

- **Cách 2 – Giá lần đầu + tăng thêm mỗi cái:** (Có thể mở rộng sau)  
  → Tiền = **giá lần đầu** (1 lần đi) + (số lượng − 1) × **giá thêm mỗi cái**.  
  → VD: 1 bóng 50k, mỗi bóng thêm 20k → 1 bóng 50k, 5 bóng 50 + 4×20 = 130k.  
  → Cần thêm cột trong bảng giá: `gia_lan_dau`, `gia_tang_them_moi_cai` (triển khai khi cần).

Hệ thống hiện dùng **Cách 1**: bảng giá có cột **đơn vị** (`don_vi` = `lan` | `cai`). Nếu `cai` thì tiền công = đơn giá × **số lượng công việc** (`cong_viec.so_luong`); nếu `lan` thì = đơn giá × 1 (một lần làm, không nhân số lượng). Thợ nhập **số lượng** (vd: số bóng đã lắp) trong form hoàn thành; nếu không nhập thì mặc định 1.

---

## 3. Việc phát sinh

- Tính theo **đơn giá** loại công việc trong bảng giá.
- **Trừ đi tỉ lệ %** vì thợ không tốn thêm một lần đi:  
  **Thành tiền = Đơn giá × (1 − tỉ lệ giảm %)**.  
  Tỉ lệ giảm do admin cấu hình (`cau_hinh.ty_le_giam_phat_sinh_phan_tram`), sau này cập nhật thường xuyên trong giao diện admin.

---

## 4. Bảng cấu hình (`cau_hinh`)

| Mã | Ý nghĩa | Ví dụ |
|----|---------|--------|
| `thue_phan_tram` | Thuế % (vật tư ngoài, hoặc chung) | 10 |
| `ty_le_giam_phat_sinh_phan_tram` | % giảm cho việc phát sinh (đã có mặt tại nhà) | 20 |
| `phi_quan_ly_phan_tram` | Phí quản lý % (áp vào tiền công) | 5 |
| `du_phong_bao_hanh_phan_tram` | % dự phòng bảo hành (sau này dùng) | 0 |

Admin sẽ cập nhật các % này trong giao diện quản lý (chưa làm trong đợt này).

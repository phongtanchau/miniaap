# Cấu hình giá & cách tính

## 1. Vật tư

- **Vật tư thợ mang theo (từ kho):** Hệ thống tính theo **giá bán** (`vat_tu_kho.gia_ban`) × số lượng. Thuê, phí admin đã tính vào giá bán trong giao diện quản lí mục giá bán hàng của admin.
- **Vật tư mua ngoài:** Thành tiền = (số lượng × đơn giá) × (1 + **thuế %**). Trong giao diện admin có phần xác định % tiền thue61phai3 đóng đối với vật tư mua ngoài (`cau_hinh.thue_phan_tram`).
- **Dự phòng bảo hành %:** Trong giao diện admin phần % phí dự phòng bảo hành cho vật tư thợ mua ngoài sẽ được admin ấn định.

---

## 2. Tiền công (tự tính từ bảng giá)

- Nguồn: **Bảng giá công** (`bang_gia_cong_viec`) theo **loại việc** (danh mục).
- Công thức dự kiến: **Tiền công = (Đơn giá gốc × hệ số số lượng) × (1 + phí quản lý %) × (1 + thuế %)** + (sau này: phụ phí khoảng cách xa gần).
- Ở giao diện dmin xây dựng phần quản lí on7gia1 tiền công cho từng loại công việc chi tiết: đã bao gòm tiền công trả cho thợ, phí quản lí, thuế. Tiền công trả cho thợ có công thức tính theo cự li xa gần đến chỗ khách hàng.

### Tiền công khi thợ làm công việc mà khách hàng gọi nhưng số lượng nhiều (lắp 1 bóng đen thì tiền công bằng trong bảng giá, nhưng lắp nhiều bóng đèn thì trong giao diện admin có thêm phần tỉ lệ phần trăm cho bóng thứ 2 trở đi ví dụ; = 70% của giá tiền công lắp 1bóng đèn..)


---

## 3. Việc phát sinh

- Tính theo **đơn giá** loại công việc trong bảng giá * tỉ lệ % vì thợ không tốn thêm một lần đi. Trog giao diện amin có phần admin ấn định tỉ lệ tiền công cho việc phát sinh.
  **Thành tiền = Đơn giá × tỉ lệ giảm %)**.  
  Tỉ lệ giảm do admin cấu hình (`cau_hinh.ty_le_giam_phat_sinh_phan_tram`), cập nhật thường xuyên trong giao diện admin.

---

## 4. Bảng cấu hình (`cau_hinh`)

| Mã | Ý nghĩa | Ví dụ |
|----|---------|--------|
| `thue_phan_tram` | Thuế % (vật tư ngoài, hoặc chung) | 10 |
| `ty_le_giam_phat_sinh_phan_tram` | % giảm cho việc phát sinh (đã có mặt tại nhà) | 20 |
| `phi_quan_ly_phan_tram` | Phí quản lý % (áp vào tiền công) | 5 |
| `du_phong_bao_hanh_phan_tram` | % dự phòng bảo hành (sau này dùng) | 0 |

Admin sẽ cập nhật các % này trong giao diện quản lý (chưa làm trong đợt này).

<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

    <div class="mb-3">
        <h5 class="mb-1">Hủy yêu cầu</h5>
        <small class="text-muted">
            Vui lòng cho chúng tôi biết lý do hủy để cải thiện dịch vụ.
        </small>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-bold mb-1">
                <?= htmlspecialchars($job['tieu_de'] ?? '') ?>
            </div>
            <div class="small text-muted mb-1">
                <?= htmlspecialchars($job['ten_danh_muc'] ?? '') ?>
                <?php if (!empty($job['dia_chi'])): ?>
                    · <?= htmlspecialchars($job['dia_chi']) ?>
                <?php endif; ?>
            </div>
            <?php
            $trang_thai_labels = [
                'MOI' => 'Mới',
                'DA_GIAO' => 'Đã giao thợ',
                'DANG_DI_CHUYEN' => 'Thợ đang đến',
                'DANG_LAM' => 'Đang làm',
                'BAO_CAO' => 'Báo cáo',
            ];
            $tt = $job['trang_thai'] ?? '';
            $tt_text = $trang_thai_labels[$tt] ?? $tt;
            ?>
            <div class="small text-muted">
                Trạng thái hiện tại: <strong><?= htmlspecialchars($tt_text) ?></strong>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="POST" action="?route=customer.cancel.save">
                <input type="hidden" name="cong_viec_id" value="<?= (int)$job['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">Lý do hủy</label>
                    <textarea
                        name="ly_do"
                        class="form-control"
                        rows="4"
                        maxlength="2000"
                        placeholder="Ví dụ: đổi kế hoạch, tìm được thợ khác, đặt nhầm dịch vụ..."
                    ></textarea>
                    <small class="text-muted">
                        Lý do này chỉ dùng nội bộ để hỗ trợ kiểm soát chất lượng, không hiển thị cho thợ.
                    </small>
                </div>

                <div class="alert alert-warning small">
                    Sau khi hủy, bạn có thể tạo lại yêu cầu mới bất cứ lúc nào.
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-danger">
                        Xác nhận hủy yêu cầu
                    </button>
                    <a href="?route=customer.jobs" class="btn btn-outline-secondary">
                        Quay lại danh sách yêu cầu
                    </a>
                </div>
            </form>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>


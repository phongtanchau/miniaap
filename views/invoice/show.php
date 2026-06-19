<?php include __DIR__ . '/../layout/header.php';
$da_thanh_toan = isset($da_thanh_toan) ? (int)$da_thanh_toan : 0;
$ngay_thanh_toan = $ngay_thanh_toan ?? null;
$is_admin = isset($is_admin) ? (bool)$is_admin : false;
?>

<div class="container mt-3 mb-4">

<div class="mb-3 d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Hóa đơn <?= htmlspecialchars($hoa_don['ma_hoa_don']) ?></h5>
    <a href="?route=customer.jobs" class="btn btn-outline-secondary btn-sm">Đơn của tôi</a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <p class="mb-1"><strong>Công việc:</strong> <?= htmlspecialchars($hoa_don['tieu_de']) ?></p>
                <p class="mb-1 small text-muted"><?= htmlspecialchars($hoa_don['dia_chi']) ?></p>
            </div>
            <div>
                <?php if (!empty($da_thanh_toan)): ?>
                    <span class="badge bg-success">Đã thanh toán</span>
                    <?php if (!empty($ngay_thanh_toan)): ?>
                        <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($ngay_thanh_toan)) ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="badge bg-warning text-dark">Chờ thanh toán</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
            <tr>
                <td class="text-muted">Tiền vật tư</td>
                <td class="text-end"><?= number_format($tien_vat_tu) ?>₫</td>
            </tr>
            <tr>
                <td class="text-muted">Tiền công</td>
                <td class="text-end"><?= number_format($tien_cong) ?>₫</td>
            </tr>
            <tr class="border-top">
                <td><strong>Tổng cộng</strong></td>
                <td class="text-end"><strong><?= number_format((int)$hoa_don['tong_tien']) ?>₫</strong></td>
            </tr>
        </table>
        <div class="small text-muted mt-2">
            Lưu ý: Số tiền trên hóa đơn đã bao gồm thuế/phí theo cấu hình hiện tại.
        </div>
    </div>
</div>

<?php if ($vietqr_url): ?>
<div class="card shadow-sm mb-3">
    <div class="card-body text-center">
        <p class="small text-muted mb-2">Quét mã VietQR để thanh toán</p>
        <img src="<?= htmlspecialchars($vietqr_url) ?>" alt="VietQR" style="max-width: 220px; height: auto;">
        <p class="small text-muted mt-2">Số tiền: <?= number_format((int)$hoa_don['tong_tien']) ?>₫</p>
    </div>
</div>
<?php else: ?>
<div class="alert alert-warning small">
    Chưa cấu hình ngân hàng. Cập nhật <code>app/bank_config.php</code> (account_no, account_name) để hiện mã VietQR.
</div>
<?php endif; ?>

<?php if ($is_admin && empty($da_thanh_toan)): ?>
    <?php $hasComplaint = isset($hasComplaint) ? (bool)$hasComplaint : false; ?>
    <div class="card shadow-sm mb-3 border-primary">
        <div class="card-body">
            <?php if ($hasComplaint): ?>
                <div class="small text-muted mb-2">
                    Có khiếu nại đang chờ xử lý. Admin quyết định thủ công:
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="?route=invoice.confirmPaid" onsubmit="return confirm('Xác nhận đã nhận đủ tiền và chấp nhận chi trả cho thợ?');">
                        <input type="hidden" name="hoa_don_id" value="<?= (int)$hoa_don['id'] ?>">
                        <button type="submit" class="btn btn-success">Chấp nhận chi trả</button>
                    </form>
                    <form method="POST" action="?route=invoice.rejectPaid" onsubmit="return confirm('Xác nhận đã nhận đủ tiền nhưng từ chối chi trả cho thợ?');">
                        <input type="hidden" name="hoa_don_id" value="<?= (int)$hoa_don['id'] ?>">
                        <button type="submit" class="btn btn-danger">Từ chối chi trả</button>
                    </form>
                </div>
            <?php else: ?>
                <form method="POST" action="?route=invoice.confirmPaid" onsubmit="return confirm('Xác nhận đã nhận đủ tiền thanh toán cho hóa đơn này?');">
                    <input type="hidden" name="hoa_don_id" value="<?= (int)$hoa_don['id'] ?>">
                    <button type="submit" class="btn btn-success">Xác nhận đã thanh toán</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>

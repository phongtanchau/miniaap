<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

<div class="mb-3 d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Yêu cầu của tôi</h5>
    <a href="?route=job.create" class="btn btn-primary btn-sm">Gọi thợ</a>
</div>

<?php if (empty($jobs)): ?>
    <div class="alert alert-info">Bạn chưa có yêu cầu nào.</div>
<?php else: ?>
    <?php foreach ($jobs as $row): 
        $st = $row['trang_thai'] ?? '';
        $statusText = [
            'MOI' => 'Mới',
            'DA_GIAO' => 'Đã giao thợ',
            'DANG_DI_CHUYEN' => 'Thợ đang đến',
            'DANG_LAM' => 'Đang làm',
            'BAO_CAO' => 'Báo cáo',
            'CHO_THANH_TOAN' => 'Chờ thanh toán',
            'HOAN_TAT' => 'Hoàn thành',
            'HUY' => 'Đã hủy',
        ][$st] ?? 'Không rõ';
        $sao = (float)($row['so_sao_tb'] ?? 0);
        $thoStatus = ($row['trang_thai_tho'] ?? '') === 'Dang ban' ? 'Đang bận' : 'Rảnh';
    ?>
    <div class="card mb-3 shadow-sm">
        <div class="card-body">
            <div class="fw-bold"><?= htmlspecialchars($row['tieu_de']) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($row['ten_danh_muc']) ?> · <?= htmlspecialchars($row['dia_chi']) ?></div>
            <div class="mt-2">
                <span class="badge bg-secondary"><?= htmlspecialchars($statusText) ?></span>
            </div>

            <?php if (!empty($row['ten_tho'])): ?>
            <div class="mt-3 pt-3 border-top">
                <div class="small fw-bold">Thợ phụ trách: <?= htmlspecialchars($row['ten_tho']) ?></div>
                <div class="small text-muted">
                    Đánh giá: <?= number_format($sao, 1) ?> ★ · Trạng thái: <?= htmlspecialchars($thoStatus) ?>
                </div>
                <?php if (!empty($row['sdt_tho'])): ?>
                <div class="small">SĐT: <?= htmlspecialchars($row['sdt_tho']) ?></div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="mt-3 pt-3 border-top small text-muted">Chưa có thợ nhận việc.</div>
            <?php endif; ?>

            <div class="mt-2 pt-2 border-top">
                <?php if (!empty($row['hoa_don_id']) && in_array($st, ['CHO_THANH_TOAN', 'HOAN_TAT'], true)): ?>
                <a href="?route=invoice.show&id=<?= (int)$row['hoa_don_id'] ?>" class="btn btn-outline-primary btn-sm">Xem hóa đơn</a>
                <?php if (!empty($row['hoa_don_da_thanh_toan'])): ?>
                    <span class="badge bg-success align-middle">Đã thanh toán</span>
                <?php endif; ?>
                <?php endif; ?>
                <a href="?route=job.bill&id=<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm">Hóa đơn dự kiến</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>

<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

<h5 class="mb-3">Yêu cầu của tôi</h5>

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
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>

<?php include __DIR__.'/../layout/header.php'; ?>

<div class="container mt-3">

<h5 class="mb-3">Công việc của tôi</h5>

<?php if (isset($so_du)): ?>
<div class="card mb-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="small text-muted">Số dư hiện tại</div>
            <div class="fw-bold text-success" style="font-size: 1.2rem;">
                <?= number_format((int)$so_du) ?>₫
            </div>
        </div>
        <a href="?route=worker.wallet" class="btn btn-outline-primary btn-sm">
            Lịch sử chi trả
        </a>
    </div>
</div>
<?php endif; ?>

<?php
$moi_giao = array_filter($jobs, fn($j) => ($j['trang_thai'] ?? '') === 'DA_GIAO');
$dang_lam = array_filter($jobs, fn($j) => in_array($j['trang_thai'] ?? '', ['DANG_DI_CHUYEN', 'DANG_LAM', 'BAO_CAO', 'CHO_THANH_TOAN'], true));
$da_lam = array_filter($jobs, fn($j) => ($j['trang_thai'] ?? '') === 'HOAN_TAT');

function trangThaiBadge($status) {
    $status = trim($status ?? '');
    $map = [
        'DA_GIAO' => ['bg-secondary', 'Mới giao'],
        'DANG_DI_CHUYEN' => ['bg-warning text-dark', 'Đang đến'],
        'DANG_LAM' => ['bg-info', 'Đang làm'],
        'BAO_CAO' => ['bg-secondary', 'Báo cáo'],
        'CHO_THANH_TOAN' => ['bg-danger', 'Chờ thanh toán'],
        'HOAN_TAT' => ['bg-success', 'Hoàn thành'],
    ];
    $v = $map[$status] ?? ['bg-dark', 'Không rõ'];
    return '<span class="badge ' . $v[0] . '">' . htmlspecialchars($v[1]) . '</span>';
}
?>

<?php if (!empty($moi_giao)): ?>
<div class="mb-3">
    <h6 class="text-muted small text-uppercase mb-2">Việc mới được giao</h6>
    <?php foreach ($moi_giao as $row): ?>
    <div class="card mb-2 shadow-sm">
        <div class="card-body">
            <div class="fw-bold"><?= htmlspecialchars($row['tieu_de']) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($row['ten_danh_muc']) ?></div>
            <div class="mt-1"><?= trangThaiBadge($row['trang_thai']) ?></div>
            <div class="mt-3 d-flex gap-2">
                <form method="post" action="?route=worker.updateStatus" class="flex-grow-1">
                    <input type="hidden" name="job_id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="status" value="DANG_DI_CHUYEN">
                    <button type="submit" class="btn btn-success btn-sm w-100">Nhận</button>
                </form>
                <form method="post" action="?route=worker.decline" class="flex-grow-1">
                    <input type="hidden" name="job_id" value="<?= (int)$row['id'] ?>">
                    <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Báo bận</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($dang_lam)): ?>
<div class="mb-3">
    <h6 class="text-muted small text-uppercase mb-2">Việc đang làm</h6>
    <?php foreach ($dang_lam as $row): 
        $st = $row['trang_thai'] ?? '';
    ?>
    <div class="card mb-2 shadow-sm">
        <div class="card-body">
            <div class="fw-bold"><?= htmlspecialchars($row['tieu_de']) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($row['ten_danh_muc']) ?> · <?= htmlspecialchars($row['dia_chi']) ?></div>
            <div class="mt-1"><?= trangThaiBadge($st) ?></div>

            <?php if ($st === 'DANG_DI_CHUYEN'): ?>
            <form method="post" action="?route=worker.updateStatus" class="mt-3">
                <input type="hidden" name="job_id" value="<?= (int)$row['id'] ?>">
                <input type="hidden" name="status" value="DANG_LAM">
                <button type="submit" class="btn btn-info btn-sm w-100">Bắt đầu làm</button>
            </form>
            <?php elseif ($st === 'DANG_LAM' || $st === 'BAO_CAO'): ?>
            <a href="?route=worker.finish&id=<?= (int)$row['id'] ?>" class="btn btn-primary btn-sm w-100 mt-3">Làm xong (chụp hình & báo cáo vật tư)</a>
            <?php elseif ($st === 'CHO_THANH_TOAN'): ?>
            <div class="mt-3 d-flex gap-2">
                <a href="?route=worker.finish&id=<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm flex-grow-1">Nhập vật tư, việc phát sinh</a>
                <?php $tong = (int)($row['hoa_don_tong'] ?? 0); ?>
                <span class="badge bg-warning text-dark align-self-center px-3 py-2">
                    <?= $tong > 0 ? ('Tạm tính: ' . number_format($tong) . '₫') : 'Chờ báo giá' ?>
                </span>
            </div>
            <div class="mt-2 small text-muted">
                Chờ khách thanh toán. Admin xác nhận thanh toán sẽ tự chuyển sang Hoàn thành.
            </div>
            <?php else: ?>
            <div class="mt-2 small text-muted">Đang xử lý</div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($da_lam)): ?>
<div class="mb-3">
    <h6 class="text-muted small text-uppercase mb-2">Việc đã làm</h6>
    <?php foreach ($da_lam as $row): ?>
    <div class="card mb-2 shadow-sm">
        <div class="card-body">
            <div class="fw-bold"><?= htmlspecialchars($row['tieu_de']) ?></div>
            <div class="small text-muted"><?= htmlspecialchars($row['ten_danh_muc']) ?> · <?= htmlspecialchars($row['dia_chi']) ?></div>
            <div class="mt-1"><?= trangThaiBadge($row['trang_thai']) ?></div>
            <?php $tong = (int)($row['hoa_don_tong'] ?? 0); ?>
            <div class="mt-2 text-success fw-bold">Tiền công: <?= number_format($tong) ?>₫</div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (empty($jobs)): ?>
<div class="alert alert-info">Bạn chưa có công việc nào.</div>
<?php endif; ?>

</div>

<?php include __DIR__.'/../layout/footer.php'; ?>

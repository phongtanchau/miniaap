<?php include 'layout/header.php'; ?>

<div class="container">

<h5 class="mb-3">Viec cua toi</h5>

<?php while($row = $result->fetch_assoc()): ?>

<?php
$statusColor = match($row['trang_thai']) {
    'DA_GIAO' => 'bg-secondary',
    'DANG_DI_CHUYEN' => 'bg-warning',
    'DANG_LAM' => 'bg-info',
    'CHO_THANH_TOAN' => 'bg-danger',
    'HOAN_TAT' => 'bg-success',
    default => 'bg-dark'
};
?>

<div class="card mb-3">
    <div class="card-body">

        <div class="fw-bold">
            <?= htmlspecialchars($row['tieu_de']) ?>
        </div>

        <span class="badge <?= $statusColor ?> status-badge">
            <?= htmlspecialchars($row['trang_thai']) ?>
        </span>

        <!-- DA_GIAO -->
        <?php if(trim($row['trang_thai']) === 'DA_GIAO'): ?>
            <form method="post" action="?route=worker.cap_nhat_trang_thai" class="mt-2">
                <input type="hidden" name="cong_viec_id" value="<?= intval($row['id']) ?>">
                <input type="hidden" name="trang_thai" value="DANG_DI_CHUYEN">
                <button class="btn btn-warning btn-sm w-100">
                    ðŸš— Dang di chuyen
                </button>
            </form>
        <?php endif; ?>

        <!-- DANG_DI_CHUYEN -->
        <?php if(trim($row['trang_thai']) === 'DANG_DI_CHUYEN'): ?>
            <form method="post" action="?route=worker.cap_nhat_trang_thai" class="mt-2">
                <input type="hidden" name="cong_viec_id" value="<?= intval($row['id']) ?>">
                <input type="hidden" name="trang_thai" value="DANG_LAM">
                <button class="btn btn-info btn-sm w-100">
                    ðŸ”§ Bat dau lam
                </button>
            </form>
        <?php endif; ?>

        <!-- DANG_LAM -->
        <?php if(trim($row['trang_thai']) === 'DANG_LAM'): ?>
            <form method="post" action="?route=worker.cap_nhat_trang_thai" class="mt-2">
                <input type="hidden" name="cong_viec_id" value="<?= intval($row['id']) ?>">
                <input type="hidden" name="trang_thai" value="BAO_CAO">
                <button class="btn btn-primary btn-sm w-100">
                    📋 Chuyen sang bao cao
                </button>
            </form>
        <?php endif; ?>

        <!-- BAO_CAO -->
        <?php if(trim($row['trang_thai']) === 'BAO_CAO'): ?>
            <a href="?route=worker.hoan_thanh&id=<?= intval($row['id']) ?>" 
               class="btn btn-success btn-sm w-100 mt-2">
                💰 Lap hoa don
            </a>
        <?php endif; ?>

    </div>
</div>

<?php endwhile; ?>

</div>

<?php include 'layout/footer.php'; ?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

    <div class="mb-3 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">Ví thợ</h5>
            <small class="text-muted">Theo dõi số dư và lịch sử chi trả.</small>
        </div>
        <a href="?route=worker.jobs" class="btn btn-outline-secondary btn-sm">Quay lại</a>
    </div>

    <div class="card mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <div class="small text-muted">Số dư hiện tại</div>
                <div class="fw-bold text-success" style="font-size: 1.2rem;">
                    <?= number_format((int)($so_du ?? 0)) ?>₫
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">Chưa có lịch sử chi trả.</div>
    <?php else: ?>
        <?php foreach ($rows as $r): ?>
            <?php
            $tien_cong = (int)($r['tien_cong_net'] ?? 0);
            $vat_tu_ngoai = (int)($r['vat_tu_ngoai_net'] ?? 0);
            $tong = (int)($r['tong_chi'] ?? ($tien_cong + $vat_tu_ngoai));
            $da_cong = (int)($r['da_cong_so_du'] ?? 0);
            $tu_choi = (int)($r['tu_choi_chi_tra'] ?? 0);
            ?>
            <div class="card mb-2 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div class="fw-bold"><?= htmlspecialchars($r['tieu_de'] ?? '') ?></div>
                        <?php if ($tu_choi === 1): ?>
                            <span class="badge bg-danger">Từ chối chi trả</span>
                        <?php elseif ($da_cong === 1): ?>
                            <span class="badge bg-success">+<?= number_format($tong) ?>₫</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Đang giữ 15 ngày</span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted mb-2">
                        Hóa đơn: <?= htmlspecialchars($r['ma_hoa_don'] ?? ('#' . (int)$r['hoa_don_id'])) ?>
                        · <?= htmlspecialchars($r['created_at'] ?? '') ?>
                    </div>
                    <div class="small">
                        - Tiền công (net): <strong><?= number_format($tien_cong) ?>₫</strong><br>
                        - Hoàn vật tư ngoài (net): <strong><?= number_format($vat_tu_ngoai) ?>₫</strong>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>


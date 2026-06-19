<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Vật tư đang giữ tại thợ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 15px; }
        h2 { font-size: 1.2rem; font-weight: 600; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-0">Vật tư đang giữ tại thợ</h2>
            <div class="text-muted small mt-1">
                Vật tư đã cấp cho thợ (kho đã trừ), còn tồn trên người thợ — chưa dùng hết trên các báo cáo công việc.
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="?route=admin.inventory.issue" class="btn btn-outline-primary">Cấp vật tư cho thợ</a>
            <a href="?route=admin.inventory" class="btn btn-outline-secondary">Quay lại kho</a>
        </div>
    </div>

    <?php if (empty($by_worker)): ?>
        <div class="alert alert-info mb-0">
            Hiện không có thợ nào đang giữ vật tư kho (tồn = 0).
        </div>
    <?php else: ?>
        <?php foreach ($by_worker as $w): ?>
            <?php
            $tid = (int)($w['tho_id'] ?? 0);
            $items = $w['items'] ?? [];
            ?>
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                    <span class="fw-semibold"><?= $h($w['ho_ten'] ?? '') ?></span>
                    <a class="btn btn-sm btn-outline-primary" href="?route=admin.inventory.issue&amp;tho_id=<?= $tid ?>">Cấp thêm / xem chi tiết thợ</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th style="width: 70px;">ID VT</th>
                                <th>Tên vật tư</th>
                                <th style="width: 100px;">Đơn vị</th>
                                <th style="width: 120px;" class="text-end">Số lượng còn</th>
                                <th style="width: 140px;" class="text-end">Giá bán (tham khảo)</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($items as $it): ?>
                                <?php
                                $vid = (int)($it['vat_tu_id'] ?? 0);
                                $ten = trim((string)($it['ten_vat_tu'] ?? ''));
                                if ($ten === '') {
                                    $ten = '(Vật tư đã xóa hoặc không tìm thấy — ID ' . $vid . ')';
                                }
                                ?>
                                <tr>
                                    <td><?= $vid ?></td>
                                    <td><?= $h($ten) ?></td>
                                    <td><?= $h($it['don_vi'] ?? '') ?></td>
                                    <td class="text-end"><?= number_format((float)($it['so_luong'] ?? 0), 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((float)($it['gia_ban'] ?? 0), 0, ',', '.') ?>₫</td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>

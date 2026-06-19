<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Tổng quan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<div class="container">
    <h2 class="mb-4">Tổng quan</h2>

    <?php
    $fmt = fn($n) => number_format((int)$n, 0, ',', '.');
    $inv = $inv_stats ?? [];
    ?>

    <div class="row g-3 mb-2">
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card border-secondary">
                <div class="card-body py-3">
                    <div class="text-muted small mb-1">Tổng giá trị hàng tồn (theo giá nhập)</div>
                    <div class="fs-4 fw-bold"><?= $fmt($inv['gia_tri_tong'] ?? 0) ?>₫</div>
                    <div class="text-muted small mt-2 mb-0">Gồm tồn kho + vật tư đang giữ tại thợ.</div>
                </div>
            </div>
        </div>
        <!-- Khoảng trống để sau này bổ sung thêm chỉ số -->
    </div>

    <h3 class="h6 text-muted mb-3 mt-4">Công việc</h3>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-primary">
                <div class="card-body">
                    <div class="text-muted small">Chờ phân công</div>
                    <div class="fs-4 fw-bold"><?= (int)($stats['moi'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-primary">
                <div class="card-body">
                    <div class="text-muted small">Đã giao thợ</div>
                    <div class="fs-4 fw-bold"><?= (int)($stats['da_giao'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-primary">
                <div class="card-body">
                    <div class="text-muted small">Đang làm / Chờ thanh toán</div>
                    <div class="fs-4 fw-bold"><?= (int)($stats['dang_lam'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-primary">
                <div class="card-body">
                    <div class="text-muted small">Hoàn tất</div>
                    <div class="fs-4 fw-bold"><?= (int)($stats['hoan_tat'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="?route=admin.jobs" class="btn btn-primary">Xem danh sách công việc</a>
        <a href="?route=admin.password" class="btn btn-outline-secondary">Đổi mật khẩu</a>
        <a href="?route=dev.panel" class="btn btn-outline-secondary">Dev panel</a>
    </div>
</div>

</body>
</html>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Doanh thu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 15px; }
        h2 { font-size: 1.2rem; font-weight: 600; }
        h3 { font-size: 1.05rem; font-weight: 600; }
        .table th, .table td { vertical-align: middle; }
        .rev-card .fs-6 { font-size: 0.95rem !important; }
    </style>
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<?php
$so_hd = (int)($summary['so_hd'] ?? 0);
$tong_da_tt = (float)($summary['tong_da_tt'] ?? 0);
$tong_chua_tt = (float)($summary['tong_chua_tt'] ?? 0);
$tong_all = $tong_da_tt + $tong_chua_tt;

$tf = $taxFeePaid ?? ['ok' => false];
$tfOk = !empty($tf['ok']);
$mode = $mode ?? 'month';
$y = (int)($y ?? date('Y'));
$periodRows = $periodRows ?? [];
$periodTitle = $periodTitle ?? '';

$fmt = static function ($n) {
    return number_format((float)$n, 0, ',', '.');
};

$yearsOpts = [];
$cy = (int)date('Y');
for ($iy = $cy + 1; $iy >= $cy - 10; $iy--) {
    $yearsOpts[] = $iy;
}
?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Doanh thu</h2>
        <div class="text-muted small">Tổng hợp &amp; hóa đơn gần đây</div>
    </div>

    <h3 class="mb-2">Tổng quan hóa đơn</h3>
    <div class="row g-3 mb-2">
        <div class="col-12 col-md-3">
            <div class="card border-primary rev-card">
                <div class="card-body">
                    <div class="text-muted small">Số hóa đơn</div>
                    <div class="fs-4 fw-bold"><?= $so_hd ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-3">
            <div class="card border-success rev-card">
                <div class="card-body">
                    <div class="text-muted small">Đã thanh toán</div>
                    <div class="fs-6 fw-bold text-success"><?= $fmt($tong_da_tt) ?> đ</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-3">
            <div class="card border-warning rev-card">
                <div class="card-body">
                    <div class="text-muted small">Chưa thanh toán</div>
                    <div class="fs-6 fw-bold text-warning"><?= $fmt($tong_chua_tt) ?> đ</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-3">
            <div class="card border-dark rev-card">
                <div class="card-body">
                    <div class="text-muted small">Tổng (tất cả)</div>
                    <div class="fs-6 fw-bold"><?= $fmt($tong_all) ?> đ</div>
                </div>
            </div>
        </div>
    </div>

    <h3 class="mb-2 mt-4">Thuế &amp; phí (đã thanh toán)</h3>
    <p class="text-muted small mb-2">
        Chỉ tính trên hóa đơn <strong>đã xác nhận thanh toán</strong>. Ngày ghi nhận: <strong>ngày thanh toán</strong> (nếu có), không thì ngày tạo hóa đơn.
        Vật tư lấy từ <strong>kho</strong>: giá bán đã gộp thuế/phí theo cấu hình kho — <strong>không tách dòng</strong> thuế/phí ở đây (hiển thị 0).
    </p>

    <?php if (!$tfOk): ?>
        <div class="alert alert-warning">
            Chưa tính được tách thuế/phí (thiếu bảng chi tiết hoặc cột <code>gia_goc</code> / <code>thue_pct</code>).
            Chạy script chuẩn hóa DB (ví dụ <code>sql/chuan_hoa_tinh_tien_v2.sql</code>) nếu cần.
        </div>
    <?php else: ?>
        <div class="row g-3 mb-2">
            <div class="col-12 col-md-4">
                <div class="card border-secondary rev-card">
                    <div class="card-body">
                        <div class="text-muted small">Doanh thu (theo dòng HĐ đã TT)</div>
                        <div class="fs-6 fw-bold"><?= $fmt($tf['doanh_thu'] ?? 0) ?> đ</div>
                        <div class="small text-muted mt-1">So khớp gần với cột «Đã thanh toán»</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card rev-card" style="border-color:#0d6efd;">
                    <div class="card-body">
                        <div class="text-muted small">Thuế — vật tư (ngoài kho)</div>
                        <div class="fs-6 fw-bold text-primary"><?= $fmt($tf['thue_vat_tu'] ?? 0) ?> đ</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card rev-card" style="border-color:#6610f2;">
                    <div class="card-body">
                        <div class="text-muted small">Thuế — tiền công</div>
                        <div class="fs-6 fw-bold" style="color:#6610f2;"><?= $fmt($tf['thue_cong'] ?? 0) ?> đ</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card rev-card" style="border-color:#198754;">
                    <div class="card-body">
                        <div class="text-muted small">Phí — vật tư (ngoài kho)</div>
                        <div class="fs-6 fw-bold text-success"><?= $fmt($tf['phi_vat_tu'] ?? 0) ?> đ</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card rev-card" style="border-color:#fd7e14;">
                    <div class="card-body">
                        <div class="text-muted small">Phí — tiền công</div>
                        <div class="fs-6 fw-bold" style="color:#c65d07;"><?= $fmt($tf['phi_cong'] ?? 0) ?> đ</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card bg-light rev-card border-0">
                    <div class="card-body">
                        <div class="text-muted small">Tổng thuế (VT + công)</div>
                        <div class="fs-6 fw-bold"><?= $fmt(($tf['thue_vat_tu'] ?? 0) + ($tf['thue_cong'] ?? 0)) ?> đ</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card bg-light rev-card border-0">
                    <div class="card-body">
                        <div class="text-muted small">Tổng phí (VT + công)</div>
                        <div class="fs-6 fw-bold"><?= $fmt(($tf['phi_vat_tu'] ?? 0) + ($tf['phi_cong'] ?? 0)) ?> đ</div>
                    </div>
                </div>
            </div>
        </div>
        <p class="small text-muted mb-0">
            <strong>Gợi ý sau này:</strong> quản lý quỹ phí, báo cáo nộp thuế — có thể thêm mục con hoặc xuất file từ các số liệu này.
        </p>
    <?php endif; ?>

    <?php if ($tfOk): ?>
        <h3 class="mb-2 mt-4">Thống kê theo kỳ</h3>
        <form method="get" action="" class="row g-2 align-items-end mb-3">
            <input type="hidden" name="route" value="admin.revenue">
            <div class="col-auto">
                <label class="form-label small text-muted mb-0">Chế độ</label>
                <select name="mode" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="month" <?= $mode === 'month' ? 'selected' : '' ?>>Theo tháng (trong năm)</option>
                    <option value="quarter" <?= $mode === 'quarter' ? 'selected' : '' ?>>Theo quý (trong năm)</option>
                    <option value="year" <?= $mode === 'year' ? 'selected' : '' ?>>Theo năm (5 năm gần nhất)</option>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small text-muted mb-0">Năm tham chiếu</label>
                <select name="y" class="form-select form-select-sm">
                    <?php foreach ($yearsOpts as $optY): ?>
                        <option value="<?= $optY ?>" <?= $optY === $y ? 'selected' : '' ?>><?= $optY ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">Xem</button>
            </div>
        </form>
        <?php if ($mode === 'year'): ?>
            <p class="small text-muted mb-2">Hiển thị từ năm <strong><?= (int)$y - 4 ?></strong> đến <strong><?= (int)$y ?></strong> (các năm không có dữ liệu có thể không hiện dòng).</p>
        <?php endif; ?>

        <div class="card mb-3">
            <div class="card-header py-2 small fw-semibold"><?= htmlspecialchars($periodTitle) ?></div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 bg-white">
                    <thead class="table-light">
                    <tr>
                        <th>Kỳ</th>
                        <th class="text-end">Doanh thu (đã TT)</th>
                        <th class="text-end">Thuế VT</th>
                        <th class="text-end">Thuế công</th>
                        <th class="text-end">Phí VT</th>
                        <th class="text-end">Phí công</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($periodRows)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Không có dữ liệu trong kỳ.</td></tr>
                    <?php else: ?>
                        <?php foreach ($periodRows as $pr): ?>
                            <tr>
                                <td><?= htmlspecialchars($pr['label'] ?? '') ?></td>
                                <td class="text-end"><?= $fmt($pr['doanh_thu'] ?? 0) ?></td>
                                <td class="text-end"><?= $fmt($pr['thue_vat_tu'] ?? 0) ?></td>
                                <td class="text-end"><?= $fmt($pr['thue_cong'] ?? 0) ?></td>
                                <td class="text-end"><?= $fmt($pr['phi_vat_tu'] ?? 0) ?></td>
                                <td class="text-end"><?= $fmt($pr['phi_cong'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <h2 class="mb-3 mt-4">Hóa đơn gần đây</h2>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info mb-0">Chưa có hóa đơn.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead class="table-light">
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th style="width: 140px;">Mã</th>
                    <th>Công việc</th>
                    <th style="width: 200px;">Thợ</th>
                    <th style="width: 150px;" class="text-end">Tổng tiền</th>
                    <th style="width: 130px;">Thanh toán</th>
                    <th style="width: 170px;">Ngày tạo</th>
                    <th style="width: 110px;">Link</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $id = (int)($r['id'] ?? 0);
                    $paid = (int)($r['da_thanh_toan'] ?? 0) === 1;
                    ?>
                    <tr>
                        <td><?= $id ?></td>
                        <td><?= htmlspecialchars((string)($r['ma_hoa_don'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($r['tieu_de'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($r['ten_tho'] ?? '')) ?></td>
                        <td class="text-end"><?= number_format((float)($r['tong_tien'] ?? 0), 0, ',', '.') ?></td>
                        <td>
                            <?php if ($paid): ?>
                                <span class="badge bg-success">Đã TT</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Chưa TT</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars((string)($r['ngay_tao'] ?? '')) ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline-dark"
                               href="?route=invoice.show&id=<?= $id ?>">
                                Xem
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>

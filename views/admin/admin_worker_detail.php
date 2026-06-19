<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Chi tiết thợ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Chi tiết thợ</h2>
        <a class="btn btn-outline-secondary" href="?route=admin.workers">Quay lại thợ</a>
        <a class="btn btn-outline-primary" href="?route=admin.workers.edit&id=<?= (int)($worker['id'] ?? 0) ?>">Sửa thông tin</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="fw-bold fs-5 mb-1"><?= $h($worker['ho_ten'] ?? '') ?></div>
                    <div class="text-muted small">ID: <?= (int)($worker['id'] ?? 0) ?></div>
                    <div class="small mb-1">SĐT: <?= $h($worker['so_dien_thoai'] ?? '') ?></div>
                    <div class="small mb-1">Địa chỉ: <?= $h($worker['dia_chi'] ?? '') ?></div>
                    <div class="small text-muted">Ngày tạo: <?= $h($worker['ngay_tao'] ?? '') ?></div>
                </div>

                <div class="text-end">
                    <?php $st = (int)($worker['trang_thai'] ?? 0); ?>
                    <?php if ($st === 1): ?>
                        <span class="badge bg-success mb-2">Hoạt động</span>
                    <?php else: ?>
                        <span class="badge bg-secondary mb-2">Tạm khóa (kém chất lượng/Xóa ẩn)</span>
                    <?php endif; ?>
                    <div class="small">Số dư: <b><?= number_format((float)($worker['so_du'] ?? 0), 0, ',', '.') ?>₫</b></div>
                    <div class="small mt-1">Doanh thu: <b><?= number_format((int)($revenue['doanh_thu'] ?? 0), 0, ',', '.') ?>₫</b></div>
                </div>
            </div>

            <div class="mt-3">
                <div class="fw-semibold mb-2">Chuyên môn</div>
                <?php if (empty($specialties)): ?>
                    <div class="text-muted small">Chưa có chuyên môn.</div>
                <?php else: ?>
                    <?php foreach ($specialties as $sp): ?>
                        <span class="badge bg-info text-dark me-1 mb-1"><?= $h($sp['ten'] ?? '') ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <?php if ($st === 1): ?>
                    <form method="POST" action="?route=admin.workers.quality.save" onsubmit="return confirm('Chuyển thợ này vào nhóm kém chất lượng?');">
                        <input type="hidden" name="id" value="<?= (int)($worker['id'] ?? 0) ?>">
                        <input type="hidden" name="trang_thai" value="0">
                        <button class="btn btn-warning" type="submit">Kém chất lượng</button>
                    </form>
                <?php else: ?>
                    <form method="POST" action="?route=admin.workers.quality.save">
                        <input type="hidden" name="id" value="<?= (int)($worker['id'] ?? 0) ?>">
                        <input type="hidden" name="trang_thai" value="1">
                        <button class="btn btn-success" type="submit">Bật lại</button>
                    </form>
                <?php endif; ?>

                <!-- Theo yêu cầu: đã có nút "Kém chất lượng" thì bỏ luôn nút "Xóa" ở trang chi tiết -->
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Chất lượng tay nghề</div>
                    <?php
                    $avg = (float)($ratingSummary['avg_rating'] ?? 0);
                    $cnt = (int)($ratingSummary['cnt_rating'] ?? 0);
                    ?>
                    <div class="fs-4 text-primary fw-bold"><?= number_format($avg, 1, ',', '.') ?> / 5</div>
                    <div class="text-muted small"><?= $cnt ?> đánh giá</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Tóm tắt nhanh</div>
                    <div class="small text-muted mb-1">Doanh thu (net + hoàn vật tư ngoài net)</div>
                    <div class="fs-5 fw-bold"><?= number_format((int)($revenue['doanh_thu'] ?? 0), 0, ',', '.') ?>₫</div>
                    <div class="small text-muted mt-1">Số lần chi trả: <?= (int)($revenue['so_lan_chi_tra'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="fw-semibold mb-2">Lịch sử làm (các công việc gần đây)</div>
            <?php if (empty($historyJobs)): ?>
                <div class="text-muted small">Chưa có lịch sử.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered bg-white align-middle mb-0">
                        <thead class="table-light">
                        <tr>
                            <th style="width: 80px;">CV ID</th>
                            <th>Công việc</th>
                            <th style="width: 140px;">Danh mục</th>
                            <th style="width: 150px;">Trạng thái</th>
                            <th class="text-end" style="width: 140px;">Hóa đơn</th>
                            <th style="width: 180px;">Ngày tạo</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($historyJobs as $j): ?>
                            <tr>
                                <td><?= (int)($j['cong_viec_id'] ?? 0) ?></td>
                                <td><?= $h($j['tieu_de'] ?? '') ?></td>
                                <td><?= $h($j['ten_danh_muc'] ?? '') ?></td>
                                <td><?= $h($j['trang_thai'] ?? '') ?></td>
                                <td class="text-end">
                                    <?php
                                    $hdId = (int)($j['hoa_don_id'] ?? 0);
                                    if ($hdId <= 0) {
                                        echo '<span class="text-muted small">Chưa có</span>';
                                    } else {
                                        echo 'HD #' . $hdId . '<br>';
                                        echo '<span class="badge ' . (((int)($j['da_thanh_toan'] ?? 0) === 1) ? 'bg-success' : 'bg-warning text-dark') . '">'
                                            . (((int)($j['da_thanh_toan'] ?? 0) === 1) ? 'Đã TT' : 'Chờ TT')
                                            . '</span>';
                                    }
                                    ?>
                                </td>
                                <td><?= $h($j['ngay_tao'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="fw-semibold mb-2">Đánh giá của khách</div>
            <?php if (empty($ratingList)): ?>
                <div class="text-muted small">Chưa có đánh giá.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered bg-white align-middle mb-0">
                        <thead class="table-light">
                        <tr>
                            <th style="width: 90px;">Số sao</th>
                            <th>Khách</th>
                            <th style="width: 120px;">CV ID</th>
                            <th>Nội dung</th>
                            <th style="width: 170px;">Ngày</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ratingList as $r): ?>
                            <tr>
                                <td><span class="badge bg-primary"><?= (int)($r['so_sao'] ?? 0) ?></span></td>
                                <td><?= $h($r['ten_khach'] ?? '') ?></td>
                                <td><?= (int)($r['cong_viec_id'] ?? 0) ?></td>
                                <td class="small"><?= $h($r['noi_dung'] ?? '') ?></td>
                                <td class="small text-muted"><?= $h($r['ngay_tao'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

</body>
</html>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa đơn dự kiến</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 16px; }
        .bill-card { max-width: 600px; margin: 0 auto; }
        .bill-title { font-size: 1.25rem; font-weight: 700; border-bottom: 2px solid #0d6efd; padding-bottom: 0.5rem; }
        .tong-du-kien { font-size: 1.15rem; font-weight: 700; }
    </style>
</head>
<body class="bg-light">

<div class="container py-4">
    <div class="bill-card card shadow-sm">
        <div class="card-body">
            <h5 class="bill-title mb-3">Hóa đơn tóm tắt – Dự kiến</h5>

            <div class="mb-3">
                <strong>Đơn hàng:</strong> <?= htmlspecialchars($job['tieu_de'] ?? '') ?><br>
                <strong>Danh mục:</strong> <?= htmlspecialchars($job['ten_danh_muc'] ?? '') ?><br>
                <strong>Địa chỉ:</strong> <?= htmlspecialchars($job['dia_chi'] ?? '') ?><?= ($job['vi_do'] && $job['kinh_do']) ? ' (có tọa độ)' : '' ?><br>
                <?php if (!empty($job['thoi_gian_hen'])): ?>
                    <strong>Hẹn:</strong> <?= htmlspecialchars($job['thoi_gian_hen']) ?><br>
                <?php endif; ?>
            </div>

            <table class="table table-bordered table-sm mb-3">
                <thead class="table-light">
                    <tr>
                        <th style="width:2rem">#</th>
                        <th>Công việc</th>
                        <th class="text-center" style="width:4rem">SL</th>
                        <th class="text-end">Đơn giá / Ghi chú</th>
                        <th class="text-end" style="width:6rem">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stt = 0;
                    foreach (($bill_lines ?? []) as $line): 
                        $stt++;
                    ?>
                    <tr>
                        <td><?= $stt ?></td>
                        <td>
                            <?= htmlspecialchars($line['ten']) ?>
                            <?php if ($line['trong_goi']): ?><span class="badge bg-info">Trọn gói</span><?php endif; ?>
                        </td>
                        <td class="text-center"><?= (int)$line['so_luong'] ?></td>
                        <td class="text-end small"><?= number_format($line['don_gia'], 0, ',', '.') ?>₫<br><span class="text-muted"><?= htmlspecialchars($line['ghi_chu']) ?></span></td>
                        <td class="text-end"><?= number_format($line['thanh_tien'], 0, ',', '.') ?>₫</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="d-flex justify-content-between align-items-center border-top pt-2 mb-3">
                <span class="tong-du-kien">Tổng tiền dự kiến:</span>
                <span class="tong-du-kien text-primary"><?= number_format($tong_du_kien, 0, ',', '.') ?>₫</span>
            </div>

            <p class="small text-muted mb-3">
                Số tiền trên là dự kiến (đã tính giảm % từ việc thứ 2). Khi thợ hoàn thành báo cáo thực tế (vật tư, phát sinh…), hóa đơn chính thức có thể thay đổi.
            </p>

            <div class="d-grid gap-2">
                <a href="?route=customer.jobs" class="btn btn-primary">Xem đơn của tôi</a>
                <a href="?route=job.create" class="btn btn-outline-secondary">Đặt thêm đơn</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>

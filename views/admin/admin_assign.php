<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phân công thợ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<div class="container mt-4">
    <h3>Phân công thợ</h3>

    <div class="mb-3">
        <p class="mb-1"><strong>Công việc:</strong> <?= htmlspecialchars($job['tieu_de']) ?></p>
        <p class="mb-1"><strong>Loại công việc:</strong> <?= htmlspecialchars($job['ten_danh_muc'] ?? 'Không rõ') ?></p>
        <p class="mb-1"><strong>Địa chỉ:</strong> <?= htmlspecialchars($job['dia_chi']) ?></p>
        <p class="mb-1"><strong>Khách hàng:</strong>
            <?= !empty($job['ten_khach']) ? htmlspecialchars($job['ten_khach']) : '<span class="text-muted">Không rõ</span>' ?>
            <?php if (!empty($job['sdt_khach'])): ?>
                <span class="text-muted">(<?= htmlspecialchars($job['sdt_khach']) ?>)</span>
            <?php endif; ?>
        </p>
    </div>

    <form method="POST" action="?route=admin.assign.save">
        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">

        <div class="mb-3">
            <label class="form-label">Chọn thợ</label>
            <select name="tho_id" class="form-select" required>
                <option value="">-- Chọn thợ phù hợp --</option>
                <?php while($row = $tho->fetch_assoc()): ?>
                    <option value="<?= $row['id'] ?>">
                        <?= htmlspecialchars($row['ho_ten']) ?>
                        - <?= htmlspecialchars($row['dia_chi']) ?>
                        (<?= htmlspecialchars($row['so_dien_thoai']) ?>)
                        <?php if (!empty($row['so_cv_dang_lam'])): ?>
                            - Đang bận <?= (int)$row['so_cv_dang_lam'] ?> việc
                        <?php else: ?>
                            - Đang rảnh
                        <?php endif; ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Phân công</button>
            <a href="?route=admin.jobs" class="btn btn-outline-secondary">Quay lại</a>
        </div>
    </form>

</div>

</body>
</html>
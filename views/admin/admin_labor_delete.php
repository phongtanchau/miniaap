<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Xóa công việc</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Ngừng công việc</h2>
        <a class="btn btn-outline-secondary" href="?route=admin.labor">Quay lại</a>
    </div>

    <div class="card border-danger">
        <div class="card-body">
            <div class="alert alert-warning mb-3">
                Bạn có chắc muốn ngừng công việc
                <b><?= $h($item['ten_cong_viec'] ?? '') ?></b>?
                <div class="small mt-1 text-muted">
                    Hệ thống sẽ tắt `trang_thai` để không làm mất dữ liệu lịch sử.
                </div>
                <?php if (isset($cnt_used) && (int)$cnt_used > 0): ?>
                    <div class="small mt-1">
                        Công việc này đang được dùng trong <b><?= (int)$cnt_used ?></b> dòng chi tiết.
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" action="?route=admin.labor.delete.do" class="d-flex gap-2">
                <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
                <a class="btn btn-outline-secondary" href="?route=admin.labor">Hủy</a>
                <button class="btn btn-danger" type="submit">Ngừng công việc</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>


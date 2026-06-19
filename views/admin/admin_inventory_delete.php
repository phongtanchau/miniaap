<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Xóa vật tư</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Xác nhận xóa vật tư</h2>
        <a href="?route=admin.inventory" class="btn btn-outline-secondary">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="mb-2"><strong>Vật tư:</strong> <?= $h($item['ten'] ?? '') ?></div>
            <div class="mb-2"><strong>Tồn kho hiện tại:</strong> <?= number_format((int)($item['so_luong'] ?? 0)) ?></div>
            <div class="mb-3"><strong>Đang cấp cho thợ (tổng):</strong> <?= number_format((int)($sl_tho ?? 0)) ?></div>

            <div class="alert alert-warning small">
                Bạn có chắc chắn muốn xóa vật tư này? Việc xóa có thể làm mất liên kết thống kê về sau.
            </div>

            <form method="POST" action="?route=admin.inventory.delete.do" class="d-flex gap-2">
                <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
                <button class="btn btn-danger" type="submit">Xóa</button>
                <a class="btn btn-outline-secondary" href="?route=admin.inventory">Hủy</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>


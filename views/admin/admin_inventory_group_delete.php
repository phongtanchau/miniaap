<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Xóa nhóm vật tư</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Xóa nhóm vật tư</h2>
        <a class="btn btn-outline-secondary" href="?route=admin.inventory.groups">Quay lại</a>
    </div>

    <div class="card border-danger">
        <div class="card-body">
            <div class="alert alert-warning mb-3">
                Bạn có chắc muốn xóa nhóm <b><?= $h($group['ten'] ?? '') ?></b>?
                <div class="small mt-1">
                    Có <b><?= (int)($cnt_items ?? 0) ?></b> vật tư đang thuộc nhóm này. Khi xóa, hệ thống sẽ tự bỏ liên kết nhóm (nhom_id = NULL) cho các vật tư đó.
                </div>
            </div>

            <form method="POST" action="?route=admin.inventory.groups.delete.do" class="d-flex gap-2">
                <input type="hidden" name="id" value="<?= (int)($group['id'] ?? 0) ?>">
                <a class="btn btn-outline-secondary" href="?route=admin.inventory.groups">Hủy</a>
                <button class="btn btn-danger" type="submit">Xóa nhóm</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>


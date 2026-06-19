<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Sửa nhóm công việc</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Sửa nhóm công việc</h2>
        <a class="btn btn-outline-secondary" href="?route=admin.labor.groups">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="?route=admin.labor.groups.update" class="row g-2">
                <input type="hidden" name="id" value="<?= (int)($group['id'] ?? 0) ?>">

                <div class="col-12">
                    <label class="form-label">Tên nhóm</label>
                    <input class="form-control" name="ten" maxlength="255" required value="<?= $h($group['ten'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Icon (tuỳ chọn)</label>
                    <input class="form-control" name="icon" maxlength="50" value="<?= $h($group['icon'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Mô tả (tuỳ chọn)</label>
                    <textarea class="form-control" name="mo_ta" rows="2" maxlength="500"><?= $h($group['mo_ta'] ?? '') ?></textarea>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="trang_thai" name="trang_thai" <?= ((int)($group['trang_thai'] ?? 1) === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="trang_thai">Kích hoạt</label>
                    </div>
                </div>

                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Cập nhật</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>


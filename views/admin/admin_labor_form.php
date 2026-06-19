<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - <?= ($mode ?? 'create') === 'edit' ? 'Sửa' : 'Thêm' ?> công việc</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0"><?= ($mode ?? 'create') === 'edit' ? 'Sửa công việc' : 'Thêm công việc' ?></h2>
        <a class="btn btn-outline-secondary" href="?route=admin.labor">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?= ($mode ?? 'create') === 'edit' ? '?route=admin.labor.update' : '?route=admin.labor.save' ?>" class="row g-2">
                <?php if (($mode ?? 'create') === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
                <?php endif; ?>

                <div class="col-12">
                    <label class="form-label">Nhóm công việc</label>
                    <select class="form-select" name="danh_muc_id" required>
                        <option value="">-- Chọn nhóm --</option>
                        <?php foreach (($danh_muc ?? []) as $dm): ?>
                            <option value="<?= (int)($dm['id'] ?? 0) ?>" <?= ((int)($item['danh_muc_id'] ?? 0) === (int)($dm['id'] ?? 0)) ? 'selected' : '' ?>>
                                <?= $h($dm['ten'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">Tên công việc</label>
                    <input class="form-control" name="ten_cong_viec" maxlength="255" required
                           value="<?= $h($item['ten_cong_viec'] ?? '') ?>" placeholder="Ví dụ: Lắp bóng đèn, Thay dây điện...">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Đơn vị</label>
                    <select class="form-select" name="don_vi" required>
                        <option value="lan" <?= (($item['don_vi'] ?? 'lan') === 'lan') ? 'selected' : '' ?>>lan</option>
                        <option value="cai" <?= (($item['don_vi'] ?? '') === 'cai') ? 'selected' : '' ?>>cai</option>
                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Giá tiền công trả thợ</label>
                    <input type="number" min="0" step="1" class="form-control" name="don_gia" required
                           value="<?= (int)($item['don_gia'] ?? 0) ?>">
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="trang_thai" name="trang_thai" <?= ((int)($item['trang_thai'] ?? 1) === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="trang_thai">Kích hoạt</label>
                    </div>
                </div>

                <div class="col-12">
                    <button class="btn btn-primary" type="submit"><?= ($mode ?? 'create') === 'edit' ? 'Cập nhật' : 'Lưu công việc' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>


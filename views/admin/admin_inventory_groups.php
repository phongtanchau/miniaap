<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Nhóm vật tư</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Nhóm vật tư</h2>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="?route=admin.inventory">Quay lại kho</a>
            <a class="btn btn-primary" href="?route=admin.inventory.groups.edit&id=0" onclick="return false;">&nbsp;</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Thêm nhóm</div>
                    <form method="POST" action="?route=admin.inventory.groups.save" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Tên nhóm</label>
                            <input class="form-control" name="ten" maxlength="255" required placeholder="Ví dụ: Điện / Nước / Máy lạnh...">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="trang_thai" name="trang_thai" checked>
                                <label class="form-check-label" for="trang_thai">Kích hoạt</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary" type="submit">Lưu nhóm</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
                        <div class="fw-semibold">Danh sách nhóm</div>
                        <form method="GET" class="d-flex gap-2">
                            <input type="hidden" name="route" value="admin.inventory.groups">
                            <input class="form-control form-control-sm" name="q" value="<?= $h($_GET['q'] ?? '') ?>" placeholder="Tìm nhóm...">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Tìm</button>
                        </form>
                    </div>

                    <?php if (empty($groups)): ?>
                        <div class="text-muted small">Chưa có nhóm.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Tên nhóm</th>
                                    <th>Trạng thái</th>
                                    <th class="text-end">Thao tác</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($groups as $g): ?>
                                    <tr>
                                        <td><?= (int)($g['id'] ?? 0) ?></td>
                                        <td><?= $h($g['ten'] ?? '') ?></td>
                                        <td>
                                            <?php if ((int)($g['trang_thai'] ?? 1) === 1): ?>
                                                <span class="badge text-bg-success">Bật</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-secondary">Tắt</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="?route=admin.inventory.groups.edit&id=<?= (int)$g['id'] ?>">Sửa</a>
                                            <a class="btn btn-sm btn-outline-danger" href="?route=admin.inventory.groups.delete&id=<?= (int)$g['id'] ?>">Xóa</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>


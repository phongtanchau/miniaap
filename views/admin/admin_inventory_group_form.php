<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Sửa nhóm vật tư</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>.tag-ma { font-family: ui-monospace, monospace; font-size: 0.85rem; }</style>
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Sửa nhóm vật tư</h2>
        <a class="btn btn-outline-secondary" href="?route=admin.inventory.groups">Quay lại</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="POST" action="?route=admin.inventory.groups.update" class="row g-2">
                <input type="hidden" name="id" value="<?= (int)($group['id'] ?? 0) ?>">
                <div class="col-12">
                    <label class="form-label">Tên nhóm</label>
                    <input class="form-control" name="ten" maxlength="255" required value="<?= $h($group['ten'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="trang_thai" name="trang_thai" <?= ((int)($group['trang_thai'] ?? 1) === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="trang_thai">Kích hoạt</label>
                    </div>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Cập nhật nhóm</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white fw-semibold">Thẻ mô tả của nhóm này</div>
        <div class="card-body">
            <p class="small text-muted mb-3">
                Mỗi thẻ gồm <strong>mã</strong> (vd. <code>wp</code>, <code>hang</code>) và <strong>tên hiển thị</strong> (vd. Công suất, Hãng).
                Khi nhập vật tư, admin nhấp thẻ → lưu dạng <code>ma: giá trị</code> trong cột <code>mo_ta</code>.
            </p>

            <form method="POST" action="?route=admin.inventory.groups.tagSave" class="row g-2 align-items-end border rounded p-3 mb-3 bg-light">
                <input type="hidden" name="nhom_id" value="<?= (int)($group['id'] ?? 0) ?>">
                <div class="col-12 col-md-3">
                    <label class="form-label small">Mã thẻ</label>
                    <input class="form-control form-control-sm tag-ma" name="ma" required maxlength="30" placeholder="wp, hang">
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label small">Tên hiển thị</label>
                    <input class="form-control form-control-sm" name="ten" required maxlength="100" placeholder="Công suất, Hãng...">
                </div>
                <div class="col-8 col-md-2">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="trang_thai" id="tag_trang_thai" checked>
                        <label class="form-check-label small" for="tag_trang_thai">Bật</label>
                    </div>
                    <button class="btn btn-sm btn-primary w-100" type="submit">Thêm thẻ</button>
                </div>
            </form>

            <?php if (empty($group_tags)): ?>
                <div class="text-muted small">Chưa có thẻ. Ví dụ: <code>wp</code> → Công suất, <code>hang</code> → Hãng.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered bg-white mb-0">
                        <thead class="table-light">
                        <tr>
                            <th>Mã</th>
                            <th>Tên hiển thị</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Xóa</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($group_tags as $t): ?>
                            <tr>
                                <td><code><?= $h($t['ma'] ?? '') ?></code></td>
                                <td><?= $h($t['ten'] ?? '') ?></td>
                                <td>
                                    <?php if ((int)($t['trang_thai'] ?? 1) === 1): ?>
                                        <span class="badge text-bg-success">Bật</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Tắt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="?route=admin.inventory.groups.tagDelete" class="d-inline" onsubmit="return confirm('Xóa thẻ này?');">
                                        <input type="hidden" name="nhom_id" value="<?= (int)($group['id'] ?? 0) ?>">
                                        <input type="hidden" name="tag_id" value="<?= (int)($t['id'] ?? 0) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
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
</body>
</html>

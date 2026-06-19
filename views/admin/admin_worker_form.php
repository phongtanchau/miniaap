<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Thợ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">
            <?= ($mode ?? 'create') === 'edit' ? 'Sửa thông tin thợ' : 'Thêm thợ mới' ?>
        </h2>
        <a class="btn btn-outline-secondary" href="?route=admin.workers">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?= ($mode ?? 'create') === 'edit' ? '?route=admin.workers.update' : '?route=admin.workers.save' ?>">
                <?php if (($mode ?? 'create') === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= (int)($worker['id'] ?? 0) ?>">
                <?php endif; ?>

                <div class="row g-2">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Họ tên</label>
                        <input class="form-control" name="ho_ten" required maxlength="150" value="<?= $h($worker['ho_ten'] ?? '') ?>" placeholder="Tên thợ">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">SĐT</label>
                        <input class="form-control" name="so_dien_thoai" required maxlength="20" value="<?= $h($worker['so_dien_thoai'] ?? '') ?>" placeholder="Số điện thoại">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Địa chỉ</label>
                        <input class="form-control" name="dia_chi" maxlength="255" value="<?= $h($worker['dia_chi'] ?? '') ?>" placeholder="Địa chỉ">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Chuyên môn</label>
                        <div class="border rounded p-2 bg-white">
                            <?php if (empty($danh_muc)): ?>
                                <div class="text-muted small">Chưa có danh mục chuyên môn.</div>
                            <?php else: ?>
                                <?php foreach ($danh_muc as $dm): ?>
                                    <?php
                                    $dmId = (int)($dm['id'] ?? 0);
                                    $checked = in_array($dmId, $selectedDanhMuc ?? [], true);
                                    ?>
                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="danh_muc_id[]"
                                               value="<?= $dmId ?>"
                                               id="dm_<?= $dmId ?>"
                                               <?= $checked ? 'checked' : '' ?>
                                        >
                                        <label class="form-check-label" for="dm_<?= $dmId ?>">
                                            <?= $h($dm['ten'] ?? '') ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="form-text">Chọn 1 hoặc nhiều chuyên môn (Điện/Nước/Hàn...).</div>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="trang_thai" name="trang_thai" <?= ((int)($worker['trang_thai'] ?? 1) === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="trang_thai">Kích hoạt (được đề xuất giao việc)</label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">
                            <?= ($mode ?? 'create') === 'edit' ? 'Lưu thay đổi' : 'Tạo thợ' ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin — <?= ($mode ?? '') === 'edit' ? 'Sửa' : 'Thêm' ?> nhóm chủ đề</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<?php
$isEdit = ($mode ?? '') === 'edit';
$g = is_array($group ?? null) ? $group : [];
$action = $isEdit ? 'admin.homeTopics.update' : 'admin.homeTopics.save';
?>

<div class="container mt-3 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0"><?= $isEdit ? 'Sửa nhóm' : 'Thêm nhóm' ?></h2>
        <a class="btn btn-outline-secondary btn-sm" href="?route=admin.homeTopics">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="post" action="?route=<?= $h($action) ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= (int) ($g['id'] ?? 0) ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">Tên nhóm <span class="text-danger">*</span></label>
                    <input type="text" name="ten" class="form-control" maxlength="255" required
                           value="<?= $h($g['ten'] ?? '') ?>" placeholder="Ví dụ: Điện – nước">
                </div>

                <div class="mb-3">
                    <label class="form-label">Mô tả ngắn (tuỳ chọn, hiển thị dưới tên nhóm)</label>
                    <textarea name="mo_ta" class="form-control" rows="2" maxlength="2000" placeholder=""><?= $h($g['mo_ta'] ?? '') ?></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Thứ tự</label>
                        <input type="number" name="thu_tu" class="form-control" value="<?= (int) ($g['thu_tu'] ?? 0) ?>">
                    </div>
                    <div class="col-md-8 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="trang_thai" id="trang_thai"
                                   <?= $isEdit ? (!empty($g['trang_thai']) ? 'checked' : '') : 'checked' ?>>
                            <label class="form-check-label" for="trang_thai">Hiển thị trên trang chủ</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Các dòng con (mỗi dòng một mục)</label>
                    <textarea name="dong_text" class="form-control font-monospace" rows="10" placeholder="Mỗi dòng một hạng mục..."><?= $h($g['dong_text'] ?? '') ?></textarea>
                    <div class="form-text">Tối đa 500 ký tự mỗi dòng. Dòng trống sẽ bỏ qua.</div>
                </div>

                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Cập nhật' : 'Thêm nhóm' ?></button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

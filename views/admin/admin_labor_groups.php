<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Nhóm công việc</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-0">Nhóm công việc (đặt đơn)</h2>
            <div class="small text-muted">Dùng cho khách chọn khi gọi thợ, bảng giá, gán thợ — cột <code>danh_muc_dich_vu</code>.</div>
        </div>
        <a class="btn btn-outline-secondary" href="?route=admin.labor">Quay lại</a>
    </div>

    <p class="small text-muted mb-3">
        <a href="?route=admin.homeTopics">Chủ đề trang chủ</a> là nhóm giới thiệu riêng; khác với nhóm này.
    </p>

    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="fw-semibold mb-2">Thêm nhóm</div>
                    <form method="POST" action="?route=admin.labor.groups.save" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Tên nhóm</label>
                            <input class="form-control" name="ten" maxlength="255" required placeholder="Ví dụ: Điện / Nước / Máy lạnh...">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Icon (tuỳ chọn)</label>
                            <input class="form-control" name="icon" maxlength="50" placeholder="Ví dụ: bolt, droplet...">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Mô tả (tuỳ chọn)</label>
                            <textarea class="form-control" name="mo_ta" rows="2" maxlength="500"></textarea>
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
                        <form method="GET" class="d-flex gap-2" action="" style="min-width: 280px;">
                            <input type="hidden" name="route" value="admin.labor.groups">
                            <input class="form-control form-control-sm" name="q" value="<?= $h($_GET['q'] ?? '') ?>" placeholder="Tìm nhóm...">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Lọc</button>
                        </form>
                    </div>

                    <?php if (empty($groups)): ?>
                        <div class="text-muted small">Chưa có nhóm.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                <thead class="table-light">
                                <tr>
                                    <th style="width: 70px;">ID</th>
                                    <th>Tên</th>
                                    <th style="width: 140px;">Icon</th>
                                    <th style="width: 110px;">Trạng thái</th>
                                    <th style="width: 220px;" class="text-end">Thao tác</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($groups as $g): ?>
                                    <?php $st = (int)($g['trang_thai'] ?? 0); ?>
                                    <tr>
                                        <td><?= (int)($g['id'] ?? 0) ?></td>
                                        <td><?= $h($g['ten'] ?? '') ?></td>
                                        <td><?= $h($g['icon'] ?? '') ?></td>
                                        <td>
                                            <?php if ($st === 1): ?>
                                                <span class="badge bg-success">Bật</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Tắt</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="?route=admin.labor.groups.edit&id=<?= (int)($g['id'] ?? 0) ?>">Sửa</a>
                                            <a class="btn btn-sm btn-outline-danger" href="?route=admin.labor.groups.delete&id=<?= (int)($g['id'] ?? 0) ?>">Xóa</a>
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


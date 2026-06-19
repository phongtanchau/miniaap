<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Quản lý tiền công</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 15px; }
        h2 { font-size: 1.2rem; font-weight: 600; }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>

<div class="container mt-3 mb-4">
    <?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Quản lý tiền công</h2>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="?route=admin.labor.groups">Nhóm công việc</a>
            <a class="btn btn-primary" href="?route=admin.labor.create">+ Thêm công việc</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="POST" action="?route=admin.labor.configSave">
                <div class="col-12 col-md-3">
                    <label class="form-label">% Thuế</label>
                    <input type="number" step="0.1" min="0" max="100" class="form-control"
                           name="tien_cong_thue_phan_tram"
                           value="<?= (float)($tien_cong_thue_pct ?? 0) ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">% Phí</label>
                    <input type="number" step="0.1" min="0" max="200" class="form-control"
                           name="tien_cong_phi_phan_tram"
                           value="<?= (float)($tien_cong_phi_pct ?? 0) ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">% Giảm từ việc thứ 2+</label>
                    <input type="number" step="0.1" min="0" max="100" class="form-control"
                           name="tien_cong_ty_le_viec_tu_2"
                           value="<?= (float)($tien_cong_ty_le_viec_tu_2 ?? 0) ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">% Giảm công phát sinh</label>
                    <input type="number" step="0.1" min="0" max="100" class="form-control"
                           name="tien_cong_ty_le_phat_sinh"
                           value="<?= (float)($tien_cong_ty_le_phat_sinh ?? 0) ?>">
                </div>
                <div class="col-12 col-md-auto">
                    <button class="btn btn-primary w-100" type="submit">Lưu cấu hình</button>
                </div>
                <div class="col-12">
                    <div class="form-text">
                        Mô tả tính tiền: phí tính trên tiền công trả thợ, sau đó cộng thuế trên phần đã +phí.
                        Việc từ thứ 2+ sẽ áp % giảm trước khi tính phí/thuế. Hạng mục <strong>phát sinh</strong> dùng % giảm riêng (mặc định giống việc 2+ nếu chưa lưu).
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info mb-0">Không có dữ liệu.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white mb-0">
                <thead class="table-light">
                <tr>
                    <th style="width: 180px;">Nhóm</th>
                    <th>Tên công việc</th>
                    <th style="width: 120px;">Đơn vị</th>
                    <th style="width: 160px;" class="text-end">Giá trả thợ</th>
                    <th style="width: 140px;">Trạng thái</th>
                    <th style="width: 180px;" class="text-end">Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php $st = (int)($r['trang_thai'] ?? 0); ?>
                    <tr>
                        <td><?= $h($r['ten_danh_muc'] ?? '') ?></td>
                        <td><?= $h($r['ten_cong_viec'] ?? '') ?></td>
                        <td><?= $h($r['don_vi'] ?? '') ?></td>
                        <td class="text-end"><?= number_format((float)($r['don_gia'] ?? 0), 0, ',', '.') ?></td>
                        <td>
                            <?php if ($st === 1): ?>
                                <span class="badge bg-success">Đang dùng</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Ngừng</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="?route=admin.labor.edit&id=<?= (int)($r['id'] ?? 0) ?>">Sửa</a>
                            <a class="btn btn-sm btn-outline-danger" href="?route=admin.labor.delete&id=<?= (int)($r['id'] ?? 0) ?>">Xóa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>


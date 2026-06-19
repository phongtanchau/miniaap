<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin — Chủ đề trang chủ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Chủ đề trang chủ</h2>
        <a class="btn btn-outline-secondary btn-sm" href="?route=admin.dashboard">Tổng quan</a>
    </div>

    <div class="alert alert-light border small mb-4">
        <strong>Phân biệt:</strong> đây là <em>nhóm giới thiệu / marketing</em> trên trang chủ (có thể mở rộng, bổ sung dòng).
        Danh mục có <strong>giá và gán thợ</strong> nằm ở <a href="?route=admin.labor.groups">Tiền công → Nhóm công việc</a>
        (<code>danh_muc_dich_vu</code>). Sau này có thể nối hai nhóm bằng cột tham chiếu (ví dụ <code>danh_muc_dich_vu.nhom_chu_de_id</code>) và gắn bài viết tương ứng.
    </div>

    <?php if (!$tableOk): ?>
        <div class="alert alert-warning">
            Chưa có bảng dữ liệu. Chạy migration:
            <code>sql/nhom_chu_de_trang_chu.sql</code> trên MySQL, sau đó tải lại trang này.
        </div>
    <?php endif; ?>

    <?php if ($ok === 'intro'): ?>
        <div class="alert alert-success py-2">Đã lưu đoạn giới thiệu (tiêu đề + mô tả).</div>
    <?php elseif ($ok === 'created'): ?>
        <div class="alert alert-success py-2">Đã thêm nhóm.</div>
    <?php elseif ($ok === 'updated'): ?>
        <div class="alert alert-success py-2">Đã cập nhật nhóm.</div>
    <?php elseif ($ok === 'deleted'): ?>
        <div class="alert alert-success py-2">Đã xóa nhóm.</div>
    <?php endif; ?>

    <?php if ($err === 'no_table'): ?>
        <div class="alert alert-danger py-2">Chưa có bảng — không thể lưu. Chạy file SQL migration trước.</div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Đoạn giới thiệu (trên trang chủ)</div>
        <div class="card-body">
            <form method="post" action="?route=admin.homeTopics.introSave" class="row g-3">
                <div class="col-12">
                    <label class="form-label">Tiêu đề section</label>
                    <input type="text" name="tieu_de" class="form-control" maxlength="255"
                           value="<?= $h($introTitle) ?>" placeholder="Ví dụ: Các nhóm công việc đang triển khai">
                </div>
                <div class="col-12">
                    <label class="form-label">Đoạn mô tả (có thể xuống dòng)</label>
                    <textarea name="mo_ta" class="form-control" rows="4" placeholder="Giới thiệu ngắn..."><?= $h($introBody) ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">Lưu đoạn giới thiệu</button>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h5 class="mb-0">Nhóm chủ đề &amp; dòng con</h5>
        <?php if ($tableOk): ?>
            <a href="?route=admin.homeTopics.create" class="btn btn-primary btn-sm">+ Thêm nhóm</a>
        <?php endif; ?>
    </div>

    <?php if ($tableOk && empty($groups)): ?>
        <p class="text-muted small">Chưa có nhóm nào. Thêm nhóm hoặc chạy file SQL có phần seed.</p>
    <?php elseif ($tableOk): ?>
        <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white align-middle">
                <thead class="table-light">
                <tr>
                    <th style="width:70px;">Thứ tự</th>
                    <th>Tên nhóm</th>
                    <th style="width:100px;">Hiển thị</th>
                    <th style="width:180px;" class="text-end">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($groups as $g): ?>
                    <?php $st = (int) ($g['trang_thai'] ?? 0); ?>
                    <tr>
                        <td><?= (int) ($g['thu_tu'] ?? 0) ?></td>
                        <td>
                            <div class="fw-semibold"><?= $h($g['ten'] ?? '') ?></div>
                            <?php if (!empty($g['mo_ta'])): ?>
                                <div class="small text-muted"><?= nl2br($h((string) $g['mo_ta'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= $st ? '<span class="badge bg-success">Bật</span>' : '<span class="badge bg-secondary">Tắt</span>' ?></td>
                        <td class="text-end">
                            <a class="btn btn-outline-primary btn-sm" href="?route=admin.homeTopics.edit&id=<?= (int) $g['id'] ?>">Sửa</a>
                            <form method="post" action="?route=admin.homeTopics.delete.do" class="d-inline" onsubmit="return confirm('Xóa nhóm này và toàn bộ dòng con?');">
                                <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="small text-muted mt-3 mb-0">
        Trang chủ đọc dữ liệu từ bảng <code>nhom_chu_de_trang_chu</code> và <code>nhom_chu_de_dong</code>.
        File <code>app/home_topic_groups.php</code> chỉ dùng dự phòng khi chưa migration hoặc bảng trống.
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

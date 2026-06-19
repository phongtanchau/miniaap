<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Bài viết</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 15px; }
        h2 { font-size: 1.2rem; font-weight: 600; }
        .table th, .table td { vertical-align: middle; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }
    </style>
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Bài viết</h2>

        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="?route=admin.posts.create">Soạn bài mới</a>
        </div>
    </div>

    <form class="d-flex gap-2 mb-3" method="GET" action="">
        <input type="hidden" name="route" value="admin.posts">
        <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" class="form-control" placeholder="Tìm theo tiêu đề / tóm tắt" style="max-width: 360px;">
        <button class="btn btn-outline-primary" type="submit">Tìm</button>
        <a class="btn btn-outline-secondary" href="?route=admin.posts">Xóa</a>
    </form>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info mb-0">Chưa có bài viết.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead class="table-light">
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Tiêu đề</th>
                    <th style="width: 160px;">Chủ đề</th>
                    <th style="width: 220px;">Slug</th>
                    <th style="width: 110px;">Trạng thái</th>
                    <th style="width: 170px;">Ngày tạo</th>
                    <th style="width: 230px;">Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php $active = (int)($r['trang_thai'] ?? 0) === 1; ?>
                    <tr>
                        <td><?= (int)($r['id'] ?? 0) ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($r['tieu_de'] ?? '') ?></div>
                            <?php if (!empty($r['tom_tat'])): ?>
                                <div class="small text-muted"><?= htmlspecialchars($r['tom_tat']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="small">
                            <?php if (!empty($r['ten_nhom_chu_de'])): ?>
                                <span class="badge text-bg-light border"><?= htmlspecialchars($r['ten_nhom_chu_de']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="mono"><?= htmlspecialchars($r['slug'] ?? '') ?></td>
                        <td>
                            <?php if ($active): ?>
                                <span class="badge bg-success">Hiển thị</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Ẩn</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="?route=admin.posts.edit&id=<?= (int)$r['id'] ?>">Sửa</a>
                            <a class="btn btn-sm btn-outline-dark" href="?route=post.detail&slug=<?= htmlspecialchars($r['slug'] ?? '') ?>" target="_blank">Xem</a>
                            <form method="POST" action="?route=admin.posts.toggle" class="d-inline">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm <?= $active ? 'btn-outline-secondary' : 'btn-success' ?>" type="submit">
                                    <?= $active ? 'Ẩn' : 'Hiện' ?>
                                </button>
                            </form>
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


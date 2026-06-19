<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đổi mật khẩu Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<div class="container mt-3 mb-4" style="max-width: 520px;">
    <h2 class="h5 mb-3">Đổi mật khẩu đăng nhập</h2>

    <?php if (empty($hasMatKhauCol)): ?>
        <div class="alert alert-warning">
            Chưa có cột <code>mat_khau_hash</code> — chạy <code>sql/nguoi_dung_mat_khau_hash.sql</code> trước.
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['ok'])): ?>
        <div class="alert alert-success">Đã cập nhật mật khẩu.</div>
    <?php endif; ?>

    <?php
    $err = $err ?? '';
    if ($err === 'old'): ?>
        <div class="alert alert-danger">Mật khẩu hiện tại không đúng.</div>
    <?php elseif ($err === 'mismatch'): ?>
        <div class="alert alert-danger">Mật khẩu mới nhập lại chưa khớp.</div>
    <?php elseif ($err === 'short'): ?>
        <div class="alert alert-warning">Mật khẩu mới tối thiểu 8 ký tự.</div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="?route=admin.password.save">
                <?php if (!empty($hasMatKhauCol) && !empty($hasPassword)): ?>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="mat_khau_cu" class="form-control" required autocomplete="current-password">
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="mat_khau_moi" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nhập lại mật khẩu mới</label>
                    <input type="password" name="mat_khau_moi2" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a class="btn btn-outline-secondary" href="?route=admin.dashboard">Hủy</a>
            </form>
        </div>
    </div>

    <?php if (!empty($hasMatKhauCol) && empty($hasPassword)): ?>
        <p class="text-muted small mt-3 mb-0">Bạn chưa có mật khẩu đăng nhập — đặt mật khẩu mới để dùng form đăng nhập admin bằng SĐT.</p>
    <?php endif; ?>
</div>

</body>
</html>

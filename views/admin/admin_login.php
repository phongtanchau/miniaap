<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container" style="max-width: 420px;">
    <h1 class="h4 mb-4 text-center">Đăng nhập quản trị</h1>

    <?php if (empty($hasMatKhauCol)): ?>
        <div class="alert alert-warning">
            Chưa chạy migration: thêm cột <code>mat_khau_hash</code> cho bảng <code>nguoi_dung</code>
            (xem <code>sql/nguoi_dung_mat_khau_hash.sql</code>).
        </div>
    <?php elseif (!empty($chuaDatMatKhauHeThong)): ?>
        <div class="alert alert-info">
            <strong>Chưa đặt mật khẩu admin trong hệ thống</strong> — cột <code>mat_khau_hash</code> đang trống nên
            <strong>không thể</strong> đăng nhập bằng form này (đó là đúng, không phải lỗi).
            <ol class="mb-0 mt-2 ps-3 small">
                <li>Mở <a href="?route=dev.panel">Dev panel (đăng nhập giả lập)</a>.</li>
                <li>Bấm <strong>Login</strong> tài khoản có vai trò <strong>admin</strong>.</li>
                <li>Trên thanh admin, mở <strong>Mật khẩu</strong> và đặt mật khẩu mới (tối thiểu 8 ký tự).</li>
                <li>Sau đó quay lại trang này — nhập đúng <strong>SĐT</strong> trùng với admin trong DB và mật khẩu vừa đặt.</li>
            </ol>
        </div>
    <?php endif; ?>

    <?php if (($err ?? '') === 'bad'): ?>
        <div class="alert alert-danger">Sai số điện thoại hoặc mật khẩu.</div>
    <?php elseif (($err ?? '') === 'nopass'): ?>
        <div class="alert alert-warning">Chưa có mật khẩu admin trong CSDL. Đặt mật khẩu qua Dev panel (xem hướng dẫn phía trên).</div>
    <?php elseif ($err === 'invalid'): ?>
        <div class="alert alert-warning">Vui lòng nhập đủ số điện thoại và mật khẩu.</div>
    <?php elseif ($err === 'locked'): ?>
        <div class="alert alert-danger">Đã thử quá nhiều lần. Thử lại sau 15 phút.</div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="?route=admin.login.save" autocomplete="on">
                <input type="hidden" name="next" value="<?= htmlspecialchars((string)($next ?? 'admin.dashboard'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label">Số điện thoại (admin)</label>
                    <input type="tel" name="so_dien_thoai" class="form-control" required
                           placeholder="VD: 0901234567" autocomplete="username"
                           <?= empty($hasMatKhauCol) ? 'disabled' : '' ?>>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="mat_khau" class="form-control" required
                           autocomplete="current-password"
                           <?= empty($hasMatKhauCol) ? 'disabled' : '' ?>>
                </div>
                <button type="submit" class="btn btn-primary w-100" <?= empty($hasMatKhauCol) ? 'disabled' : '' ?>>
                    Đăng nhập
                </button>
            </form>
        </div>
    </div>

    <p class="text-center text-muted small mt-3 mb-0">
        <a href="?route=dev.panel"><strong>Dev panel — đăng nhập giả lập</strong></a> (dùng khi chưa đặt mật khẩu hoặc dev)
    </p>
</div>
</body>
</html>

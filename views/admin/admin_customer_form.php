<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Sửa khách hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/_nav.php'; ?>
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Sửa thông tin khách hàng</h2>
        <a class="btn btn-outline-secondary" href="?route=admin.customers">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="?route=admin.customers.update">
                <input type="hidden" name="id" value="<?= (int)($customer['id'] ?? 0) ?>">

                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label">Họ tên</label>
                        <input class="form-control" name="ho_ten" maxlength="150" required
                               value="<?= $h($customer['ho_ten'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">SĐT</label>
                        <input class="form-control" name="so_dien_thoai" maxlength="20" required
                               value="<?= $h($customer['so_dien_thoai'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Địa chỉ</label>
                        <input class="form-control" name="dia_chi" maxlength="1000"
                               value="<?= $h($customer['dia_chi'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label mb-2">Phân loại khách hàng</label>
                        <div class="btn-group w-100" role="group" aria-label="Phân loại khách hàng">
                            <?php $tt = (int)($customer['trang_thai'] ?? 1); ?>
                            <input type="radio"
                                   class="btn-check"
                                   name="trang_thai"
                                   id="kh_good"
                                   value="1"
                                   <?= $tt === 1 ? 'checked' : '' ?>>
                            <label class="btn btn-outline-success" for="kh_good">Khách nghiêm túc</label>

                            <input type="radio"
                                   class="btn-check"
                                   name="trang_thai"
                                   id="kh_bad"
                                   value="0"
                                   <?= $tt === 0 ? 'checked' : '' ?>>
                            <label class="btn btn-outline-danger" for="kh_bad">Khách không nghiêm túc</label>
                        </div>
                        <div class="form-text">
                            Khách không nghiêm túc sẽ hạn chế/không cho admin phân công thợ cho các đơn mới.
                        </div>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">Lưu thay đổi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>


<!DOCTYPE html>
<html>
<head>
    <title>Thợ Việt - Dịch vụ sửa chữa tại nhà</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<!-- HERO -->
<section class="bg-dark text-white text-center p-5">
    <h1>Thợ Việt - Sửa chữa tận nơi</h1>
    <p>Điện - Nước - Máy lạnh - Chống thấm</p>
    <a href="?route=job.create" class="btn btn-warning btn-lg">
        Gọi thợ ngay
    </a>
</section>

<!-- DỊCH VỤ -->
<div class="container my-5">
    <h2 class="text-center mb-4">Dịch vụ của chúng tôi</h2>

    <div class="row">
        <?php foreach($danh_muc as $dv): ?>
            <div class="col-md-4 mb-3">
                <div class="card shadow">
                    <div class="card-body">
                        <h5><?= htmlspecialchars($dv['ten_danh_muc']) ?></h5>
                        <p><?= htmlspecialchars($dv['mo_ta'] ?? '') ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- CÔNG TRÌNH -->
<div class="bg-light py-5">
    <div class="container">
        <h2 class="text-center mb-4">Công trình đã thực hiện</h2>

        <div class="row">
            <?php foreach($cong_trinh as $ct): ?>
                <div class="col-md-4 mb-3">
                    <div class="card shadow">
                        <img src="uploads/<?= $ct['hinh_anh'] ?>" class="card-img-top">
                        <div class="card-body">
                            <h6><?= htmlspecialchars($ct['tieu_de']) ?></h6>
                            <small><?= $ct['ngay_hoan_thanh'] ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

</body>
</html>
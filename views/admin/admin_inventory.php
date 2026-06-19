<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Kho vật tư</title>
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
    <?php
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $nhom_id = (int)($_GET['nhom_id'] ?? 0);
    ?>

    <?php $hetFilter = (int)($_GET['het_kho'] ?? 0); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-0">Kho vật tư</h2>
            <?php if ($hetFilter === 1): ?>
                <div class="text-warning small mt-1">
                    Đang lọc: <strong>hết tồn kho</strong> nhưng <strong>còn tại thợ</strong> — cân nhắc mua bổ sung.
                    <a href="?route=admin.inventory">Bỏ lọc</a>
                </div>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="?route=admin.inventory.groups">Nhóm vật tư</a>
            <a class="btn btn-outline-primary" href="?route=admin.inventory.issue">Cấp vật tư cho thợ</a>
            <a class="btn btn-outline-secondary" href="?route=admin.inventory.workerHoldings" title="Vật tư đã cấp cho thợ, còn tồn trên người thợ">
                Vật tư đang giữ tại thợ
            </a>
            <a class="btn btn-outline-warning" href="?route=admin.inventory&amp;het_kho=1" title="Kho = 0 nhưng thợ vẫn đang giữ — để quyết định mua thêm">
                Hết kho nhưng còn thợ
            </a>
            <a class="btn btn-primary" href="?route=admin.inventory.create">+ Thêm vật tư</a>
        </div>
    </div>

    <!-- Cấu hình % thuế / % phí -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="POST" action="?route=admin.inventory.configSave">
                <div class="row g-2 align-items-end">
                    <div class="col-12">
                        <div class="fw-semibold mb-1">Vật tư kho (giá bán)</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">% Thuế (kho)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-control" name="vat_tu_kho_thue_phan_tram" value="<?= isset($kho_thue_pct) ? (float)$kho_thue_pct : 0 ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">% Phí (kho)</label>
                        <input type="number" step="0.1" min="0" max="200" class="form-control" name="vat_tu_kho_phi_phan_tram" value="<?= isset($kho_phi_pct) ? (float)$kho_phi_pct : 0 ?>">
                    </div>
                    <div class="col-12">
                        <div class="form-text">
                            Giá bán sẽ được tính tự động: <strong>giá nhập × (1 + thuế%) × (1 + phí%)</strong>.
                        </div>
                    </div>
                </div>
                <hr class="my-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12">
                        <div class="fw-semibold mb-1">Vật tư ngoài (thợ nhập giá mua)</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">% Thuế (ngoài)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-control" name="vat_tu_ngoai_thue_phan_tram" value="<?= isset($ngoai_thue_pct) ? (float)$ngoai_thue_pct : 0 ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">% Phí (ngoài)</label>
                        <input type="number" step="0.1" min="0" max="200" class="form-control" name="vat_tu_ngoai_phi_phan_tram" value="<?= isset($ngoai_phi_pct) ? (float)$ngoai_phi_pct : 0 ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">% Dự phòng bảo hành (ngoài)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-control" name="du_phong_bao_hanh_phan_tram" value="<?= isset($du_phong_bao_hanh_pct) ? (float)$du_phong_bao_hanh_pct : 0 ?>">
                    </div>
                    <div class="col-12">
                        <div class="form-text">
                            Áp khi thợ khai báo vật tư mua ngoài trên hóa đơn (sau thuế/phí cộng thêm dự phòng nếu cần).
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <button class="btn btn-primary" type="submit">Lưu cấu hình</button>
                    <span class="text-muted small ms-2">Lưu kho sẽ <strong>tính lại giá bán</strong> toàn bộ vật tư kho.</span>
                </div>
            </form>
        </div>
    </div>

    <!-- Bộ lọc + chọn nhanh -->
    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="GET" action="">
                <input type="hidden" name="route" value="admin.inventory">
                <?php if ($hetFilter === 1): ?>
                    <input type="hidden" name="het_kho" value="1">
                <?php endif; ?>
                <div class="col-12 col-md-6">
                    <label class="form-label">Nhóm vật tư</label>
                    <select class="form-select" name="nhom_id" onchange="this.form.submit()">
                        <option value="">-- Tất cả --</option>
                        <?php foreach (($nhom ?? []) as $n): ?>
                            <option value="<?= (int)$n['id'] ?>" <?= $nhom_id === (int)$n['id'] ? 'selected' : '' ?>>
                                <?= $h($n['ten'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label">Chọn nhanh vật tư để xem chi tiết</label>
                    <input class="form-control" list="vatTuList" id="vatTuQuick" placeholder="Gõ tên vật tư rồi chọn...">
                    <datalist id="vatTuList">
                        <?php foreach (($items ?? []) as $it): ?>
                            <option value="<?= $h($it['ten'] ?? '') ?>" data-id="<?= (int)$it['id'] ?>">
                                <?= $h($it['ten'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($items)): ?>
        <div class="alert alert-info mb-0">Không có dữ liệu.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead class="table-light">
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Tên</th>
                    <th style="width: 140px;">Nhóm</th>
                    <th style="width: 110px;">Đơn vị</th>
                    <th style="width: 130px;" class="text-end">Giá nhập</th>
                    <th style="width: 130px;" class="text-end">Giá bán</th>
                    <th style="width: 100px;" class="text-end">SL kho</th>
                    <th style="width: 100px;" class="text-end">SL thợ</th>
                    <th style="width: 100px;" class="text-end">Tổng SL</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <?php
                    $slKho = (float)($it['so_luong'] ?? 0);
                    $slTho = (float)($it['ton_tho'] ?? 0);
                    $slTong = $slKho + $slTho;
                    $canhBaoHetKho = ($slKho <= 0 && $slTho > 0);
                    ?>
                    <tr class="<?= $canhBaoHetKho ? 'table-warning' : '' ?>">
                        <td>
                            <a href="?route=admin.inventory.edit&amp;id=<?= (int)($it['id'] ?? 0) ?>" class="text-decoration-none"><?= (int)($it['id'] ?? 0) ?></a>
                        </td>
                        <td>
                            <a href="?route=admin.inventory.edit&amp;id=<?= (int)($it['id'] ?? 0) ?>" class="fw-medium text-decoration-none"><?= htmlspecialchars($it['ten'] ?? '') ?></a>
                            <?php if (trim((string)($it['mo_ta'] ?? '')) !== ''): ?>
                                <span class="badge bg-light text-secondary border ms-1" title="Đã có mô tả">Mô tả</span>
                            <?php endif; ?>
                            <?php if ($canhBaoHetKho): ?>
                                <span class="badge bg-warning text-dark ms-1" title="Kho hết nhưng thợ vẫn đang giữ — xem tổng SL trước khi mua">Hết kho</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $h($it['ten_nhom'] ?? '') ?></td>
                        <td><?= htmlspecialchars($it['don_vi'] ?? '') ?></td>
                        <td class="text-end"><?= number_format((float)($it['gia_nhap'] ?? 0), 0, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)($it['gia_ban'] ?? 0), 0, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($slKho, 0, ',', '.') ?></td>
                        <td class="text-end">
                            <?= number_format($slTho, 0, ',', '.') ?>
                            <?php if ($slTho > 0): ?>
                                <a class="small d-block" href="?route=admin.inventory.workerHoldings" title="Xem theo thợ">Chi tiết</a>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold"><?= number_format($slTong, 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
(function(){
    var input = document.getElementById('vatTuQuick');
    var list = document.getElementById('vatTuList');
    if (!input || !list) return;

    input.addEventListener('change', function(){
        var val = input.value;
        var opts = list.querySelectorAll('option');
        for (var i=0;i<opts.length;i++){
            if (opts[i].value === val){
                var id = opts[i].getAttribute('data-id');
                if (id) {
                    window.location.href = '?route=admin.inventory.edit&id=' + encodeURIComponent(id);
                }
                break;
            }
        }
    });
})();
</script>

</body>
</html>


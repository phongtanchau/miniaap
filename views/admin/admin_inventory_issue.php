<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Cấp vật tư cho thợ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 15px; }
        h2 { font-size: 1.2rem; font-weight: 600; }
    </style>
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="container mt-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Cấp vật tư cho thợ</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="?route=admin.inventory.workerHoldings" class="btn btn-outline-primary">Vật tư đang giữ tại thợ</a>
            <a href="?route=admin.inventory" class="btn btn-outline-secondary">Quay lại kho</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="GET" action="">
                <input type="hidden" name="route" value="admin.inventory.issue">
                <div class="col-12 col-md-6">
                    <label class="form-label">Chọn thợ</label>
                    <select class="form-select" name="tho_id" onchange="this.form.submit()">
                        <option value="">-- Chọn thợ --</option>
                        <?php foreach (($tho ?? []) as $t): ?>
                            <option value="<?= (int)$t['id'] ?>" <?= ((int)($tho_id ?? 0) === (int)$t['id']) ? 'selected' : '' ?>>
                                <?= $h($t['ho_ten'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-auto">
                    <button class="btn btn-outline-primary" type="submit">Xem</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($tho_id)): ?>
        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2" method="POST" action="?route=admin.inventory.issueSave">
                    <input type="hidden" name="tho_id" value="<?= (int)$tho_id ?>">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Tìm vật tư trong kho</label>
                        <div class="position-relative">
                            <input class="form-control" id="vatTuInput" autocomplete="off" placeholder="Gõ vài chữ để tìm...">
                            <input type="hidden" name="vat_tu_id" id="vat_tu_id" value="">
                            <div id="vatTuSuggest" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1050; top: 100%; display:none; max-height: 240px; overflow:auto;"></div>
                        </div>
                        <div class="form-text">Danh sách gợi ý sẽ hiển thị bên dưới ô tìm kiếm.</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label">Số lượng</label>
                        <input type="number" class="form-control" name="so_luong" min="1" step="1" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Ghi chú</label>
                        <input class="form-control" name="ghi_chu" maxlength="500" placeholder="Ví dụ: cấp cho công trình X...">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">Cấp vật tư</button>
                    </div>
                </form>
                <div class="form-text mt-2">
                    Chọn vật tư trong gợi ý để hệ thống lấy đúng ID.
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="fw-semibold mb-2">Vật tư thợ đang có</div>
                        <?php if (empty($worker_items)): ?>
                            <div class="text-muted small">Chưa có vật tư.</div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($worker_items as $wi): ?>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span><?= $h($wi['ten'] ?? '') ?></span>
                                        <span class="fw-semibold"><?= (int)($wi['so_luong'] ?? 0) ?> <?= $h($wi['don_vi'] ?? '') ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="fw-semibold mb-2">Lịch sử vật tư (50 dòng gần nhất)</div>
                        <?php if (empty($history)): ?>
                            <div class="text-muted small">Chưa có lịch sử.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Loại</th>
                                            <th>Vật tư</th>
                                            <th class="text-end">SL</th>
                                            <th>Ghi chú</th>
                                            <th>Ngày</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($history as $hrow): ?>
                                        <tr>
                                            <td><?= (int)($hrow['id'] ?? 0) ?></td>
                                            <td><?= $h($hrow['loai'] ?? '') ?></td>
                                            <td><?= (int)($hrow['vat_tu_id'] ?? 0) ?></td>
                                            <td class="text-end"><?= (int)($hrow['so_luong'] ?? 0) ?></td>
                                            <td><?= $h($hrow['ghi_chu'] ?? '') ?></td>
                                            <td><?= $h($hrow['ngay_tao'] ?? '') ?></td>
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
    <?php endif; ?>
</div>

<script>
(function(){
    var input = document.getElementById('vatTuInput');
    var hidden = document.getElementById('vat_tu_id');
    var box = document.getElementById('vatTuSuggest');
    if (!input || !hidden || !box) return;

    var items = <?php echo json_encode(array_map(function($v){
        return [
            'id' => (int)($v['id'] ?? 0),
            'ten' => (string)($v['ten'] ?? ''),
            'don_vi' => (string)($v['don_vi'] ?? ''),
            'so_luong' => (int)($v['so_luong'] ?? 0),
        ];
    }, $vat_tu ?? []), JSON_UNESCAPED_UNICODE); ?>;

    function hide() { box.style.display = 'none'; box.innerHTML=''; }
    function show(listHtml) { box.innerHTML = listHtml; box.style.display = listHtml ? 'block' : 'none'; }

    function render(q) {
        q = (q || '').toLowerCase().trim();
        hidden.value = '';
        if (!q) return hide();
        var out = '';
        var count = 0;
        for (var i=0;i<items.length;i++){
            var it = items[i];
            if (!it.ten) continue;
            if (it.ten.toLowerCase().indexOf(q) !== -1) {
                count++;
                if (count > 15) break;
                out += '<button type="button" class="list-group-item list-group-item-action" data-id="'+it.id+'" data-name="'+encodeURIComponent(it.ten)+'">'
                    + '<div class="fw-semibold">'+it.ten+'</div>'
                    + '<div class="small text-muted">Tồn: '+it.so_luong+' '+(it.don_vi||'')+'</div>'
                    + '</button>';
            }
        }
        show(out);
    }

    input.addEventListener('input', function(){ render(input.value); });
    input.addEventListener('focus', function(){ render(input.value); });
    document.addEventListener('click', function(e){
        if (e.target && e.target.closest && e.target.closest('#vatTuSuggest button')) {
            var btn = e.target.closest('#vatTuSuggest button');
            hidden.value = btn.getAttribute('data-id') || '';
            input.value = decodeURIComponent(btn.getAttribute('data-name') || '');
            hide();
            return;
        }
        if (e.target !== input) hide();
    });
})();
</script>

</body>
</html>


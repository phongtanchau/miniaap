<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Thợ</title>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Thợ</h2>

        <div style="min-width: 360px; max-width: 560px; width: 100%;">
            <form class="d-flex gap-2" method="GET" action="">
                <input type="hidden" name="route" value="admin.workers">
                <div class="position-relative w-100">
                    <input
                        type="text"
                        name="q"
                        id="workerSearchInput"
                        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                        class="form-control"
                        placeholder="Tìm nhanh: tên / chuyên môn / địa chỉ"
                        autocomplete="off"
                    >
                    <div
                        id="workerSuggest"
                        class="list-group position-absolute w-100 shadow-sm"
                        style="z-index: 1050; top: 100%; display:none; max-height: 260px; overflow:auto;"
                    ></div>
                </div>
                <button class="btn btn-primary" type="submit">Tìm</button>
                <a class="btn btn-outline-secondary" href="?route=admin.workers">Xóa</a>
            </form>
            <div class="form-text mt-1">Gợi ý: click vào tên thợ để xem chi tiết.</div>
        </div>

        <a class="btn btn-primary" href="?route=admin.workers.create">+ Thêm thợ</a>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info mb-0">Không có dữ liệu.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <thead class="table-light">
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Họ tên</th>
                    <th>Chuyên môn</th>
                    <th style="width: 140px;">SĐT</th>
                    <th>Địa chỉ</th>
                    <th style="width: 140px;">Số dư</th>
                    <th style="width: 110px;">Trạng thái</th>
                    <th style="width: 170px;">Ngày tạo</th>
                    <th style="width: 200px;" class="text-end">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int)($row['id'] ?? 0) ?></td>
                        <td><?= htmlspecialchars($row['ho_ten'] ?? '') ?></td>
                        <td>
                            <?php
                            $cm = (string)($row['chuyen_mon'] ?? '');
                            if ($cm === '') {
                                echo '<span class="text-muted small">Chưa có</span>';
                            } else {
                                $parts = array_map('trim', preg_split('/,/', $cm));
                                foreach ($parts as $p) {
                                    if ($p === '') continue;
                                    echo '<span class="badge bg-info text-dark me-1 mb-1">'.htmlspecialchars($p).'</span>';
                                }
                            }
                            ?>
                        </td>
                        <td><?= htmlspecialchars($row['so_dien_thoai'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['dia_chi'] ?? '') ?></td>
                        <td class="text-end">
                            <?php $so_du = (float)($row['so_du'] ?? 0); ?>
                            <span class="<?= $so_du < 0 ? 'text-danger' : 'text-success' ?>">
                                <?= number_format($so_du, 0, ',', '.') ?>
                            </span>
                        </td>
                        <td>
                            <?php $st = (int)($row['trang_thai'] ?? 0); ?>
                            <?php if ($st === 1): ?>
                                <span class="badge bg-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Tạm khóa</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['ngay_tao'] ?? '') ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="?route=admin.workers.edit&id=<?= (int)($row['id'] ?? 0) ?>">Sửa</a>
                            <a class="btn btn-sm btn-outline-secondary ms-1" href="?route=admin.workers.detail&id=<?= (int)($row['id'] ?? 0) ?>">Xem</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
(function(){
    var input = document.getElementById('workerSearchInput');
    var suggest = document.getElementById('workerSuggest');
    if(!input || !suggest) return;

    var workers = <?php echo json_encode(array_values($suggestWorkers ?? []), JSON_UNESCAPED_UNICODE); ?>;

    function escapeHtml(s){
        s = (s || '').toString();
        return s.replace(/[&<>"']/g, function(m){
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]);
        });
    }

    function hide(){ suggest.style.display = 'none'; suggest.innerHTML = ''; }
    function show(html){ suggest.innerHTML = html; suggest.style.display = html ? 'block' : 'none'; }

    function render(q){
        q = (q || '').toLowerCase().trim();
        if(!q) return hide();
        var out = '';
        var shown = 0;
        for(var i=0;i<workers.length;i++){
            var it = workers[i];
            var hay = (it.ho_ten || '') + ' ' + (it.chuyen_mon || '') + ' ' + (it.dia_chi || '');
            if(hay.toLowerCase().indexOf(q) === -1) continue;
            shown++;
            if(shown > 10) break;
            out += '<a class="list-group-item list-group-item-action" style="cursor:pointer;" data-id="'+(it.id||0)+'">'
                + '<div class="fw-semibold">'+escapeHtml(it.ho_ten || '')+'</div>'
                + '<div class="small text-muted">'+escapeHtml(it.chuyen_mon || '')+'</div>'
                + '</a>';
        }
        show(out);
    }

    input.addEventListener('input', function(){ render(input.value); });
    input.addEventListener('focus', function(){ render(input.value); });
    input.addEventListener('blur', function(){ setTimeout(hide, 200); });

    suggest.addEventListener('click', function(e){
        var a = e.target.closest('a[data-id]');
        if(!a) return;
        var id = a.getAttribute('data-id');
        if(!id) return;
        window.location.href = '?route=admin.workers.detail&id=' + encodeURIComponent(id);
    });
})();
</script>

</body>
</html>

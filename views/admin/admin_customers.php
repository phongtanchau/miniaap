<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Khách hàng</title>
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
        <h2 class="mb-0">Khách hàng</h2>

        <div style="min-width: 360px; max-width: 560px; width: 100%;">
            <form class="d-flex gap-2" method="GET" action="">
                <input type="hidden" name="route" value="admin.customers">
                <div class="position-relative w-100">
                    <input
                        type="text"
                        name="q"
                        id="customerSearchInput"
                        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                        class="form-control"
                        placeholder="Tìm nhanh tên / địa chỉ khách"
                        autocomplete="off"
                    >
                    <div
                        id="customerSuggest"
                        class="list-group position-absolute w-100 shadow-sm"
                        style="z-index: 1050; top: 100%; display:none; max-height: 260px; overflow:auto;"
                    ></div>
                </div>
                <button class="btn btn-primary" type="submit">Tìm</button>
                <a class="btn btn-outline-secondary" href="?route=admin.customers">Xóa</a>
            </form>
            <div class="form-text mt-1">Gợi ý: click để lọc theo tên (bạn cũng có thể gõ địa chỉ).</div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-semibold mb-2">Danh sách khách</div>
            <?php if (empty($rows)): ?>
                <div class="alert alert-info mb-0">Không có dữ liệu.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle bg-white mb-0">
                        <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>Họ tên</th>
                            <th style="width: 140px;">SĐT</th>
                            <th>Địa chỉ</th>
                            <th style="width: 170px;" class="text-end">Đã thanh toán</th>
                            <th style="width: 110px;">Trạng thái</th>
                            <th style="width: 170px;">Ngày tạo</th>
                            <th style="width: 140px;" class="text-end">Thao tác</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= (int)($row['id'] ?? 0) ?></td>
                                <td><?= htmlspecialchars($row['ho_ten'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['so_dien_thoai'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['dia_chi'] ?? '') ?></td>
                                <td class="text-end"><?= number_format((int)($row['tong_da_tt'] ?? 0), 0, ',', '.') ?>₫</td>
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
                                    <a class="btn btn-sm btn-outline-primary" href="?route=admin.customers.edit&id=<?= (int)($row['id'] ?? 0) ?>">Sửa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="fw-semibold mb-2">Khách hàng không tốt</div>
            <?php if (empty($badCustomers)): ?>
                <div class="text-muted small">Chưa có khách hàng nào được ghi nhận là không tốt.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered bg-white mb-0 align-middle">
                        <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>Họ tên</th>
                            <th>Địa chỉ</th>
                            <th style="width: 120px;" class="text-end"># Khiếu nại</th>
                            <th>Ghi chú (lần gần nhất)</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($badCustomers as $c): ?>
                            <tr>
                                <td><?= (int)($c['id'] ?? 0) ?></td>
                                <td><?= htmlspecialchars($c['ho_ten'] ?? '') ?></td>
                                <td><?= htmlspecialchars($c['dia_chi'] ?? '') ?></td>
                                <td class="text-end"><?= (int)($c['so_khieu_nai'] ?? 0) ?></td>
                                <td class="small"><?= htmlspecialchars((string)($c['noi_dung_gan_nhat'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function(){
    var input = document.getElementById('customerSearchInput');
    var suggest = document.getElementById('customerSuggest');
    if(!input || !suggest) return;

    var customers = <?php echo json_encode(array_values($suggestCustomers ?? []), JSON_UNESCAPED_UNICODE); ?>;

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
        for(var i=0;i<customers.length;i++){
            var it = customers[i];
            var hay = (it.ho_ten || '') + ' ' + (it.dia_chi || '');
            if(hay.toLowerCase().indexOf(q) === -1) continue;
            shown++;
            if(shown > 10) break;
            out += '<a class="list-group-item list-group-item-action" style="cursor:pointer;" data-value="'+escapeHtml(it.ho_ten || '')+'">'
                + '<div class="fw-semibold">'+escapeHtml(it.ho_ten || '')+'</div>'
                + '<div class="small text-muted">'+escapeHtml(it.dia_chi || '')+'</div>'
                + '</a>';
        }
        show(out);
    }

    input.addEventListener('input', function(){ render(input.value); });
    input.addEventListener('focus', function(){ render(input.value); });
    input.addEventListener('blur', function(){ setTimeout(hide, 200); });

    suggest.addEventListener('click', function(e){
        var a = e.target.closest('a[data-value]');
        if(!a) return;
        var v = a.getAttribute('data-value') || '';
        if(!v) return;
        window.location.href = '?route=admin.customers&q=' + encodeURIComponent(v);
    });
})();
</script>

</body>
</html>


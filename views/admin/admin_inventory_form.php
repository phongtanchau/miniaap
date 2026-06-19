<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Vật tư</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .mo-ta-chip {
            font-size: 0.82rem;
            border-radius: 20px;
            padding: 0.2rem 0.65rem;
            cursor: pointer;
            border: 1px solid #c9ddf5;
            background: #f0f6ff;
            color: #063d8c;
            transition: background 0.15s, border-color 0.15s;
        }
        .mo-ta-chip:hover {
            background: #dce9fb;
            border-color: #9ec0ef;
        }
        .mo-ta-chip.active {
            background: #063d8c;
            border-color: #063d8c;
            color: #fff;
        }
        #vatTuMoTa {
            font-family: ui-monospace, monospace;
            font-size: 0.9rem;
            line-height: 1.55;
            min-height: 160px;
        }
    </style>
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$isEdit = ($mode ?? 'create') === 'edit';
$action = $isEdit ? '?route=admin.inventory.update' : '?route=admin.inventory.save';
$nhomTheJson = json_encode($nhom_the_by_group ?? [], JSON_UNESCAPED_UNICODE);
$moTaValue = trim((string)($mo_ta_form ?? $item['mo_ta'] ?? ''));
?>

<div class="container mt-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0"><?= $isEdit ? 'Sửa vật tư' : 'Thêm vật tư' ?></h2>
        <a href="?route=admin.inventory" class="btn btn-outline-secondary">Quay lại</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?= $action ?>" id="vatTuForm">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= (int)($item['id'] ?? 0) ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Tên vật tư</label>
                        <input class="form-control" name="ten" required maxlength="255" value="<?= $h($item['ten'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label">Đơn vị</label>
                        <input class="form-control" name="don_vi" required maxlength="50" value="<?= $h($item['don_vi'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label">Nhóm</label>
                        <select class="form-select" name="nhom_id" id="vatTuNhomSelect">
                            <option value="">-- Chọn nhóm --</option>
                            <?php foreach (($nhom ?? []) as $n): ?>
                                <option value="<?= (int)$n['id'] ?>" <?= ((int)($item['nhom_id'] ?? 0) === (int)$n['id']) ? 'selected' : '' ?>>
                                    <?= $h($n['ten'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <label class="form-label mb-0 fw-semibold" for="vatTuMoTa">Mô tả</label>
                            <div id="vatTuMoTaChips" class="d-flex flex-wrap gap-1 align-items-center"></div>
                            <span id="vatTuMoTaChipsHint" class="small text-muted">Chọn nhóm để hiện thẻ</span>
                            <a class="small ms-auto" href="?route=admin.inventory.groups" target="_blank">Quản lý thẻ nhóm →</a>
                        </div>
                        <div class="form-text mb-2">
                            Nhấp thẻ cần dùng → dòng <code>ma: giá trị</code> xuất hiện trong ô bên dưới, chỉ nhập phần giá trị. Thẻ không cần thì bỏ qua.
                        </div>
                        <textarea class="form-control" name="mo_ta" id="vatTuMoTa" rows="8" maxlength="8000"
                                  placeholder="wp: 550&#10;hang: JA Solar&#10;ung_dung: Tấm pin mono phù hợp mái nhà"><?= $h($moTaValue) ?></textarea>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label">Giá nhập</label>
                        <input type="number" class="form-control" name="gia_nhap" min="0" step="1" value="<?= (int)($item['gia_nhap'] ?? 0) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Số lượng</label>
                        <input type="number" class="form-control" name="so_luong" min="0" step="1" value="<?= (int)($item['so_luong'] ?? 0) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Ngày nhập</label>
                        <input type="date" class="form-control" name="ngay_nhap" value="<?= $h($item['ngay_nhap'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Nhà cung cấp</label>
                        <input class="form-control" name="nha_cung_cap" maxlength="255" value="<?= $h($item['nha_cung_cap'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Trạng thái</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="trang_thai" name="trang_thai"
                                <?= ((int)($item['trang_thai'] ?? 1) === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="trang_thai">Đang dùng</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
                    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Cập nhật' : 'Thêm mới' ?></button>
                    <a class="btn btn-outline-secondary" href="?route=admin.inventory">Hủy</a>
                    <?php if ($isEdit && !empty($item['id'])): ?>
                        <a class="btn btn-outline-danger ms-auto" href="?route=admin.inventory.delete&amp;id=<?= (int)$item['id'] ?>">Xóa vật tư</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var NHOM_THE = <?= $nhomTheJson ?: '{}' ?>;
    var nhomSelect = document.getElementById('vatTuNhomSelect');
    var moTaTa = document.getElementById('vatTuMoTa');
    var chipsBox = document.getElementById('vatTuMoTaChips');
    var chipsHint = document.getElementById('vatTuMoTaChipsHint');

    function lineHasTag(text, ma) {
        var re = new RegExp('^\\s*' + ma.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*:', 'im');
        return text.split(/\r?\n/).some(function (line) { return re.test(line); });
    }

    function insertMoTaTag(ma) {
        if (!moTaTa) return;
        var prefix = ma + ': ';
        var text = moTaTa.value;
        var lines = text.split(/\r?\n/);
        var re = new RegExp('^\\s*' + ma.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*:', 'i');

        for (var i = 0; i < lines.length; i++) {
            if (re.test(lines[i])) {
                var pos = 0;
                for (var j = 0; j < i; j++) pos += lines[j].length + 1;
                pos += lines[i].indexOf(':') + 2;
                while (pos < text.length && text.charAt(pos) === ' ') pos++;
                moTaTa.focus();
                moTaTa.setSelectionRange(pos, pos);
                updateChipStates();
                return;
            }
        }

        var start = moTaTa.selectionStart;
        var end = moTaTa.selectionEnd;
        var before = text.slice(0, start);
        var after = text.slice(end);
        var insert = (before.length > 0 && !before.endsWith('\n') ? '\n' : '') + prefix;
        moTaTa.value = before + insert + after;
        var newPos = (before + insert).length;
        moTaTa.focus();
        moTaTa.setSelectionRange(newPos, newPos);
        updateChipStates();
    }

    function updateChipStates() {
        if (!chipsBox || !moTaTa) return;
        var text = moTaTa.value;
        chipsBox.querySelectorAll('.mo-ta-chip').forEach(function (btn) {
            var ma = btn.getAttribute('data-ma') || '';
            btn.classList.toggle('active', ma !== '' && lineHasTag(text, ma));
        });
    }

    function renderMoTaChips(tags) {
        if (!chipsBox) return;
        chipsBox.innerHTML = '';
        if (!tags.length) {
            if (chipsHint) {
                chipsHint.classList.remove('d-none');
                chipsHint.textContent = nhomSelect && nhomSelect.value
                    ? 'Nhóm này chưa có thẻ — thêm tại Quản lý nhóm'
                    : 'Chọn nhóm để hiện thẻ';
            }
            return;
        }
        if (chipsHint) chipsHint.classList.add('d-none');

        tags.forEach(function (t) {
            var ma = String(t.ma || '');
            var ten = String(t.ten || ma);
            var dv = String(t.don_vi || '').trim();
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mo-ta-chip';
            btn.setAttribute('data-ma', ma);
            btn.setAttribute('title', 'Chèn dòng ' + ma + ':' + (dv ? ' (gợi ý ' + dv + ')' : ''));
            btn.textContent = '[' + ten + ']';
            btn.addEventListener('click', function () { insertMoTaTag(ma); });
            chipsBox.appendChild(btn);
        });
        updateChipStates();
    }

    function renderFields() {
        var nhomId = String(nhomSelect.value || '');
        var tags = NHOM_THE[nhomId] || NHOM_THE[parseInt(nhomId, 10)] || [];
        renderMoTaChips(tags);
    }

    if (moTaTa) moTaTa.addEventListener('input', updateChipStates);
    if (nhomSelect) {
        nhomSelect.addEventListener('change', renderFields);
        renderFields();
    }
})();
</script>

</body>
</html>

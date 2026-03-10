<?php include 'layout/header.php'; ?>

<h5 class="mb-3">Hoan thanh cong viec</h5>

<form method="POST" action="?route=api.worker.hoan_thanh_submit">

<input type="hidden" name="cong_viec_id" value="<?= intval($cong_viec['id'] ?? 0) ?>">

<!-- ================== 1. VẬT TƯ TỪ KHO ================== -->
<div class="card mb-3">
    <div class="card-header fw-bold">
        1. Vat tu tu kho
    </div>

    <div class="card-body" id="inventoryArea">

        <div class="row g-2 mb-2 inventory-row">
            <div class="col-8">
                <select name="inventory_id[]" class="form-select">
                    <option value="">-- Chon vat tu --</option>
                    <?php if (!empty($inventory)): ?>
                        <?php foreach($inventory as $i): ?>
                            <option value="<?= intval($i['id']) ?>">
                                <?= htmlspecialchars($i['ten']) ?>
                                (con <?= intval($i['so_luong']) ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-4">
                <input type="number"
                       min="1"
                       class="form-control"
                       name="inventory_qty[]"
                       placeholder="SL">
            </div>
        </div>

    </div>

    <div class="card-footer text-center">
        <button type="button"
                class="btn btn-sm btn-primary"
                onclick="addInventoryRow()">
            + Them vat tu
        </button>
    </div>
</div>

<!-- ================== 2. VẬT TƯ MUA NGOÀI ================== -->
<div class="card mb-3">
    <div class="card-header fw-bold toggle-header"
         data-target="externalArea"
         style="cursor:pointer;">
        2. Vat tu mua ngoai
    </div>

    <div class="card-body d-none" id="externalArea">

        <div id="externalWrap">
            <div class="row g-2 mb-2 external-row">
                <div class="col-6">
                    <input name="ext_name[]"
                           class="form-control"
                           placeholder="Ten vat tu">
                </div>
                <div class="col-3">
                    <input type="number"
                           min="1"
                           name="ext_qty[]"
                           class="form-control"
                           placeholder="SL">
                </div>
                <div class="col-3">
                    <input type="number"
                           min="0"
                           name="ext_price[]"
                           class="form-control"
                           placeholder="Gia">
                </div>
            </div>
        </div>

        <button type="button"
                class="btn btn-sm btn-secondary"
                onclick="addExternalRow()">
            + Them vat tu ngoai
        </button>
    </div>
</div>

<!-- ================== 3. CÔNG VIỆC PHÁT SINH ================== -->
<div class="card mb-3">
    <div class="card-header fw-bold toggle-header"
         data-target="extraArea"
         style="cursor:pointer;">
        3. Cong viec phat sinh
    </div>

    <div class="card-body d-none" id="extraArea">
        <?php if (!empty($bang_gia) && $bang_gia->num_rows > 0): ?>
            <?php while($e = $bang_gia->fetch_assoc()): ?>
                <div class="form-check mb-2">
                    <input class="form-check-input"
                           type="checkbox"
                           name="extra_services[]"
                           value="<?= intval($e['id']) ?>"
                           id="ex<?= intval($e['id']) ?>">

                    <label class="form-check-label"
                           for="ex<?= intval($e['id']) ?>">
                        <?= htmlspecialchars($e['ten_cong_viec']) ?>
                        (<?= number_format($e['don_gia']) ?>₫)
                    </label>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-muted small">
                Khong co cong viec phat sinh
            </div>
        <?php endif; ?>
    </div>
</div>

<button class="btn btn-success w-100">
    Tao hoa don
</button>

</form>

<script>

// Thêm dòng vật tư từ kho
function addInventoryRow() {
    let template = document.querySelector(".inventory-row");
    let clone = template.cloneNode(true);

    clone.querySelectorAll("input").forEach(input => input.value = "");
    clone.querySelectorAll("select").forEach(select => select.selectedIndex = 0);

    document.getElementById("inventoryArea").appendChild(clone);
}

// Thêm dòng vật tư ngoài
function addExternalRow() {
    let template = document.querySelector(".external-row");
    let clone = template.cloneNode(true);

    clone.querySelectorAll("input").forEach(input => input.value = "");

    document.getElementById("externalWrap").appendChild(clone);
}

// Toggle collapse
document.querySelectorAll(".toggle-header").forEach(el => {
    el.addEventListener("click", function () {
        let target = document.getElementById(this.dataset.target);
        target.classList.toggle("d-none");
    });
});

</script>

<?php include 'layout/footer.php'; ?>
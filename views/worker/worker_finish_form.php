<?php include __DIR__.'/../layout/header.php'; ?>

<div class="container mt-3">

<?php if (!empty($_GET['err']) && $_GET['err'] === 'vt_thieu'): ?>
<div class="alert alert-danger">
    Không đủ số lượng vật tư mang theo trong túi thợ. Vui lòng giảm số lượng hoặc xin cấp thêm từ kho.
</div>
<?php endif; ?>

<div class="mb-3 d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Hoàn thành công việc</h5>
    <a href="?route=worker.jobs" class="btn btn-outline-secondary btn-sm">Quay lại danh sách</a>
</div>

<form method="POST" action="?route=worker.finishSave" enctype="multipart/form-data">

<input type="hidden" name="cong_viec_id" value="<?= intval($job['id'] ?? 0) ?>">

<!-- Chụp hình hoàn thành -->
<div class="card mb-3">
    <div class="card-header fw-bold">Chụp hình sau khi làm xong</div>
    <div class="card-body">
        <input type="file" name="hinh_hoan_thanh" class="form-control" accept="image/*" capture="environment">
        <small class="text-muted">Tùy chọn. Chụp hiện trạng sau khi sửa để báo cáo.</small>
    </div>
</div>

<!-- ================== 1. VẬT TƯ TỪ KHO ================== -->

<div class="card mb-3">

<div class="card-header fw-bold">
1. Vật tư thợ mang theo
</div>

<div class="card-body" id="inventoryArea">

<div class="row g-2 mb-2 inventory-row">

<div class="col-8">

<select name="vat_tu_id[]" class="form-select">

<option value="">-- Chọn vật tư --</option>

<?php foreach($vat_tu as $i): ?>

<option value="<?= intval($i['vat_tu_id']) ?>">

<?= htmlspecialchars($i['ten']) ?>

(còn <?= intval($i['so_luong']) ?>)

</option>

<?php endforeach; ?>

</select>

</div>

<div class="col-4">

<input type="number"
min="1"
class="form-control"
name="vat_tu_qty[]"
placeholder="SL">

</div>

</div>

</div>

<div class="card-footer">

<button type="button"
class="btn btn-secondary btn-sm"
id="btnAddInventory">
+ Thêm vật tư
</button>

</div>

</div>


<!-- ================== 2. VẬT TƯ MUA NGOÀI ================== -->

<div class="card mb-3">

<div class="card-header fw-bold toggle-header"
data-target="externalArea"
style="cursor:pointer">

2. Vật tư mua ngoài

</div>

<div class="card-body d-none" id="externalArea">

<div id="externalWrap">

<div class="row g-2 mb-2 external-row">

<div class="col-6">

<input name="ext_name[]"
class="form-control"
placeholder="Tên vật tư">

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
placeholder="Giá">

</div>

</div>

</div>

<button type="button"
class="btn btn-secondary btn-sm"
id="btnAddExternal">
+ Thêm vật tư ngoài
</button>

</div>

</div>


<!-- ================== 3. CÔNG VIỆC PHÁT SINH ================== -->

<div class="card mb-3">

<div class="card-header fw-bold toggle-header"
data-target="extraArea"
style="cursor:pointer">

3. Công việc phát sinh

</div>

<div class="card-body d-none" id="extraArea">

<?php foreach($bang_gia as $e): ?>

<div class="form-check mb-2">

<input class="form-check-input"
type="checkbox"
name="phat_sinh[]"
value="<?= intval($e['id']) ?>"
id="ex<?= intval($e['id']) ?>">

<label class="form-check-label"
for="ex<?= intval($e['id']) ?>">

<?= htmlspecialchars($e['ten_cong_viec']) ?>

(<?= number_format($e['don_gia']) ?>₫)

</label>

</div>

<?php endforeach; ?>

</div>

</div>

<?php if (!empty($chi_tiet_cong_viec)): ?>
<!-- Công việc khách đã chọn – báo cáo số lượng thực tế -->
<div class="card mb-3">
    <div class="card-header fw-bold">Công việc đã chọn – Số lượng thực tế</div>
    <div class="card-body">
        <?php foreach ($chi_tiet_cong_viec as $cct): ?>
        <div class="row align-items-center mb-2">
            <div class="col">
                <?= htmlspecialchars($cct['ten_cong_viec']) ?>
                <?php if (!empty($cct['trong_goi'])): ?>
                    <span class="badge bg-info">Trọn gói</span>
                <?php endif; ?>
            </div>
            <div class="col-auto">
                <label class="small text-muted">SL:</label>
                <input type="number" name="so_luong_ct_<?= (int)$cct['id'] ?>" class="form-control form-control-sm d-inline-block" style="width:70px" min="1" value="<?= (int)($cct['so_luong'] ?? 1) ?>">
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
<!-- Số lượng công việc chính (đơn cũ) -->
<div class="card mb-3">
    <div class="card-header fw-bold">Số lượng công việc chính</div>
    <div class="card-body">
        <input type="number" name="so_luong" class="form-control" min="1" value="<?= (int)($job['so_luong'] ?? 1) ?>" placeholder="1">
        <?php if (!empty($tien_cong_chinh) && ($tien_cong_chinh['don_vi'] ?? '') === 'cai'): ?>
        <small class="text-muted">Tính theo số lượng (vd: số bóng đèn). Hệ thống tự tính tiền công từ bảng giá.</small>
        <?php else: ?>
        <small class="text-muted">Mặc định 1. Hệ thống tự tính tiền công theo loại việc (bảng giá).</small>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<button class="btn btn-success w-100">

💰 Tạo hóa đơn

</button>

</form>

</div>


<script>

console.log("worker finish form loaded");

function addInventoryRow(){

let template = document.querySelector(".inventory-row");
if(!template) return;

let clone = template.cloneNode(true);

clone.querySelectorAll("input").forEach(i => i.value = "");
clone.querySelectorAll("select").forEach(s => s.selectedIndex = 0);

document.getElementById("inventoryArea").appendChild(clone);

}

function addExternalRow(){

let template = document.querySelector(".external-row");
if(!template) return;

let clone = template.cloneNode(true);

clone.querySelectorAll("input").forEach(i => i.value = "");

document.getElementById("externalWrap").appendChild(clone);

}

document.addEventListener("DOMContentLoaded", function(){

console.log("DOM ready");


// nút thêm vật tư kho
let btnInv = document.getElementById("btnAddInventory");
if(btnInv){
btnInv.addEventListener("click", addInventoryRow);
}


// nút thêm vật tư ngoài
let btnExt = document.getElementById("btnAddExternal");
if(btnExt){
btnExt.addEventListener("click", addExternalRow);
}


// toggle mở section
document.querySelectorAll(".toggle-header").forEach(el => {

el.addEventListener("click", function(){

let target = document.getElementById(this.dataset.target);

if(target){
target.classList.toggle("d-none");
}

})

})

})

</script>


<?php include __DIR__.'/../layout/footer.php'; ?>
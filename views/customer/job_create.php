<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Goi tho</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 16px;
        }
        h5 {
            font-size: 1.1rem;
            font-weight: 600;
        }
        .form-label {
            font-size: 0.95rem;
            font-weight: 500;
        }
        .form-control,
        .form-select,
        .btn {
            font-size: 0.95rem;
        }
        small.text-muted,
        small.text-danger {
            font-size: 0.8rem;
        }
        textarea.form-control::placeholder {
            font-size: 0.875rem;
        }
        .form-label.nho {
            font-size: 0.875rem;
        }
    </style>
</head>
<body class="bg-light">

<div class="container py-4">

    <div class="mb-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Bạn cần làm việc gì?</h5>
        <a href="?route=customer.jobs" class="btn btn-outline-secondary btn-sm">Đơn của tôi</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            <form id="form_goi_tho" method="POST" action="?route=job.store" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label">Tên công việc</label>
                    <input type="text" name="tieu_de" id="tieu_de" class="form-control" maxlength="255" required>
                    <small id="err_tieu_de" class="text-danger d-none">Vui long nhap tieu de cong viec.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Danh mục công việc</label>
                    <select name="danh_muc_id" id="danh_muc_id" class="form-select" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($danh_muc as $dm): ?>
                            <option value="<?= (int)$dm['id'] ?>">
                                <?= htmlspecialchars($dm['ten'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 d-none" id="box_cong_viec_cu_the">
                    <label class="form-label">Chọn công việc cụ thể (ít nhất 1)</label>
                    <small class="text-muted d-block mb-2">Tick chọn việc, tick "Trọn gói" nếu cần bao vật tư, nhập số lượng.</small>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:2.5rem">Chọn</th>
                                    <th>Công việc – Đơn giá</th>
                                    <th style="width:7rem">Trọn gói</th>
                                    <th style="width:6rem">Số lượng</th>
                                </tr>
                            </thead>
                            <tbody id="list_cong_viec_cu_the"></tbody>
                        </table>
                    </div>
                    <small id="err_job_id" class="text-danger d-none">Vui lòng chọn ít nhất một công việc.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mô tả yêu cầu</label>
                    <textarea name="mo_ta" class="form-control" rows="4" maxlength="2000" placeholder="Mô tả cụ thể yêu cầu của bạn..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Chụp hình chỗ cần làm</label>
                    <input type="file" name="hinh_anh" class="form-control" accept="image/*" capture="environment">
                </div>

                <div class="mb-2">
                    <label class="form-label nho d-block">Bạn cần làm ở đâu?</label>

                    <div class="form-check">
                        <input class="form-check-input" type="radio"
                            name="che_do_dia_chi" id="che_do_nhap"
                            value="nhap" checked
                            onclick="chonCheDoDiaChi('nhap')">
                        <label class="form-check-label" for="che_do_nhap">
                            Nhập địa chỉ
                        </label>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="radio"
                            name="che_do_dia_chi" id="che_do_dinh_vi"
                            value="dinh_vi"
                            onclick="chonCheDoDiaChi('dinh_vi')">
                        <label class="form-check-label" for="che_do_dinh_vi">
                            Định vị trên bản đồ
                        </label>
                    </div>
                </div>

                <div class="mb-3" id="nhap_dia_chi_group">
                    <input type="text" name="dia_chi" id="dia_chi"
                        class="form-control" maxlength="255" required>
                </div>

                <div class="mb-3 d-none" id="dinh_vi_group">
                    <button type="button" class="btn btn-outline-primary w-100 mb-2"
                            onclick="layViTri()">
                        Lấy vị trí hiện tại
                    </button>
                    <div id="vi_tri_trang_thai" class="small text-muted"></div>
                </div>

                <input type="hidden" name="vi_do" id="vi_do">
                <input type="hidden" name="kinh_do" id="kinh_do">

                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Chọn ngày làm</label>
                        <input type="date" name="ngay_hen" class="form-control">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Chọn giờ làm</label>
                        <input type="time" name="gio_hen" class="form-control">
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        Xác nhận gọi thợ
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>

<script>
var bangGiaTheoDanhMuc = <?= json_encode($bang_gia_theo_danh_muc ?? []) ?>;

function hienListCongViecCuThe() {
    var dmId = document.getElementById('danh_muc_id').value;
    var box = document.getElementById('box_cong_viec_cu_the');
    var list = document.getElementById('list_cong_viec_cu_the');
    list.innerHTML = '';
    if (!dmId || !bangGiaTheoDanhMuc[dmId]) {
        box.classList.add('d-none');
        return;
    }
    box.classList.remove('d-none');
    var arr = bangGiaTheoDanhMuc[dmId];
    for (var i = 0; i < arr.length; i++) {
        var bg = arr[i];
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td class="text-center">' +
            '<input type="checkbox" class="form-check-input chon-cv" name="job_id[]" value="' + bg.id + '" id="j' + bg.id + '">' +
            '</td>' +
            '<td><label class="form-check-label mb-0" for="j' + bg.id + '">' +
            '<strong>' + (bg.ten_cong_viec || '') + '</strong> – ' + (parseInt(bg.don_gia, 10).toLocaleString('vi-VN')) + '₫' +
            '</label></td>' +
            '<td class="text-center">' +
            '<input type="checkbox" class="form-check-input" name="trong_goi_' + bg.id + '" value="1" id="tg' + bg.id + '">' +
            ' <label class="form-check-label small" for="tg' + bg.id + '">Trọn gói</label>' +
            '</td>' +
            '<td>' +
            '<input type="number" class="form-control form-control-sm so-luong-cv" name="so_luong_' + bg.id + '" id="sl' + bg.id + '" min="1" value="1" style="width:4.5rem">' +
            '</td>';
        list.appendChild(tr);
    }
}

document.getElementById('danh_muc_id').addEventListener('change', hienListCongViecCuThe);
document.addEventListener('DOMContentLoaded', function() {
    hienListCongViecCuThe();
});

function anLoi(id) {
    var el = document.getElementById(id);
    if (el) {
        el.classList.add('d-none');
    }
}

function hienLoi(id, msg) {
    var el = document.getElementById(id);
    if (el) {
        if (msg) {
            el.textContent = msg;
        }
        el.classList.remove('d-none');
    }
}

function chonCheDoDiaChi(che_do) {
    var nhapGroup = document.getElementById('nhap_dia_chi_group');
    var dinhViGroup = document.getElementById('dinh_vi_group');
    var inputDiaChi = document.getElementById('dia_chi');

    if (che_do === 'nhap') {
        nhapGroup.classList.remove('d-none');
        dinhViGroup.classList.add('d-none');
        inputDiaChi.required = true;
    } else {
        nhapGroup.classList.add('d-none');
        dinhViGroup.classList.remove('d-none');
        inputDiaChi.required = false;
    }
    anLoi('err_dia_chi');
}

function layViTri() {
    var trangThai = document.getElementById('vi_tri_trang_thai');
    function setStatus(txt) {
        if (trangThai) trangThai.textContent = txt;
    }

    if (!navigator.geolocation) {
        setStatus('Trình duyệt không hỗ trợ định vị.');
        return;
    }

    setStatus('Đang lấy vị trí...');

    navigator.geolocation.getCurrentPosition(function (pos) {
        var lat = pos.coords.latitude;
        var lng = pos.coords.longitude;

        document.getElementById('vi_do').value = lat;
        document.getElementById('kinh_do').value = lng;

        setStatus('Đã lấy vị trí: ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + '. Có thể nhập thêm địa chỉ văn bản bên trên nếu cần.');
    }, function (err) {
        var msg = 'Không lấy được vị trí. ';
        if (err.code === 1) msg += 'Bạn chưa cho phép truy cập vị trí.';
        else if (err.code === 2) msg += 'Vị trí tạm thời không xác định được.';
        else if (err.code === 3) msg += 'Hết thời gian chờ.';
        else msg += err.message || '';
        setStatus(msg);
    }, { timeout: 15000, maximumAge: 60000 });
}

document.getElementById('form_goi_tho').addEventListener('submit', function (e) {
    var hopLe = true;

    anLoi('err_tieu_de');
    anLoi('err_dia_chi');
    anLoi('err_job_id');

    var tieuDe = document.getElementById('tieu_de').value.trim();
    var danhMuc = document.getElementById('danh_muc_id').value;
    var cheDo = document.querySelector('input[name="che_do_dia_chi"]:checked').value;
    var diaChi = document.getElementById('dia_chi').value.trim();
    var viDo = document.getElementById('vi_do').value.trim();
    var kinhDo = document.getElementById('kinh_do').value.trim();
    var soLuongChon = document.querySelectorAll('input.chon-cv:checked').length;

    if (!tieuDe) {
        hienLoi('err_tieu_de');
        hopLe = false;
    }

    if (!danhMuc) {
        alert('Vui lòng chọn danh mục công việc.');
        hopLe = false;
    }

    if (soLuongChon === 0) {
        hienLoi('err_job_id');
        hopLe = false;
    }

    if (cheDo === 'nhap') {
        if (!diaChi) {
            hienLoi('err_dia_chi');
            hopLe = false;
        }
    } else {
        if (!viDo || !kinhDo) {
            hienLoi('err_dia_chi', 'Vui lòng bấm nút "Định vị trên bản đồ" trước khi xác nhận.');
            hopLe = false;
        }
    }

    if (!hopLe) {
        e.preventDefault();
    }
});
</script>

</body>
</html>

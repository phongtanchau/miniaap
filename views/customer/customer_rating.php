<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

    <div class="mb-3">
        <h5 class="mb-1">Đánh giá thợ</h5>
        <small class="text-muted">Giúp chúng tôi nâng cao chất lượng dịch vụ.</small>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-bold mb-1">
                <?= htmlspecialchars($job['tieu_de'] ?? '') ?>
            </div>
            <div class="small text-muted mb-1">
                <?= htmlspecialchars($job['ten_danh_muc'] ?? '') ?> ·
                <?= htmlspecialchars($job['dia_chi'] ?? '') ?>
            </div>
            <?php if (!empty($job['ten_tho'])): ?>
                <div class="small">
                    Thợ phụ trách:
                    <strong><?= htmlspecialchars($job['ten_tho']) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $da_danh_gia = !empty($rating);
    // Chưa đánh giá: mặc định 0 sao (không màu). Đã đánh giá: hiển thị số sao đã chọn.
    $so_sao_hien_tai = $da_danh_gia ? (int)($rating['so_sao'] ?? 0) : 0;
    $noi_dung_hien_tai = $da_danh_gia ? (string)($rating['noi_dung'] ?? '') : '';
    $co_the_danh_gia = isset($co_the_danh_gia) ? (bool)$co_the_danh_gia : true;
    ?>

    <div class="card mb-3">
        <div class="card-body">
            <?php if ($da_danh_gia): ?>
                <div class="alert alert-success py-2 small">
                    Bạn đã đánh giá công việc này. Có thể chỉnh sửa lại nếu cần.
                </div>
            <?php endif; ?>

            <form method="POST" action="?route=customer.rate.save">
                <input type="hidden" name="cong_viec_id" value="<?= (int)$job['id'] ?>">

                <div class="mb-3">
                    <label class="form-label d-block">Mức độ hài lòng</label>

                    <input type="hidden" name="so_sao" id="so_sao" value="<?= (int)$so_sao_hien_tai ?>">

                    <div class="d-flex gap-1 align-items-center">
                        <?php for ($i = 1; $i <= 5; $i++): 
                            $active = $i <= $so_sao_hien_tai;
                        ?>
                            <button
                                type="button"
                                class="btn btn-sm px-2 star-btn <?= $active ? 'btn-warning text-white' : 'btn-outline-secondary' ?>"
                                data-value="<?= $i ?>"
                                <?= !$co_the_danh_gia ? 'disabled' : '' ?>
                            >
                                ★
                            </button>
                        <?php endfor; ?>
                    </div>
                    <small class="text-muted d-block mt-1" id="star_hint">
                        1 sao: Rất không hài lòng · 5 sao: Rất hài lòng
                    </small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nhận xét (hiển thị cho khách khác)</label>
                    <textarea
                        name="noi_dung"
                        class="form-control"
                        rows="4"
                        maxlength="2000"
                        placeholder="Mô tả điều bạn hài lòng hoặc chưa hài lòng (thời gian, thái độ, chất lượng, phát sinh...)."
                    ><?= htmlspecialchars($noi_dung_hien_tai) ?></textarea>
                    <small class="text-muted">
                        Nhận xét này sẽ được dùng để các khách khác tham khảo khi chọn thợ. Nếu có vấn đề nghiêm trọng, vui lòng gửi thêm khiếu nại ở màn hình riêng.
                    </small>
                </div>

                <div class="d-grid gap-2">
                    <?php if ($co_the_danh_gia): ?>
                        <button type="submit" class="btn btn-primary">
                            Lưu đánh giá
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" disabled>
                            Hết hạn chỉnh sửa đánh giá
                        </button>
                    <?php endif; ?>
                    <a href="?route=customer.jobs" class="btn btn-outline-secondary">
                        Quay lại danh sách yêu cầu
                    </a>
                </div>
            </form>
        </div>
    </div>

</div>


<script>
(function() {
    var canRate = <?= $co_the_danh_gia ? 'true' : 'false' ?>;
    if (!canRate) return;

    var hiddenInput = document.getElementById('so_sao');
    var buttons = document.querySelectorAll('.star-btn');
    var hint = document.getElementById('star_hint');

    var messages = {
        1: '1 sao: Rất không hài lòng',
        2: '2 sao: Không hài lòng',
        3: '3 sao: Bình thường',
        4: '4 sao: Hài lòng',
        5: '5 sao: Rất hài lòng'
    };

    function setRating(val) {
        var v = parseInt(val, 10);
        if (isNaN(v) || v < 0) v = 0;
        if (v > 5) v = 5;
        hiddenInput.value = v;
        buttons.forEach(function(btn) {
            var starVal = parseInt(btn.getAttribute('data-value'), 10);
            if (v > 0 && starVal <= v) {
                btn.classList.add('btn-warning', 'text-white');
                btn.classList.remove('btn-outline-secondary');
            } else {
                btn.classList.remove('btn-warning', 'text-white');
                btn.classList.add('btn-outline-secondary');
            }
        });
        if (hint) {
            hint.textContent = v > 0 ? messages[v] : '1 sao: Rất không hài lòng · 5 sao: Rất hài lòng';
        }
    }

    buttons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var v = this.getAttribute('data-value');
            setRating(v);
        });
    });

    // Chưa đánh giá: 0 sao (không màu). Đã đánh giá: hiển thị số sao đã lưu.
    setRating(<?= (int)$so_sao_hien_tai ?>);

    // Không cho gửi form nếu chưa chọn sao
    var form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            var v = parseInt(hiddenInput.value, 10);
            if (!v || v < 1) {
                e.preventDefault();
                alert('Vui lòng chọn mức độ hài lòng (số sao).');
                return false;
            }
        });
    }
})();
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>


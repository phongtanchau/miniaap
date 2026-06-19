<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

    <div class="mb-3">
        <h5 class="mb-1">Khiếu nại / phản hồi chi tiết</h5>
        <small class="text-muted">Thông tin sẽ được gửi tới bộ phận hỗ trợ để xem xét.</small>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-bold mb-1">
                <?= htmlspecialchars($job['tieu_de'] ?? '') ?>
            </div>
            <div class="small text-muted mb-1">
                <?= htmlspecialchars($job['ten_danh_muc'] ?? '') ?>
                <?php if (!empty($job['dia_chi'])): ?>
                    · <?= htmlspecialchars($job['dia_chi']) ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($job['ten_tho'])): ?>
                <div class="small">
                    Thợ thực hiện: <strong><?= htmlspecialchars($job['ten_tho']) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    // Khiếu nại được lưu riêng trong bảng khieu_nai, không lẫn với nhận xét đánh giá
    $noi_dung_hien_tai = isset($complaint) && $complaint
        ? (string)($complaint['noi_dung'] ?? '')
        : '';
    ?>

    <div class="card mb-3">
        <div class="card-body">
            <form method="POST" action="?route=customer.complaint.save">
                <input type="hidden" name="cong_viec_id" value="<?= (int)$job['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">Nội dung khiếu nại</label>
                    <textarea
                        name="noi_dung"
                        class="form-control"
                        rows="5"
                        maxlength="3000"
                        placeholder="Mô tả rõ vấn đề bạn gặp phải: thời gian, địa điểm, nội dung công việc, cách xử lý của thợ, thiệt hại (nếu có)..."
                    ><?= htmlspecialchars($noi_dung_hien_tai) ?></textarea>
                    <small class="text-muted">
                        Nội dung này chỉ hiển thị cho bộ phận hỗ trợ, không hiện cho các khách khác. Vui lòng không chia sẻ thông tin nhạy cảm (mật khẩu, mã OTP...).
                    </small>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-danger">
                        Gửi khiếu nại
                    </button>
                    <a href="?route=customer.jobs" class="btn btn-outline-secondary">
                        Quay lại danh sách yêu cầu
                    </a>
                </div>
            </form>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>


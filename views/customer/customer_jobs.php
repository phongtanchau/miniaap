<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

    <div class="mb-3 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">Yêu cầu của tôi</h5>
            <small class="text-muted">Theo dõi các lần gọi thợ gần đây.</small>
        </div>
        <div class="d-flex flex-column text-end">
            <a href="?route=customer.create" class="btn btn-primary btn-sm mb-1">Gọi thợ</a>
            <a href="?route=customer.reviews" class="btn btn-outline-secondary btn-sm">
                Đánh giá của tôi
            </a>
        </div>
    </div>

<?php if (empty($jobs)): ?>
    <div class="alert alert-info">Bạn chưa có yêu cầu nào.</div>
<?php else: ?>
    <?php
    // Nhóm lại thành 3 cụm: Đang thực hiện, Đã hoàn thành, Đã hủy
    $groups = [
        'active'   => [],
        'done'     => [],
        'canceled' => [],
    ];

    foreach ($jobs as $row) {
        $st = $row['trang_thai'] ?? '';
        if (in_array($st, ['MOI','DA_GIAO','DANG_DI_CHUYEN','DANG_LAM','BAO_CAO','CHO_THANH_TOAN'], true)) {
            $groups['active'][] = $row;
        } elseif ($st === 'HOAN_TAT') {
            $groups['done'][] = $row;
        } elseif ($st === 'HUY') {
            $groups['canceled'][] = $row;
        }
    }

    $statusLabel = [
        'MOI'             => 'Mới',
        'DA_GIAO'         => 'Đã giao thợ',
        'DANG_DI_CHUYEN'  => 'Thợ đang đến',
        'DANG_LAM'        => 'Đang làm',
        'BAO_CAO'         => 'Báo cáo',
        'CHO_THANH_TOAN'  => 'Chờ thanh toán',
        'HOAN_TAT'        => 'Hoàn thành',
        'HUY'             => 'Đã hủy',
    ];

    $statusClass = [
        'MOI'             => 'bg-secondary',
        'DA_GIAO'         => 'bg-info',
        'DANG_DI_CHUYEN'  => 'bg-info',
        'DANG_LAM'        => 'bg-primary',
        'BAO_CAO'         => 'bg-warning text-dark',
        'CHO_THANH_TOAN'  => 'bg-warning text-dark',
        'HOAN_TAT'        => 'bg-success',
        'HUY'             => 'bg-dark',
    ];

    $groupTitles = [
        'active'   => 'Đang thực hiện',
        'done'     => 'Đã hoàn thành',
        'canceled' => 'Đã hủy',
    ];

    foreach ($groups as $groupKey => $items):
        if (empty($items)) continue;
    ?>

    <h6 class="mt-3 mb-2 text-uppercase small text-muted">
        <?= htmlspecialchars($groupTitles[$groupKey] ?? '') ?>
    </h6>

    <?php foreach ($items as $row): 
        $st = $row['trang_thai'] ?? '';
        $statusText = $statusLabel[$st] ?? 'Không rõ';
        $badgeClass = $statusClass[$st] ?? 'bg-secondary';
        $sao = (float)($row['so_sao_tb'] ?? 0);
        $so_sao_cua_toi = isset($row['so_sao_cua_toi']) ? (int)$row['so_sao_cua_toi'] : 0;
        $thoStatus = ($row['trang_thai_tho'] ?? '') === 'Dang ban' ? 'Đang bận' : 'Rảnh';

        $co_the_danh_gia = false;
        $het_han_danh_gia = false;
        if (in_array($st, ['CHO_THANH_TOAN','HOAN_TAT'], true)) {
            $ref = !empty($row['hoan_thanh_luc']) ? $row['hoan_thanh_luc'] : ($row['ngay_tao'] ?? null);
            if ($ref) {
                $ht = new DateTime($ref);
                $now = new DateTime();
                $diffDays = (int)$now->diff($ht)->days;
                if ($so_sao_cua_toi <= 0) {
                    if ($diffDays <= 15) {
                        $co_the_danh_gia = true;
                    } else {
                        $het_han_danh_gia = true;
                    }
                }
            }
        }
        $is_active_group   = ($groupKey === 'active');
        $is_done_group     = ($groupKey === 'done');
        $is_canceled_group = ($groupKey === 'canceled');
    ?>
    <div class="card mb-2 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div class="me-2">
                    <div class="fw-bold"><?= htmlspecialchars($row['tieu_de']) ?></div>
                    <div class="small text-muted">
                        <?= htmlspecialchars($row['ten_danh_muc']) ?>
                        <?php if (!empty($row['dia_chi'])): ?>
                            · <?= htmlspecialchars($row['dia_chi']) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="badge <?= $badgeClass ?> rounded-pill">
                    <?= htmlspecialchars($statusText) ?>
                </span>
            </div>

            <?php if (!empty($row['ten_tho'])): ?>
            <div class="mt-3 pt-3 border-top">
                <div class="small fw-bold mb-1">Thợ phụ trách: <?= htmlspecialchars($row['ten_tho']) ?></div>
                <div class="d-flex align-items-center small text-muted">
                    <span class="me-2">
                        <?php
                        $fullStars = max(0, min(5, (int)round($sao)));
                        echo str_repeat('★', $fullStars) . str_repeat('☆', 5 - $fullStars);
                        ?>
                        <span class="ms-1">(<?= number_format($sao, 1) ?>)</span>
                    </span>
                    <?php if (!$is_done_group && !$is_canceled_group): ?>
                        <span class="ms-2">· Trạng thái: <?= htmlspecialchars($thoStatus) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($so_sao_cua_toi > 0): ?>
                    <div class="small mt-1">
                        Bạn đã đánh giá:
                        <span class="text-warning">
                            <?= str_repeat('★', max(1, min(5, $so_sao_cua_toi))) ?>
                        </span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($row['sdt_tho'])): ?>
                <div class="small">SĐT: <?= htmlspecialchars($row['sdt_tho']) ?></div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="mt-3 pt-3 border-top small text-muted">Chưa có thợ nhận việc.</div>
            <?php endif; ?>

            <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-2">
                <?php
                // 1. Đang thực hiện: từ Mới đến Chờ thanh toán
                if ($is_active_group):
                    // Đơn đã làm xong, chờ thanh toán: chỉ hiển thị hóa đơn thật, ẩn hóa đơn dự kiến
                    if (!empty($row['hoa_don_id']) && $st === 'CHO_THANH_TOAN'): ?>
                        <a href="?route=invoice.show&id=<?= (int)$row['hoa_don_id'] ?>" class="btn btn-outline-primary btn-sm">
                            Xem hóa đơn
                        </a>
                        <?php if (!empty($row['hoa_don_da_thanh_toan'])): ?>
                            <span class="badge bg-success align-self-center">Đã thanh toán</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="?route=customer.bill&id=<?= (int)$row['id'] ?>" class="btn btn-outline-secondary btn-sm">
                            Hóa đơn dự kiến
                        </a>
                    <?php endif; ?>

                    <?php
                    // Nút hủy: chỉ cho phép khi chưa ở trạng thái chờ thanh toán
                    if ($st !== 'CHO_THANH_TOAN'): ?>
                        <a href="?route=customer.cancel&id=<?= (int)$row['id'] ?>" class="btn btn-outline-danger btn-sm">
                            Hủy yêu cầu
                        </a>
                    <?php endif; ?>

                <?php
                // 2. Đã hoàn thành: tóm tắt + đánh giá + khiếu nại
                elseif ($is_done_group):
                    if (!empty($row['hoa_don_id'])): ?>
                        <a href="?route=invoice.show&id=<?= (int)$row['hoa_don_id'] ?>" class="btn btn-outline-primary btn-sm">
                            Xem hóa đơn
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($row['ten_tho'])): ?>
                        <?php if ($co_the_danh_gia): ?>
                            <a href="?route=customer.rate&id=<?= (int)$row['id'] ?>" class="btn btn-warning btn-sm text-white">
                                Đánh giá
                            </a>
                        <?php elseif ($so_sao_cua_toi > 0): ?>
                            <a href="?route=customer.rate&id=<?= (int)$row['id'] ?>" class="btn btn-outline-warning btn-sm">
                                Đánh giá lại
                            </a>
                            <a href="?route=customer.complaint&id=<?= (int)$row['id'] ?>" class="btn btn-outline-danger btn-sm">
                                Khiếu nại
                            </a>
                        <?php elseif ($het_han_danh_gia): ?>
                            <span class="badge bg-light text-muted align-self-center">
                                Hết hạn đánh giá
                            </span>
                        <?php endif; ?>
                    <?php endif;

                // 3. Đã hủy: tóm tắt + nút làm lại
                elseif ($is_canceled_group): ?>
                    <a href="?route=customer.create&from_job=<?= (int)$row['id'] ?>" class="btn btn-outline-primary btn-sm">
                        Làm lại yêu cầu này
                    </a>
                <?php
                endif;
                ?>
            </div>
        </div>
    </div>
    <?php endforeach; // items ?>
    <?php endforeach; // groups ?>
<?php endif; ?>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>

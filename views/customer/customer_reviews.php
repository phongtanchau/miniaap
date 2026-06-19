<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-3">

    <div class="mb-3">
        <h5 class="mb-1">Đánh giá của tôi</h5>
        <small class="text-muted">Danh sách các công việc đã có thợ và đủ điều kiện đánh giá.</small>
    </div>

    <ul class="nav nav-pills mb-3" id="reviewTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-pending" data-bs-toggle="pill"
                    data-bs-target="#pane-pending" type="button" role="tab">
                Chưa đánh giá
                <span class="badge bg-light text-dark ms-1"><?= count($chua_danh_gia ?? []) ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-done" data-bs-toggle="pill"
                    data-bs-target="#pane-done" type="button" role="tab">
                Đã đánh giá
                <span class="badge bg-light text-dark ms-1"><?= count($da_danh_gia ?? []) ?></span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="reviewTabsContent">

        <div class="tab-pane fade show active" id="pane-pending" role="tabpanel">
            <?php if (empty($chua_danh_gia)): ?>
                <div class="alert alert-success small">
                    Bạn đã đánh giá tất cả các công việc đủ điều kiện.
                </div>
            <?php else: ?>
                <?php foreach ($chua_danh_gia as $row):
                    $sao_tb = (float)($row['so_sao_tb'] ?? 0);
                ?>
                    <div class="card mb-2 shadow-sm">
                        <div class="card-body d-flex">
                            <div class="flex-grow-1">
                                <div class="fw-bold small mb-1">
                                    <?= htmlspecialchars($row['tieu_de']) ?>
                                </div>
                                <div class="small text-muted mb-1">
                                    <?= htmlspecialchars($row['ten_danh_muc'] ?? '') ?>
                                    <?php if (!empty($row['dia_chi'])): ?>
                                        · <?= htmlspecialchars($row['dia_chi']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted">
                                    Đánh giá trung bình thợ:
                                    <?= number_format($sao_tb, 1) ?> ★
                                </div>
                            </div>
                            <div class="ms-2 d-flex flex-column justify-content-center">
                                <a href="?route=customer.rate&id=<?= (int)$row['id'] ?>"
                                   class="btn btn-sm btn-primary">
                                    Đánh giá
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="pane-done" role="tabpanel">
            <?php if (empty($da_danh_gia)): ?>
                <div class="alert alert-info small">
                    Bạn chưa có đánh giá nào.
                </div>
            <?php else: ?>
                <?php foreach ($da_danh_gia as $row):
                    $sao_cua_toi = (int)($row['so_sao_cua_toi'] ?? 0);
                ?>
                    <div class="card mb-2 shadow-sm">
                        <div class="card-body d-flex">
                            <div class="flex-grow-1">
                                <div class="fw-bold small mb-1">
                                    <?= htmlspecialchars($row['tieu_de']) ?>
                                </div>
                                <div class="small text-muted mb-1">
                                    <?= htmlspecialchars($row['ten_danh_muc'] ?? '') ?>
                                    <?php if (!empty($row['dia_chi'])): ?>
                                        · <?= htmlspecialchars($row['dia_chi']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="small">
                                    Tôi đã đánh giá:
                                    <span class="text-warning">
                                        <?= str_repeat('★', max(1, $sao_cua_toi)) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="ms-2 d-flex flex-column justify-content-center gap-1">
                                <a href="?route=customer.rate&id=<?= (int)$row['id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    Sửa đánh giá
                                </a>
                                <a href="?route=customer.complaint&id=<?= (int)$row['id'] ?>"
                                   class="btn btn-sm btn-outline-danger">
                                    Khiếu nại
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-3 text-center">
        <a href="?route=customer.jobs" class="btn btn-outline-secondary btn-sm">
            Quay lại danh sách yêu cầu
        </a>
    </div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>


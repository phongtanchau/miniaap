<?php
$helpersPath = __DIR__ . '/../../app/helpers.php';
if (file_exists($helpersPath)) {
    require_once $helpersPath;
}
$adminUrgent = function_exists('admin_fetch_urgent_notifications')
    ? admin_fetch_urgent_notifications()
    : ['count' => 0, 'complaints' => [], 'new_jobs' => [], 'unpaid_invoices' => []];
$adminUrgentCount = (int)($adminUrgent['count'] ?? 0);
$adminComplaints = $adminUrgent['complaints'] ?? [];
$adminNewJobs = $adminUrgent['new_jobs'] ?? [];
$adminUnpaid = $adminUrgent['unpaid_invoices'] ?? [];
?>
<style>
    :root{
        --admin-blue:#0b5ed7;
        --admin-bg:#f6fbff;
        --admin-border:#dbeafe;
    }
    body{
        background:var(--admin-bg) !important;
        color:#0f172a;
    }
    .navbar{
        background:#ffffff !important;
        border-bottom:1px solid var(--admin-border);
    }
    .navbar .navbar-brand{
        font-weight:700;
        color:var(--admin-blue) !important;
    }
    .navbar .nav-link{
        color:var(--admin-blue) !important;
        font-weight:500;
    }
    .navbar .nav-link:hover{
        background:#e6f0ff;
        border-radius:8px;
    }
    .btn-primary{
        background:var(--admin-blue) !important;
        border-color:var(--admin-blue) !important;
    }
    .btn-outline-primary{
        color:var(--admin-blue) !important;
        border-color:var(--admin-blue) !important;
    }
    /* Chuông: mặc định outline xám; có việc cấp bách → vàng */
    .admin-nav-bell{
        color:#6c757d !important;
        line-height:0;
        border-radius:50%;
        padding:0.35rem !important;
    }
    .admin-nav-bell:hover{
        color:#495057 !important;
        background:rgba(0,0,0,0.04) !important;
    }
    .admin-nav-bell.has-urgent{
        color:#ffc107 !important;
    }
    .admin-nav-bell.has-urgent:hover{
        color:#e0a800 !important;
    }
    .admin-nav-bell svg{
        display:block;
    }
</style>

<nav class="navbar navbar-expand-lg navbar-light mb-3">
    <div class="container-fluid px-3">
        <a class="navbar-brand" href="?route=admin.dashboard">Admin</a>
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#adminNav"
            aria-controls="adminNav"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <div class="navbar-nav me-auto mb-2 mb-lg-0">
                <a class="nav-link" href="?route=admin.dashboard">Tổng quan</a>
                <a class="nav-link" href="?route=admin.jobs">Công việc</a>
                <a class="nav-link" href="?route=admin.customers">Khách hàng</a>
                <a class="nav-link" href="?route=admin.workers">Thợ</a>
                <a class="nav-link" href="?route=admin.inventory">Vật tư</a>
                <a class="nav-link" href="?route=admin.labor">Tiền công</a>
                <a class="nav-link" href="?route=admin.revenue">Doanh thu</a>
                <a class="nav-link" href="?route=admin.posts">Bài viết</a>
                <a class="nav-link" href="?route=admin.homeTopics">Chủ đề trang chủ</a>
            </div>
            <div class="navbar-nav ms-lg-auto mb-2 mb-lg-0 align-items-lg-center flex-row flex-wrap gap-1 gap-lg-2">
                <a class="nav-link py-2 fw-semibold" href="?route=admin.password">Đổi mật khẩu</a>
                <a class="nav-link py-2 text-danger" href="?route=dev.logout">Thoát</a>
                <button
                    type="button"
                    class="btn btn-link border-0 text-decoration-none position-relative admin-nav-bell <?= $adminUrgentCount > 0 ? 'has-urgent' : '' ?>"
                    data-bs-toggle="modal"
                    data-bs-target="#adminUrgentModal"
                    title="Việc cấp bách"
                    aria-label="Việc cấp bách"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <?php if ($adminUrgentCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="font-size:0.65rem;"><?= $adminUrgentCount ?></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>
    </div>
</nav>

<!-- Modal danh sách việc cấp bách -->
<div class="modal fade" id="adminUrgentModal" tabindex="-1" aria-labelledby="adminUrgentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="adminUrgentModalLabel">Việc cấp bách</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <?php if ($adminUrgentCount === 0): ?>
                    <div class="alert alert-info mb-0">Không có việc cấp bách.</div>
                <?php else: ?>

                    <?php if (!empty($adminComplaints)): ?>
                        <h6 class="text-danger fw-semibold mb-2">Khiếu nại chờ xử lý</h6>
                        <?php foreach ($adminComplaints as $it): ?>
                            <?php
                            $hoa_don_id = (int)($it['hoa_don_id'] ?? 0);
                            $cong_viec_id = (int)($it['cong_viec_id'] ?? 0);
                            $holdUntil = $it['hold_until'] ?? '';
                            $noi_dung_khieu_nai = (string)($it['noi_dung_khieu_nai'] ?? '');
                            ?>
                            <div class="card mb-3 border-danger border-opacity-25">
                                <div class="card-body">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-bold"><?= htmlspecialchars($it['tieu_de'] ?? '') ?></div>
                                            <div class="small text-muted">
                                                Khách: <?= htmlspecialchars($it['ten_khach'] ?? '') ?>
                                                <?php if (!empty($it['ten_tho'])): ?>
                                                    · Thợ: <?= htmlspecialchars($it['ten_tho']) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted mt-1">
                                                Hóa đơn: <?= htmlspecialchars($it['ma_hoa_don'] ?? '') ?> · #<?= $hoa_don_id ?>
                                            </div>
                                            <?php if (!empty($holdUntil)): ?>
                                                <div class="small text-muted mt-1">
                                                    Mốc 15 ngày: <?= htmlspecialchars($holdUntil) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($noi_dung_khieu_nai !== ''): ?>
                                        <div class="mt-2 p-2 bg-light border rounded">
                                            <div class="small fw-semibold text-muted">Nội dung khiếu nại</div>
                                            <div class="small"><?= nl2br(htmlspecialchars($noi_dung_khieu_nai)) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap gap-2 mt-3">
                                        <?php if ($hoa_don_id > 0): ?>
                                            <a class="btn btn-outline-primary btn-sm" href="?route=invoice.show&id=<?= $hoa_don_id ?>">Mở hóa đơn</a>
                                        <?php endif; ?>
                                        <?php $hdPaid = (int)($it['da_thanh_toan'] ?? 0); ?>
                                        <?php if ($hoa_don_id > 0 && $hdPaid === 0): ?>
                                            <span class="badge bg-warning text-dark align-self-center">Chưa xác nhận thanh toán</span>
                                        <?php endif; ?>
                                        <?php if ($hoa_don_id > 0 && $hdPaid === 1): ?>
                                            <form method="POST" action="?route=invoice.confirmPaid" onsubmit="return confirm('Chấp nhận chi trả cho thợ?');">
                                                <input type="hidden" name="hoa_don_id" value="<?= $hoa_don_id ?>">
                                                <button type="submit" class="btn btn-success btn-sm">Chi trả</button>
                                            </form>
                                            <form method="POST" action="?route=invoice.rejectPaid" onsubmit="return confirm('Từ chối chi trả cho thợ?');">
                                                <input type="hidden" name="hoa_don_id" value="<?= $hoa_don_id ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Từ chối</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($adminNewJobs)): ?>
                        <h6 class="text-primary fw-semibold mb-2 mt-3">Đơn mới — chờ giao thợ</h6>
                        <?php foreach ($adminNewJobs as $j): ?>
                            <?php
                            $jid = (int)($j['cong_viec_id'] ?? 0);
                            ?>
                            <div class="card mb-2 border-primary border-opacity-25">
                                <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($j['tieu_de'] ?? '') ?></div>
                                        <div class="small text-muted">
                                            Khách: <?= htmlspecialchars($j['ten_khach'] ?? '') ?>
                                            <?php if (!empty($j['ngay_tao'])): ?>
                                                · <?= htmlspecialchars($j['ngay_tao']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($jid > 0): ?>
                                        <a class="btn btn-primary btn-sm" href="?route=admin.assign&id=<?= $jid ?>">Phân công</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($adminUnpaid)): ?>
                        <h6 class="text-warning fw-semibold mb-2 mt-3">Hóa đơn chưa thanh toán (chờ xác nhận)</h6>
                        <?php foreach ($adminUnpaid as $u): ?>
                            <?php
                            $hid = (int)($u['hoa_don_id'] ?? 0);
                            ?>
                            <div class="card mb-2 border-warning border-opacity-50">
                                <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($u['tieu_de'] ?? '') ?></div>
                                        <div class="small text-muted">
                                            Khách: <?= htmlspecialchars($u['ten_khach'] ?? '') ?>
                                            · <?= htmlspecialchars($u['ma_hoa_don'] ?? '') ?>
                                            <?php if (isset($u['tong_tien'])): ?>
                                                · <?= number_format((int)$u['tong_tien'], 0, ',', '.') ?> đ
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($hid > 0): ?>
                                        <a class="btn btn-outline-warning btn-sm text-dark" href="?route=invoice.show&id=<?= $hid ?>">Mở hóa đơn</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

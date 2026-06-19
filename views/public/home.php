<?php
$hideHeroHeader = true;
$enableStickyCall = false;
$enableFloatingActions = true;
$compactHeaderOverlap = true;
$publicLayoutWide = true;
include __DIR__ . '/../layout/header.php';
?>

<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
function youtube_embed_url($url) {
    $url = trim((string)$url);
    if ($url === '') return null;
    if (preg_match('~youtu\.be/([A-Za-z0-9_-]{6,})~', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
    if (preg_match('~v=([A-Za-z0-9_-]{6,})~', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
    if (preg_match('~youtube\.com/embed/([A-Za-z0-9_-]{6,})~', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
    return null;
}
function home_asset_url($path) {
    $path = trim((string)$path);
    if ($path === '') return '';
    return strpos($path, 'uploads/') === 0 ? $path : ('uploads/' . $path);
}

$statsSlides = $statsSlides ?? [];
$contactHotline = $contactHotline ?? '';
$contactEmail = $contactEmail ?? '';
$contactAddress = $contactAddress ?? '';
$postsList = is_array($posts ?? null) ? $posts : [];
$homeTopicGroups = is_array($homeTopicGroups ?? null) ? $homeTopicGroups : [];
if (!isset($homeTopicSectionTitle) || trim((string)$homeTopicSectionTitle) === '') {
    $homeTopicSectionTitle = 'Các nhóm công việc đang triển khai';
}
$homeTopicSectionLead = isset($homeTopicSectionLead) ? trim((string)$homeTopicSectionLead) : '';
?>

<style>
    .home-carousel-post .carousel-item { min-height: 260px; }
    @media (min-width: 992px) {
        .home-carousel-post .carousel-item { min-height: 300px; }
    }
    .home-carousel-post .ratio { min-height: 200px; }
    .home-mini-carousel .carousel-item { min-height: 220px; }
    .home-stat-bg {
        background: linear-gradient(135deg, var(--app-blue) 0%, var(--app-blue-mid) 100%);
    }
    .home-fade-caption {
        background: linear-gradient(to top, rgba(6, 61, 140, 0.95) 0%, rgba(6, 61, 140, 0.35) 55%, transparent 100%);
    }
    .carousel-indicators [data-bs-target] {
        width: 8px; height: 8px; border-radius: 50%;
    }
    .home-topic-card .list-group-item {
        border-color: var(--app-border);
        padding: 0.45rem 0.85rem;
    }
</style>

<div class="public-home w-100 mt-0">

    <?php /* 1) Luân phiên bài viết: ảnh + tóm tắt */ ?>
    <div class="mb-4 home-carousel-post">
        <?php if (!empty($postsList)): ?>
            <div id="carouselHomePosts" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5500" data-bs-pause="hover">
                <div class="carousel-indicators">
                    <?php foreach ($postsList as $pi => $_): ?>
                        <button type="button" data-bs-target="#carouselHomePosts" data-bs-slide-to="<?= (int)$pi ?>"
                                class="<?= $pi === 0 ? 'active' : '' ?>" aria-current="<?= $pi === 0 ? 'true' : 'false' ?>" aria-label="Bài <?= $pi + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
                <div class="carousel-inner rounded-4 shadow-sm overflow-hidden border">
                    <?php foreach ($postsList as $pi => $p): ?>
                        <?php
                        $img = trim((string)($p['hinh_anh'] ?? ''));
                        $imgSrc = $img !== '' ? home_asset_url($img) : '';
                        $tom_tat = trim((string)($p['tom_tat'] ?? ''));
                        $video = trim((string)($p['video_url'] ?? ''));
                        $yt = youtube_embed_url($video);
                        ?>
                        <div class="carousel-item <?= $pi === 0 ? 'active' : '' ?>">
                            <a href="?route=post.detail&slug=<?= $h($p['slug'] ?? '') ?>" class="text-decoration-none text-dark">
                                <div class="row g-0">
                                    <div class="col-md-6 position-relative bg-light">
                                        <?php if ($imgSrc !== ''): ?>
                                            <img src="<?= $h($imgSrc) ?>" alt="" class="w-100 h-100 d-block" style="object-fit:cover; min-height:220px; max-height:340px;">
                                        <?php elseif ($yt): ?>
                                            <div class="ratio ratio-16x9 bg-dark">
                                                <iframe src="<?= $h($yt) ?>" title="Video" allowfullscreen class="border-0"></iframe>
                                            </div>
                                        <?php else: ?>
                                            <div class="home-stat-bg d-flex align-items-center justify-content-center text-white" style="min-height:220px;">
                                                <span class="small opacity-75">Giới thiệu</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-center">
                                        <div class="p-3 p-md-4 w-100">
                                            <div class="text-uppercase small text-muted mb-1">Bài viết giới thiệu</div>
                                            <?php if (!empty($p['created_at'])): ?>
                                                <div class="small text-muted mb-2"><?= $h($p['created_at']) ?></div>
                                            <?php endif; ?>
                                            <div class="fw-bold fs-5 mb-2"><?= $h($p['tieu_de'] ?? '') ?></div>
                                            <?php if ($tom_tat !== ''): ?>
                                                <div class="small text-muted mb-2"><?= $h(mb_strimwidth($tom_tat, 0, 220, '…', 'UTF-8')) ?></div>
                                            <?php endif; ?>
                                            <span class="small fw-semibold" style="color:var(--app-blue)">Đọc chi tiết →</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#carouselHomePosts" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon rounded-circle bg-dark bg-opacity-25" aria-hidden="true"></span>
                    <span class="visually-hidden">Trước</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carouselHomePosts" data-bs-slide="next">
                    <span class="carousel-control-next-icon rounded-circle bg-dark bg-opacity-25" aria-hidden="true"></span>
                    <span class="visually-hidden">Sau</span>
                </button>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">Chưa có bài viết nào.</div>
        <?php endif; ?>
    </div>

    <?php /* 2) Thống kê (trái) + Cập nhật thợ (phải): mỗi vùng luân phiên 1 màn */ ?>
    <div class="row g-3 mb-4 align-items-stretch">
        <div class="col-lg-6">
            <h6 class="text-uppercase small text-muted mb-2">Thống kê</h6>
            <div id="carouselHomeStats" class="carousel slide carousel-fade home-mini-carousel h-100" data-bs-ride="carousel" data-bs-interval="4500" data-bs-pause="hover">
                <?php if (!empty($statsSlides)): ?>
                    <div class="carousel-indicators">
                        <?php foreach ($statsSlides as $si => $_): ?>
                            <button type="button" data-bs-target="#carouselHomeStats" data-bs-slide-to="<?= (int)$si ?>"
                                    class="<?= $si === 0 ? 'active' : '' ?>" aria-label="Thống kê <?= $si + 1 ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="carousel-inner rounded-4 shadow-sm border overflow-hidden">
                        <?php
                        $ctArr = is_array($cong_trinh ?? null) ? $cong_trinh : [];
                        $ctN = max(1, count($ctArr));
                        foreach ($statsSlides as $si => $st):
                            $bgImg = '';
                            if (!empty($ctArr)) {
                                $ct = $ctArr[$si % count($ctArr)];
                                $bgImg = trim((string)($ct['hinh_anh'] ?? ''));
                                $bgImg = $bgImg !== '' ? home_asset_url($bgImg) : '';
                            }
                        ?>
                            <div class="carousel-item <?= $si === 0 ? 'active' : '' ?>">
                                <div class="position-relative" style="min-height:220px;">
                                    <?php if ($bgImg !== ''): ?>
                                        <img src="<?= $h($bgImg) ?>" alt="" class="position-absolute w-100 h-100" style="object-fit:cover;">
                                    <?php else: ?>
                                        <div class="position-absolute w-100 h-100 home-stat-bg"></div>
                                    <?php endif; ?>
                                    <div class="position-relative h-100 d-flex flex-column justify-content-end p-4 text-white home-fade-caption" style="min-height:220px;">
                                        <div class="small text-white-50"><?= $h($st['sub'] ?? '') ?></div>
                                        <div class="text-uppercase small mb-1 opacity-75"><?= $h($st['label'] ?? '') ?></div>
                                        <div class="display-5 fw-bold"><?= $h((string)($st['value'] ?? '0')) ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-muted small">Không có dữ liệu thống kê.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-6">
            <h6 class="text-uppercase small text-muted mb-2">Cập nhật từ thợ</h6>
            <div id="carouselHomeUpdates" class="carousel slide carousel-fade home-mini-carousel h-100" data-bs-ride="carousel" data-bs-interval="5000" data-bs-pause="hover">
                <?php if (!empty($updates)): ?>
                    <div class="carousel-indicators">
                        <?php foreach ($updates as $ui => $_): ?>
                            <button type="button" data-bs-target="#carouselHomeUpdates" data-bs-slide-to="<?= (int)$ui ?>"
                                    class="<?= $ui === 0 ? 'active' : '' ?>" aria-label="Cập nhật <?= $ui + 1 ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="carousel-inner rounded-4 shadow-sm border overflow-hidden">
                        <?php foreach ($updates as $ui => $u): ?>
                            <?php
                            $img = trim((string)($u['hinh_hoan_thanh'] ?? ''));
                            $src = $img !== '' ? home_asset_url($img) : '';
                            $thai = (string)($u['trang_thai'] ?? '');
                            $badgeText = $thai === 'CHO_THANH_TOAN' ? 'Chờ thanh toán' : ($thai === 'HOAN_TAT' ? 'Hoàn tất' : $thai);
                            $dt = trim((string)($u['hoan_thanh_luc'] ?? $u['ngay_tao'] ?? ''));
                            ?>
                            <div class="carousel-item <?= $ui === 0 ? 'active' : '' ?>">
                                <div class="position-relative" style="min-height:220px;">
                                    <?php if ($src !== ''): ?>
                                        <img src="<?= $h($src) ?>" alt="" class="position-absolute w-100 h-100" style="object-fit:cover;">
                                    <?php else: ?>
                                        <div class="position-absolute w-100 h-100 home-stat-bg"></div>
                                    <?php endif; ?>
                                    <div class="position-relative h-100 d-flex flex-column justify-content-end p-4 text-white home-fade-caption" style="min-height:220px;">
                                        <span class="badge bg-light text-dark align-self-start mb-2"><?= $h($badgeText) ?></span>
                                        <div class="fw-bold fs-6"><?= $h($u['tieu_de'] ?? '') ?></div>
                                        <?php if (!empty($u['ten_danh_muc'])): ?>
                                            <div class="small text-white-50"><?= $h($u['ten_danh_muc']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($dt !== ''): ?>
                                            <div class="small mt-1 opacity-75"><?= $h($dt) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted small h-100 d-flex align-items-center justify-content-center" style="min-height:220px;">
                        Chưa có ảnh cập nhật từ thợ.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($homeTopicGroups)): ?>
        <section class="mb-4" id="section-chu-de-cong-viec">
            <h6 class="text-uppercase small text-muted mb-2"><?= $h($homeTopicSectionTitle) ?></h6>
            <p class="small text-muted mb-3 mb-0">
                <?php if ($homeTopicSectionLead !== ''): ?>
                    <?= nl2br($h($homeTopicSectionLead)) ?>
                <?php else: ?>
                    <span class="fw-semibold" style="color:var(--app-blue)">THỢ VẶT VẠN NĂNG</span><?= $h(' kết nối bạn với thợ lành nghề trên nhiều lĩnh vực. Dưới đây là các chủ đề hệ thống đang phục vụ; danh mục chi tiết và báo giá sẽ được bổ sung dần để bạn đặt dịch vụ trực tiếp trên ứng dụng.') ?>
                <?php endif; ?>
            </p>
            <div class="row g-3 mt-1">
                <?php foreach ($homeTopicGroups as $grp): ?>
                    <?php
                    $gTitle = trim((string)($grp['title'] ?? ''));
                    $gMoTa = trim((string)($grp['mo_ta'] ?? ''));
                    $gItems = $grp['items'] ?? [];
                    if (!is_array($gItems)) {
                        $gItems = [];
                    }
                    if ($gTitle === '' && empty($gItems)) {
                        continue;
                    }
                    ?>
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="card h-100 border-0 shadow-sm home-topic-card rounded-4 overflow-hidden">
                            <div class="card-header border-0 py-2 px-3 fw-bold small" style="background: rgba(219,234,254,0.35); color: var(--app-blue);">
                                <?= $gTitle !== '' ? $h($gTitle) : 'Chủ đề' ?>
                                <?php if ($gMoTa !== ''): ?>
                                    <div class="fw-normal text-muted small mt-1 mb-0"><?= nl2br($h($gMoTa)) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($gItems)): ?>
                                <ul class="list-group list-group-flush small">
                                    <?php foreach ($gItems as $line): ?>
                                        <li class="list-group-item"><?= $h((string)$line) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                <a href="?route=customer.create" class="btn btn-primary btn-sm">Gọi thợ ngay</a>
                <span class="small text-muted">Hoặc xem danh mục dịch vụ đã cấu hình bên dưới khi đội ngũ cập nhật giá.</span>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($testimonials)): ?>
        <div class="mb-3">
            <h6 class="text-uppercase small text-muted mb-2">Khách hàng tin tưởng</h6>
            <div class="row g-2">
                <?php foreach ($testimonials as $t): ?>
                    <div class="col-12">
                        <?php
                        $sao = (int)($t['so_sao'] ?? 0);
                        $stars = $sao > 0 ? str_repeat('★', min(5, max(0, $sao))) : '';
                        ?>
                        <div class="card border-primary shadow-sm" style="border-color: var(--app-border) !important;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div class="fw-bold" style="color:var(--app-blue)">
                                        <?= $stars !== '' ? $h($stars) : '' ?>
                                        <?php if ($sao > 0): ?>
                                            <span class="text-muted fw-normal ms-2">(<?= $h($sao) ?>/5)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-muted small">- <?= $h($t['ten_khach'] ?? '') ?></div>
                                </div>
                                <?php if (!empty($t['noi_dung'])): ?>
                                    <p class="mt-2 mb-0 text-muted">"<?= $h($t['noi_dung']) ?>"</p>
                                <?php endif; ?>
                                <?php if (!empty($t['tieu_de_cong_viec'])): ?>
                                    <div class="small text-muted mt-2">
                                        Dịch vụ: <?= $h($t['tieu_de_cong_viec']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="mb-3" id="section-posts">
        <div class="d-flex justify-content-between align-items-end mb-2">
            <h6 class="text-uppercase small text-muted mb-0">Bài viết giới thiệu</h6>
        </div>

        <?php if (!empty($postsList)): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
            <?php foreach ($postsList as $p): ?>
                <?php
                $img = trim((string)($p['hinh_anh'] ?? ''));
                $tom_tat = trim((string)($p['tom_tat'] ?? ''));
                ?>
                <div class="col">
                <a class="text-decoration-none text-dark d-block h-100" href="?route=post.detail&slug=<?= $h($p['slug'] ?? '') ?>">
                    <div class="card mb-0 h-100 border-0 shadow-sm">
                        <?php if ($img !== ''): ?>
                            <img src="<?= $h($img) ?>" alt="" class="w-100" style="max-height: 160px; object-fit: cover; border-top-left-radius:14px; border-top-right-radius:14px;">
                        <?php endif; ?>
                        <div class="card-body p-3">
                            <div class="fw-bold"><?= $h($p['tieu_de'] ?? '') ?></div>
                            <?php if ($tom_tat !== ''): ?>
                                <div class="small text-muted mt-1" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;"><?= $h($tom_tat) ?></div>
                            <?php endif; ?>
                            <div class="small text-muted mt-2"><?= $h($p['created_at'] ?? '') ?></div>
                        </div>
                    </div>
                </a>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">Chưa có bài viết.</div>
        <?php endif; ?>
    </div>

    <div class="mb-3" id="section-danh-muc">
        <h6 class="text-uppercase small text-muted mb-2">Danh mục đặt đơn (có giá)</h6>
        <p class="small text-muted mb-2">Các nhóm dùng khi khách gọi thợ — cấu hình trong Admin (Tiền công).</p>
        <?php if (empty($danh_muc)): ?>
            <div class="alert alert-info">Chưa có danh mục dịch vụ.</div>
        <?php else: ?>
            <div class="row g-2">
                <?php foreach ($danh_muc as $dv): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card h-100">
                            <div class="card-body p-3">
                                <div class="fw-bold"><?= $h($dv['ten_danh_muc'] ?? '') ?></div>
                                <?php if (!empty($dv['mo_ta'])): ?>
                                    <div class="small text-muted mt-1"><?= $h($dv['mo_ta']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($cong_trinh)): ?>
        <div class="mb-3" id="section-cong-trinh">
            <h6 class="text-uppercase small text-muted mb-2">Công trình đã thực hiện</h6>
            <div class="row g-2">
                <?php foreach ($cong_trinh as $ct): ?>
                    <?php
                    $img = trim((string)($ct['hinh_anh'] ?? ''));
                    $src = $img !== '' ? home_asset_url($img) : '';
                    ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card h-100">
                            <?php if ($src !== ''): ?>
                                <img src="<?= $h($src) ?>" alt="" class="w-100" style="height: 120px; object-fit: cover; border-top-left-radius:14px; border-top-right-radius:14px;">
                            <?php endif; ?>
                            <div class="card-body p-3">
                                <div class="fw-bold small"><?= $h($ct['tieu_de'] ?? '') ?></div>
                                <div class="small text-muted"><?= $h($ct['ngay_hoan_thanh'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php /* Liên hệ & thông tin phụ — nội dung chi tiết cập nhật sau (có thể dùng cau_hinh) */ ?>
    <section id="section-contact" class="mt-4 pt-4 border-top" style="border-color: var(--app-border) !important;">
        <h6 class="text-uppercase small text-muted mb-3">Liên hệ</h6>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100 rounded-4" style="background: var(--app-blue-soft);">
                    <div class="card-body">
                        <div class="fw-semibold mb-1" style="color:var(--app-blue)">Điện thoại / Zalo</div>
                        <?php if ($contactHotline !== ''): ?>
                            <a href="tel:<?= preg_replace('/\s+/', '', $contactHotline) ?>" class="small d-block"><?= $h($contactHotline) ?></a>
                        <?php else: ?>
                            <p class="small text-muted mb-0">Đang cập nhật</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100 rounded-4" style="background: var(--app-blue-soft);">
                    <div class="card-body">
                        <div class="fw-semibold mb-1" style="color:var(--app-blue)">Email</div>
                        <?php if ($contactEmail !== ''): ?>
                            <a href="mailto:<?= $h($contactEmail) ?>" class="small"><?= $h($contactEmail) ?></a>
                        <?php else: ?>
                            <p class="small text-muted mb-0">Đang cập nhật</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100 rounded-4" style="background: var(--app-blue-soft);">
                    <div class="card-body">
                        <div class="fw-semibold mb-1" style="color:var(--app-blue)">Địa chỉ</div>
                        <?php if ($contactAddress !== ''): ?>
                            <p class="small text-muted mb-0"><?= nl2br($h($contactAddress)) ?></p>
                        <?php else: ?>
                            <p class="small text-muted mb-0">Đang cập nhật</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <p class="small text-muted mt-3 mb-0">Giờ làm việc và các kênh hỗ trợ khác sẽ bổ sung sau.</p>
    </section>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>THOVAT.VN</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#063d8c">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root{
            --app-blue:#063d8c;
            --app-blue-mid:#0b5ed7;
            --app-blue-soft:#e8f1fc;
            --app-bg:#f0f6ff;
            --app-border:#c9ddf5;
            --app-text:#0f172a;
            /* Đồng bộ Bootstrap primary với tông xanh thẩm (khách / thợ / công khai) */
            --bs-primary: #063d8c;
            --bs-primary-rgb: 6, 61, 140;
            --bs-link-color: #063d8c;
            --bs-link-hover-color: #042a5e;
        }
        body {
            background:var(--app-bg);
            font-size:14px;
            color:var(--app-text);
        }

        .container {
            max-width:500px;
            padding:15px;
        }

        .card {
            border:1px solid rgba(219,234,254,0.9);
            border-radius:14px;
            box-shadow:0 2px 8px rgba(0,0,0,0.05);
        }

        .btn-primary {
            background:var(--app-blue) !important;
            border-color:var(--app-blue) !important;
        }
        .btn-primary:hover, .btn-primary:focus {
            background:#042a5e !important;
            border-color:#042a5e !important;
        }

        .btn-outline-primary{
            color:var(--app-blue) !important;
            border-color:var(--app-blue) !important;
        }

        .btn-outline-primary:hover{
            background:var(--app-blue) !important;
            border-color:var(--app-blue) !important;
            color:#fff !important;
        }

        .btn-outline-secondary{
            border-color:var(--app-border) !important;
        }

        .badge.bg-info{
            background:#e6f0ff !important;
            color:var(--app-blue) !important;
        }

        .badge.bg-primary{
            background:var(--app-blue) !important;
        }

        a{
            color:var(--app-blue);
        }
        a:hover{
            color:#084298;
        }

        .status-badge {
            font-size:12px;
            padding:4px 8px;
            border-radius:20px;
        }

        /* Sticky CTA: chỉ bật khi page yêu cầu */
        #stickyCall {
            position: fixed;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1030;
            display: none;
            padding: 7px 12px;
            border-radius: 999px;
            background: linear-gradient(135deg, var(--app-blue) 0%, var(--app-blue-mid) 100%);
            color: #fff;
            font-weight: 600;
            font-size: 13px;
            box-shadow: 0 8px 24px rgba(11, 94, 215, 0.25);
            white-space: nowrap;
        }
        #stickyCall a {
            color: #fff !important;
            text-decoration: none;
        }

        /* Floating actions (nút cố định góc dưới phải) */
        #floatingActions {
            position: fixed;
            right: 14px;
            bottom: 18px;
            z-index: 1040;
            display: none;
            flex-direction: column;
            gap: 10px;
            align-items: flex-end;
        }
        #floatingActions .floating-btn {
            width: 150px;
            max-width: calc(100vw - 28px);
            border-radius: 999px;
            padding: 10px 14px;
            font-weight: 600;
            box-shadow: 0 10px 30px rgba(11, 94, 215, 0.18);
            text-decoration: none;
            text-align: center;
            line-height: 1;
        }
        #floatingActions .floating-btn small {
            font-weight: 600;
        }

        /* Top compact overlay (logo + menu) */
        #compactHeaderOverlay {
            position: fixed;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            /* đồng bộ bề rộng đúng phần nội dung trong .container (max-width 500, padding 15px 2 bên) */
            width: calc(100vw - 44px);
            max-width: 456px;
            z-index: 1050;
            display: none;
            align-items: center;
            justify-content: space-between;
            padding: 10px 10px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(6, 61, 140, 0.72) 0%, rgba(11, 94, 215, 0.55) 100%);
            border: 1px solid rgba(219, 234, 254, 0.42); /* viền nhẹ */
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            box-shadow: 0 10px 30px rgba(11, 94, 215, 0.18);
        }
        #compactHeaderOverlay .brand {
            color: #fff;
            font-weight: 800;
            letter-spacing: 0.15px;
            white-space: nowrap;
            font-size: 15px;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Liberation Sans", sans-serif;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            line-height: 1;
            margin: 0;
            padding: 0;
        }
        #compactHeaderOverlay .btn.dropdown-toggle {
            background: rgba(255,255,255,0.14) !important;
            border-color: rgba(255,255,255,0.40) !important;
            color: #fff !important;
            border-radius: 12px;
            padding: 6px 10px;
            font-weight: 600;
        }
        #compactHeaderOverlay .dropdown-menu {
            border-radius: 14px;
            border: 1px solid rgba(219, 234, 254, 0.8);
            overflow: hidden;
        }
        #compactHeaderOverlay .dropdown-item {
            color: var(--app-text);
        }

        /* Trang công khai: desktop rộng hơn, vẫn giữ “khí” mobile (màu, bo góc) */
        @media (min-width: 992px) {
            body.layout-public-wide .container {
                max-width: 1140px;
                padding-left: 24px;
                padding-right: 24px;
            }
            body.layout-public-wide #compactHeaderOverlay {
                max-width: min(1100px, calc(100vw - 48px));
                width: calc(100vw - 48px);
            }
            body.layout-public-wide #floatingActions {
                right: max(24px, calc((100vw - 1140px) / 2 + 24px));
            }
        }
        .public-home .card { transition: box-shadow .15s ease, transform .15s ease; }
        @media (min-width: 992px) {
            .public-home a.text-decoration-none:hover .card {
                box-shadow: 0 8px 24px rgba(11, 94, 215, 0.12) !important;
                transform: translateY(-2px);
            }
        }
    </style>
</head>

<?php
/* Khách / thợ: mặc định bố cục rộng trên PC + tông màu thống nhất (có thể ghi đè từng trang). */
if (!isset($publicLayoutWide)) {
    $publicLayoutWide = true;
}
?>
<body<?php if (!empty($publicLayoutWide)) { echo ' class="layout-public-wide"'; } ?>>

<?php
// Zalo link lấy từ cau_hinh nếu có cấu hình.
// - ưu tiên: zalo_link (VD: https://zalo.me/0123...)
// - fallback: zalo_id (VD: 0123...) => https://zalo.me/<zalo_id>
if (!function_exists('cau_hinh')) {
    $helpersPath = __DIR__ . '/../../app/helpers.php';
    if (file_exists($helpersPath)) require_once $helpersPath;
}
$zaloLink = '';
if (function_exists('cau_hinh')) {
    $zaloLink = (string) cau_hinh('zalo_link', '');
    if (trim($zaloLink) === '') {
        $zaloId = trim((string) cau_hinh('zalo_id', ''));
        if ($zaloId !== '') {
            $zaloLink = 'https://zalo.me/' . $zaloId;
        }
    }
}
?>

<?php if (!empty($enableStickyCall)): ?>
    <div id="stickyCall">
        <a href="?route=customer.create">Gọi thợ ngay</a>
    </div>
    <script>
        (function () {
            var el = document.getElementById('stickyCall');
            if (!el) return;
            var onScroll = function () {
                el.style.display = (window.scrollY > 80) ? 'block' : 'none';
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        })();
    </script>
<?php endif; ?>

<?php if (!empty($enableFloatingActions)): ?>
    <div id="floatingActions" style="display:flex;">
        <a class="floating-btn btn btn-primary" href="?route=customer.create">
            Gọi thợ ngay
        </a>
        <?php if (!empty($zaloLink)): ?>
            <a class="floating-btn btn btn-outline-primary" href="<?= htmlspecialchars($zaloLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                Zalo
            </a>
        <?php else: ?>
            <a class="floating-btn btn btn-outline-primary disabled" href="#" aria-disabled="true" tabindex="-1">
                Zalo
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="container">
    <?php if (empty($hideHeroHeader)): ?>
        <div class="text-center my-3">
            <h5 class="fw-bold">THỢ VẶT VẠN NĂNG</h5>
            <small class="text-muted">Dịch vụ gọi thợ tại nhà</small>
        </div>
    <?php else: ?>
        <?php if (!empty($compactHeaderOverlap)): ?>
            <div id="compactHeaderOverlay" style="top: 10px;">
                <div class="brand">THỢ VẶT VẠN NĂNG</div>
                <div class="dropdown">
                    <button class="btn btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Menu
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="?route=home">Trang chủ</a></li>
                        <li><a class="dropdown-item" href="?route=home#section-danh-muc">Dịch vụ</a></li>
                        <li><a class="dropdown-item" href="?route=home#section-posts">Bài viết</a></li>
                        <li><a class="dropdown-item" href="?route=home#section-cong-trinh">Công trình</a></li>
                        <li><a class="dropdown-item" href="?route=home#section-contact">Liên hệ</a></li>
                    </ul>
                </div>
            </div>
            <script>
                (function () {
                    var el = document.getElementById('compactHeaderOverlay');
                    if (!el) return;
                    var onScroll = function () {
                        el.style.display = (window.scrollY > 80) ? 'none' : 'flex';
                    };
                    window.addEventListener('scroll', onScroll, { passive: true });
                    onScroll();

                    // Đảm bảo nội dung không bị che bởi overlay:
                    // đo chiều cao overlay thực tế và set spacer đúng theo kích thước hiển thị (tránh lỗi khi font load trễ).
                    var spacer = document.getElementById('compactHeaderSpacer');
                    var updateSpacer = function () {
                        if (!spacer) return;
                        var rect = el.getBoundingClientRect();
                        var h = rect.height || 0;
                        // thêm khoảng đệm nhỏ để nhìn thoáng
                        spacer.style.height = (h + 12) + 'px';
                    };
                    window.addEventListener('load', updateSpacer);
                    setTimeout(updateSpacer, 200);
                    setTimeout(updateSpacer, 600);
                    updateSpacer();
                })();
            </script>

            <div id="compactHeaderSpacer" style="height: 56px;"></div>
        <?php endif; ?>
    <?php endif; ?>
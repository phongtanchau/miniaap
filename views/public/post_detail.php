<?php
$hideHeroHeader = true;
$enableStickyCall = false;
$enableFloatingActions = true;
$compactHeaderOverlap = false;
$publicLayoutWide = true;
require_once __DIR__ . '/../../app/post_html.php';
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

$img = trim((string)($post['hinh_anh'] ?? ''));
$video = trim((string)($post['video_url'] ?? ''));
$yt = youtube_embed_url($video);
?>

<style>
    .post-article-wrap { max-width: 720px; margin: 0 auto; }
    @media (min-width: 992px) {
        .post-article-wrap { max-width: 800px; }
    }
    .post-article-content { line-height: 1.75; font-size: 1.05rem; word-wrap: break-word; overflow-wrap: anywhere; }
    .post-article-content h1, .post-article-content h2, .post-article-content h3 { margin-top: 1.25rem; font-weight: 700; }
    .post-article-content p { margin-bottom: 1rem; }
    .post-article-content ul, .post-article-content ol { padding-left: 1.35rem; margin-bottom: 1rem; }
    .post-article-content img { max-width: 100%; height: auto; border-radius: 12px; margin: .75rem 0; }
    .post-article-content table { border-collapse: collapse; width: 100%; margin: 1rem 0; font-size: 0.95rem; }
    .post-article-content th, .post-article-content td { border: 1px solid var(--app-border); padding: .5rem .65rem; vertical-align: top; }
    .post-article-content th { background: rgba(219,234,254,0.35); }
    .post-article-content blockquote { border-left: 4px solid var(--app-blue); padding-left: 1rem; margin: 1rem 0; color: #475569; }
    .post-article-content pre { background: #f1f5f9; padding: .75rem 1rem; border-radius: 10px; overflow-x: auto; font-size: .9rem; }
    .post-article-hero-img { border-radius: 14px; object-fit: cover; max-height: min(70vh, 420px); width: 100%; }
</style>

<div class="container mt-3 mb-4">
    <div class="mb-3">
        <a href="?route=home" class="btn btn-outline-secondary btn-sm">← Trang chủ</a>
    </div>

    <div class="post-article-wrap">
        <article>
            <header class="mb-3">
                <?php if (!empty($post['ten_nhom_chu_de'])): ?>
                    <div class="mb-2">
                        <span class="badge rounded-pill" style="background: rgba(219,234,254,0.9); color: var(--app-blue); border: 1px solid var(--app-border);">
                            <?= $h($post['ten_nhom_chu_de']) ?>
                        </span>
                    </div>
                <?php endif; ?>
                <h1 class="h4 fw-bold mb-2"><?= $h($post['tieu_de'] ?? '') ?></h1>
                <div class="small text-muted"><?= $h($post['created_at'] ?? '') ?></div>
            </header>

            <?php if ($img !== ''): ?>
                <div class="mb-3">
                    <img src="<?= $h($img) ?>" class="post-article-hero-img shadow-sm" alt="Ảnh bài viết">
                </div>
            <?php endif; ?>

            <?php if ($yt): ?>
                <div class="ratio ratio-16x9 mb-3 rounded overflow-hidden shadow-sm">
                    <iframe src="<?= $h($yt) ?>" title="Video" allowfullscreen></iframe>
                </div>
            <?php elseif ($video !== ''): ?>
                <div class="mb-3">
                    <video controls class="w-100 rounded shadow-sm" style="max-height: 420px;">
                        <source src="<?= $h($video) ?>">
                    </video>
                </div>
            <?php endif; ?>

            <?php if (!empty($post['tom_tat'])): ?>
                <div class="alert border mb-3" style="background: rgba(219,234,254,0.35); border-color: var(--app-border) !important;">
                    <?= nl2br($h($post['tom_tat'])) ?>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0">
                <div class="card-body post-article-content">
                    <?php
                    $postNoiDungRaw = (string)($post['noi_dung'] ?? '');
                    $postSlug = (string)($post['slug'] ?? '');
                    $postNoiDungHtml = render_post_noi_dung_with_widgets($postNoiDungRaw);
                    echo post_finalize_solar_widget($postNoiDungHtml, $postNoiDungRaw, $postSlug);
                    ?>
                </div>
            </div>
        </article>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>


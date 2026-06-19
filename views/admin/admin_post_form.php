<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Soạn bài</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .tox-tinymce { border-radius: 12px !important; }
        .post-preview-html img { max-width: 100%; height: auto; border-radius: 8px; }
        .post-preview-html table { border-collapse: collapse; width: 100%; font-size: 13px; }
        .post-preview-html td, .post-preview-html th { border: 1px solid #dee2e6; padding: 4px 6px; }
    </style>
</head>
<body class="bg-light">

<?php include __DIR__ . '/_nav.php'; ?>

<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$isEdit = ($mode ?? 'create') === 'edit';
$action = $isEdit ? '?route=admin.posts.update' : '?route=admin.posts.save';
$rawNoiDung = (string)($post['noi_dung'] ?? '');
?>

<div class="container-fluid px-3 mt-3 mb-4" style="max-width: 1320px;">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="mb-0"><?= $isEdit ? 'Sửa bài viết' : 'Soạn bài viết' ?></h2>
        <a href="?route=admin.posts" class="btn btn-outline-secondary">Quay lại</a>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="POST" action="<?= $action ?>" enctype="multipart/form-data" id="postForm">
                        <?php if ($isEdit): ?>
                            <input type="hidden" name="id" value="<?= (int)($post['id'] ?? 0) ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Tiêu đề</label>
                            <input type="text" name="tieu_de" id="postTitle" class="form-control" maxlength="255" required
                                   value="<?= $h($post['tieu_de'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Slug (tùy chọn)</label>
                            <input type="text" name="slug" id="postSlug" class="form-control" maxlength="255"
                                   placeholder="Ví dụ: sua-dien-tai-nha"
                                   value="<?= $h($post['slug'] ?? '') ?>">
                            <div class="form-text">Để trống thì hệ thống tự tạo từ tiêu đề (khi lưu).</div>
                        </div>

                        <?php
                        $nhomChuDeList = is_array($nhomChuDeList ?? null) ? $nhomChuDeList : [];
                        $showNhomSelect = !empty($baiVietNhomCol);
                        $nhomVal = (int) ($post['nhom_chu_de_id'] ?? 0);
                        ?>
                        <?php if ($showNhomSelect): ?>
                            <div class="mb-3">
                                <label class="form-label">Chủ đề (nhóm trang chủ)</label>
                                <select name="nhom_chu_de_id" class="form-select">
                                    <option value="0"<?= $nhomVal <= 0 ? ' selected' : '' ?>>— Không gán —</option>
                                    <?php foreach ($nhomChuDeList as $nh): ?>
                                        <?php $nid = (int) ($nh['id'] ?? 0); ?>
                                        <option value="<?= $nid ?>"<?= $nhomVal === $nid ? ' selected' : '' ?>><?= $h($nh['ten'] ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Gắn bài với một nhóm trong <strong>Admin → Chủ đề trang chủ</strong> (tuỳ chọn).</div>
                                <?php if (empty($nhomChuDeList)): ?>
                                    <div class="form-text text-warning">Chưa có nhóm nào. Thêm tại <a href="?route=admin.homeTopics">Chủ đề trang chủ</a> hoặc chạy <code>sql/nhom_chu_de_trang_chu.sql</code>.</div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning py-2 small mb-3">
                                <strong>Chủ đề</strong> chưa bật: PHP không thấy cột <code>bai_viet.nhom_chu_de_id</code> trên <strong>database đang kết nối</strong>.
                                <?php if (!empty($mysqliDbName)): ?>
                                    <br><span class="text-dark">→ Website đang dùng DB: <code><?= $h((string) $mysqliDbName) ?></code> (xem <code>app/config.php</code> → <code>DB_NAME</code>). Trong phpMyAdmin hãy chọn đúng database này rồi chạy <code>sql/bai_viet_nhom_chu_de.sql</code>.</span>
                                <?php endif; ?>
                                <br>Sau đó tải lại trang (F5). Nếu đã chạy SQL đúng DB mà vẫn vàng, thử tắt OPcache / chờ vài giây.
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label d-flex justify-content-between align-items-center">
                                <span>Tóm tắt</span>
                                <span class="text-muted small" id="summaryCount"></span>
                            </label>
                            <textarea name="tom_tat" id="postSummary" class="form-control" rows="3" maxlength="2000"
                                      placeholder="Đoạn giới thiệu ngắn để hiển thị ở trang chủ..."><?= $h($post['tom_tat'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <label class="form-label mb-0">Nội dung</label>
                            <span class="small text-muted">Font, màu, cỡ chữ, ảnh, bảng, đầu dòng, thụt dòng — công cụ trên thanh.</span>
                        </div>
                        <textarea name="noi_dung" id="noi_dung" class="form-control" rows="16"><?= $h($rawNoiDung) ?></textarea>

                        <div class="row g-3 mt-1">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Ảnh đại diện (trang chủ / đầu bài)</label>
                                <input type="file" id="postImageInput" name="hinh_anh" class="form-control" accept="image/*">
                                <div class="form-text">
                                    <?php if (!empty($post['hinh_anh'])): ?>
                                        Ảnh hiện tại: <a href="<?= $h($post['hinh_anh']) ?>" target="_blank"><?= $h($post['hinh_anh']) ?></a>
                                    <?php else: ?>
                                        Chưa có ảnh.
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Video (YouTube hoặc mp4)</label>
                                <input type="text" name="video_url" id="postVideo" class="form-control" maxlength="255"
                                       placeholder="https://youtu.be/... hoặc https://.../video.mp4"
                                       value="<?= $h($post['video_url'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="trang_thai" name="trang_thai"
                                <?= ((int)($post['trang_thai'] ?? 1) === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="trang_thai">Hiển thị bài viết</label>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Cập nhật' : 'Đăng bài' ?></button>
                            <a href="?route=admin.posts" class="btn btn-outline-secondary">Hủy</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card shadow-sm border-0 sticky-xl-top" style="top: 1rem; z-index: 10;">
                <div class="card-body">
                    <div class="fw-bold mb-2">Xem trước (gần giống trang chi tiết)</div>
                    <div class="mb-2">
                        <div class="fw-semibold" id="previewTitle"><?= $h($post['tieu_de'] ?? '') ?></div>
                        <div class="text-muted small" id="previewSubtitle"><?= date('d/m/Y') ?></div>
                    </div>

                    <div id="previewImageWrap" class="mb-3" style="display:<?= !empty($post['hinh_anh']) ? 'block' : 'none' ?>">
                        <img id="previewImg" src="<?= !empty($post['hinh_anh']) ? $h($post['hinh_anh']) : '' ?>"
                             alt="Preview ảnh" class="w-100 rounded" style="object-fit:cover; max-height:200px;">
                    </div>
                    <div id="previewImagePlaceholder" class="text-muted small mb-3" style="display:<?= empty($post['hinh_anh']) ? 'block' : 'none' ?>">
                        Chưa có ảnh đại diện
                    </div>

                    <div id="previewVideoWrap" class="mb-3"></div>

                    <div class="alert alert-light border small mb-3" id="previewSummaryWrap" style="display:<?= !empty($post['tom_tat']) ? 'block' : 'none' ?>">
                        <div id="previewSummary"></div>
                    </div>
                    <div id="previewSummaryPlaceholder" class="text-muted small mb-3" style="display:<?= empty($post['tom_tat']) ? 'block' : 'none' ?>">
                        Chưa có tóm tắt
                    </div>

                    <div class="border rounded p-2 bg-white small post-preview-html" style="max-height: 320px; overflow: auto;">
                        <div id="previewBody" class="post-article-content"><p class="text-muted mb-0">Đang tải nội dung...</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function(){
    var titleInput = document.getElementById('postTitle');
    var summaryInput = document.getElementById('postSummary');
    var slugInput = document.getElementById('postSlug');
    var summaryCount = document.getElementById('summaryCount');
    var slugManual = false;
    if (slugInput) {
        slugInput.addEventListener('input', function(){ slugManual = (slugInput.value || '').trim() !== ''; });
    }

    var previewTitle = document.getElementById('previewTitle');
    var previewSummary = document.getElementById('previewSummary');
    var previewSummaryWrap = document.getElementById('previewSummaryWrap');
    var previewSummaryPlaceholder = document.getElementById('previewSummaryPlaceholder');
    var previewBody = document.getElementById('previewBody');

    var previewImg = document.getElementById('previewImg');
    var previewImageWrap = document.getElementById('previewImageWrap');
    var previewImagePlaceholder = document.getElementById('previewImagePlaceholder');
    var imageInput = document.getElementById('postImageInput');
    var previewVideoWrap = document.getElementById('previewVideoWrap');
    var videoInput = document.getElementById('postVideo');

    function escapeHtml(s){
        s = (s || '').toString();
        return s.replace(/[&<>"']/g, function(m){
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]);
        });
    }

    function updateSummary(){
        if (!summaryCount || !summaryInput) return;
        summaryCount.textContent = (summaryInput.value || '').length + '/2000';
        var v = summaryInput.value || '';
        if (v.trim() === '') {
            if (previewSummaryWrap) previewSummaryWrap.style.display = 'none';
            if (previewSummaryPlaceholder) previewSummaryPlaceholder.style.display = 'block';
        } else {
            if (previewSummaryWrap) previewSummaryWrap.style.display = 'block';
            if (previewSummaryPlaceholder) previewSummaryPlaceholder.style.display = 'none';
            if (previewSummary) previewSummary.innerHTML = escapeHtml(v).replace(/\n/g, '<br>');
        }
    }

    function updateTitle(){
        if (previewTitle && titleInput) previewTitle.textContent = (titleInput.value || '').trim() || 'Tiêu đề bài viết';
    }

    function suggestSlugOnBlur(){
        if (!slugInput || !titleInput || slugManual) return;
        if ((slugInput.value || '').trim() !== '') return;
        var t = (titleInput.value || '').trim().toLowerCase();
        var base = t.normalize ? t.normalize('NFD').replace(/[\u0300-\u036f]/g,'') : t;
        base = base.replace(/\s+/g,'-').replace(/[^a-z0-9\-]/g,'');
        if (base) slugInput.value = base;
    }

    function youtubeEmbedUrl(url){
        if(!url) return null;
        url = (url || '').trim();
        var m = url.match(/youtu\.be\/([A-Za-z0-9_-]{6,})/);
        if (m && m[1]) return 'https://www.youtube.com/embed/' + m[1];
        m = url.match(/v=([A-Za-z0-9_-]{6,})/);
        if (m && m[1]) return 'https://www.youtube.com/embed/' + m[1];
        m = url.match(/youtube\.com\/embed\/([A-Za-z0-9_-]{6,})/);
        if (m && m[1]) return 'https://www.youtube.com/embed/' + m[1];
        return null;
    }

    function updateVideoPreview(){
        if(!previewVideoWrap || !videoInput) return;
        var url = (videoInput.value || '').trim();
        previewVideoWrap.innerHTML = '';
        if(!url) return;
        var yt = youtubeEmbedUrl(url);
        if (yt) {
            previewVideoWrap.innerHTML = '<div class="ratio ratio-16x9"><iframe src="'+encodeURI(yt)+'" title="Video" allowfullscreen></iframe></div>';
            return;
        }
        if (url.toLowerCase().indexOf('.mp4') !== -1) {
            previewVideoWrap.innerHTML = '<video controls src="'+escapeHtml(url)+'" class="w-100 rounded"></video>';
            return;
        }
        previewVideoWrap.innerHTML = '<div class="text-muted small">Chưa nhận diện video (YouTube hoặc .mp4).</div>';
    }

    function updateImagePreview(file){
        if (!file || !previewImg) return;
        var reader = new FileReader();
        reader.onload = function(e){
            if(previewImg) previewImg.src = e.target.result;
            if(previewImageWrap) previewImageWrap.style.display = 'block';
            if(previewImagePlaceholder) previewImagePlaceholder.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }

    if (titleInput) {
        titleInput.addEventListener('input', updateTitle);
        titleInput.addEventListener('blur', suggestSlugOnBlur);
    }
    if (summaryInput) summaryInput.addEventListener('input', updateSummary);
    if (videoInput) videoInput.addEventListener('input', updateVideoPreview);
    if (imageInput) imageInput.addEventListener('change', function(){
        if(this.files && this.files[0]) updateImagePreview(this.files[0]);
    });

    updateTitle();
    updateSummary();
    updateVideoPreview();

    tinymce.init({
        selector: '#noi_dung',
        height: 460,
        menubar: false,
        branding: false,
        promotion: false,
        plugins: 'lists link image table code wordcount autoresize',
        toolbar: 'undo redo | blocks fontsizeselect | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist | outdent indent | link image table | removeformat | code',
        block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
        font_size_formats: '12px 14px 16px 18px 20px 24px 28px',
        relative_urls: false,
        remove_script_host: false,
        convert_urls: true,
        content_style: 'body { font-family: system-ui,-apple-system,Segoe UI,Roboto,Noto Sans,Arial,sans-serif; font-size:16px; line-height:1.65; color:#0f172a; } img { max-width:100%; height:auto; } table { border-collapse:collapse; width:100%; } td,th { border:1px solid #cbd5e1; padding:6px; }',
        images_upload_handler: function (blobInfo) {
            return new Promise(function (resolve, reject) {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', '?route=admin.posts.uploadImage');
                xhr.onload = function () {
                    if (xhr.status < 200 || xhr.status >= 300) {
                        reject('HTTP ' + xhr.status);
                        return;
                    }
                    var json;
                    try { json = JSON.parse(xhr.responseText); } catch (e) { reject('Invalid JSON'); return; }
                    if (!json || !json.location) { reject(json && json.error ? json.error : 'Upload lỗi'); return; }
                    resolve(json.location);
                };
                xhr.onerror = function () { reject('Lỗi mạng'); };
                var formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());
                xhr.send(formData);
            });
        },
        setup: function (editor) {
            editor.on('change keyup Undo Redo', function () {
                if (previewBody) previewBody.innerHTML = editor.getContent() || '<p class="text-muted mb-0">(Trống)</p>';
            });
        },
        init_instance_callback: function (editor) {
            if (previewBody) previewBody.innerHTML = editor.getContent() || '<p class="text-muted mb-0">(Trống)</p>';
        }
    });
})();
</script>
</body>
</html>

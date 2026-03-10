<h3>Bài viết giới thiệu dịch vụ</h3>

<?php foreach ($posts as $post): ?>
    <div>
        <h4>
            <a href="?route=post&id=<?php echo $post['id']; ?>">
                <?php echo htmlspecialchars($post['title']); ?>
            </a>
        </h4>
        <p><?php echo substr($post['content'], 0, 100); ?>...</p>
        <hr>
    </div>
<?php endforeach; ?>
<?php include 'layout/header.php'; ?>

<h5 class="mb-3">Việc mới</h5>

<?php while($row = $result->fetch_assoc()): ?>
    <div class="card mb-3">
        <div class="card-body">

            <div class="fw-bold mb-1">
                <?= htmlspecialchars($row['title']) ?>
            </div>

            <div class="text-muted small">
                Khách: <?= htmlspecialchars($row['customer_name']) ?><br>
                Địa chỉ: <?= htmlspecialchars($row['address']) ?>
            </div>

            <a href="?route=worker.accept&id=<?= intval($row['id']) ?>"
               class="btn btn-success btn-sm mt-3 w-100">
                Nhận việc
            </a>

        </div>
    </div>
<?php endwhile; ?>

<?php include 'layout/footer.php'; ?>
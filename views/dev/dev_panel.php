<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="container">

<h4 class="mb-4">🛠 DEV CONTROL PANEL</h4>

<p class="mb-3">
    <a class="btn btn-outline-primary btn-sm" href="?route=admin.login">Đăng nhập Admin (SĐT + mật khẩu)</a>
</p>

<div class="card mb-3">
<div class="card-body">

<?php if(isset($_SESSION['user_id'])): ?>

<div class="alert alert-success">
Đang đăng nhập:
<b>ID <?= $_SESSION['user_id'] ?></b> |
Role: <b><?= $_SESSION['vai_tro'] ?></b>
</div>

<a href="?route=dev.logout" class="btn btn-danger btn-sm">
Logout
</a>

<?php else: ?>

<div class="alert alert-warning">
Chưa đăng nhập
</div>

<?php endif; ?>

</div>
</div>


<div class="row">

<?php while($u = $users->fetch_assoc()): ?>

<div class="col-md-4 mb-3">

<div class="card">
<div class="card-body">

<b><?= htmlspecialchars($u['ho_ten']) ?></b>

<br>

<span class="badge bg-dark">
<?= $u['vai_tro'] ?>
</span>

<br><br>

<a href="?route=dev.login&id=<?= $u['id'] ?>&role=<?= $u['vai_tro'] ?>"
class="btn btn-primary btn-sm w-100">

Login

</a>

</div>
</div>

</div>

<?php endwhile; ?>

</div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
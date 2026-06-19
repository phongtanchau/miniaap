<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Danh sách công việc</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 15px;
        }
        h2 {
            font-size: 1.2rem;
            font-weight: 600;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        .job-card {
            border-radius: 0.5rem;
            border: 1px solid #e5e5e5;
        }
        .job-card + .job-card {
            margin-top: 0.75rem;
        }
        .job-title {
            font-weight: 600;
        }
        .job-meta {
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>

<div class="container mt-3 mb-4">
    <h2 class="mb-3">Danh sách công việc</h2>

    <?php if (empty($jobs)): ?>

        <div class="alert alert-info">
            Chưa có công việc nào.
        </div>

    <?php else: ?>

    <!-- Bang cho man hinh lon (tablet, PC) -->
    <div class="d-none d-md-block">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề</th>
                        <th>Danh mục</th>
                        <th>Tên khách</th>
                        <th style="width: 140px;">SĐT khách</th>
                        <th>Thợ phụ trách</th>
                        <th>Địa chỉ</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($jobs as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td>
                            <?= htmlspecialchars($row['tieu_de']) ?>
                            <?php if (!empty($row['co_trong_goi'])): ?>
                                <span class="badge bg-info ms-1">Trọn gói – tư vấn vật tư</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['ten_danh_muc']) ?></td>
                        <td><?= htmlspecialchars($row['ten_khach'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['sdt_khach'] ?? '') ?></td>
                        <td>
                            <?= $row['ten_tho'] ? htmlspecialchars($row['ten_tho']) : '<span class="text-muted">Chưa giao</span>' ?>
                        </td>
                        <td><?= htmlspecialchars($row['dia_chi']) ?></td>
                        <td>
                    <?php
                    $status = $row['trang_thai'] ?? 'MOI';
                    
                    switch ($status) {
                        case 'MOI':
                            echo '<span class="badge bg-warning text-dark">Mới</span>';
                            break;
                    
                        case 'DA_GIAO':
                            echo '<span class="badge bg-info">Đã giao</span>';
                            break;
                    
                        case 'DANG_DI_CHUYEN':
                            echo '<span class="badge bg-primary">Đang di chuyển</span>';
                            break;
                    
                        case 'DANG_LAM':
                            echo '<span class="badge bg-primary">Đang làm</span>';
                            break;
                    
                        case 'BAO_CAO':
                            echo '<span class="badge bg-secondary">Báo cáo</span>';
                            break;
                    
                        case 'CHO_THANH_TOAN':
                            echo '<span class="badge bg-dark">Chờ thanh toán</span>';
                            break;
                    
                        case 'HOAN_TAT':
                            echo '<span class="badge bg-success">Hoàn tất</span>';
                            break;
                    
                        default:
                            echo '<span class="badge bg-light text-dark">Không rõ</span>';
                    }
                    ?>
                        </td>
                        <td>
                            <?php if ($row['trang_thai'] == 'MOI'): ?>
                                <?php $khBad = ((int)($row['khach_trang_thai'] ?? 1) === 0); ?>
                                <?php if ($khBad): ?>
                                    <span class="btn btn-sm btn-secondary disabled">
                                        Khách không nghiêm túc
                                    </span>
                                <?php else: ?>
                                    <a href="?route=admin.assign&id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-warning">
                                        Phân công
                                    </a>
                                <?php endif; ?>
                            
                            <?php elseif ($row['trang_thai'] == 'DA_GIAO'): ?>
                                <span class="btn btn-sm btn-info disabled">
                                    Đã giao
                                </span>
                            
                            <?php elseif ($row['trang_thai'] == 'HOAN_TAT'): ?>
                                <span class="btn btn-sm btn-success disabled">
                                    Hoàn tất
                                </span>
                            
                            <?php else: ?>
                                <span class="btn btn-sm btn-secondary disabled">
                                    Đang xử lý
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($row['hoa_don_id'])): ?>
                                <a href="?route=invoice.show&id=<?= (int)$row['hoa_don_id'] ?>" class="btn btn-sm btn-outline-dark ms-1">Hóa đơn</a>
                                <?php if (!empty($row['hoa_don_da_thanh_toan'])): ?>
                                    <span class="badge bg-success ms-1">Đã TT</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Card list cho dien thoai -->
    <div class="d-block d-md-none">
        <?php foreach ($jobs as $row): ?>
            <div class="job-card p-3 mb-2 bg-white">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="job-title">
                            #<?= $row['id'] ?> - <?= htmlspecialchars($row['tieu_de']) ?>
                        </div>
                        <div class="job-meta text-muted">
                            <?= htmlspecialchars($row['ten_danh_muc'] ?? 'Không rõ') ?>
                            <?php if (!empty($row['co_trong_goi'])): ?>
                                <span class="badge bg-info">Trọn gói – tư vấn vật tư</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <?php
                        $status = $row['trang_thai'] ?? 'MOI';
                        
                        switch ($status) {
                            case 'MOI':
                                echo '<span class="badge bg-warning text-dark">Mới</span>';
                                break;
                        
                            case 'DA_GIAO':
                                echo '<span class="badge bg-info">Đã giao</span>';
                                break;
                        
                            case 'DANG_DI_CHUYEN':
                                echo '<span class="badge bg-primary">Đang di chuyển</span>';
                                break;
                        
                            case 'DANG_LAM':
                                echo '<span class="badge bg-primary">Đang làm</span>';
                                break;
                        
                            case 'BAO_CAO':
                                echo '<span class="badge bg-secondary">Báo cáo</span>';
                                break;
                        
                            case 'CHO_THANH_TOAN':
                                echo '<span class="badge bg-dark">Chờ thanh toán</span>';
                                break;
                        
                            case 'HOAN_TAT':
                                echo '<span class="badge bg-success">Hoàn tất</span>';
                                break;
                        
                            default:
                                echo '<span class="badge bg-light text-dark">Không rõ</span>';
                        }
                        ?>
                    </div>
                </div>

                <div class="mt-2 job-meta">
                    <div><strong>Thợ:</strong>
                        <?= $row['ten_tho'] ? htmlspecialchars($row['ten_tho']) : '<span class="text-muted">Chưa giao</span>' ?>
                    </div>
                    <div><strong>Khách:</strong>
                        <?= !empty($row['ten_khach']) ? htmlspecialchars($row['ten_khach']) : '<span class="text-muted">Không rõ</span>' ?>
                        <?php if (!empty($row['sdt_khach'])): ?>
                            <span class="text-muted"> (<?= htmlspecialchars($row['sdt_khach']) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div><strong>Địa chỉ:</strong> <?= htmlspecialchars($row['dia_chi']) ?></div>
                </div>

                <div class="mt-2 text-end">
                    <?php if ($row['trang_thai'] == 'MOI'): ?>
                        <?php $khBad = ((int)($row['khach_trang_thai'] ?? 1) === 0); ?>
                        <?php if ($khBad): ?>
                            <span class="btn btn-sm btn-secondary disabled">
                                Khách không nghiêm túc
                            </span>
                        <?php else: ?>
                            <a href="?route=admin.assign&id=<?= $row['id'] ?>"
                               class="btn btn-sm btn-warning">
                               Phân công
                            </a>
                        <?php endif; ?>
                    
                    <?php elseif ($row['trang_thai'] == 'DA_GIAO'): ?>
                        <span class="btn btn-sm btn-info disabled">
                            Đã giao
                        </span>
                    
                    <?php elseif ($row['trang_thai'] == 'HOAN_TAT'): ?>
                        <span class="btn btn-sm btn-success disabled">
                            Hoàn tất
                        </span>
                    
                    <?php else: ?>
                        <span class="btn btn-sm btn-secondary disabled">
                            Đang xử lý
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($row['hoa_don_id'])): ?>
                        <a href="?route=invoice.show&id=<?= (int)$row['hoa_don_id'] ?>" class="btn btn-sm btn-outline-dark">Hóa đơn</a>
                        <?php if (!empty($row['hoa_don_da_thanh_toan'])): ?>
                            <span class="badge bg-success">Đã TT</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>

</div>

</body>
</html>
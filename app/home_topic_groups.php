<?php
/**
 * Dự phòng khi chưa chạy migration `sql/nhom_chu_de_trang_chu.sql` hoặc bảng trống.
 * Nguồn chính: DB (quản lý tại Admin → Chủ đề trang chủ). Không sửa file này trừ khi cần fallback tĩnh.
 */
return [
    [
        'title' => 'Điện – nước',
        'items' => [
            'Lắp đặt, sửa chữa thiết bị điện – nước (dân dụng)',
            'Lắp đặt, sửa chữa thiết bị điện (công nghiệp)',
            'Lắp đặt, sửa chữa điện mặt trời',
            'Lắp đặt, sửa chữa camera, thiết bị giám sát, chấm công…',
            'Lắp đặt, sửa chữa máy tính, máy in, máy photocopy, thiết bị mạng',
            'Lắp đặt, sửa chữa máy lạnh, hệ thống làm mát',
        ],
    ],
    [
        'title' => 'Sắt thép – cơ khí',
        'items' => [
            'Làm mái hiên, mái kính, mái kéo, mái tôn…',
            'Làm cổng, hàng rào, cửa đi, cửa sổ…',
            'Làm nhà xưởng, nhà kho',
            'Làm nhà tiền chế, văn phòng, shop',
            'Chế tạo, sửa chữa vật dụng sắt thép',
        ],
    ],
    [
        'title' => 'Xây – sửa nhà',
        'items' => [
            'Thiết kế nhà',
            'Xây dựng nhà trọn gói giá rẻ',
            'Xây dựng nhà trọn gói cao cấp',
            'Thi công nhà theo yêu cầu',
            'Decor, hoàn thiện nội thất',
        ],
    ],
    [
        'title' => 'Nội thất',
        'items' => [
            'Làm tủ, giường, bàn ghế, kệ bằng thép',
            'Làm tủ, giường, bàn ghế, kệ bằng nhôm',
            'Làm tủ, giường, bàn ghế, kệ bằng gỗ',
            'Làm tủ, giường, bàn ghế, kệ bằng nhựa',
        ],
    ],
    [
        'title' => 'Nông nghiệp',
        'items' => [
            'Cày xới',
            'Làm vườn, cắt cỏ',
            'Bón phân, xịt thuốc',
            'Tưới tiêu',
            'Xe chuyên chở',
        ],
    ],
];

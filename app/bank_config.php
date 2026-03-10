<?php
/**
 * Cau hinh ngan hang de tao ma VietQR cho hoa don.
 * Ban dien thong tin va goi VietQR::url($ma_hoa_don, $tong_tien) de lay link anh QR.
 */
return [
    'bank_id'       => 'BIDV',           // Ma ngan hang: TCB, VCB, MB, ...
    'account_no'    => '6612075561',              // So tai khoan
    'account_name'  => 'TRAN THANH PHONG',              // Ten chu tai khoan (hien thi tren QR)
    'template'      => 'compact',       // compact | print
];

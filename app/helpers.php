<?php

function render($view, $data = [])
{
    extract($data);

    require __DIR__ . '/../views/layout/header.php';
    require __DIR__ . '/../views/' . $view . '.php';
    require __DIR__ . '/../views/layout/footer.php';
}

/**
 * Lay gia tri cau hinh theo ma (bang cau_hinh). Tra ve string, neu khong co tra ve $mac_dinh.
 */
function cau_hinh($ma, $mac_dinh = '0') {
    static $cache = null;
    if ($cache === null) {
        global $mysqli;
        $cache = [];
        if (isset($mysqli)) {
            $res = @$mysqli->query("SELECT ma, gia_tri FROM cau_hinh");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $cache[$r['ma']] = $r['gia_tri'];
                }
            }
        }
    }
    return $cache[$ma] ?? $mac_dinh;
}

/**
 * Tao URL anh VietQR de khach thanh toan.
 * Tra ve null neu chua cau hinh account_no.
 */
function vietqr_url($ma_hoa_don, $tong_tien_vnd)
{
    $cfg = file_exists(__DIR__ . '/bank_config.php') ? require __DIR__ . '/bank_config.php' : [];
    $bank_id = $cfg['bank_id'] ?? 'TCB';
    $account_no = trim($cfg['account_no'] ?? '');
    $account_name = $cfg['account_name'] ?? '';
    $template = $cfg['template'] ?? 'compact';
    if ($account_no === '') {
        return null;
    }
    $amount = (int) $tong_tien_vnd;
    $add_info = $ma_hoa_don;
    return 'https://img.vietqr.io/image/' . $bank_id . '-' . $account_no . '-' . $template . '.jpg?amount=' . $amount . '&addInfo=' . rawurlencode($add_info) . '&accountName=' . rawurlencode($account_name);
}
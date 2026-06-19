<?php

/**
 * Thẻ thông tin vật tư theo nhóm (vat_tu_nhom_the / vat_tu_kho_the).
 *
 * Quy ước: toàn bộ mô tả + thông số lưu trong cột mo_ta, mỗi dòng «ma: giá trị».
 * vat_tu_kho_the đồng bộ từ mo_ta để code quét nhanh theo mã thẻ.
 */

function vat_tu_the_tables_ready($mysqli): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (!isset($mysqli)) {
        return $ready = false;
    }
    $rc = @$mysqli->query("SHOW TABLES LIKE 'vat_tu_nhom_the'");
    $ready = ($rc && $rc->num_rows > 0);
    return $ready;
}

function vat_tu_the_normalize_ma(string $ma): string
{
    $ma = mb_strtolower(trim($ma), 'UTF-8');
    $ma = preg_replace('/[^a-z0-9_]/', '', $ma);
    return substr($ma, 0, 30);
}

function vat_tu_the_flatten_value(string $val): string
{
    return preg_replace('/\s+/u', ' ', trim($val));
}

/**
 * @return list<array{id:int, nhom_id:int, ma:string, ten:string, trang_thai:int}>
 */
function vat_tu_nhom_the_list($mysqli, int $nhom_id, bool $activeOnly = true, ?string $loai = null): array
{
    if (!vat_tu_the_tables_ready($mysqli) || $nhom_id <= 0) {
        return [];
    }

    $sql = "
        SELECT id, nhom_id, ma, ten, trang_thai
        FROM vat_tu_nhom_the
        WHERE nhom_id = ?
    ";
    if ($activeOnly) {
        $sql .= " AND trang_thai = 1";
    }
    $sql .= " ORDER BY id ASC";

    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $nhom_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
}

/** @return array<int, string> the_id => gia_tri */
function vat_tu_kho_the_map($mysqli, int $vat_tu_id): array
{
    if (!vat_tu_the_tables_ready($mysqli) || $vat_tu_id <= 0) {
        return [];
    }
    $stmt = $mysqli->prepare("SELECT the_id, gia_tri FROM vat_tu_kho_the WHERE vat_tu_id = ?");
    $stmt->bind_param('i', $vat_tu_id);
    $stmt->execute();
    $out = [];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $out[(int)$row['the_id']] = (string)($row['gia_tri'] ?? '');
    }
    return $out;
}

/** @return array<string, string> */
function vat_tu_parse_tagged_lines(string $blob): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $blob) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, ':') === false) {
            continue;
        }
        [$ma, $val] = array_map('trim', explode(':', $line, 2));
        $ma = vat_tu_the_normalize_ma($ma);
        if ($ma === '' || $val === '') {
            continue;
        }
        $out[$ma] = $val;
    }
    return $out;
}

/** Lưu mo_ta + đồng bộ tất cả thẻ nhóm vào vat_tu_kho_the. */
function vat_tu_save_mo_ta($mysqli, int $vat_tu_id, int $nhom_id, string $mo_ta): string
{
    $mo_ta = trim($mo_ta);
    if ($vat_tu_id <= 0) {
        return $mo_ta;
    }

    $stmt = $mysqli->prepare("UPDATE vat_tu_kho SET mo_ta = ? WHERE id = ?");
    $stmt->bind_param('si', $mo_ta, $vat_tu_id);
    $stmt->execute();

    if (!vat_tu_the_tables_ready($mysqli) || $nhom_id <= 0) {
        return $mo_ta;
    }

    $parsed = vat_tu_parse_tagged_lines($mo_ta);
    $groupTags = vat_tu_nhom_the_list($mysqli, $nhom_id, false);

    foreach ($groupTags as $def) {
        $theId = (int)($def['id'] ?? 0);
        $ma = vat_tu_the_normalize_ma((string)($def['ma'] ?? ''));
        $val = trim((string)($parsed[$ma] ?? ''));

        if ($val === '') {
            $del = $mysqli->prepare("DELETE FROM vat_tu_kho_the WHERE vat_tu_id = ? AND the_id = ?");
            $del->bind_param('ii', $vat_tu_id, $theId);
            $del->execute();
            continue;
        }

        $up = $mysqli->prepare("
            INSERT INTO vat_tu_kho_the (vat_tu_id, the_id, gia_tri)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE gia_tri = VALUES(gia_tri), updated_at = NOW()
        ");
        $up->bind_param('iis', $vat_tu_id, $theId, $val);
        $up->execute();
    }

    return $mo_ta;
}

/** Ghép mo_ta từ cột DB hoặc thẻ đã lưu (hiển thị form sửa). */
function vat_tu_mo_ta_for_form($mysqli, int $vat_tu_id, string $mo_ta_db = ''): string
{
    $mo_ta_db = trim($mo_ta_db);
    if ($mo_ta_db !== '') {
        return $mo_ta_db;
    }
    if ($vat_tu_id <= 0 || !vat_tu_the_tables_ready($mysqli)) {
        return '';
    }

    $stmt = $mysqli->prepare("
        SELECT t.ma, kt.gia_tri
        FROM vat_tu_kho_the kt
        JOIN vat_tu_nhom_the t ON t.id = kt.the_id
        WHERE kt.vat_tu_id = ? AND TRIM(kt.gia_tri) <> ''
        ORDER BY t.id ASC
    ");
    $stmt->bind_param('i', $vat_tu_id);
    $stmt->execute();
    $lines = [];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $ma = vat_tu_the_normalize_ma((string)($row['ma'] ?? ''));
        $val = trim((string)($row['gia_tri'] ?? ''));
        if ($ma !== '' && $val !== '') {
            $lines[] = $ma . ': ' . $val;
        }
    }
    return implode("\n", $lines);
}

function vat_tu_kho_tag_map($mysqli, int $vat_tu_id): array
{
    if (!vat_tu_the_tables_ready($mysqli) || $vat_tu_id <= 0) {
        return [];
    }
    $stmt = $mysqli->prepare("
        SELECT t.ma, kt.gia_tri
        FROM vat_tu_kho_the kt
        JOIN vat_tu_nhom_the t ON t.id = kt.the_id
        WHERE kt.vat_tu_id = ? AND TRIM(kt.gia_tri) <> ''
    ");
    $stmt->bind_param('i', $vat_tu_id);
    $stmt->execute();
    $out = [];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $ma = vat_tu_the_normalize_ma((string)($row['ma'] ?? ''));
        if ($ma !== '') {
            $out[$ma] = trim((string)($row['gia_tri'] ?? ''));
        }
    }
    return $out;
}

function vat_tu_kho_the_as_map($mysqli, int $vat_tu_id): array
{
    return vat_tu_kho_tag_map($mysqli, $vat_tu_id);
}

function vat_tu_all_tagged_data($mysqli, int $vat_tu_id, string $mo_ta = '', string $the_dong = ''): array
{
    $out = vat_tu_parse_tagged_lines($mo_ta);
    foreach (vat_tu_parse_tagged_lines($the_dong) as $ma => $val) {
        if (!isset($out[$ma])) {
            $out[$ma] = $val;
        }
    }
    foreach (vat_tu_kho_tag_map($mysqli, $vat_tu_id) as $ma => $val) {
        if (!isset($out[$ma])) {
            $out[$ma] = $val;
        }
    }
    return $out;
}

function vat_tu_all_specs($mysqli, int $vat_tu_id, string $mo_ta = '', string $the_dong = ''): array
{
    return vat_tu_all_tagged_data($mysqli, $vat_tu_id, $mo_ta, $the_dong);
}

function vat_tu_all_mo_ta_blocks($mysqli, int $vat_tu_id, string $mo_ta = ''): array
{
    return vat_tu_all_tagged_data($mysqli, $vat_tu_id, $mo_ta, '');
}

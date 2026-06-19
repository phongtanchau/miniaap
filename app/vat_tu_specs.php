<?php

/**
 * Đọc thông số từ mo_ta vật tư kho (format «Tên: giá trị» mỗi dòng).
 *
 * @return array<string, string> key chuẩn hóa => giá trị
 */
function vat_tu_spec_key_normalize(string $key): string
{
    $key = mb_strtolower(trim($key), 'UTF-8');
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a',
        'ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a','è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e',
        'ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e','ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o',
        'ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o','ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u',
        'ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u','ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
    ];
    $key = strtr($key, $map);
    $key = preg_replace('/[^a-z0-9]+/', '_', $key);
    return trim((string) $key, '_');
}

function vat_tu_parse_mo_ta_specs(string $mo_ta): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $mo_ta) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, ':') === false) {
            continue;
        }
        [$key, $val] = array_map('trim', explode(':', $line, 2));
        if ($key === '' || $val === '') {
            continue;
        }
        $out[vat_tu_spec_key_normalize($key)] = $val;
    }
    return $out;
}

/**
 * Lấy thông số số: ưu tiên thẻ (ma ngắn), sau đó mo_ta legacy.
 *
 * @param array<string> $keyHints ví dụ ['wp', 'p', 'cong_suat_wp']
 */
function vat_tu_spec_number($mysqli, int $vat_tu_id, array $keyHints, string $mo_ta = '', string $the_dong = ''): ?float
{
    require_once __DIR__ . '/vat_tu_the.php';
    $specs = vat_tu_all_specs($mysqli, $vat_tu_id, $mo_ta, $the_dong);
    foreach ($keyHints as $hint) {
        $norm = vat_tu_spec_key_normalize($hint);
        $short = vat_tu_the_normalize_ma($hint);
        $val = $specs[$short] ?? $specs[$norm] ?? null;
        if ($val === null) {
            continue;
        }
        $n = preg_replace('/[^\d.,]/', '', $val);
        $n = str_replace(',', '.', $n);
        if ($n !== '' && is_numeric($n)) {
            return (float) $n;
        }
    }
    return null;
}

/** Lấy đoạn mô tả theo mã thẻ text (vd. ung_dung, bao_hanh). */
function vat_tu_mo_ta_block($mysqli, int $vat_tu_id, string $ma, string $mo_ta = ''): string
{
    require_once __DIR__ . '/vat_tu_the.php';
    $ma = vat_tu_the_normalize_ma($ma);
    $blocks = vat_tu_all_mo_ta_blocks($mysqli, $vat_tu_id, $mo_ta);
    return $blocks[$ma] ?? '';
}

<?php

/**
 * Biểu giá bán lẻ điện EVN áp dụng từ 10/05/2025 (QĐ 1279/QĐ-BCT, QĐ 14/2025/QĐ-TTg).
 * Giá đơn vị: đồng/kWh chưa VAT. Hóa đơn thực tế = tiền điện + VAT 8%.
 */
final class ElectricityTariff
{
    public const VAT_RATE = 0.08;

    /** @var list<array{to: int, price: float}> */
    public const SINH_HOAT_TIERS = [
        ['to' => 100, 'price' => 1984],
        ['to' => 200, 'price' => 2380],
        ['to' => 400, 'price' => 2998],
        ['to' => 700, 'price' => 3571],
        ['to' => PHP_INT_MAX, 'price' => 3967],
    ];

    /** Điện kinh doanh dịch vụ — hạ áp dưới 6 kV (Nhóm 3.3) */
    public const DICH_VU_HA_AP = [
        'normal' => 3152,
        'low'    => 1918,
        'peak'   => 5422,
    ];

    /**
     * Tỷ lệ mặc định khi ước tính hóa đơn dịch vụ không có chi tiết khung giờ.
     * Có thể điều chỉnh sau khi bổ sung nhập % từng khung giờ.
     *
     * @var array{normal: float, low: float, peak: float}
     */
    public const DICH_VU_DEFAULT_PROFILE = [
        'normal' => 0.60,
        'low'    => 0.10,
        'peak'   => 0.30,
    ];

    public static function billFromKwhSinhHoat(float $kwh): float
    {
        $kwh = max(0, $kwh);
        $prev = 0;
        $remaining = $kwh;
        $subtotal = 0.0;

        foreach (self::SINH_HOAT_TIERS as $tier) {
            $band = $tier['to'] === PHP_INT_MAX ? $remaining : ($tier['to'] - $prev);
            $inBand = min($remaining, $band);
            $subtotal += $inBand * $tier['price'];
            $remaining -= $inBand;
            $prev = $tier['to'];
            if ($remaining <= 0) {
                break;
            }
        }

        return round($subtotal * (1 + self::VAT_RATE));
    }

    public static function averagePriceDichVu(?array $profile = null): float
    {
        $profile = $profile ?? self::DICH_VU_DEFAULT_PROFILE;
        $rates = self::DICH_VU_HA_AP;
        $sum = 0.0;
        foreach ($profile as $band => $ratio) {
            $sum += ($rates[$band] ?? 0) * $ratio;
        }
        return $sum;
    }

    public static function billFromKwhDichVu(float $kwh, ?array $profile = null): float
    {
        $kwh = max(0, $kwh);
        $avg = self::averagePriceDichVu($profile);
        return round($kwh * $avg * (1 + self::VAT_RATE));
    }

    /**
     * Ước tính tổng kWh từ số tiền hóa đơn (đã gồm VAT).
     */
    public static function kwhFromBill(string $loai, float $billVnd, ?array $profile = null): float
    {
        $billVnd = max(0, $billVnd);
        if ($billVnd <= 0) {
            return 0.0;
        }

        if ($loai === 'dich_vu') {
            $avg = self::averagePriceDichVu($profile);
            if ($avg <= 0) {
                return 0.0;
            }
            return round($billVnd / ($avg * (1 + self::VAT_RATE)), 1);
        }

        $lo = 0.0;
        $hi = 50000.0;
        while ($hi - $lo > 0.05) {
            $mid = ($lo + $hi) / 2;
            if (self::billFromKwhSinhHoat($mid) < $billVnd) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        return round(($lo + $hi) / 2, 1);
    }

    /**
     * @return array{
     *   loai: string,
     *   bill_vnd: float,
     *   day_pct: float,
     *   total_kwh: float,
     *   day_kwh: float,
     *   night_kwh: float,
     *   avg_price_vat: float,
     *   profile: array<string, float>|null
     * }
     */
    public static function estimateUsage(string $loai, float $billVnd, float $dayPct, ?array $profile = null): array
    {
        $loai = $loai === 'dich_vu' ? 'dich_vu' : 'sinh_hoat';
        $dayPct = max(0, min(100, $dayPct));
        $profile = $loai === 'dich_vu' ? ($profile ?? self::DICH_VU_DEFAULT_PROFILE) : null;

        $totalKwh = self::kwhFromBill($loai, $billVnd, $profile);
        $dayKwh = round($totalKwh * $dayPct / 100, 1);
        $nightKwh = round(max(0, $totalKwh - $dayKwh), 1);

        if ($loai === 'dich_vu') {
            $avg = self::averagePriceDichVu($profile);
        } else {
            $avg = $totalKwh > 0
                ? ($billVnd / (1 + self::VAT_RATE)) / $totalKwh
                : 0;
        }

        return [
            'loai'          => $loai,
            'bill_vnd'      => $billVnd,
            'day_pct'       => $dayPct,
            'total_kwh'     => $totalKwh,
            'day_kwh'       => $dayKwh,
            'night_kwh'     => $nightKwh,
            'avg_price_vat' => round($avg * (1 + self::VAT_RATE)),
            'profile'       => $profile,
        ];
    }
}

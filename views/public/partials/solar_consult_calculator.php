<?php
/**
 * Công cụ tư vấn điện mặt trời — nhúng vào bài viết qua shortcode [solar_calculator].
 */
require_once __DIR__ . '/../../../app/electricity_tariff.php';

$sinhHoatForJs = array_map(static function (array $tier): array {
    return [
        'to'    => $tier['to'] === PHP_INT_MAX ? 999999 : $tier['to'],
        'price' => $tier['price'],
    ];
}, ElectricityTariff::SINH_HOAT_TIERS);

$tariffJson = json_encode([
    'vat' => ElectricityTariff::VAT_RATE,
    'sinhHoat' => $sinhHoatForJs,
    'dichVu' => ElectricityTariff::DICH_VU_HA_AP,
    'dichVuProfile' => ElectricityTariff::DICH_VU_DEFAULT_PROFILE,
], JSON_UNESCAPED_UNICODE);
?>

<div class="solar-calc-widget card border-0 shadow-sm my-4" id="solarCalcWidget">
    <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, rgba(6,61,140,.08), rgba(11,94,215,.12));">
        <div class="d-flex align-items-center gap-2">
            <span class="fs-4" aria-hidden="true">☀️</span>
            <div>
                <div class="fw-bold" style="color: var(--app-blue);">Ước tính mức tiêu thụ điện</div>
                <div class="small text-muted">Nhập hóa đơn tháng gần nhất để tính kWh — bước đầu tư vấn lắp điện mặt trời</div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <form id="solarCalcForm" class="row g-3" novalidate>
            <div class="col-12">
                <label for="solarBillAmount" class="form-label fw-semibold">Số tiền điện đã đóng tháng gần nhất (đồng)</label>
                <div class="input-group">
                    <input type="text" inputmode="numeric" class="form-control" id="solarBillAmount"
                           placeholder="Ví dụ: 1.500.000" autocomplete="off" required>
                    <span class="input-group-text">đ</span>
                </div>
                <div class="form-text">Nhập tổng tiền trên hóa đơn EVN (đã gồm VAT 8%).</div>
            </div>

            <div class="col-md-6">
                <label for="solarDayPct" class="form-label fw-semibold">Tỉ lệ điện dùng ban ngày</label>
                <div class="input-group">
                    <input type="number" class="form-control" id="solarDayPct" min="0" max="100" step="1" value="60" required>
                    <span class="input-group-text">%</span>
                </div>
                <div class="form-text">Ước lượng % điện tiêu thụ từ 6h–18h (phù hợp với năng lượng mặt trời).</div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Loại điện</label>
                <div class="d-flex flex-column gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="solarElecType" id="solarTypeSH" value="sinh_hoat" checked>
                        <label class="form-check-label" for="solarTypeSH">Điện sinh hoạt (hộ gia đình)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="solarElecType" id="solarTypeDV" value="dich_vu">
                        <label class="form-check-label" for="solarTypeDV">Điện kinh doanh / dịch vụ (hạ áp)</label>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary w-100">Tính mức tiêu thụ điện</button>
            </div>
        </form>

        <div id="solarCalcResult" class="mt-4 d-none" aria-live="polite">
            <div class="alert border-0 mb-3" style="background: rgba(219,234,254,0.45); border: 1px solid var(--app-border) !important;">
                <div class="fw-bold mb-2" style="color: var(--app-blue);">Kết quả ước tính</div>
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="small text-muted">Tổng điện</div>
                        <div class="fs-5 fw-bold" id="solarResTotal">—</div>
                        <div class="small text-muted">kWh/tháng</div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Ban ngày</div>
                        <div class="fs-5 fw-bold text-warning" id="solarResDay">—</div>
                        <div class="small text-muted">kWh</div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Ban đêm</div>
                        <div class="fs-5 fw-bold text-primary" id="solarResNight">—</div>
                        <div class="small text-muted">kWh</div>
                    </div>
                </div>
            </div>
            <p class="small text-muted mb-2" id="solarCalcNote"></p>
            <div class="accordion" id="solarTariffAccordion">
                <div class="accordion-item border-0">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed py-2 small fw-semibold" type="button"
                                data-bs-toggle="collapse" data-bs-target="#solarTariffBody">
                            Xem bảng giá điện đang áp dụng (EVN 2025/2026)
                        </button>
                    </h2>
                    <div id="solarTariffBody" class="accordion-collapse collapse" data-bs-parent="#solarTariffAccordion">
                        <div class="accordion-body small p-0 pt-2" id="solarTariffTables"></div>
                    </div>
                </div>
            </div>
            <div class="mt-3 p-3 rounded" style="background: #f8fafc; border: 1px dashed var(--app-border);">
                <div class="small fw-semibold text-muted mb-1">Bước tiếp theo (đang phát triển)</div>
                <ul class="small text-muted mb-0 ps-3">
                    <li>Ước tính công suất tấm pin phù hợp</li>
                    <li>Tính tiết kiệm điện & thời gian hoàn vốn</li>
                    <li>Gợi ý cấu hình hệ thống & báo giá sơ bộ</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const TARIFF = <?= $tariffJson ?>;

    function parseVndInput(raw) {
        const n = parseInt(String(raw).replace(/[^\d]/g, ''), 10);
        return isNaN(n) ? 0 : n;
    }

    function formatVnd(n) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(n));
    }

    function billFromKwhSinhHoat(kwh) {
        let prev = 0, remaining = Math.max(0, kwh), subtotal = 0;
        for (const tier of TARIFF.sinhHoat) {
            const cap = tier.to > 1e9 ? remaining : (tier.to - prev);
            const inBand = Math.min(remaining, cap);
            subtotal += inBand * tier.price;
            remaining -= inBand;
            prev = tier.to;
            if (remaining <= 0) break;
        }
        return Math.round(subtotal * (1 + TARIFF.vat));
    }

    function avgPriceDichVu(profile) {
        const rates = TARIFF.dichVu;
        return profile.normal * rates.normal + profile.low * rates.low + profile.peak * rates.peak;
    }

    function kwhFromBill(loai, billVnd) {
        if (billVnd <= 0) return 0;
        if (loai === 'dich_vu') {
            const avg = avgPriceDichVu(TARIFF.dichVuProfile);
            return Math.round((billVnd / (avg * (1 + TARIFF.vat))) * 10) / 10;
        }
        let lo = 0, hi = 50000;
        while (hi - lo > 0.05) {
            const mid = (lo + hi) / 2;
            if (billFromKwhSinhHoat(mid) < billVnd) lo = mid;
            else hi = mid;
        }
        return Math.round(((lo + hi) / 2) * 10) / 10;
    }

    function buildTariffTables(loai) {
        if (loai === 'dich_vu') {
            const p = TARIFF.dichVuProfile;
            const r = TARIFF.dichVu;
            const avg = avgPriceDichVu(p);
            return `
                <p class="mb-2"><strong>Điện kinh doanh dịch vụ — hạ áp dưới 6 kV</strong> (QĐ 1279/QĐ-BCT, chưa VAT):</p>
                <table class="table table-sm table-bordered mb-2">
                    <thead><tr><th>Khung giờ</th><th>Giá (đ/kWh)</th><th>Tỷ lệ ước tính</th></tr></thead>
                    <tbody>
                        <tr><td>Bình thường</td><td>${formatVnd(r.normal)}</td><td>${Math.round(p.normal * 100)}%</td></tr>
                        <tr><td>Thấp điểm</td><td>${formatVnd(r.low)}</td><td>${Math.round(p.low * 100)}%</td></tr>
                        <tr><td>Cao điểm</td><td>${formatVnd(r.peak)}</td><td>${Math.round(p.peak * 100)}%</td></tr>
                    </tbody>
                </table>
                <p class="text-muted mb-0">Giá bình quân ước tính: <strong>${formatVnd(Math.round(avg))}</strong> đ/kWh (chưa VAT) → <strong>${formatVnd(Math.round(avg * (1 + TARIFF.vat)))}</strong> đ/kWh sau VAT.</p>`;
        }
        const rows = TARIFF.sinhHoat.map((t, i) => {
            const labels = ['Bậc 1: 0–100', 'Bậc 2: 101–200', 'Bậc 3: 201–400', 'Bậc 4: 401–700', 'Bậc 5: từ 701'];
            const vat = Math.round(t.price * (1 + TARIFF.vat));
            return `<tr><td>${labels[i]}</td><td>${formatVnd(t.price)}</td><td>${formatVnd(vat)}</td></tr>`;
        }).join('');
        return `
            <p class="mb-2"><strong>Điện sinh hoạt 5 bậc</strong> (QĐ 14/2025/QĐ-TTg, từ 10/05/2025):</p>
            <table class="table table-sm table-bordered mb-0">
                <thead><tr><th>Bậc</th><th>Giá chưa VAT</th><th>Giá sau VAT 8%</th></tr></thead>
                <tbody>${rows}</tbody>
            </table>`;
    }

    const form = document.getElementById('solarCalcForm');
    const billInput = document.getElementById('solarBillAmount');
    const resultBox = document.getElementById('solarCalcResult');

    billInput.addEventListener('input', function () {
        const v = parseVndInput(this.value);
        if (v > 0) this.value = formatVnd(v);
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const bill = parseVndInput(billInput.value);
        const dayPct = Math.max(0, Math.min(100, parseFloat(document.getElementById('solarDayPct').value) || 0));
        const loai = document.querySelector('input[name="solarElecType"]:checked')?.value || 'sinh_hoat';

        if (bill < 10000) {
            alert('Vui lòng nhập số tiền điện hợp lệ (tối thiểu 10.000 đ).');
            billInput.focus();
            return;
        }

        const totalKwh = kwhFromBill(loai, bill);
        const dayKwh = Math.round(totalKwh * dayPct / 100 * 10) / 10;
        const nightKwh = Math.round((totalKwh - dayKwh) * 10) / 10;

        document.getElementById('solarResTotal').textContent = formatVnd(totalKwh);
        document.getElementById('solarResDay').textContent = formatVnd(dayKwh);
        document.getElementById('solarResNight').textContent = formatVnd(nightKwh);

        const loaiLabel = loai === 'dich_vu' ? 'điện kinh doanh/dịch vụ (hạ áp)' : 'điện sinh hoạt 5 bậc';
        let note = `Ước tính từ hóa đơn <strong>${formatVnd(bill)} đ</strong> theo biểu giá <strong>${loaiLabel}</strong>. `;
        note += `Ban ngày chiếm <strong>${dayPct}%</strong> → khoảng <strong>${formatVnd(dayKwh)} kWh</strong> có thể tận dụng điện mặt trời.`;
        if (loai === 'dich_vu') {
            note += ' Điện dịch vụ tính theo giá bình quân 3 khung giờ (có thể điều chỉnh chi tiết ở bước sau).';
        }
        document.getElementById('solarCalcNote').innerHTML = note;
        document.getElementById('solarTariffTables').innerHTML = buildTariffTables(loai);

        resultBox.classList.remove('d-none');
        resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
})();
</script>

<style>
.solar-calc-widget .form-control:focus,
.solar-calc-widget .form-check-input:focus {
    border-color: var(--app-blue);
    box-shadow: 0 0 0 .2rem rgba(6, 61, 140, .15);
}
.solar-calc-widget .accordion-button:not(.collapsed) {
    background: rgba(219, 234, 254, 0.35);
    color: var(--app-blue);
}
</style>

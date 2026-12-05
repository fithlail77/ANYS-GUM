@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- KPI CARDS                                       --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="row" id="kpi-section">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Aset</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="kpi-total">-</div>
                            <div class="text-xs text-muted" id="kpi-new-month">+0 bulan ini</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-boxes fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Kondisi Baik</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="kpi-baik">-</div>
                            <div class="text-xs text-muted" id="kpi-baik-pct">0% dari total</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Rusak / Disposal</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="kpi-rusak">-</div>
                            <div class="text-xs text-muted" id="kpi-rusak-pct">0% dari total</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Nilai Buku</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="kpi-bookvalue">-</div>
                            <div class="text-xs text-muted" id="kpi-depreciation">depresiasi total</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- BARIS 2: PENCARIAN CEPAT (Compact)              --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow border-left-primary">
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-primary text-white"><i class="fas fa-search"></i></span>
                                </div>
                                <input type="text" id="searchCode" class="form-control border-left-0" placeholder="Scan barcode atau ketik nomor aset (contoh: 202401-GUM-0001)" autofocus>
                                <div class="input-group-append">
                                    <button class="btn btn-primary" id="btnSearch" type="button">Cari</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mt-2 mt-md-0">
                            <button class="btn btn-success btn-block" id="btnOpenScanner">
                                <i class="fas fa-camera"></i> Scan Kamera
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- BARIS 3: CHART ROW 1 (Same Height)              --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="row">
        {{-- Trend Aset Baru (Line) --}}
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card shadow d-flex flex-column" style="height: 320px;">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-line"></i> Trend Aset Baru (12 Bulan)</h6>
                </div>
                <div class="card-body flex-grow-1 p-3">
                    <div style="height: 100%; position: relative;">
                        <canvas id="chartMonthlyTrend"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kondisi Aset (Donut) --}}
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card shadow d-flex flex-column" style="height: 320px;">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-pie"></i> Kondisi Aset</h6>
                </div>
                <div class="card-body flex-grow-1 d-flex align-items-center justify-content-center p-3">
                    <div style="width: 100%; max-width: 220px;">
                        <canvas id="chartCondition"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- BARIS 4: CHART ROW 2 (3 equal cols)             --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="row">
        <div class="col-xl-4 col-lg-4 mb-4">
            <div class="card shadow d-flex flex-column" style="height: 300px;">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-layer-group"></i> Aset per Kategori</h6>
                </div>
                <div class="card-body flex-grow-1 p-3">
                    <div style="height: 100%; position: relative;">
                        <canvas id="chartCategory"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-4 mb-4">
            <div class="card shadow d-flex flex-column" style="height: 300px;">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-building"></i> Aset per Departemen</h6>
                </div>
                <div class="card-body flex-grow-1 d-flex align-items-center justify-content-center p-3">
                    <div style="width: 100%; max-width: 200px;">
                        <canvas id="chartDepartment"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-4 mb-4">
            <div class="card shadow d-flex flex-column" style="height: 300px;">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-exchange-alt"></i> Transfer per Bulan</h6>
                </div>
                <div class="card-body flex-grow-1 p-3">
                    <div style="height: 100%; position: relative;">
                        <canvas id="chartTransfer"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- BARIS 5: TOP DEPRESIASI                         --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-sort-amount-down"></i> Top 5 Depresiasi Tertinggi</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="tableTopDepr">
                            <thead class="thead-light">
                                <tr>
                                    <th>No. Aset</th>
                                    <th>Nama Aset</th>
                                    <th>Kategori</th>
                                    <th class="text-right">Nilai Perolehan</th>
                                    <th class="text-right">Depresiasi</th>
                                    <th class="text-center" style="width: 120px;">%</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- BARIS 6: AI INSIGHT PANEL                       --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow border-left-warning">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-warning">
                        <i class="fas fa-robot"></i> AI Analytics Insight
                    </h6>
                    <button class="btn btn-sm btn-outline-warning" id="btnRefreshAi">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card-body">
                    <div id="ai-loading" class="text-center py-4" style="display: none;">
                        <i class="fa fa-spinner fa-spin fa-2x text-warning"></i>
                        <p class="mt-2 text-muted">AI sedang menganalisis data aset...</p>
                    </div>
                    <div id="ai-content">
                        <div class="text-center py-3 text-muted">
                            <i class="fas fa-robot fa-2x mb-2"></i>
                            <p>Klik <strong>Refresh</strong> untuk menghasilkan insight AI terbaru.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- MODALS                                         --}}
    {{-- ═══════════════════════════════════════════════ --}}

    <!-- Modal Scanner Kamera -->
    <div class="modal fade" id="modal-Scanner" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Scan QR / Barcode Asset</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="closeScanner">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0">
                    <div id="reader" style="width: 100%; background: #000;"></div>
                    <div id="scannerPlaceholder" class="text-center p-5 text-muted">
                        <i class="fas fa-video-slash fa-3x mb-3"></i>
                        <p>Menginisialisasi Kamera...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Asset -->
    <div class="modal fade" id="modal-ShowDataAsset" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Data Asset</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ═══════════════════════════════════════════════
    // CHART INSTANCES
    // ═══════════════════════════════════════════════
    let chartMonthlyTrend, chartCondition, chartCategory, chartDepartment, chartTransfer;

    const chartColors = {
        primary: '#4e73df', success: '#1cc88a', danger: '#e74a3b',
        info: '#36b9cc', warning: '#f6c23e', secondary: '#858796',
    };

    function formatRupiah(val) {
        return 'Rp ' + Number(val).toLocaleString('id-ID');
    }

    function hexToRgba(hex, alpha) {
        const r = parseInt(hex.slice(1, 3), 16);
        const g = parseInt(hex.slice(3, 5), 16);
        const b = parseInt(hex.slice(5, 7), 16);
        return `rgba(${r},${g},${b},${alpha})`;
    }

    // Default Chart.js options
    Chart.defaults.font.family = "'Nunito', sans-serif";
    Chart.defaults.color = '#858796';

    // ═══════════════════════════════════════════════
    // LOAD KPI STATS
    // ═══════════════════════════════════════════════
    function loadKpi() {
        $.get('{{ route("dashboard.stats") }}', function (d) {
            $('#kpi-total').text(d.total.toLocaleString('id-ID'));
            $('#kpi-new-month').html(`<i class="fas fa-arrow-${d.month_change >= 0 ? 'up text-success' : 'down text-danger'}"></i> ${d.new_this_month} aset baru bulan ini`);
            $('#kpi-baik').text(d.baik.toLocaleString('id-ID'));
            $('#kpi-baik-pct').text(`${Number(d.baik_pct).toFixed(2)}% dari total`);
            $('#kpi-rusak').text((d.rusak + d.disposal).toLocaleString('id-ID'));
            $('#kpi-rusak-pct').text(`${(Number(d.rusak_pct) + Number(d.disposal_pct)).toFixed(2)}% dari total`);
            $('#kpi-bookvalue').text(formatRupiah(d.book_value));
            $('#kpi-depreciation').text(`${formatRupiah(d.total_depreciation)} total depresiasi`);
        });
    }

    // ═══════════════════════════════════════════════
    // LOAD CHARTS
    // ═══════════════════════════════════════════════
    function loadCharts() {
        $.get('{{ route("dashboard.charts") }}', function (d) {

            // -- Line: Monthly Trend --
            if (chartMonthlyTrend) chartMonthlyTrend.destroy();
            chartMonthlyTrend = new Chart(document.getElementById('chartMonthlyTrend'), {
                type: 'line',
                data: {
                    labels: d.monthly_trend.labels,
                    datasets: [{
                        label: 'Aset Baru',
                        data: d.monthly_trend.data,
                        borderColor: chartColors.primary,
                        backgroundColor: hexToRgba(chartColors.primary, 0.1),
                        borderWidth: 2, pointRadius: 4, fill: true, tension: 0.3,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } },
                        x: { grid: { display: false } },
                    },
                },
            });

            // -- Doughnut: Condition --
            if (chartCondition) chartCondition.destroy();
            chartCondition = new Chart(document.getElementById('chartCondition'), {
                type: 'doughnut',
                data: {
                    labels: d.condition.labels,
                    datasets: [{
                        data: d.condition.data,
                        backgroundColor: d.condition.colors,
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 15, usePointStyle: true } },
                    },
                },
            });

            // -- Horizontal Bar: Category --
            if (chartCategory) chartCategory.destroy();
            chartCategory = new Chart(document.getElementById('chartCategory'), {
                type: 'bar',
                data: {
                    labels: d.category.labels,
                    datasets: [{
                        label: 'Jumlah',
                        data: d.category.data,
                        backgroundColor: hexToRgba(chartColors.info, 0.8),
                        borderRadius: 4,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 } },
                        y: { grid: { display: false } },
                    },
                },
            });

            // -- Doughnut: Department --
            if (chartDepartment) chartDepartment.destroy();
            const deptColors = ['#4e73df', '#1cc88a', '#f6c23e', '#e74a3b', '#36b9cc', '#858796'];
            chartDepartment = new Chart(document.getElementById('chartDepartment'), {
                type: 'doughnut',
                data: {
                    labels: d.department.labels,
                    datasets: [{
                        data: d.department.data,
                        backgroundColor: deptColors.slice(0, d.department.labels.length),
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    cutout: '55%',
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true } },
                    },
                },
            });

            // -- Bar: Transfer Trend --
            if (chartTransfer) chartTransfer.destroy();
            chartTransfer = new Chart(document.getElementById('chartTransfer'), {
                type: 'bar',
                data: {
                    labels: d.transfer_trend.labels,
                    datasets: [{
                        label: 'Transfer',
                        data: d.transfer_trend.data,
                        backgroundColor: hexToRgba(chartColors.warning, 0.8),
                        borderRadius: 4,
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } },
                        x: { grid: { display: false } },
                    },
                },
            });

            // -- Top Depreciation Table --
            const tbody = $('#tableTopDepr tbody');
            tbody.empty();
            d.top_depr.forEach(function (a) {
                tbody.append(`
                    <tr>
                        <td><small>${a.number}</small></td>
                        <td>${a.name}</td>
                        <td><span class="badge badge-secondary">${a.category}</span></td>
                        <td class="text-right">Rp ${a.cost.toLocaleString('id-ID')}</td>
                        <td class="text-right text-danger">Rp ${a.depr.toLocaleString('id-ID')}</td>
                        <td class="text-center">
                            <div class="progress" style="height: 16px; min-width: 60px;">
                                <div class="progress-bar bg-danger" style="width: ${a.pct}%">${a.pct}%</div>
                            </div>
                        </td>
                    </tr>
                `);
            });
        }).fail(function(xhr) {
            console.error('Gagal memuat data chart:', xhr.responseText);
            toastr.error('Gagal memuat data grafik. Silakan refresh halaman.');
        });
    }

    // ═══════════════════════════════════════════════
    // AI INSIGHT
    // ═══════════════════════════════════════════════
    function loadAiInsight() {
        $('#ai-loading').show();
        $('#ai-content').hide();

        $.get('{{ route("dashboard.ai-insight") }}', function (d) {
            // Convert markdown-like bold to HTML
            let html = d.insight
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/\n/g, '<br>')
                .replace(/- /g, '&bull; ');

            $('#ai-content').html(`
                <div class="mb-2"><small class="text-muted"><i class="fas fa-database"></i> Sumber: ${d.source}</small></div>
                <div class="ai-text" style="line-height: 1.8; font-size: 0.95rem;">${html}</div>
            `);
            $('#ai-loading').hide();
            $('#ai-content').fadeIn();
        }).fail(function () {
            $('#ai-content').html('<div class="alert alert-danger mb-0">Gagal memuat insight AI. Silakan coba lagi.</div>');
            $('#ai-loading').hide();
            $('#ai-content').fadeIn();
        });
    }

    $('#btnRefreshAi').on('click', loadAiInsight);

    // ═══════════════════════════════════════════════
    // SEARCH / SCANNER (from original dashboard)
    // ═══════════════════════════════════════════════
    let html5QrCode;

    function showAssetDetail(assetId) {
        const url = "{{ route('assets.show', ':id') }}".replace(':id', assetId);
        const modal = $('#modal-ShowDataAsset');
        const modalBody = modal.find('.modal-body');
        modalBody.html('<div class="text-center p-5"><i class="fa fa-spinner fa-spin fa-3x text-primary"></i><p class="mt-2">Memuat data...</p></div>');
        modal.modal('show');
        $.ajax({
            url: url, type: 'GET',
            success: function(response) { modalBody.html(response); },
            error: function() { modalBody.html('<div class="alert alert-danger">Gagal memuat data.</div>'); }
        });
    }

    function searchAsset(code) {
        code = code.toString().trim();
        if (!code) return;
        $.ajax({
            url: "{{ url('assets/find-by-code') }}/" + encodeURIComponent(code),
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    showAssetDetail(response.id);
                    $('#searchCode').val('');
                } else {
                    toastr.error(response.message);
                    $('#searchCode').select();
                }
            },
            error: function() {
                toastr.error('Terjadi kesalahan sistem saat mencari data.');
            }
        });
    }

    $('#searchCode').on('keypress', function(e) { if (e.which == 13) searchAsset($(this).val()); });
    $('#btnSearch').on('click', function() { searchAsset($('#searchCode').val()); });

    $('#btnOpenScanner').on('click', function () {
        $('#modal-Scanner').modal('show');
        setTimeout(() => {
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("reader");
            }
            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 250, height: 250 } },
                (decodedText) => {
                    html5QrCode.stop().then(() => {
                        $('#modal-Scanner').modal('hide');
                        searchAsset(decodedText);
                    });
                }
            ).then(() => {
                $('#scannerPlaceholder').hide();
            }).catch((err) => {
                toastr.error("Gagal mengakses kamera.");
                $('#modal-Scanner').modal('hide');
            });
        }, 500);
    });

    $('#modal-Scanner').on('hidden.bs.modal', function () {
        if (html5QrCode) {
            html5QrCode.stop().catch(() => {});
            $('#scannerPlaceholder').show();
        }
    });

    // ═══════════════════════════════════════════════
    // INITIAL LOAD
    // ═══════════════════════════════════════════════
    loadKpi();
    loadCharts();
    loadAiInsight();

});
</script>
@endpush

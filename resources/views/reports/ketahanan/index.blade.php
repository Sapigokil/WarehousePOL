@extends('layouts.app')
@section('title', 'Analitik Ketahanan Stok Gudang')

@push('styles')
<style>
    .form-card { background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; }
    .stat-card { background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; transition: transform 0.15s ease, box-shadow 0.15s ease; text-decoration: none; display: block; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08); }
    .stat-card.active-filter { border-width: 2px; }
    .table-ketahanan { width: 100%; border-collapse: collapse; }
    .table-ketahanan th { background-color: #f8fafc; color: #475569; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; padding: 11px 12px; border-bottom: 2px solid #e2e8f0; vertical-align: middle; }
    .table-ketahanan td { padding: 9px 12px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
    .progress-thin { height: 6px; border-radius: 999px; background-color: #e2e8f0; }
    .nav-tabs-ketahanan .nav-link { font-weight: 700; font-size: 0.85rem; color: #64748b; border: 1px solid transparent; border-top-left-radius: 8px; border-top-right-radius: 8px; padding: 10px 18px; }
    .nav-tabs-ketahanan .nav-link:hover { color: #1e293b; background-color: #f8fafc; }
    .nav-tabs-ketahanan .nav-link.active { color: var(--primary-color, #0d6efd); background-color: #ffffff; border-color: #e2e8f0 #e2e8f0 #ffffff; }
    .exp-row-clickable { cursor: pointer; transition: background-color 0.12s ease; }
    .exp-row-clickable:hover { background-color: #f8fafc; }
    .exp-row-clickable .chevron-icon { transition: transform 0.2s ease; }
    .exp-row-clickable[aria-expanded="true"] { background-color: #eff6ff; }
    .exp-row-clickable[aria-expanded="true"] .chevron-icon { transform: rotate(90deg); color: #0d6efd; }
    .detail-collapse-box { background-color: #f8fafc; border-top: 1px dashed #cbd5e1; border-bottom: 2px solid #e2e8f0; }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0">
            <i class="fa-solid fa-shield-halved text-theme me-2"></i> Ketahanan Stok Gudang
        </h5>
        <small class="text-muted">Pemantauan estimasi ketahanan stok materiil (<code>Rate Usage &gt; 0</code>) sebagai acuan pengajuan order Inbound dari pusat.</small>
    </div>
    <div class="d-flex gap-2">
        @can('Setting Menu')
            <a href="{{ route('settings.rate.index') }}" class="btn btn-sm btn-outline-secondary fw-bold shadow-sm">
                <i class="fa-solid fa-sliders me-1"></i> Atur Rate Usage
            </a>
        @endcan
    </div>
</div>

<!-- NAVIGASI TAB -->
<ul class="nav nav-tabs nav-tabs-ketahanan mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'standar' ? 'active' : '' }}"
           href="{{ route('ketahanan.index', array_filter(['tab' => 'standar', 'category_id' => $categoryId, 'status' => $statusFilter, 'search' => $search])) }}">
            <i class="fa-solid fa-gauge-high me-1"></i> Ketahanan Rate Usage
            <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-1">{{ $summaryStandar['total_item'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'experimental' ? 'active' : '' }}"
           href="{{ route('ketahanan.index', array_filter(['tab' => 'experimental', 'category_id' => $categoryId, 'status' => $statusFilter, 'search' => $search])) }}">
            <i class="fa-solid fa-flask-vial me-1 text-primary"></i> Experimental (Year-to-Year {{ $lastYear }} – {{ $nextYear }})
            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary ms-1">Beta</span>
        </a>
    </li>
</ul>

<!-- KARTU RINGKASAN STATUS KETAHANAN (DINAMIS SESUAI TAB AKTIF) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('ketahanan.index', array_filter(['tab' => $activeTab, 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ !$statusFilter ? 'border-primary active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">Total Dipantau</span>
                    <h4 class="fw-bold text-dark mb-0 mt-1">{{ number_format($activeSummary['total_item'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Materiil aktif (Rate &gt; 0)</small>
                </div>
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-boxes-stacked fs-5"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('ketahanan.index', array_filter(['tab' => $activeTab, 'status' => 'kritis', 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ $statusFilter === 'kritis' ? 'border-danger active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-danger fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">
                        {{ $activeTab === 'experimental' ? 'Kritis (< 2 Bln / < Peak)' : 'Kritis (< 2 Bulan)' }}
                    </span>
                    <h4 class="fw-bold text-danger mb-0 mt-1">{{ number_format($activeSummary['kritis'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Prioritas order pusat</small>
                </div>
                <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('ketahanan.index', array_filter(['tab' => $activeTab, 'status' => 'waspada', 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ $statusFilter === 'waspada' ? 'border-warning active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-warning fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">
                        {{ $activeTab === 'experimental' ? 'Waspada (2-5 Bln / < ' . $lastYear . ')' : 'Waspada (2 - 5 Bulan)' }}
                    </span>
                    <h4 class="fw-bold text-dark mb-0 mt-1">{{ number_format($activeSummary['waspada'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Persiapan pengajuan</small>
                </div>
                <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-clock fs-5"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('ketahanan.index', array_filter(['tab' => $activeTab, 'status' => 'aman', 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ $statusFilter === 'aman' ? 'border-success active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-success fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">
                        {{ $activeTab === 'experimental' ? 'Aman (> 5 Bln & ≥ ' . $lastYear . ')' : 'Aman (> 5 Bulan)' }}
                    </span>
                    <h4 class="fw-bold text-success mb-0 mt-1">{{ number_format($activeSummary['aman'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Stok mencukupi</small>
                </div>
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-circle-check fs-5"></i>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- KONTEN UTAMA -->
<div class="form-card shadow-sm p-4 mb-4">
    <!-- BARIS FILTER -->
    <form action="{{ route('ketahanan.index') }}" method="GET" class="row g-2 align-items-center mb-3">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <div class="col-12 col-md-3">
            <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Semua Kategori --</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ (string) $categoryId === (string) $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Semua Status Ketahanan --</option>
                <option value="kritis" {{ $statusFilter === 'kritis' ? 'selected' : '' }}>Kritis</option>
                <option value="waspada" {{ $statusFilter === 'waspada' ? 'selected' : '' }}>Waspada</option>
                <option value="aman" {{ $statusFilter === 'aman' ? 'selected' : '' }}>Aman</option>
            </select>
        </div>
        <div class="col-12 col-md-4">
            <div class="input-group input-group-sm">
                <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode materiil..." value="{{ $search ?? '' }}">
                <button type="submit" class="btn btn-light border"><i class="fa-solid fa-magnifying-glass"></i></button>
            </div>
        </div>
        @if($search || $categoryId || $statusFilter)
            <div class="col-12 col-md-2 text-md-end">
                <a href="{{ route('ketahanan.index', ['tab' => $activeTab]) }}" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </a>
            </div>
        @endif
    </form>

    @if($activeTab === 'standar')
        <!-- =============================================================== -->
        <!-- TAB 1: KETAHANAN RATE USAGE                                     -->
        <!-- =============================================================== -->
        <div class="table-responsive">
            <table class="table-ketahanan">
                <thead>
                    <tr>
                        <th width="4%" class="text-center">No</th>
                        <th width="32%">Nama Barang / Materiil</th>
                        <th width="13%">Kategori</th>
                        <th width="13%" class="text-end">Stok Gudang</th>
                        <th width="12%" class="text-end">Rate Usage</th>
                        <th width="15%" class="text-center">Estimasi Bertahan</th>
                        <th width="11%" class="text-center">Perkiraan Habis</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($standarMaterials as $index => $material)
                        @php
                            $percent = min(100, round(($material->months_left / 6) * 100));
                            $barColor = $material->std_status_code === 'kritis'
                                ? 'bg-danger'
                                : ($material->std_status_code === 'waspada' ? 'bg-warning' : 'bg-success');
                        @endphp
                        <tr>
                            <td class="text-center fw-bold text-muted" style="font-size: 0.85rem;">{{ $index + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark d-block" style="font-size: 0.85rem;">{{ $material->name }}</span>
                                @if($material->parent)
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                        <i class="fa-solid fa-folder me-1"></i>Induk: {{ $material->parent->name }}
                                    </small>
                                @endif
                                @if($material->code && $material->code !== '-')
                                    <small class="text-muted" style="font-size: 0.72rem;">Kode: {{ $material->code }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 0.73rem;">
                                    {{ $material->category->name ?? '-' }}
                                </span>
                            </td>
                            <td class="text-end fw-bold {{ $material->current_stock <= 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 0.85rem;">
                                {{ number_format($material->current_stock, 0, ',', '.') }}
                                <small class="text-muted fw-normal">{{ $material->satuan }}</small>
                            </td>
                            <td class="text-end fw-semibold text-dark" style="font-size: 0.85rem;">
                                {{ number_format($material->rate_usage, 0, ',', '.') }}
                                <small class="text-muted fw-normal">/ bln</small>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $material->std_badge_class }} px-2 py-1 mb-1" style="font-size: 0.75rem;">
                                    @if($material->current_stock <= 0)
                                        0 Bulan (Habis)
                                    @else
                                        {{ $material->months_left }} Bulan (±{{ number_format($material->days_left, 0, ',', '.') }} hr)
                                    @endif
                                </span>
                                <div class="progress progress-thin mx-auto" style="max-width: 110px;">
                                    <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $percent }}%"></div>
                                </div>
                            </td>
                            <td class="text-center" style="font-size: 0.8rem;">
                                @if($material->current_stock <= 0)
                                    <span class="text-danger fw-bold">Sekarang</span>
                                @else
                                    <span class="text-dark fw-semibold">{{ $material->estimasi_habis }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted bg-white">
                                <i class="fa-solid fa-shield-halved fs-2 mb-2 opacity-25"></i>
                                <p class="mb-0 small">Tidak ada materiil dengan <code>rate_usage &gt; 0</code> yang sesuai dengan filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <!-- =============================================================== -->
        <!-- TAB 2: EXPERIMENTAL (YEAR-TO-YEAR 3-LINE + COLLAPSIBLE CURVE)   -->
        <!-- =============================================================== -->
        <div class="alert alert-primary bg-primary bg-opacity-10 border-0 text-dark py-2 px-3 mb-3 d-flex align-items-start gap-2" style="font-size: 0.8rem;">
            <i class="fa-solid fa-flask-vial text-primary mt-1"></i>
            <div>
                <strong>Perbandingan Year-to-Year (Januari – Desember):</strong> <strong>Klik pada baris materiil</strong> untuk melihat kurva 3 garis:
                <span class="text-danger fw-bold">Garis Merah</span> = Tahun Lalu ({{ $lastYear }}),
                <span class="text-primary fw-bold">Garis Biru</span> = Tahun Ini ({{ $thisYear }}), dan
                <span class="text-success fw-bold">Garis Hijau</span> = Proyeksi Tahun Depan ({{ $nextYear }}) — berhenti otomatis di bulan saat stok habis.
            </div>
        </div>

        <div class="table-responsive">
            <table class="table-ketahanan">
                <thead>
                    <tr>
                        <th width="4%" class="text-center">No</th>
                        <th width="23%">Nama Barang / Materiil</th>
                        <th width="11%" class="text-end">Stok Gudang</th>
                        <th width="14%" class="text-end">Keluar {{ $lastYear }} vs {{ $thisYear }}<br><small class="text-muted fw-normal">(Jan – Des)</small></th>
                        <th width="13%" class="text-center">Puncak {{ $lastYear }}<br><small class="text-muted fw-normal">(Peak Bulanan)</small></th>
                        <th width="15%" class="text-center">Simulasi Habis<br><small class="text-muted fw-normal">(Pola {{ $lastYear }})</small></th>
                        <th width="20%">Analisa & Status Siklus</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expMaterials as $index => $material)
                        @php
                            $collapseId = 'expDetailRow_' . $material->id;
                            $canvasId = 'expChart_' . $material->id;
                        @endphp
                        <tr class="exp-row-clickable"
                            data-bs-toggle="collapse"
                            data-bs-target="#{{ $collapseId }}"
                            aria-expanded="false"
                            aria-controls="{{ $collapseId }}">
                            <td class="text-center fw-bold text-muted" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-chevron-right chevron-icon me-1" style="font-size: 0.7rem;"></i>{{ $index + 1 }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark d-block" style="font-size: 0.85rem;">{{ $material->name }}</span>
                                <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.68rem;">
                                    {{ $material->category->name ?? '-' }}
                                </span>
                                <small class="text-muted d-block mt-1" style="font-size: 0.71rem;">
                                    <i class="fa-solid fa-wave-square me-1"></i>{{ $material->exp_pattern }}
                                </small>
                            </td>
                            <td class="text-end fw-bold {{ $material->current_stock <= 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 0.85rem;">
                                {{ number_format($material->current_stock, 0, ',', '.') }}
                                <small class="text-muted fw-normal d-block" style="font-size: 0.7rem;">{{ $material->satuan }}</small>
                            </td>
                            <td class="text-end" style="font-size: 0.8rem;">
                                <div class="text-danger fw-semibold" title="Total Tahun Lalu ({{ $lastYear }})">
                                    {{ $lastYear }}: {{ number_format($material->exp_last_total, 0, ',', '.') }}
                                </div>
                                <div class="text-primary fw-bold" title="Realisasi Tahun Ini ({{ $thisYear }})">
                                    {{ $thisYear }}: {{ number_format($material->exp_this_total, 0, ',', '.') }}
                                </div>
                            </td>
                            <td class="text-center" style="font-size: 0.82rem;">
                                @if($material->exp_peak_qty > 0)
                                    <span class="fw-bold text-dark d-block">{{ number_format($material->exp_peak_qty, 0, ',', '.') }}</span>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size: 0.7rem;">
                                        {{ $material->exp_peak_label }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $material->exp_badge_class }} px-2 py-1 d-inline-block mb-1" style="font-size: 0.74rem;">
                                    {{ $material->exp_depletion_label }}
                                </span>
                                @if($material->exp_shortage_qty > 0 && $material->current_stock > 0 && $material->exp_last_total > 0)
                                    <small class="text-danger fw-bold d-block" style="font-size: 0.7rem;">
                                        Defisit: -{{ number_format($material->exp_shortage_qty, 0, ',', '.') }}
                                    </small>
                                @endif
                            </td>
                            <td style="font-size: 0.78rem;">
                                <span class="text-dark d-block">{{ $material->exp_note }}</span>
                                <small class="text-primary fw-semibold" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-chart-line me-1"></i>Klik untuk kurva bulanan
                                </small>
                            </td>
                        </tr>

                        <!-- COLLAPSIBLE DETAIL ROW: KURVA PENGGUNAAN BULANAN (3 GARIS) -->
                        <tr class="collapse exp-detail-collapse" id="{{ $collapseId }}" data-canvas-id="{{ $canvasId }}">
                            <td colspan="7" class="p-0">
                                <div class="detail-collapse-box p-3 p-md-4">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;">
                                                <i class="fa-solid fa-chart-area text-primary me-1"></i> Kurva Penggunaan Bulanan (Jan – Des): {{ $material->name }}
                                            </h6>
                                            <small class="text-muted" style="font-size: 0.75rem;">
                                                <span class="text-danger fw-bold">● Merah:</span> Aktual {{ $lastYear }} &nbsp;|&nbsp;
                                                <span class="text-primary fw-bold">● Biru:</span> Tahun Ini ({{ $thisYear }}) &nbsp;|&nbsp;
                                                <span class="text-success fw-bold">● Hijau:</span> Proyeksi Tahun Depan ({{ $nextYear }}) &mdash; berhenti saat stok habis
                                            </small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2" style="font-size: 0.75rem;">
                                            <span class="badge bg-white text-dark border px-2 py-1">
                                                Stok Saat Ini: <strong class="text-primary">{{ number_format($material->current_stock, 0, ',', '.') }} {{ $material->satuan }}</strong>
                                            </span>
                                            <span class="badge bg-white text-dark border px-2 py-1">
                                                Estimasi Habis: <strong class="text-danger">{{ $material->exp_depletion_label }}</strong>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="bg-white border rounded p-3" style="position: relative; height: 270px; width: 100%;">
                                        <canvas id="{{ $canvasId }}" data-chart='@json($material->chart_payload)'></canvas>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted bg-white">
                                <i class="fa-solid fa-flask-vial fs-2 mb-2 opacity-25"></i>
                                <p class="mb-0 small">Tidak ada materiil dengan <code>rate_usage &gt; 0</code> yang sesuai dengan filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if($activeTab === 'experimental')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const renderedCharts = {};

    document.querySelectorAll('.exp-detail-collapse').forEach(function (collapseEl) {
        collapseEl.addEventListener('shown.bs.collapse', function () {
            const canvasId = collapseEl.dataset.canvasId;
            if (!canvasId || renderedCharts[canvasId]) {
                return;
            }

            const canvas = document.getElementById(canvasId);
            if (!canvas) {
                return;
            }

            const payload = JSON.parse(canvas.dataset.chart || '{}');
            const redSeries = payload.red_series || [];
            const blueSeries = payload.blue_series || [];
            const greenSeries = payload.green_series || [];
            const currentMoIdx = payload.current_mo_idx ?? 0;
            const stopYear = payload.stop_year; // 'this' atau 'next' atau null
            const stopMoIdx = payload.stop_mo_idx;
            const satuan = payload.satuan || '';

            // Styling titik untuk Garis Biru (Tahun Ini)
            const bluePointRadius = blueSeries.map(function (val, idx) {
                if (val === null) return 0;
                if (stopYear === 'this' && stopMoIdx !== null && idx === stopMoIdx) return 7;
                return 4;
            });
            const bluePointBg = blueSeries.map(function (val, idx) {
                if (stopYear === 'this' && stopMoIdx !== null && idx === stopMoIdx) return '#dc2626';
                if (idx > currentMoIdx) return '#ffffff';
                return '#0d6efd';
            });
            const bluePointBorder = blueSeries.map(function (val, idx) {
                if (stopYear === 'this' && stopMoIdx !== null && idx === stopMoIdx) return '#991b1b';
                return '#0d6efd';
            });

            // Styling titik untuk Garis Hijau (Tahun Depan)
            const greenPointRadius = greenSeries.map(function (val, idx) {
                if (val === null) return 0;
                if (stopYear === 'next' && stopMoIdx !== null && idx === stopMoIdx) return 7;
                return 4;
            });
            const greenPointBg = greenSeries.map(function (val, idx) {
                if (stopYear === 'next' && stopMoIdx !== null && idx === stopMoIdx) return '#dc2626';
                return '#ffffff';
            });
            const greenPointBorder = greenSeries.map(function (val, idx) {
                if (stopYear === 'next' && stopMoIdx !== null && idx === stopMoIdx) return '#991b1b';
                return '#16a34a';
            });

            renderedCharts[canvasId] = new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [
                        {
                            label: payload.last_year_label || 'Tahun Lalu',
                            data: redSeries,
                            borderColor: '#dc2626',
                            backgroundColor: 'rgba(220, 38, 38, 0.08)',
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#dc2626',
                            tension: 0.25,
                            fill: false
                        },
                        {
                            label: payload.this_year_label || 'Tahun Ini',
                            data: blueSeries,
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.10)',
                            borderWidth: 2.5,
                            pointRadius: bluePointRadius,
                            pointHoverRadius: 7,
                            pointBackgroundColor: bluePointBg,
                            pointBorderColor: bluePointBorder,
                            pointBorderWidth: 2,
                            tension: 0.25,
                            spanGaps: false,
                            fill: true,
                            segment: {
                                borderDash: function (ctx) {
                                    return ctx.p0DataIndex >= currentMoIdx ? [6, 4] : undefined;
                                }
                            }
                        },
                        {
                            label: payload.next_year_label || 'Tahun Depan',
                            data: greenSeries,
                            borderColor: '#16a34a',
                            backgroundColor: 'rgba(22, 163, 74, 0.08)',
                            borderWidth: 2.5,
                            borderDash: [6, 4],
                            pointRadius: greenPointRadius,
                            pointHoverRadius: 7,
                            pointBackgroundColor: greenPointBg,
                            pointBorderColor: greenPointBorder,
                            pointBorderWidth: 2,
                            tension: 0.25,
                            spanGaps: false,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                font: { size: 12, weight: 'bold' }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    if (context.parsed.y === null || context.parsed.y === undefined) {
                                        return null;
                                    }
                                    const valFormatted = new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                    let suffix = '';
                                    if (context.datasetIndex === 1) {
                                        if (stopYear === 'this' && stopMoIdx !== null && context.dataIndex === stopMoIdx) {
                                            suffix = ' (STOK HABIS DI BULAN INI)';
                                        } else if (context.dataIndex > currentMoIdx) {
                                            suffix = ' (Proyeksi)';
                                        } else {
                                            suffix = ' (Aktual)';
                                        }
                                    } else if (context.datasetIndex === 2) {
                                        if (stopYear === 'next' && stopMoIdx !== null && context.dataIndex === stopMoIdx) {
                                            suffix = ' (STOK HABIS DI BULAN INI)';
                                        } else {
                                            suffix = ' (Proyeksi)';
                                        }
                                    }
                                    return context.dataset.label + ': ' + valFormatted + ' ' + satuan + suffix;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return new Intl.NumberFormat('id-ID').format(value);
                                }
                            },
                            grid: {
                                color: '#f1f5f9'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        });
    });
});
</script>
@endif
@endpush
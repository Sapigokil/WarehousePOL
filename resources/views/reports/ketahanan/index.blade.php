@extends('layouts.app')
@section('title', 'Analitik Ketahanan Stok Gudang')

@push('styles')
<style>
    .form-card { background: #ffffff; border-radius: 8px; border: 1px solid #cbd5e1; }
    .stat-card { background: #ffffff; border-radius: 8px; border: 1px solid #cbd5e1; transition: transform 0.15s ease, box-shadow 0.15s ease; text-decoration: none; display: block; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08); }
    .stat-card.active-filter { border-width: 2px; }

    /* Tabel Utama dengan Batas Tegas */
    .table-wrapper-ketahanan {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow-x: auto;
        background: #ffffff;
    }
    .table-ketahanan {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .table-ketahanan thead th {
        background-color: #f1f5f9;
        color: #334155;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        padding: 12px 14px;
        border-bottom: 2px solid #94a3b8;
        vertical-align: middle;
        white-space: nowrap;
    }
    .table-ketahanan tbody td {
        padding: 12px 14px;
        vertical-align: middle;
        border-bottom: 1px solid #cbd5e1;
    }

    /* Zebra Striping untuk Tab Standar */
    .table-standar tbody tr:nth-child(odd) { background-color: #ffffff; }
    .table-standar tbody tr:nth-child(even) { background-color: #f8fafc; }
    .table-standar tbody tr:hover { background-color: #eff6ff !important; }

    /* Zebra Striping & Hover untuk Tab Experimental (Pasangan Baris Utama + Collapse) */
    .exp-row-clickable {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .exp-row-clickable.row-odd { background-color: #ffffff; }
    .exp-row-clickable.row-even { background-color: #f8fafc; }
    .exp-row-clickable:hover { background-color: #eff6ff !important; }

    /* Garis Aksen Status di Sisi Kiri Baris */
    .row-accent-kritis td:first-child { border-left: 4px solid #dc2626; }
    .row-accent-waspada td:first-child { border-left: 4px solid #f59e0b; }
    .row-accent-aman td:first-child { border-left: 4px solid #16a34a; }

    /* State Saat Baris Dibuka (Expanded) */
    .exp-row-clickable .chevron-icon { transition: transform 0.2s ease; color: #64748b; }
    .exp-row-clickable[aria-expanded="true"] {
        background-color: #e0f2fe !important;
    }
    .exp-row-clickable[aria-expanded="true"] td {
        border-bottom-color: #93c5fd;
    }
    .exp-row-clickable[aria-expanded="true"] .chevron-icon {
        transform: rotate(90deg);
        color: #0284c7;
    }

    /* Panel Detail Collapse */
    .exp-matrix-collapse td {
        padding: 0 !important;
        border-bottom: none !important;
    }
    .detail-collapse-box {
        background-color: #f0f9ff;
        border-left: 4px solid #0284c7;
        border-bottom: 2px solid #94a3b8;
        box-shadow: inset 0 3px 6px rgba(15, 23, 42, 0.05);
    }

    .progress-thin { height: 6px; border-radius: 999px; background-color: #e2e8f0; }
    .nav-tabs-ketahanan .nav-link { font-weight: 700; font-size: 0.85rem; color: #64748b; border: 1px solid transparent; border-top-left-radius: 8px; border-top-right-radius: 8px; padding: 10px 18px; }
    .nav-tabs-ketahanan .nav-link:hover { color: #1e293b; background-color: #f8fafc; }
    .nav-tabs-ketahanan .nav-link.active { color: var(--primary-color, #0d6efd); background-color: #ffffff; border-color: #cbd5e1 #cbd5e1 #ffffff; }

    /* Tabel Matriks 12 Bulan di Dalam Collapse */
    .table-matrix { width: 100%; border-collapse: collapse; background: #ffffff; }
    .table-matrix th { background-color: #1e293b; color: #ffffff; font-size: 0.72rem; font-weight: 700; text-align: center; padding: 8px 6px; border: 1px solid #334155; white-space: nowrap; }
    .table-matrix td { font-size: 0.76rem; text-align: center; padding: 8px 6px; border: 1px solid #cbd5e1; white-space: nowrap; }
    .cell-aman { background-color: #f0fdf4; color: #166534; }
    .cell-order { background-color: #fefce8; color: #854d0e; }
    .cell-habis { background-color: #fef2f2; color: #991b1b; }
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
            <i class="fa-solid fa-flask-vial me-1 text-primary"></i> Experimental (Proyeksi Order H-3 Berbasis {{ $baseYear }})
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
                        {{ $activeTab === 'experimental' ? 'Kritis (Wajib Order / < Peak)' : 'Kritis (< 2 Bulan)' }}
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
                        {{ $activeTab === 'experimental' ? 'Waspada (Habis 4-6 Bln / < ' . $baseYear . ')' : 'Waspada (2 - 5 Bulan)' }}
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
                        {{ $activeTab === 'experimental' ? 'Aman (> 6 Bln & ≥ ' . $baseYear . ')' : 'Aman (> 5 Bulan)' }}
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
        <div class="table-wrapper-ketahanan">
            <table class="table-ketahanan table-standar">
                <thead>
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th width="31%">Nama Barang / Materiil</th>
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
                        <tr class="row-accent-{{ $material->std_status_code }}">
                            <td class="text-center fw-bold text-muted" style="font-size: 0.85rem;">{{ $index + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark d-block" style="font-size: 0.86rem;">{{ $material->name }}</span>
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
                                <span class="badge bg-white text-secondary border px-2 py-1" style="font-size: 0.73rem;">
                                    {{ $material->category->name ?? '-' }}
                                </span>
                            </td>
                            <td class="text-end fw-bold {{ $material->current_stock <= 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 0.86rem;">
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
        <!-- TAB 2: EXPERIMENTAL (MATRIKS 12 BULAN MAJU + ORDER H-3 + SIM)   -->
        <!-- =============================================================== -->
        <div class="alert alert-primary bg-primary bg-opacity-10 border border-primary border-opacity-25 text-dark py-2 px-3 mb-3 d-flex align-items-start gap-2" style="font-size: 0.8rem;">
            <i class="fa-solid fa-flask-vial text-primary mt-1"></i>
            <div>
                <strong>Proyeksi Pengadaan H-3 Bulan (Acuan Data Jan – Des {{ $baseYear }}):</strong>
                Perhitungan murni memakai pola keluar <strong>{{ $baseYear }}</strong> (<code>rate_usage</code> hanya dipakai sebagai filter item). <strong>Jadwal Wajib Order</strong> otomatis ditetapkan <strong>3 bulan sebelum stok habis</strong>. Klik pada baris untuk membuka <strong>Matriks 12 Bulan Maju ({{ $forwardMonths[0]['full'] }} – {{ $forwardMonths[11]['full'] }})</strong> &amp; simulator order.
            </div>
        </div>

        <div class="table-wrapper-ketahanan">
            <table class="table-ketahanan">
                <thead>
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th width="23%">Nama Barang / Materiil</th>
                        <th width="11%" class="text-end">Stok Gudang</th>
                        <th width="13%" class="text-end">Total Keluar {{ $baseYear }}<br><small class="text-muted fw-normal">(Jan – Des)</small></th>
                        <th width="13%" class="text-center">Puncak {{ $baseYear }}<br><small class="text-muted fw-normal">(Peak Bulanan)</small></th>
                        <th width="13%" class="text-center">Estimasi Habis<br><small class="text-muted fw-normal">(Pola {{ $baseYear }})</small></th>
                        <th width="13%" class="text-center">Jadwal Wajib Order<br><small class="text-muted fw-normal">(H-3 Bulan)</small></th>
                        <th width="9%" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expMaterials as $index => $material)
                        @php
                            $collapseId = 'expMatrixRow_' . $material->id;
                            $zebraClass = $index % 2 === 0 ? 'row-odd' : 'row-even';
                        @endphp
                        <tr class="exp-row-clickable {{ $zebraClass }} row-accent-{{ $material->exp_status_code }}"
                            data-bs-toggle="collapse"
                            data-bs-target="#{{ $collapseId }}"
                            aria-expanded="false"
                            aria-controls="{{ $collapseId }}">
                            <td class="text-center fw-bold text-muted" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-chevron-right chevron-icon me-1" style="font-size: 0.72rem;"></i>{{ $index + 1 }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark d-block" style="font-size: 0.86rem;">{{ $material->name }}</span>
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                    <span class="badge bg-white text-secondary border" style="font-size: 0.68rem;">
                                        {{ $material->category->name ?? '-' }}
                                    </span>
                                    @if($material->exp_is_spiky)
                                        <span class="badge text-white" style="background-color: #7c3aed; font-size: 0.67rem;" title="{{ $material->exp_spike_ratio }}% pengeluaran {{ $baseYear }} terjadi dalam 1 bulan puncak">
                                            <i class="fa-solid fa-bolt me-1"></i>Lonjakan Tajam ({{ $material->exp_spike_ratio }}%)
                                        </span>
                                    @endif
                                </div>
                                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                    {{ $material->exp_pattern }}
                                </small>
                            </td>
                            <td class="text-end fw-bold {{ $material->current_stock <= 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 0.86rem;">
                                {{ number_format($material->current_stock, 0, ',', '.') }}
                                <small class="text-muted fw-normal d-block" style="font-size: 0.7rem;">{{ $material->satuan }}</small>
                            </td>
                            <td class="text-end" style="font-size: 0.84rem;">
                                <span class="fw-bold text-dark">{{ number_format($material->exp_total_year, 0, ',', '.') }}</span>
                                <small class="text-muted d-block" style="font-size: 0.7rem;">
                                    {{ $material->exp_tx_count }} SPPM ({{ $material->exp_active_months }} bln)
                                </small>
                            </td>
                            <td class="text-center" style="font-size: 0.83rem;">
                                @if($material->exp_peak_qty > 0)
                                    <span class="fw-bold text-dark d-block">{{ number_format($material->exp_peak_qty, 0, ',', '.') }}</span>
                                    <span class="badge bg-white text-dark border" style="font-size: 0.7rem;">
                                        {{ $material->exp_peak_label }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center" style="font-size: 0.83rem;">
                                <span class="fw-bold {{ $material->exp_status_code === 'kritis' ? 'text-danger' : 'text-dark' }} d-block">
                                    {{ $material->exp_depletion_label }}
                                </span>
                                @if($material->exp_shortage_qty > 0 && $material->current_stock > 0 && $material->exp_total_year > 0)
                                    <small class="text-danger fw-semibold" style="font-size: 0.7rem;">
                                        Defisit: -{{ number_format($material->exp_shortage_qty, 0, ',', '.') }}
                                    </small>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($material->exp_order_urgent)
                                    <span class="badge bg-danger px-2 py-1 shadow-sm" style="font-size: 0.73rem;">
                                        <i class="fa-solid fa-bell me-1"></i>{{ $material->exp_order_label }}
                                    </span>
                                @else
                                    <span class="badge bg-white text-primary border border-primary px-2 py-1" style="font-size: 0.73rem;">
                                        <i class="fa-regular fa-calendar-check me-1"></i>{{ $material->exp_order_label }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $material->exp_badge_class }} px-2 py-1 text-uppercase" style="font-size: 0.7rem;">
                                    {{ $material->exp_status_code }}
                                </span>
                            </td>
                        </tr>

                        <!-- COLLAPSIBLE DETAIL ROW: OPSI B (MATRIKS HORIZONTAL 12 BULAN MAJU + SIMULATOR ORDER) -->
                        <tr class="collapse exp-matrix-collapse" id="{{ $collapseId }}">
                            <td colspan="8">
                                <div class="detail-collapse-box p-3 p-md-4 sim-container" data-sim='@json($material->sim_payload)'>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1" style="font-size: 0.88rem;">
                                                <i class="fa-solid fa-table-columns text-primary me-1"></i> Simulasi Proyeksi Stok 12 Bulan Maju: {{ $material->name }}
                                            </h6>
                                            <small class="text-muted d-block" style="font-size: 0.76rem;">
                                                {{ $material->exp_note }}
                                            </small>
                                        </div>

                                        <!-- KOTAK SIMULATOR ORDER INBOUND (REAL-TIME) -->
                                        <div class="d-flex flex-wrap align-items-center gap-2 bg-white border border-secondary border-opacity-25 rounded px-3 py-2 shadow-sm">
                                            <label class="fw-bold text-dark mb-0" style="font-size: 0.76rem;">
                                                <i class="fa-solid fa-calculator text-success me-1"></i> Simulasi Tambah Stok Order:
                                            </label>
                                            <div class="input-group input-group-sm" style="width: 190px;">
                                                <input type="number"
                                                       min="0"
                                                       step="1"
                                                       class="form-control fw-bold text-end sim-order-input"
                                                       placeholder="0"
                                                       value="0">
                                                <span class="input-group-text bg-light text-muted" style="font-size: 0.72rem;">{{ $material->satuan }}</span>
                                            </div>
                                            <div class="border-start ps-2 ms-1" style="font-size: 0.74rem;">
                                                <span class="text-muted d-block">Hasil Simulasi:</span>
                                                <strong class="text-primary sim-result-summary">
                                                    Habis: {{ $material->exp_depletion_label }} | Order: {{ $material->exp_order_label }}
                                                </strong>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- TABEL HORIZONTAL 12 BULAN MAJU -->
                                    <div class="table-responsive rounded border border-secondary border-opacity-25 shadow-sm">
                                        <table class="table-matrix">
                                            <thead>
                                                <tr>
                                                    <th style="width: 140px; text-align: left; padding-left: 10px;">Indikator</th>
                                                    @foreach($material->exp_matrix_cells as $cell)
                                                        <th>{{ $cell['label'] }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="fw-bold text-start bg-light text-secondary" style="padding-left: 10px;">
                                                        Acuan Keluar ({{ $baseYear }})
                                                    </td>
                                                    @foreach($material->exp_matrix_cells as $cell)
                                                        <td class="text-muted {{ $cell['demand'] > 0 ? 'fw-semibold text-dark' : '' }}">
                                                            {{ $cell['step'] === 0 ? 'Berjalan' : number_format($cell['demand'], 0, ',', '.') }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td class="fw-bold text-start bg-light text-dark" style="padding-left: 10px;">
                                                        Proyeksi Sisa Stok
                                                    </td>
                                                    @foreach($material->exp_matrix_cells as $cell)
                                                        @php
                                                            $cls = $cell['status'] === 'habis'
                                                                ? 'cell-habis fw-bold'
                                                                : ($cell['status'] === 'order' ? 'cell-order fw-bold' : 'cell-aman fw-semibold');
                                                        @endphp
                                                        <td class="{{ $cls }} sim-cell-stock" data-step="{{ $cell['step'] }}">
                                                            {{ number_format($cell['ending_stock'], 0, ',', '.') }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                                <tr>
                                                    <td class="fw-bold text-start bg-light text-secondary" style="padding-left: 10px;">
                                                        Status Siklus
                                                    </td>
                                                    @foreach($material->exp_matrix_cells as $cell)
                                                        @php
                                                            $cls = $cell['status'] === 'habis'
                                                                ? 'cell-habis'
                                                                : ($cell['status'] === 'order' ? 'cell-order' : 'cell-aman');
                                                        @endphp
                                                        <td class="{{ $cls }} sim-cell-badge" data-step="{{ $cell['step'] }}">
                                                            @if($cell['status'] === 'habis')
                                                                <span class="badge bg-danger" style="font-size: 0.65rem;">HABIS</span>
                                                            @elseif($cell['status'] === 'order')
                                                                <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">ORDER H-3</span>
                                                            @else
                                                                <span class="text-success fw-bold" style="font-size: 0.7rem;">Aman</span>
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="d-flex flex-wrap gap-3 mt-2 text-muted" style="font-size: 0.72rem;">
                                        <span><span class="badge bg-success me-1">&nbsp;</span> <strong>Hijau:</strong> Stok Aman</span>
                                        <span><span class="badge bg-warning text-dark me-1">&nbsp;</span> <strong>Kuning (ORDER H-3):</strong> Jendela 3 bulan sebelum stok habis (wajib ajukan order)</span>
                                        <span><span class="badge bg-danger me-1">&nbsp;</span> <strong>Merah (HABIS):</strong> Stok tidak mencukupi kebutuhan bulan tersebut</span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted bg-white">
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fmt = new Intl.NumberFormat('id-ID');

    document.querySelectorAll('.sim-container').forEach(function (container) {
        const input = container.querySelector('.sim-order-input');
        const summaryEl = container.querySelector('.sim-result-summary');
        const payload = JSON.parse(container.dataset.sim || '{}');

        if (!input || !payload.demands_24) {
            return;
        }

        input.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        input.addEventListener('input', function () {
            const extraOrder = Math.max(0, parseInt(this.value || '0', 10) || 0);
            const totalStartStock = (payload.base_stock || 0) + extraOrder;
            const demands24 = payload.demands_24;
            const months12 = payload.months_12 || [];

            let depletionStep = null;
            if (totalStartStock <= 0) {
                depletionStep = 0;
            } else if (payload.has_history) {
                let simStock = totalStartStock;
                for (let step = 0; step < 24; step++) {
                    const dem = demands24[step] || 0;
                    if (dem > 0) {
                        if (simStock < dem) {
                            depletionStep = step;
                            break;
                        }
                        simStock -= dem;
                    }
                }
            }

            let runningStock = totalStartStock;
            for (let step = 0; step < 12; step++) {
                const dem = demands24[step] || 0;
                const ending = runningStock - dem;

                let cellStatus = 'aman';
                if (runningStock <= 0 || ending < 0) {
                    cellStatus = 'habis';
                } else if (depletionStep !== null && step >= Math.max(0, depletionStep - 3) && step < depletionStep) {
                    cellStatus = 'order';
                }

                const stockCell = container.querySelector('.sim-cell-stock[data-step="' + step + '"]');
                const badgeCell = container.querySelector('.sim-cell-badge[data-step="' + step + '"]');

                if (stockCell) {
                    stockCell.className = 'sim-cell-stock ' + (
                        cellStatus === 'habis' ? 'cell-habis fw-bold' :
                        (cellStatus === 'order' ? 'cell-order fw-bold' : 'cell-aman fw-semibold')
                    );
                    stockCell.textContent = fmt.format(ending);
                }

                if (badgeCell) {
                    badgeCell.className = 'sim-cell-badge ' + (
                        cellStatus === 'habis' ? 'cell-habis' :
                        (cellStatus === 'order' ? 'cell-order' : 'cell-aman')
                    );
                    if (cellStatus === 'habis') {
                        badgeCell.innerHTML = '<span class="badge bg-danger" style="font-size: 0.65rem;">HABIS</span>';
                    } else if (cellStatus === 'order') {
                        badgeCell.innerHTML = '<span class="badge bg-warning text-dark" style="font-size: 0.65rem;">ORDER H-3</span>';
                    } else {
                        badgeCell.innerHTML = '<span class="text-success fw-bold" style="font-size: 0.7rem;">Aman</span>';
                    }
                }

                runningStock = Math.max(0, ending);
            }

            if (summaryEl) {
                if (!payload.has_history) {
                    summaryEl.textContent = 'Nihil Keluar 2026 | Order: Belum Perlu';
                } else if (depletionStep === null) {
                    summaryEl.textContent = 'Habis: > 24 Bulan | Order: Belum Perlu (> 2 Thn)';
                } else {
                    const depLabel = months12[depletionStep]
                        ? months12[depletionStep].full
                        : ('+' + depletionStep + ' Bln ke depan');

                    let orderLabel = 'ORDER SEKARANG';
                    if (depletionStep > 3) {
                        const ordStep = depletionStep - 3;
                        orderLabel = months12[ordStep]
                            ? months12[ordStep].full
                            : ('+' + ordStep + ' Bln ke depan');
                    }
                    summaryEl.textContent = 'Habis: ' + depLabel + ' | Order: ' + orderLabel;
                }
            }
        });
    });
});
</script>
@endif
@endpush
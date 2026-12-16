@extends('layouts.app')
@section('title', 'Materiel Masuk')

@push('styles')
<style>
    /* Header Banner Styling (Navy Blue/Slate Theme Standar) */
    .header-banner {
        border-radius: 10px;
        padding: 20px 25px;
        color: white;
        margin-bottom: 16px;
        position: relative; 
        overflow: hidden; 
        background: linear-gradient(135deg, #1e293b, #334155); 
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06) !important;
    }
    .header-banner-icon {
        position: absolute;
        right: -2%;
        top: 50%;
        transform: translateY(-50%);
        font-size: 10rem;
        color: #ffffff;
        opacity: 0.08; 
        pointer-events: none;
        z-index: 1;
    }
    .header-content {
        position: relative;
        z-index: 2;
    }

    /* Wrapper Frame Tabel + Scrollbar Atas */
    .table-wrapper-box {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
    }

    /* Top Horizontal Scrollbar (Sinkron dengan Frame Utama) */
    .top-scroll-sync {
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        height: 12px;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .top-scroll-sync::-webkit-scrollbar {
        height: 8px;
    }
    .top-scroll-sync::-webkit-scrollbar-track {
        background: #f1f5f9;
    }
    .top-scroll-sync::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 4px;
    }
    .top-scroll-sync::-webkit-scrollbar-thumb:hover {
        background: #64748b;
    }
    .top-scroll-inner {
        height: 1px;
    }

    /* Frame Spesifik Tabel agar Scroll Horizontal & Vertikal Selalu di Dalam Layar */
    .table-frame {
        width: 100%;
        max-height: calc(100vh - 395px);
        min-height: 220px;
        overflow: auto;
        background-color: #ffffff;
        position: relative;
    }
    .table-frame::-webkit-scrollbar {
        width: 9px;
        height: 9px;
    }
    .table-frame::-webkit-scrollbar-track {
        background: #f1f5f9;
    }
    .table-frame::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 6px;
    }
    .table-frame::-webkit-scrollbar-thumb:hover {
        background: #64748b;
    }

    /* Tata Letak Tabel Kompak & Berbobot */
    .table-dense {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
        background-color: #ffffff;
    }
    .table-dense thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #f8fafc;
        box-shadow: inset 0 -2px 0 #e2e8f0;
        color: #475569;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 15px;
        font-weight: 700;
        vertical-align: middle;
        white-space: nowrap;
    }
    .table-dense tbody tr.main-row {
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }
    .table-dense tbody tr.main-row:hover {
        background-color: #f8fafc;
    }
    .table-dense td {
        padding: 10px 15px;
        vertical-align: middle;
        color: #334155;
        font-size: 0.9rem;
    }

    /* Styling Fitur Accordion (Collapse) */
    .accordion-toggle { cursor: pointer; text-decoration: none; display: flex; align-items: center; width: 100%; border: none; background: transparent; padding: 0; }
    .accordion-toggle .fa-chevron-right { transition: transform 0.2s ease; font-size: 0.75rem; color: #94a3b8; }
    .accordion-toggle:not(.collapsed) .fa-chevron-right { transform: rotate(90deg); color: #3b82f6; } 
    
    .nested-table-container { background-color: #fafbfc; border-bottom: 1px solid #e2e8f0; box-shadow: inset 0 3px 6px -3px rgba(0,0,0,0.05); border-left: 3px solid #3b82f6; } 
    .nested-table { margin: 0; background: transparent; width: 100%; }
    .nested-table th { font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase; padding: 8px 15px; border-bottom: 1px solid #e2e8f0; background-color: #f1f5f9; }
    .nested-table td { padding: 8px 15px; color: #334155; font-size: 0.85rem; border: none; border-bottom: 1px dashed #e2e8f0; vertical-align: middle;}
    .nested-table tr:last-child td { border-bottom: none; }
    
    .status-badge { font-size: 0.7rem; padding: 4px 8px; border-radius: 4px; font-weight: 700; letter-spacing: 0.5px; }

    /* Baris Induk Spesial */
    .row-parent-header { background-color: #f8fafc; }

    /* Multi-Serial Pill List */
    .serial-range-pill {
        display: block;
        font-size: 0.65rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 2px 5px;
        margin-top: 2px;
        color: #475569;
    }

    /* Checkbox Styling */
    .form-check-input { cursor: pointer; }

    /* Pagination Rapi & Kompak (Tanpa Duplikat Teks "Showing X to Y") */
    .pagination-footer-bar {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 14px;
        margin-top: 10px;
    }
    .pagination-clean .small.text-muted,
    .pagination-clean p.small,
    .pagination-clean nav > div > div:first-child {
        display: none !important;
    }
    .pagination-clean nav {
        margin: 0 !important;
    }
    .pagination-clean nav > div {
        justify-content: flex-end !important;
    }
    .pagination-clean .pagination {
        margin-bottom: 0 !important;
        gap: 4px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    .pagination-clean .page-item .page-link {
        border-radius: 6px !important;
        padding: 0.28rem 0.62rem;
        font-size: 0.8rem;
        font-weight: 600;
        color: #475569;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        box-shadow: none !important;
        transition: all 0.15s ease;
    }
    .pagination-clean .page-item .page-link:hover {
        background-color: #e2e8f0;
        color: #1e293b;
        border-color: #cbd5e1;
    }
    .pagination-clean .page-item.active .page-link {
        background-color: #1e293b;
        border-color: #1e293b;
        color: #ffffff;
    }
    .pagination-clean .page-item.disabled .page-link {
        background-color: #f8fafc;
        color: #94a3b8;
        border-color: #f1f5f9;
        opacity: 0.7;
    }
</style>
@endpush

@section('content')

<div class="header-banner d-flex justify-content-between align-items-center flex-wrap gap-3">
    <i class="fa-solid fa-truck-ramp-box header-banner-icon"></i>
    
    <div class="header-content">
        <h4 class="fw-bold mb-1"><i class="fa-solid fa-file-signature me-2"></i> Materiel Masuk</h4>
        <p class="mb-0 text-white-50 small">Pencatatan Materiel Masuk berdasarkan SPPM</p>
    </div>
    <div class="header-content d-flex gap-2">
        @can('Inbound Create')
        <button type="button" class="btn btn-light fw-bold text-dark shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalImportExcel" style="border-radius: 8px;">
            <i class="fa-solid fa-file-excel text-success me-1"></i> Import SPPM
        </button>
        
        <a href="{{ route('inbound.create') }}" class="btn btn-primary fw-bold shadow-sm px-4 py-2 border border-light" style="border-radius: 8px;">
            <i class="fa-solid fa-plus me-1"></i> Input SPPM Baru
        </a>
        @endcan
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm py-2" role="alert">
        <i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close pb-2" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm py-2" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close pb-2" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form method="GET" action="{{ route('inbound.index') }}" class="mb-3">
    <div class="row g-2 align-items-center bg-white p-2 rounded shadow-sm border border-light">
        <div class="col-12 col-md-auto d-flex align-items-center">
            <span class="text-muted small me-2 fw-semibold d-none d-md-inline">Tampil:</span>
            <select name="limit" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()" style="width: 70px;">
                <option value="10" {{ $limit == 10 ? 'selected' : '' }}>10</option>
                <option value="25" {{ $limit == 25 ? 'selected' : '' }}>25</option>
                <option value="50" {{ $limit == 50 ? 'selected' : '' }}>50</option>
                <option value="all" {{ $limit == 'all' ? 'selected' : '' }}>All</option>
            </select>
        </div>
        
        <div class="col-12 col-md-auto">
            <select name="category_id" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()" style="min-width: 150px;">
                <option value="">-- Semua Kategori --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (isset($category_id) && $category_id == $category->id) ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-auto">
            <select name="bulan" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()">
                <option value="">-- Semua Bulan --</option>
                @php
                    $months = [
                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', 
                        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', 
                        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                    ];
                @endphp
                @foreach($months as $num => $name)
                    <option value="{{ $num }}" {{ (isset($bulan) && $bulan == $num) ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-auto">
            <select name="tahun" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()">
                <option value="">-- Semua Tahun --</option>
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ (isset($tahun) && $tahun == $y) ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>

        <div class="col flex-grow-1"></div>

        <div class="col-12 col-md-auto">
            <div class="input-group input-group-sm" style="min-width: 280px;">
                <input type="text" name="search" class="form-control shadow-none bg-light" placeholder="Cari SPPM, Nama, Kode, Seri..." value="{{ $search }}">
                <button class="btn btn-dark px-3 shadow-none" type="submit">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Form Mass Delete (Pembungkus Tabel) -->
<form id="massDeleteForm" action="{{ route('inbound.mass_destroy') }}" method="POST">
    @csrf
    @method('DELETE')
    <div class="table-wrapper-box shadow-sm">
        <!-- Scrollbar Horizontal Atas (Sinkron) -->
        <div class="top-scroll-sync" id="topScrollSync">
            <div class="top-scroll-inner" id="topScrollInner"></div>
        </div>

        <!-- Frame Utama Tabel -->
        <div class="table-frame" id="inboundTableFrame">
            <table class="table-dense" id="inboundMainTable">
                <thead>
                    <tr>
                        @can('Inbound Delete')
                        <th width="3%" class="text-center px-2">
                            <div class="form-check d-flex justify-content-center m-0">
                                <input class="form-check-input" type="checkbox" id="checkAll">
                            </div>
                        </th>
                        @endcan
                        <th width="27%">
                            <!-- Link Sorting untuk No. SPPM -->
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'sppm_no', 'sort_dir' => ($sortBy == 'sppm_no' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                                No. SPPM / Dokumen
                                @if($sortBy == 'sppm_no')
                                    <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                                @else
                                    <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                                @endif
                            </a>
                        </th>
                        <th width="10%">Kategori</th>
                        <th class="text-center" width="15%">QTY</th>
                        <th width="13%">
                            <!-- Link Sorting untuk Tgl Dokumen -->
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'sppm_date', 'sort_dir' => ($sortBy == 'sppm_date' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                                Tgl Dokumen
                                @if($sortBy == 'sppm_date')
                                    <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                                @else
                                    <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                                @endif
                            </a>
                        </th>
                        <th width="10%">
                            <!-- Link Sorting untuk Pembaruan Terakhir -->
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_dir' => ($sortBy == 'created_at' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                                Pembaruan Terakhir
                                @if($sortBy == 'created_at')
                                    <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                                @else
                                    <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                                @endif
                            </a>
                        </th>
                        <th width="10%" class="text-center">Status</th>
                        <th width="12%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        // Helper visual format angka seri 9 digit dengan titik ribuan dan prefix
                        $formatSeri = function($prefix, $start, $end) {
                            if (is_null($start) && is_null($end)) return '-';
                            
                            $padAndDot = function($num) {
                                $s = str_pad($num ?? 0, 9, '0', STR_PAD_LEFT);
                                return substr($s, 0, 3) . '.' . substr($s, 3, 3) . '.' . substr($s, 6, 3);
                            };

                            $s_formatted = $padAndDot($start);
                            $e_formatted = $padAndDot($end);
                            
                            $p = $prefix ? "<span class='text-primary fw-bold me-1'>{$prefix}</span>" : '';
                            return "{$p}<span class='fw-bold'>{$s_formatted}</span> s/d <span class='fw-bold'>{$e_formatted}</span>";
                        };

                        // Helper ekstraksi multi-rentang seri SPPM per item
                        $getSppmSerialRanges = function($sppmModel, $detailModel) {
                            $firstLog = $sppmModel->logs->where('batch_number', 1)->first();
                            $b1Stocks = $firstLog
                                ? $firstLog->stocks->where('material_id', $detailModel->material_id)
                                    ->filter(fn($st) => !is_null($st->serial_start) || !is_null($st->serial_end))
                                    ->values()
                                : collect();

                            if ($b1Stocks->count() > 0) {
                                return $b1Stocks->map(fn($st) => [
                                    'prefix' => $st->serial_prefix,
                                    'start'  => $st->serial_start,
                                    'end'    => $st->serial_end,
                                ])->toArray();
                            }

                            if (!is_null($detailModel->sppm_serial_start) || !is_null($detailModel->sppm_serial_end)) {
                                return [[
                                    'prefix' => $detailModel->sppm_serial_prefix,
                                    'start'  => $detailModel->sppm_serial_start,
                                    'end'    => $detailModel->sppm_serial_end,
                                ]];
                            }

                            return [];
                        };
                    @endphp

                    @forelse($sppms as $sppm)
                    <tr class="main-row">
                        @can('Inbound Delete')
                        <td class="text-center px-2">
                            <div class="form-check d-flex justify-content-center m-0">
                                <input class="form-check-input item-checkbox" type="checkbox" name="ids[]" value="{{ $sppm->id }}" 
                                       data-status="{{ $sppm->status }}">
                            </div>
                        </td>
                        @endcan
                        <td class="text-nowrap">
                            <button class="accordion-toggle collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSppm{{ $sppm->id }}" aria-expanded="false">
                                <i class="fa-solid fa-chevron-right me-2"></i>
                                <i class="fa-solid fa-file-invoice text-theme me-2 opacity-75"></i> <span class="fw-bold text-dark">{{ $sppm->sppm_no }}</span>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-2" style="font-size: 0.7rem;">{{ $sppm->details->count() }} Item</span>
                            </button>
                        </td>
                        <td class="text-nowrap">
                            <span class="badge bg-light text-secondary border px-2 py-0.5" style="font-size: 0.75rem;">{{ $sppm->category->name ?? '-' }}</span>
                        </td>

                        <td class="text-center fw-bold text-nowrap">
                            @if($sppm->main_qty > 0)
                                {{ number_format($sppm->main_qty, 0, ',', '.') }}
                                <small class="text-muted fw-normal">{{ $sppm->main_satuan }}</small>
                            @else
                                <span class="text-muted fw-normal">-</span>
                            @endif
                        </td>
                        <td class="fw-semibold text-nowrap">
                            {{ \Carbon\Carbon::parse($sppm->sppm_date)->format('d M Y') }}
                        </td>
                        
                        <td class="text-nowrap">
                            <span class="text-dark d-block fw-semibold" style="font-size: 0.8rem;">{{ $sppm->updated_at->diffForHumans() }}</span>
                            <span class="text-muted d-block mt-0.5" style="font-size: 0.75rem;"><i class="fa-solid fa-user-pen me-1 opacity-50"></i>{{ $sppm->updater->name ?? 'Sistem' }}</span>
                        </td>

                        <td class="text-center text-nowrap">
                            @if($sppm->status == 'completed')
                                <span class="status-badge bg-success bg-opacity-10 text-success border border-success">SELESAI</span>
                            @elseif($sppm->status == 'partial')
                                <span class="status-badge bg-warning bg-opacity-10 text-warning border border-warning">PARSIAL</span>
                            @else
                                <span class="status-badge bg-secondary bg-opacity-10 text-secondary border border-secondary">TUNDA</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            <div class="d-flex justify-content-center align-items-center flex-nowrap gap-1">
                                <!-- TOMBOL SHOW (READ-ONLY) -->
                                <a href="{{ route('inbound.show', $sppm->id) }}" class="btn btn-sm btn-light border shadow-none rounded-1 px-2 py-0.5" style="font-size: 0.8rem;" title="Lihat Detail (Read-Only)">
                                    <i class="fa-solid fa-eye text-info"></i>
                                </a>
                                
                                @can('Inbound Edit')
                                <a href="{{ route('inbound.edit', $sppm->id) }}" class="btn btn-sm btn-light border shadow-none rounded-1 px-2 py-0.5" style="font-size: 0.8rem;" title="Input / Ubah Realisasi">
                                    <i class="fa-solid fa-pen text-theme"></i>
                                </a>
                                @endcan
                                
                                @can('Inbound Delete')
                                <!-- Tombol Delete Tunggal Dialihkan ke onclick function untuk mencegah nested form -->
                                <button type="button" class="btn btn-sm btn-light border shadow-none rounded-1 px-2 py-0.5" style="font-size: 0.8rem;" title="Hapus Data"
                                    onclick="deleteSingle({{ $sppm->id }}, '{{ $sppm->status }}')">
                                    <i class="fa-solid fa-trash text-danger"></i>
                                </button>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    <tr class="border-0">
                        <td colspan="{{ auth()->user()->can('Inbound Delete') ? 8 : 7 }}" class="p-0 border-0">
                            <div class="collapse" id="collapseSppm{{ $sppm->id }}">
                                <div class="nested-table-container px-4 py-3">
                                    <div class="d-flex justify-content-between align-items-end mb-2">
                                        <h6 class="fw-bold text-theme m-0" style="font-size: 0.8rem;"><i class="fa-solid fa-clock-rotate-left me-1"></i> RIWAYAT KEDATANGAN & KELENGKAPAN BARANG</h6>
                                        @if($sppm->status != 'completed')
                                            @can('Inbound Edit')
                                            <a href="{{ route('inbound.edit', $sppm->id) }}" class="btn btn-sm btn-dark" style="font-size: 0.7rem;"><i class="fa-solid fa-truck-loading me-1"></i> Input Gelombang Masuk</a>
                                            @endcan
                                        @endif
                                    </div>
                                    <div class="bg-white border rounded">
                                        <table class="table nested-table mb-0 text-nowrap">
                                            <thead>
                                                <tr>
                                                    <th>Nama Barang / Varian</th>
                                                    <th class="text-center text-primary">Data SPPM</th>
                                                    
                                                    @foreach($sppm->logs as $log)
                                                        <th class="text-center border-start">
                                                            Tahap {{ $log->batch_number }}<br>
                                                            <span class="text-muted fw-normal" style="font-size: 0.6rem;">{{ \Carbon\Carbon::parse($log->receive_date)->format('d/m/Y') }}</span>
                                                        </th>
                                                    @endforeach
                                                    
                                                    <th class="text-center border-start bg-light text-dark">Total Masuk</th>
                                                    <th class="text-center text-danger">Kekurangan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    // 1. Ekstrak Parent dan Child ke dalam koleksi terpisah
                                                    $parents = $sppm->details->filter(function($d) {
                                                        return is_null($d->material->parent_id);
                                                    })->sortBy(function($d) {
                                                        return $d->material->nomor_urut ?? 9999;
                                                    });

                                                    $childrenGrouped = $sppm->details->filter(function($d) {
                                                        return !is_null($d->material->parent_id);
                                                    })->groupBy('material.parent_id');
                                                @endphp
                                                
                                                @foreach($parents as $parentDetail)
                                                    @php
                                                        $isParentHeader = $parentDetail->material->children()->count() > 0;
                                                        $totalMasuk = 0;
                                                    @endphp
                                                    
                                                    @if($isParentHeader)
                                                        {{-- BARIS INDUK (PARENT HEADER) --}}
                                                        <tr class="row-parent-header">
                                                            <td class="fw-bold text-dark text-uppercase" style="font-size: 0.8rem;">
                                                                <i class="fa-solid fa-folder-open text-theme me-2 opacity-75"></i> {{ $parentDetail->material->name }}
                                                            </td>
                                                            <td class="text-center text-muted align-middle">-</td>
                                                            
                                                            @foreach($sppm->logs as $log)
                                                                <td class="text-center border-start text-muted align-middle">-</td>
                                                            @endforeach
                                                            
                                                            <td class="text-center border-start bg-light text-muted align-middle">-</td>
                                                            <td class="text-center text-muted align-middle">-</td>
                                                        </tr>
                                                        
                                                        {{-- RENDER ANAK-ANAKNYA DI BAWAH INDUK INI --}}
                                                        @if(isset($childrenGrouped[$parentDetail->material_id]))
                                                            @php
                                                                $sortedChildren = $childrenGrouped[$parentDetail->material_id]->sortBy(function($c) {
                                                                    return $c->material->nomor_urut ?? 9999;
                                                                });
                                                            @endphp
                                                            
                                                            @foreach($sortedChildren as $childDetail)
                                                                @php
                                                                    $totalMasukChild = 0;
                                                                    $childSppmRanges = ($childDetail->material->pakai_seri == 1)
                                                                        ? $getSppmSerialRanges($sppm, $childDetail)
                                                                        : [];
                                                                @endphp
                                                                <tr>
                                                                    <td class="fw-semibold">
                                                                        <span style="margin-left: 1.5rem;"><i class="fa-solid fa-turn-up fa-rotate-90 text-muted me-2 opacity-50"></i></span>
                                                                        <span class="d-inline-block">{{ $childDetail->material->name }} <span class="text-muted fw-normal ms-1">({{ $childDetail->material->satuan ?? '-' }})</span></span>
                                                                        
                                                                        @if(count($childSppmRanges) > 0)
                                                                            <div class="mt-1" style="margin-left: 2.5rem;">
                                                                                @foreach($childSppmRanges as $rIdx => $rng)
                                                                                    <small class="text-muted d-block" style="font-size: 0.7rem;">
                                                                                        <i class="fa-solid fa-tags me-1 opacity-75"></i>{{ count($childSppmRanges) > 1 ? 'Seri #' . ($rIdx + 1) . ':' : 'Seri:' }} {!! $formatSeri($rng['prefix'], $rng['start'], $rng['end']) !!}
                                                                                    </small>
                                                                                @endforeach
                                                                            </div>
                                                                        @endif
                                                                    </td>
                                                                    
                                                                    <td class="text-center fw-bold text-primary bg-primary bg-opacity-10 align-middle">
                                                                        {{ $childDetail->target_qty > 0 ? number_format($childDetail->target_qty, 0, ',', '.') : '-' }}
                                                                    </td>
                                                                    
                                                                    @foreach($sppm->logs as $log)
                                                                        @php
                                                                            $logStocks = $log->stocks->where('material_id', $childDetail->material_id);
                                                                            $qty = $logStocks->sum('qty_received');
                                                                            $totalMasukChild += $qty;
                                                                            $serialStocks = $logStocks->filter(fn($st) => !is_null($st->serial_start) || !is_null($st->serial_end));
                                                                        @endphp
                                                                        <td class="text-center border-start text-muted align-middle">
                                                                            <span class="d-block {{ $qty > 0 ? 'fw-bold text-dark' : '' }}">{{ $qty > 0 ? number_format($qty, 0, ',', '.') : '-' }}</span>
                                                                            @if($serialStocks->count() > 0)
                                                                                <div class="mt-1">
                                                                                    @foreach($serialStocks as $st)
                                                                                        <span class="serial-range-pill">
                                                                                            {!! $formatSeri($st->serial_prefix, $st->serial_start, $st->serial_end) !!}
                                                                                        </span>
                                                                                    @endforeach
                                                                                </div>
                                                                            @endif
                                                                        </td>
                                                                    @endforeach
                                                                    
                                                                    @php
                                                                        $sisaChild = max(0, $childDetail->target_qty - $totalMasukChild);
                                                                    @endphp
                                                                    <td class="text-center border-start bg-light fw-bold text-dark align-middle">
                                                                        {{ $totalMasukChild > 0 ? number_format($totalMasukChild, 0, ',', '.') : '-' }}
                                                                    </td>
                                                                    <td class="text-center fw-bold align-middle {{ $sisaChild > 0 && $childDetail->target_qty > 0 ? 'text-danger bg-danger bg-opacity-10' : 'text-success' }}">
                                                                        @if($childDetail->target_qty == 0)
                                                                            <span class="text-muted">-</span>
                                                                        @else
                                                                            {{ $sisaChild > 0 ? number_format($sisaChild, 0, ',', '.') : 'LENGKAP' }}
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        @endif

                                                    @else
                                                        {{-- BARIS STANDALONE (PARENT YANG TIDAK PUNYA ANAK DI MASTER) --}}
                                                        @php
                                                            $parentSppmRanges = ($parentDetail->material->pakai_seri == 1)
                                                                ? $getSppmSerialRanges($sppm, $parentDetail)
                                                                : [];
                                                        @endphp
                                                        <tr>
                                                            <td class="fw-semibold">
                                                                <i class="fa-solid fa-cube text-muted me-2 opacity-25"></i>
                                                                <span class="d-inline-block">{{ $parentDetail->material->name }} <span class="text-muted fw-normal ms-1">({{ $parentDetail->material->satuan ?? '-' }})</span></span>
                                                                
                                                                @if(count($parentSppmRanges) > 0)
                                                                    <div class="mt-1" style="margin-left: 1.5rem;">
                                                                        @foreach($parentSppmRanges as $rIdx => $rng)
                                                                            <small class="text-muted d-block" style="font-size: 0.7rem;">
                                                                                <i class="fa-solid fa-tags me-1 opacity-75"></i>{{ count($parentSppmRanges) > 1 ? 'Seri #' . ($rIdx + 1) . ':' : 'Seri:' }} {!! $formatSeri($rng['prefix'], $rng['start'], $rng['end']) !!}
                                                                            </small>
                                                                        @endforeach
                                                                    </div>
                                                                @endif
                                                            </td>
                                                            
                                                            <td class="text-center fw-bold text-primary bg-primary bg-opacity-10 align-middle">
                                                                {{ $parentDetail->target_qty > 0 ? number_format($parentDetail->target_qty, 0, ',', '.') : '-' }}
                                                            </td>
                                                            
                                                            @foreach($sppm->logs as $log)
                                                                @php
                                                                    $logStocks = $log->stocks->where('material_id', $parentDetail->material_id);
                                                                    $qty = $logStocks->sum('qty_received');
                                                                    $totalMasuk += $qty;
                                                                    $serialStocks = $logStocks->filter(fn($st) => !is_null($st->serial_start) || !is_null($st->serial_end));
                                                                @endphp
                                                                <td class="text-center border-start text-muted align-middle">
                                                                    <span class="d-block {{ $qty > 0 ? 'fw-bold text-dark' : '' }}">{{ $qty > 0 ? number_format($qty, 0, ',', '.') : '-' }}</span>
                                                                    @if($serialStocks->count() > 0)
                                                                        <div class="mt-1">
                                                                            @foreach($serialStocks as $st)
                                                                                <span class="serial-range-pill">
                                                                                    {!! $formatSeri($st->serial_prefix, $st->serial_start, $st->serial_end) !!}
                                                                                </span>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                            @endforeach
                                                            
                                                            @php
                                                                $sisa = max(0, $parentDetail->target_qty - $totalMasuk);
                                                            @endphp
                                                            <td class="text-center border-start bg-light fw-bold text-dark align-middle">
                                                                {{ $totalMasuk > 0 ? number_format($totalMasuk, 0, ',', '.') : '-' }}
                                                            </td>
                                                            <td class="text-center fw-bold align-middle {{ $sisa > 0 && $parentDetail->target_qty > 0 ? 'text-danger bg-danger bg-opacity-10' : 'text-success' }}">
                                                                @if($parentDetail->target_qty == 0)
                                                                    <span class="text-muted">-</span>
                                                                @else
                                                                    {{ $sisa > 0 ? number_format($sisa, 0, ',', '.') : 'LENGKAP' }}
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->can('Inbound Delete') ? 8 : 7 }}" class="text-center py-5 text-muted bg-white">
                            <i class="fa-solid fa-file-circle-xmark fs-2 mb-2 opacity-25"></i>
                            <p class="mb-0 small">Belum ada dokumen yang diregistrasikan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Area Action Bar Massal & Pagination -->
    <div class="pagination-footer-bar shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2" id="inboundFooterBar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div id="massActionArea" class="d-none">
                @can('Inbound Delete')
                <button type="button" class="btn btn-sm btn-danger fw-bold shadow-sm px-3" onclick="confirmMassDelete()">
                    <i class="fa-solid fa-trash-can me-1"></i> Hapus <span id="selectedCount">0</span> Terpilih
                </button>
                @endcan
            </div>
            <div class="text-muted" style="font-size: 0.8rem;">
                @if($limit === 'all')
                    Menampilkan seluruh <strong class="text-dark">{{ $sppms->total() }}</strong> dokumen
                @else
                    Menampilkan <strong class="text-dark">{{ $sppms->firstItem() ?? 0 }}–{{ $sppms->lastItem() ?? 0 }}</strong> dari <strong class="text-dark">{{ $sppms->total() }}</strong> dokumen
                @endif
            </div>
        </div>

        @if($limit !== 'all' && $sppms->hasPages())
        <div class="pagination-clean ms-auto">
            {{ $sppms->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</form>

<!-- Hidden Form Single Delete -->
<form id="singleDeleteForm" action="" method="POST" class="d-none">
    @csrf
    @method('DELETE')
</form>

@can('Inbound Create')
<!-- MODAL IMPORT EXCEL INBOUND -->
<div class="modal fade" id="modalImportExcel" tabindex="-1" aria-labelledby="modalImportExcelLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom-0 pb-3">
                <h6 class="modal-title fw-bold text-success" id="modalImportExcelLabel">
                    <i class="fa-solid fa-file-import me-2"></i> Import SPPM Masuk
                </h6>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-4 bg-white text-start">
                
                @if($errors->any())
                    <div class="alert alert-danger small py-2 px-3 mb-4 rounded-3 border-0">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- 1. Form Unduh Template -->
                <form action="{{ route('inbound.template') }}" method="GET" class="mb-4 p-3 bg-light rounded border border-success border-opacity-25">
                    <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">
                        <span class="badge bg-success me-1">1</span> Unduh Format Template
                    </h6>
                    <p class="text-muted small mb-2">Pilih kategori untuk menyesuaikan kolom template barang masuk.</p>
                    
                    <div class="mb-3">
                        <select name="category_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Kategori Komoditas --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ strtoupper($cat->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-sm btn-outline-success fw-bold w-100">
                        <i class="fa-solid fa-download me-1"></i> Download Template Excel
                    </button>
                </form>

                <!-- 2. Form Unggah File -->
                <form action="{{ route('inbound.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">
                            <span class="badge bg-success me-1">2</span> Unggah File Template
                        </h6>
                        <div class="alert alert-warning py-2 small mb-3 border-0">
                            <i class="fa-solid fa-circle-info me-1"></i> Pastikan file yang diunggah berekstensi <b>.xlsx</b> atau <b>.csv</b>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted" style="font-size: 0.75rem; font-weight:bold;">KATEGORI FILE YANG DIUNGGAH</label>
                            <select name="category_id" class="form-select form-select-sm" required>
                                <option value="">-- Pastikan Sama Dengan Template --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ strtoupper($cat->name) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <input type="file" name="excel_file" class="form-control form-control-sm" accept=".xlsx, .xls, .csv" required>
                        </div>
                    </div>
            </div>
            
            <div class="modal-footer border-0 bg-light py-2 gap-2">
                <button type="button" class="btn btn-sm btn-light border fw-bold px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success px-4 fw-bold shadow-sm" style="border-radius: 6px;">
                    <i class="fa-solid fa-cloud-arrow-up me-1"></i> Mulai Import
                </button>
            </div>
            </form>
        </div>
    </div>
</div>
@endcan

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const checkAll = document.getElementById("checkAll");
        const itemCheckboxes = document.querySelectorAll(".item-checkbox");
        const massActionArea = document.getElementById("massActionArea");
        const selectedCountSpan = document.getElementById("selectedCount");

        // Fungsi untuk mengupdate tampilan tombol hapus massal
        function updateMassActionState() {
            let checkedCount = document.querySelectorAll(".item-checkbox:checked").length;
            selectedCountSpan.textContent = checkedCount;
            
            if (checkedCount > 0) {
                massActionArea.classList.remove("d-none");
            } else {
                massActionArea.classList.add("d-none");
            }

            // Sync master checkbox state
            if(checkAll) {
                checkAll.checked = (checkedCount > 0 && checkedCount === itemCheckboxes.length);
            }
            adjustFrameLayout();
        }

        // Event: Ketika master checkbox di-klik
        if (checkAll) {
            checkAll.addEventListener("change", function() {
                itemCheckboxes.forEach(cb => cb.checked = this.checked);
                updateMassActionState();
            });
        }

        // Event: Ketika individual checkbox di-klik
        itemCheckboxes.forEach(cb => {
            cb.addEventListener("change", updateMassActionState);
        });

        // === SINKRONISASI SCROLLBAR ATAS & TINGGI FRAME OTOMATIS ===
        const tableFrame = document.getElementById("inboundTableFrame");
        const mainTable = document.getElementById("inboundMainTable");
        const topScrollSync = document.getElementById("topScrollSync");
        const topScrollInner = document.getElementById("topScrollInner");
        const footerBar = document.getElementById("inboundFooterBar");

        function adjustFrameLayout() {
            if (!tableFrame || !mainTable) return;

            // 1. Sesuaikan tinggi frame agar ujung bawahnya + pagination tidak melewati layar
            const rectTop = tableFrame.getBoundingClientRect().top;
            const footerHeight = footerBar ? footerBar.offsetHeight + 24 : 70;
            const availableHeight = window.innerHeight - rectTop - footerHeight;
            tableFrame.style.maxHeight = Math.max(220, availableHeight) + "px";

            // 2. Sinkronkan lebar dummy scrollbar atas dengan lebar tabel aktual
            if (topScrollSync && topScrollInner) {
                topScrollInner.style.width = mainTable.scrollWidth + "px";
                topScrollSync.style.display = mainTable.scrollWidth > tableFrame.clientWidth ? "block" : "none";
            }
        }

        if (topScrollSync && tableFrame) {
            let isSyncingTop = false;
            let isSyncingBottom = false;

            topScrollSync.addEventListener("scroll", function() {
                if (!isSyncingTop) {
                    isSyncingBottom = true;
                    tableFrame.scrollLeft = topScrollSync.scrollLeft;
                }
                isSyncingTop = false;
            });

            tableFrame.addEventListener("scroll", function() {
                if (!isSyncingBottom) {
                    isSyncingTop = true;
                    topScrollSync.scrollLeft = tableFrame.scrollLeft;
                }
                isSyncingBottom = false;
            });
        }

        adjustFrameLayout();
        window.addEventListener("resize", adjustFrameLayout);

        // Perbarui lebar scrollbar jika accordion dibuka/ditutup
        document.querySelectorAll(".collapse").forEach(col => {
            col.addEventListener("shown.bs.collapse", adjustFrameLayout);
            col.addEventListener("hidden.bs.collapse", adjustFrameLayout);
        });
    });

    // Fungsi konfirmasi hapus massal
    function confirmMassDelete() {
        let hasCompleted = false;
        document.querySelectorAll(".item-checkbox:checked").forEach(cb => {
            if (cb.dataset.status === 'completed') {
                hasCompleted = true;
            }
        });

        let msg = "Apakah Anda yakin ingin MENGHAPUS SEMUA SPPM yang dipilih beserta seluruh riwayat penerimaannya?";
        if (hasCompleted) {
            msg += "\n\nPERINGATAN: Terdapat SPPM FINAL yang dipilih. Mengahapusnya akan menghilangkan stok fisik secara permanen!";
        }

        if (confirm(msg)) {
            document.getElementById('massDeleteForm').submit();
        }
    }

    // Fungsi trigger hapus satuan (menghindari conflict dengan form pembungkus massal)
    function deleteSingle(id, status) {
        let msg = status === 'completed' ? 
            'Yakin menghapus SPPM Final ini? Seluruh riwayat dan penambahan stok akan dibatalkan.' : 
            'Yakin menghapus dokumen draft ini?';
        
        if (confirm(msg)) {
            let form = document.getElementById('singleDeleteForm');
            // Ganti base route sesuai dengan route delete pada web.php Anda
            form.action = '/inbound/' + id; 
            form.submit();
        }
    }
</script>
@endpush
@endsection
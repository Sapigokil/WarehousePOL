@extends('layouts.app')
@section('title', 'Transaksi Barang Keluar')

@push('styles')
<style>
    /* Header Banner Styling (Navy Blue/Slate Theme Standar) */
    .header-banner { 
        border-radius: 10px; 
        padding: 25px; 
        color: white; 
        margin-bottom: 20px; 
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
    .header-content { position: relative; z-index: 2; }
    
    .table-dense { width: 100%; border-collapse: collapse; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
    .table-dense thead { background-color: #f8fafc; border-bottom: 2px solid #e2e8f0; }
    .table-dense thead th { color: #475569; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; padding: 12px 15px; font-weight: 700; vertical-align: middle; }
    .table-dense tbody tr.main-row { border-bottom: 1px solid #f1f5f9; transition: background-color 0.15s ease; }
    .table-dense tbody tr.main-row:hover { background-color: #f8fafc; }
    .table-dense td { padding: 10px 15px; vertical-align: middle; color: #334155; font-size: 0.85rem; }
    
    .status-badge { font-size: 0.7rem; font-weight: 700; padding: 4px 8px; border-radius: 4px; letter-spacing: 0.5px; }
    .accordion-toggle { cursor: pointer; text-decoration: none; display: flex; align-items: center; width: 100%; border: none; background: transparent; padding: 0; }
    .accordion-toggle .fa-chevron-right { transition: transform 0.2s ease; font-size: 0.75rem; color: #94a3b8; }
    .accordion-toggle:not(.collapsed) .fa-chevron-right { transform: rotate(90deg); color: #ef4444; }
    
    .nested-table-container { background-color: #fafbfc; border-bottom: 1px solid #e2e8f0; box-shadow: inset 0 3px 6px -3px rgba(0,0,0,0.05); border-left: 3px solid #ef4444; }
    .nested-table { margin: 0; background: transparent; width: 100%; }
    .nested-table th { font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase; padding: 8px 15px; border-bottom: 1px solid #e2e8f0; background-color: #f1f5f9; }
    .nested-table td { padding: 8px 15px; color: #334155; font-size: 0.85rem; border: none; border-bottom: 1px dashed #e2e8f0; vertical-align: middle; }
    .nested-table tr:last-child td { border-bottom: none; }
    
    /* Baris Induk Spesial */
    .row-parent-header { background-color: #f8fafc; }

    /* Multi-Serial Pill List */
    .serial-range-pill {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.68rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 2px 7px;
        margin-bottom: 3px;
        color: #475569;
    }
    .serial-range-pill:last-child {
        margin-bottom: 0;
    }

    /* Checkbox Styling */
    .form-check-input { cursor: pointer; }
</style>
@endpush

@section('content')

@php
    $formatSeri = function($prefix, $start, $end) {
        if (is_null($start) && is_null($end)) return '-';
        $padAndDot = function($num) {
            $s = str_pad($num ?? 0, 9, '0', STR_PAD_LEFT);
            return substr($s, 0, 3) . '.' . substr($s, 3, 3) . '.' . substr($s, 6, 3);
        };
        $s_formatted = $padAndDot($start);
        $e_formatted = $padAndDot($end);
        
        $p = $prefix ? "<span class='text-danger fw-bold me-1'>{$prefix}</span>" : '';
        return "{$p}<span class='fw-bold'>{$s_formatted}</span> s/d <span class='fw-bold'>{$e_formatted}</span>";
    };
@endphp

<div class="header-banner d-flex justify-content-between align-items-center">
    <i class="fa-solid fa-truck-fast header-banner-icon"></i>
    <div class="header-content">
        <h4 class="fw-bold mb-1"><i class="fa-solid fa-truck-fast me-2"></i> Pengeluaran / Barang Keluar</h4>
        <p class="mb-0 text-white-50 small">Kelola dokumen Surat Perintah Pengiriman Materiil (SPPM) Keluar.</p>
    </div>
    <div class="header-content d-flex gap-2">
        @can('Outbound Create')
        <button type="button" class="btn btn-light fw-bold text-dark shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalImportStandar" style="border-radius: 8px;">
            <i class="fa-solid fa-file-excel text-success me-1"></i> Import SPPM Keluar
        </button>
        
        <a href="{{ route('outbounds.create') }}" class="btn btn-primary fw-bold shadow-sm px-4 py-2 border border-light" style="border-radius: 8px;">
            <i class="fa-solid fa-plus me-1"></i> SPPM Keluar Baru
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
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close pb-2" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form method="GET" action="{{ route('outbounds.index') }}" class="mb-3">
    <input type="hidden" name="sort_by" value="{{ $sortBy }}">
    <input type="hidden" name="sort_dir" value="{{ $sortDir }}">

    <div class="row g-2 align-items-center bg-white p-2 rounded shadow-sm border border-light">
        <div class="col-12 col-md-auto d-flex align-items-center">
            <span class="text-muted small me-2 fw-semibold d-none d-md-inline">Tampil:</span>
            <select name="limit" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()" style="width: 70px;" title="Jumlah Tampil">
                <option value="10" {{ $limit == 10 ? 'selected' : '' }}>10</option>
                <option value="25" {{ $limit == 25 ? 'selected' : '' }}>25</option>
                <option value="50" {{ $limit == 50 ? 'selected' : '' }}>50</option>
            </select>
        </div>

        <div class="col-6 col-md-auto">
            <select name="year" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()" style="width: 100px;">
                <option value="">-- Tahun --</option>
                @foreach($years as $yr)
                    <option value="{{ $yr }}" {{ (isset($yearFilter) && $yearFilter == $yr) ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-auto">
            <select name="category_id" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()" style="min-width: 170px;">
                <option value="">-- Semua Kategori --</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ (isset($categoryId) && $categoryId == $cat->id) ? 'selected' : '' }}>{{ strtoupper($cat->name) }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-auto">
            <select name="destination_id" class="form-select form-select-sm shadow-none bg-light" onchange="this.form.submit()" style="min-width: 190px;">
                <option value="">-- Semua Tujuan / Kesatuan --</option>
                @foreach($destinations as $dest)
                    <option value="{{ $dest->id }}" {{ (isset($destinationId) && $destinationId == $dest->id) ? 'selected' : '' }}>{{ $dest->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col flex-grow-1"></div>

        <div class="col-12 col-md-auto">
            <div class="input-group input-group-sm" style="min-width: 260px;">
                <input type="text" name="search" class="form-control shadow-none bg-light" placeholder="Cari No SPPM / Tujuan..." value="{{ $search }}">
                <button class="btn btn-dark px-3 shadow-none" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                @if($search || $categoryId || $destinationId || $yearFilter)
                    <a href="{{ route('outbounds.index') }}" class="btn btn-outline-danger" title="Reset Semua Filter"><i class="fa-solid fa-xmark"></i></a>
                @endif
            </div>
        </div>
    </div>
</form>

<!-- Form Mass Delete -->
<form id="massDeleteForm" action="{{ route('outbounds.mass_destroy') }}" method="POST">
    @csrf
    @method('DELETE')
    <div class="table-responsive shadow-sm" style="border-radius: 8px;">
        <table class="table-dense">
            <thead>
                <tr>
                    @can('Outbound Delete')
                    <th width="3%" class="text-center px-2">
                        <div class="form-check d-flex justify-content-center m-0">
                            <input class="form-check-input" type="checkbox" id="checkAll">
                        </div>
                    </th>
                    @endcan
                    <th width="20%">
                        <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'sppm_no', 'sort_dir' => ($sortBy == 'sppm_no' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                            No Dokumen SPPM
                            @if($sortBy == 'sppm_no')
                                <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th width="16%">
                        <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'destination_name', 'sort_dir' => ($sortBy == 'destination_name' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                            Tujuan Pengiriman
                            @if($sortBy == 'destination_name')
                                <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th width="11%">Kategori</th>
                    <th width="9%" class="text-center">QTY</th>
                    <th width="11%">
                        <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'sppm_date', 'sort_dir' => ($sortBy == 'sppm_date' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                            Tgl Dokumen
                            @if($sortBy == 'sppm_date')
                                <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th width="12%">
                        <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_dir' => ($sortBy == 'created_at' && $sortDir == 'asc') ? 'desc' : 'asc']) }}" class="text-dark text-decoration-none d-flex align-items-center">
                            Pembaruan Terakhir
                            @if($sortBy == 'created_at')
                                <i class="fa-solid fa-sort-{{ $sortDir == 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="fa-solid fa-sort text-muted ms-1 opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th width="8%" class="text-center">Status</th>
                    <th width="10%" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($outbounds as $sppm)
                @php
                    $allOutStocks = $sppm->logs->flatMap->outStocks;
                @endphp
                <tr class="main-row">
                    @can('Outbound Delete')
                    <td class="text-center px-2">
                        <div class="form-check d-flex justify-content-center m-0">
                            <input class="form-check-input item-checkbox" type="checkbox" name="ids[]" value="{{ $sppm->id }}" 
                                data-status="{{ $sppm->status }}">
                        </div>
                    </td>
                    @endcan
                    <td>
                        <button class="accordion-toggle collapsed text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSppm{{ $sppm->id }}" aria-expanded="false">
                            <i class="fa-solid fa-chevron-right me-2"></i>
                            <i class="fa-solid fa-file-export text-danger me-2 opacity-75"></i> <span class="fw-bold text-dark">{{ $sppm->sppm_no }}</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border ms-2" style="font-size: 0.7rem;">{{ $sppm->details->count() }} Item</span>
                        </button>
                    </td>
                    <td class="fw-bold text-secondary">
                        <i class="fa-solid fa-map-location-dot me-1 opacity-50"></i> {{ $sppm->destination->name ?? 'Tidak Diketahui' }}
                    </td>
                    <td>
                        @if($sppm->main_category != '-')
                            <span class="badge bg-light text-secondary border px-2 py-0.5" style="font-size: 0.75rem;">
                                {{ $sppm->main_category }}
                            </span>
                        @else
                            <span class="text-muted fw-normal">-</span>
                        @endif
                    </td>
                    <td class="text-center fw-bold">
                        @if($sppm->main_qty > 0)
                            {{ number_format($sppm->main_qty, 0, ',', '.') }}
                            <small class="text-muted fw-normal">{{ $sppm->main_satuan }}</small>
                        @else
                            <span class="text-muted fw-normal">-</span>
                        @endif
                    </td>
                    <td class="fw-semibold">
                        {{ \Carbon\Carbon::parse($sppm->sppm_date)->format('d M Y') }}
                    </td>
                    <td>
                        <span class="text-dark d-block fw-semibold" style="font-size: 0.8rem;">{{ $sppm->updated_at->diffForHumans() }}</span>
                        <span class="text-muted d-block mt-0.5" style="font-size: 0.75rem;"><i class="fa-solid fa-user-pen me-1 opacity-50"></i>{{ $sppm->updater->name ?? 'Sistem' }}</span>
                    </td>
                    <td class="text-center">
                        @if($sppm->status == 'completed')
                            <span class="status-badge bg-success bg-opacity-10 text-success border border-success">FINAL</span>
                        @else
                            <span class="status-badge bg-secondary bg-opacity-10 text-secondary border border-secondary">DRAFT</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center align-items-center flex-nowrap gap-1">
                            @if($sppm->status == 'completed')
                                <a href="{{ route('outbounds.print', $sppm->id) }}" target="_blank" class="btn btn-sm btn-info text-white border-0 shadow-sm rounded-1 px-2 py-0.5" style="font-size: 0.8rem;" title="Cetak SPPM">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                            @endif

                            <a href="{{ route('outbounds.show', $sppm->id) }}" class="btn btn-sm btn-light border shadow-none rounded-1 px-2 py-0.5" style="font-size: 0.8rem;" title="Lihat Detail (Read-Only)">
                                <i class="fa-solid fa-eye text-info"></i>
                            </a>

                            @can('Outbound Edit')
                            <a href="{{ route('outbounds.edit', $sppm->id) }}" class="btn btn-sm btn-light border shadow-none rounded-1 px-2 py-0.5" style="font-size: 0.8rem;" title="Edit / Koreksi Data">
                                <i class="fa-solid fa-pen text-theme"></i>
                            </a>
                            @endcan

                            @can('Outbound Delete')
                            <button type="button" class="btn btn-sm btn-light border shadow-none rounded-1 px-2 py-0.5 text-danger" style="font-size: 0.8rem;" title="Batalkan & Hapus Data" 
                                onclick="deleteSingle({{ $sppm->id }}, '{{ $sppm->status }}')">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            @endcan
                        </div>
                    </td>
                </tr>
                <tr class="border-0">
                    <td colspan="{{ auth()->user()->can('Outbound Delete') ? 9 : 8 }}" class="p-0 border-0">
                        <div class="collapse" id="collapseSppm{{ $sppm->id }}">
                            <div class="nested-table-container px-4 py-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-danger m-0" style="font-size: 0.8rem;"><i class="fa-solid fa-list-check me-1"></i> RINCIAN BARANG KELUAR</h6>
                                    @if($sppm->status != 'completed')
                                        @can('Outbound Edit')
                                        <a href="{{ route('outbounds.edit', $sppm->id) }}" class="btn btn-sm btn-dark" style="font-size: 0.7rem;"><i class="fa-solid fa-pen-to-square me-1"></i> Finalisasi Dokumen</a>
                                        @endcan
                                    @endif
                                </div>
                                
                                <div class="table-responsive bg-white border rounded">
                                    <table class="table nested-table mb-0 text-nowrap">
                                        <thead>
                                            <tr>
                                                <th width="36%">Nama Barang / Varian</th>
                                                <th width="16%" class="text-end">Total Harga</th>
                                                <th width="14%" class="text-center text-primary border-start">Jumlah Keluar</th>
                                                <th width="34%" class="border-start">Potongan Nomor Seri (Fisik)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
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
                                                @endphp
                                                
                                                @if($isParentHeader)
                                                    <tr class="row-parent-header">
                                                        <td class="fw-bold text-dark text-uppercase" style="font-size: 0.8rem;">
                                                            <i class="fa-solid fa-folder-open text-danger me-2 opacity-75"></i> {{ $parentDetail->material->name }}
                                                        </td>
                                                        <td class="text-end text-muted align-middle">-</td>
                                                        <td class="text-center border-start text-muted align-middle">-</td>
                                                        <td class="border-start text-muted align-middle">-</td>
                                                    </tr>
                                                    
                                                    @if(isset($childrenGrouped[$parentDetail->material_id]))
                                                        @php
                                                            $sortedChildren = $childrenGrouped[$parentDetail->material_id]->sortBy(function($c) {
                                                                return $c->material->nomor_urut ?? 9999;
                                                            });
                                                        @endphp
                                                        
                                                        @foreach($sortedChildren as $childDetail)
                                                            @php
                                                                $isPasangChild = strtoupper(trim((string) ($childDetail->material->satuan ?? ''))) === 'PASANG';
                                                                $childSerialStocks = $allOutStocks->where('material_id', $childDetail->material_id)
                                                                    ->filter(fn($st) => !is_null($st->seri_awal) || !is_null($st->seri_akhir));
                                                            @endphp
                                                            <tr>
                                                                <td class="fw-semibold align-middle">
                                                                    <span style="margin-left: 1.5rem;"><i class="fa-solid fa-turn-up fa-rotate-90 text-muted me-2 opacity-50"></i></span>
                                                                    {{ $childDetail->material->name }} <span class="text-muted fw-normal ms-1">({{ $childDetail->material->satuan ?? '-' }})</span>
                                                                </td>
                                                                <td class="text-end text-muted align-middle">
                                                                    {{ $childDetail->harga_total > 0 ? 'Rp ' . number_format($childDetail->harga_total, 0, ',', '.') : '-' }}
                                                                </td>
                                                                <td class="text-center fw-bold text-primary bg-primary bg-opacity-10 border-start align-middle">
                                                                    {{ $childDetail->target_qty > 0 ? number_format($childDetail->target_qty, 0, ',', '.') : '-' }}
                                                                </td>
                                                                <td class="border-start align-middle">
                                                                    @if($sppm->status == 'completed' && $childDetail->material->pakai_seri == 1 && $childDetail->target_qty > 0)
                                                                        @if($childSerialStocks->count() > 0)
                                                                            <div class="d-flex flex-column align-items-start">
                                                                                @foreach($childSerialStocks as $st)
                                                                                    @php
                                                                                        $serialCount = (!is_null($st->seri_awal) && !is_null($st->seri_akhir) && $st->seri_akhir >= $st->seri_awal)
                                                                                            ? ($st->seri_akhir - $st->seri_awal + 1)
                                                                                            : 0;
                                                                                        $pillLabel = ($isPasangChild && $serialCount > 0)
                                                                                            ? number_format($st->qty_keluar, 0, ',', '.') . ' psg (' . number_format($serialCount, 0, ',', '.') . ' seri)'
                                                                                            : number_format($st->qty_keluar, 0, ',', '.');
                                                                                    @endphp
                                                                                    <span class="serial-range-pill">
                                                                                        <span>{!! $formatSeri($st->prefix, $st->seri_awal, $st->seri_akhir) !!}</span>
                                                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size: 0.6rem;">{{ $pillLabel }}</span>
                                                                                    </span>
                                                                                @endforeach
                                                                            </div>
                                                                        @else
                                                                            <span class="text-muted fst-italic small">-</span>
                                                                        @endif
                                                                    @elseif($sppm->status != 'completed')
                                                                        <span class="text-muted fst-italic small">Belum terpotong (Draft)</span>
                                                                    @else
                                                                        <span class="text-muted">-</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @endif
                                                
                                                @else
                                                    @php
                                                        $isPasangParent = strtoupper(trim((string) ($parentDetail->material->satuan ?? ''))) === 'PASANG';
                                                        $parentSerialStocks = $allOutStocks->where('material_id', $parentDetail->material_id)
                                                            ->filter(fn($st) => !is_null($st->seri_awal) || !is_null($st->seri_akhir));
                                                    @endphp
                                                    <tr>
                                                        <td class="fw-semibold align-middle">
                                                            <i class="fa-solid fa-cube text-muted me-2 opacity-25"></i>
                                                            {{ $parentDetail->material->name }} <span class="text-muted fw-normal ms-1">({{ $parentDetail->material->satuan ?? '-' }})</span>
                                                        </td>
                                                        <td class="text-end text-muted align-middle">
                                                            {{ $parentDetail->harga_total > 0 ? 'Rp ' . number_format($parentDetail->harga_total, 0, ',', '.') : '-' }}
                                                        </td>
                                                        <td class="text-center fw-bold text-primary bg-primary bg-opacity-10 border-start align-middle">
                                                            {{ $parentDetail->target_qty > 0 ? number_format($parentDetail->target_qty, 0, ',', '.') : '-' }}
                                                        </td>
                                                        <td class="border-start align-middle">
                                                            @if($sppm->status == 'completed' && $parentDetail->material->pakai_seri == 1 && $parentDetail->target_qty > 0)
                                                                @if($parentSerialStocks->count() > 0)
                                                                    <div class="d-flex flex-column align-items-start">
                                                                        @foreach($parentSerialStocks as $st)
                                                                            @php
                                                                                $serialCount = (!is_null($st->seri_awal) && !is_null($st->seri_akhir) && $st->seri_akhir >= $st->seri_awal)
                                                                                    ? ($st->seri_akhir - $st->seri_awal + 1)
                                                                                    : 0;
                                                                                $pillLabel = ($isPasangParent && $serialCount > 0)
                                                                                    ? number_format($st->qty_keluar, 0, ',', '.') . ' psg (' . number_format($serialCount, 0, ',', '.') . ' seri)'
                                                                                    : number_format($st->qty_keluar, 0, ',', '.');
                                                                            @endphp
                                                                            <span class="serial-range-pill">
                                                                                <span>{!! $formatSeri($st->prefix, $st->seri_awal, $st->seri_akhir) !!}</span>
                                                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size: 0.6rem;">{{ $pillLabel }}</span>
                                                                            </span>
                                                                        @endforeach
                                                                    </div>
                                                                @else
                                                                    <span class="text-muted fst-italic small">-</span>
                                                                @endif
                                                            @elseif($sppm->status != 'completed')
                                                                <span class="text-muted fst-italic small">Belum terpotong (Draft)</span>
                                                            @else
                                                                <span class="text-muted">-</span>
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
                    <td colspan="{{ auth()->user()->can('Outbound Delete') ? 9 : 8 }}" class="text-center py-5 text-muted bg-white">
                        <i class="fa-solid fa-file-circle-xmark fs-2 mb-2 opacity-25"></i>
                        <p class="mb-0 small">Belum ada dokumen SPPM Keluar atau data tidak ditemukan.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Area Action Bar Massal -->
    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
        <div id="massActionArea" class="d-none">
            @can('Outbound Delete')
            <button type="button" class="btn btn-danger fw-bold shadow-sm" onclick="confirmMassDelete()">
                <i class="fa-solid fa-trash-can me-1"></i> Hapus <span id="selectedCount">0</span> Data Terpilih
            </button>
            @endcan
        </div>
        <div class="ms-auto text-end">
            <div class="text-muted small mb-1">
                Menampilkan <strong>{{ $outbounds->firstItem() ?? 0 }}</strong> sampai <strong>{{ $outbounds->lastItem() ?? 0 }}</strong> dari <strong>{{ $outbounds->total() }}</strong> dokumen
            </div>
            <div>
                {{ $outbounds->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</form>

<!-- Hidden Form Single Delete -->
<form id="singleDeleteForm" action="" method="POST" class="d-none">
    @csrf
    @method('DELETE')
</form>

@can('Outbound Create')
<!-- Modal Import Standar (Eks Import Khusus) -->
<div class="modal fade" id="modalImportStandar" tabindex="-1" aria-labelledby="modalImportStandarLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom-0 pb-3">
                <h6 class="modal-title fw-bold text-danger" id="modalImportStandarLabel">
                    <i class="fa-solid fa-file-import me-2"></i> Import SPPM Keluar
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
                <form action="{{ route('outbound.template.khusus') }}" method="GET" class="mb-4 p-3 bg-light rounded border border-danger border-opacity-25">
                    <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">
                        <span class="badge bg-danger me-1">1</span> Unduh Format Template
                    </h6>
                    <p class="text-muted small mb-2">Pilih kategori untuk menyesuaikan kolom template barang keluar.</p>
                    
                    <div class="mb-3">
                        <select name="category_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Kategori Komoditas --</option>
                            @foreach(\App\Models\MaterialCategory::orderBy('nomor_urut', 'asc')->get() as $cat)
                                <option value="{{ $cat->id }}">{{ strtoupper($cat->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold w-100">
                        <i class="fa-solid fa-download me-1"></i> Download Template Excel
                    </button>
                </form>

                <!-- 2. Form Unggah File -->
                <form action="{{ route('outbound.import.khusus') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.85rem;">
                            <span class="badge bg-danger me-1">2</span> Unggah File Template
                        </h6>
                        <div class="alert alert-warning py-2 small mb-3 border-0">
                            <i class="fa-solid fa-circle-info me-1"></i> Pastikan file yang diunggah berekstensi <b>.xlsx</b> atau <b>.csv</b>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted" style="font-size: 0.75rem; font-weight:bold;">KATEGORI FILE YANG DIUNGGAH</label>
                            <select name="category_id" class="form-select form-select-sm" required>
                                <option value="">-- Pastikan Sama Dengan Template --</option>
                                @foreach(\App\Models\MaterialCategory::orderBy('nomor_urut', 'asc')->get() as $cat)
                                    <option value="{{ $cat->id }}">{{ strtoupper($cat->name) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <input type="file" name="file_excel" class="form-control form-control-sm" accept=".xlsx, .xls, .csv" required>
                        </div>
                    </div>
            </div>
            
            <div class="modal-footer border-0 bg-light py-2 gap-2">
                <button type="button" class="btn btn-sm btn-light border fw-bold px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-danger px-4 fw-bold shadow-sm" style="border-radius: 6px;">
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

        function updateMassActionState() {
            let checkedCount = document.querySelectorAll(".item-checkbox:checked").length;
            selectedCountSpan.textContent = checkedCount;
            
            if (checkedCount > 0) {
                massActionArea.classList.remove("d-none");
            } else {
                massActionArea.classList.add("d-none");
            }

            if (checkAll) {
                checkAll.checked = (checkedCount > 0 && checkedCount === itemCheckboxes.length);
            }
        }

        if (checkAll) {
            checkAll.addEventListener("change", function() {
                itemCheckboxes.forEach(cb => cb.checked = this.checked);
                updateMassActionState();
            });
        }

        itemCheckboxes.forEach(cb => {
            cb.addEventListener("change", updateMassActionState);
        });
    });

    function confirmMassDelete() {
        let hasCompleted = false;
        document.querySelectorAll(".item-checkbox:checked").forEach(cb => {
            if (cb.dataset.status === 'completed') {
                hasCompleted = true;
            }
        });

        let msg = "Apakah Anda yakin ingin MENGHAPUS SEMUA SPPM yang dipilih?";
        if (hasCompleted) {
            msg += "\n\nPERINGATAN: Di antara dokumen yang Anda pilih terdapat SPPM FINAL. Menghapusnya akan membatalkan pengeluaran stok dan mengembalikan nomor seri ke gudang!";
        }

        if (confirm(msg)) {
            document.getElementById('massDeleteForm').submit();
        }
    }

    function deleteSingle(id, status) {
        let msg = status === 'completed' ? 
            'Yakin membatalkan SPPM Final ini? Seluruh pemotongan stok & nomor seri akan dikembalikan ke gudang secara utuh.' : 
            'Yakin menghapus draft ini?';
        
        if (confirm(msg)) {
            let form = document.getElementById('singleDeleteForm');
            form.action = '/outbounds/' + id;
            form.submit();
        }
    }
</script>
@endpush
@endsection
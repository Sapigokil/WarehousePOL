@extends('layouts.app')
@section('title', isset($inbound) ? 'Revisi / Realisasi Kedatangan SPPM' : 'Input SPPM Baru')

@push('styles')
<style>
    .form-card { background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0; }
    .form-header-title { font-size: 0.9rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; }
    .field-label { font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 5px; display: block; }
    .custom-input { background-color: #f8fafc; border: 1px solid #cbd5e1 !important; border-radius: 6px; padding: 8px 12px; font-size: 0.9rem; color: #334155; }
    .custom-input:focus { background-color: #ffffff; border-color: var(--primary-color) !important; box-shadow: none; }
    .custom-input:disabled { background-color: #e2e8f0; opacity: 0.7; }
    .custom-input[readonly] { background-color: #f1f5f9; opacity: 0.85; cursor: not-allowed; border-style: dashed !important; }
    
    .table-form { width: 100%; border-collapse: collapse; }
    .table-form th { background-color: #f8fafc; color: #475569; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; padding: 10px 10px; border-bottom: 2px solid #e2e8f0; vertical-align: middle;}
    .table-form td { padding: 8px 10px; vertical-align: top; border-bottom: 1px solid #e2e8f0; }

    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    input[type=number] { -moz-appearance: textfield; }

    .form-check-input-custom { width: 1.8em; height: 1rem; background-color: #fff; border: 1px solid rgba(0,0,0,.25); border-radius: 2em; cursor: pointer; transition: background-color .15s;}
    .form-check-input-custom:checked { background-color: var(--primary-color); border-color: var(--primary-color); }
    
    .text-letter-span { font-size: 0.7rem; font-weight: 600; color: #4b5563; text-transform: uppercase; background-color: #f3f4f6; padding: 2px 8px; border-radius: 6px; display: flex; align-items: center; min-height: 31px; border: 1px dashed #cbd5e1; word-wrap: break-word; }
    .text-price-total { font-size: 0.8rem; font-weight: 700; color: var(--primary-color); }
    
    .th-real-batch { border-left: 2px solid #e2e8f0; background-color: #fdfdfd; }
    .td-real-batch { border-left: 2px solid #e2e8f0; background-color: #fdfdfd; }
    .th-sisa { border-left: 2px solid #e2e8f0; background-color: #fef2f2; color: #dc2626 !important; }
    .td-sisa { border-left: 2px solid #e2e8f0; background-color: #fef2f2; font-weight: bold; color: #dc2626; text-align: center; vertical-align: middle !important; font-size: 1rem;}

    /* Multi-Serial Box Styling */
    .serial-box-wrapper {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 6px 8px;
        margin-top: 6px;
    }
    .serial-range-row {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 4px;
    }
    .serial-range-row:last-child {
        margin-bottom: 0;
    }
    .sub-range-qty-badge {
        font-size: 0.68rem;
        font-weight: 700;
        background-color: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
        border-radius: 4px;
        padding: 2px 6px;
        min-width: 48px;
        text-align: center;
        white-space: nowrap;
    }
    .serial-summary-text {
        font-size: 0.71rem;
        font-weight: 700;
        margin-top: 5px;
        padding-top: 4px;
        border-top: 1px dashed #cbd5e1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
</style>
@endpush

@section('content')

@php
    $maxBatches = 3; 
    $currentBatch = isset($inbound) ? $inbound->logs->count() + 1 : 1;
    $settingInboundMode = \App\Models\Setting::where('key', 'inbound_mode')->value('value') ?? 'mode-1';
    $maxBatch = \App\Models\Setting::where('key', 'max_batch')->value('value') ?? 5;
    $activeInboundMode = isset($inbound) ? ($inboundMode ?? 'mode-1') : $settingInboundMode;
    $firstBatchLog = isset($inbound) ? $inbound->logs->where('batch_number', 1)->first() : null;
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-0">
            <i class="fa-solid fa-file-signature text-theme me-2"></i>
            {{ isset($inbound) ? 'Edit / Revisi Data SPPM' : 'Registrasi Surat Perintah Pengiriman' }}
        </h5>
    </div>
    <a href="{{ route('inbound.index') }}" class="btn btn-sm btn-light border fw-semibold px-3"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
</div>

@if(session('error'))
    <div class="alert alert-danger shadow-sm border-0 py-2 d-flex align-items-center" role="alert">
        <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger shadow-sm border-0 py-2 d-flex align-items-center" role="alert">
        <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
        <div>
            <ul class="mb-0 ps-3 text-danger fw-bold">
                @foreach($errors->all() as $error) 
                    <li>{{ $error }}</li> 
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div id="client-validation-alert" class="alert alert-danger shadow-sm border-0 py-2 d-none" role="alert">
    <div class="d-flex align-items-start">
        <i class="fa-solid fa-circle-xmark fs-4 me-3 mt-1"></i>
        <div>
            <strong class="d-block">Validasi Gagal! Data tidak dapat disimpan karena terdapat ketidaksesuaian:</strong>
            <ul id="client-validation-list" class="mb-0 ps-3 mt-1 small fw-semibold"></ul>
        </div>
    </div>
</div>

<form action="{{ isset($inbound) ? route('inbound.update', $inbound->id) : route('inbound.store') }}" method="POST" id="formMainInbound" enctype="multipart/form-data">
    @csrf
    @if(isset($inbound)) @method('PUT') @endif

    <input type="hidden" name="inbound_mode" id="inbound_mode_value" value="{{ old('inbound_mode', $activeInboundMode) }}">

    <div class="row">
        <!-- HEADER (INFORMASI DOKUMEN & GUDANG) -->
        <div class="col-12 mb-3">
            <div class="form-card p-4 shadow-sm">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="form-header-title m-0"><i class="fa-solid fa-folder me-1"></i> Informasi Dokumen</h6>
                    
                    <div class="d-flex align-items-center gap-2 bg-light px-3 py-1 rounded border">
                        <span class="small fw-bold text-secondary text-uppercase" style="font-size: 0.7rem;">Mode Parsial</span>
                        <input type="checkbox" 
                            class="form-check-input-custom" 
                            id="toggle-mode-checkbox" 
                            {{ $activeInboundMode !== 'mode-3' ? 'disabled' : '' }}
                            {{ old('inbound_mode', isset($inbound) && $inbound->status == 'partial' ? 'mode-2' : $activeInboundMode) === 'mode-2' ? 'checked' : '' }}>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3">
                        <label class="field-label">Nomor SPPM</label>
                        <input type="text" name="sppm_no" class="form-control custom-input w-100" value="{{ old('sppm_no', isset($inbound) ? $inbound->sppm_no : '') }}" required placeholder="SPPM/001/VI/2026/KORLANTAS">
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3">
                        <label class="field-label">Tgl Surat</label>
                        <input type="date" name="sppm_date" class="form-control custom-input w-100" value="{{ old('sppm_date', isset($inbound) ? $inbound->sppm_date : date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3">
                        <label class="field-label">Gudang Tujuan</label>
                        <select name="warehouse_id" id="warehouse-selector" class="form-select custom-input w-100" required>
                            @if(count($warehouses) > 0)
                                <option value="">-- Pilih --</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ old('warehouse_id', isset($inbound) ? $inbound->warehouse_id : '') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            @else
                                <option value="">-- Kosong --</option>
                            @endif
                            <option value="create_new" class="fw-bold text-theme bg-light">&#43; Buat Gudang Baru</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-3">
                        <label class="field-label">Kategori Komoditas</label>
                        <select name="material_category_id" id="category-selector" class="form-select custom-input w-100" required>
                            <option value="">-- Pilih --</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('material_category_id', isset($inbound) ? $inbound->material_category_id : '') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-12 col-md-8 col-xl-4 mb-3">
                        <label class="field-label">Keterangan SPPM (Umum)</label>
                        <input type="text" name="notes_manifes" class="form-control custom-input w-100" value="{{ old('notes_manifes', isset($inbound) ? $inbound->notes : '') }}" placeholder="Catatan dokumen surat...">
                    </div>
                </div>
                
                <div class="section-realita-date d-none">
                    <div class="row bg-warning bg-opacity-10 border border-warning rounded p-3 mt-2">
                        <div class="col-md-12 mb-2"><span class="fw-bold text-dark"><i class="fa-solid fa-truck-loading me-1"></i> Input Gelombang Fisik (Tahap {{ $currentBatch }})</span></div>
                        <div class="col-12 col-md-3 mb-2 mb-md-0">
                            <label class="field-label">Tgl Masuk Fisik (Tahap {{ $currentBatch }})</label>
                            <input type="date" name="batch_date" class="form-control custom-input w-100 bg-white" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-12 col-md-9">
                            <label class="field-label">Keterangan Khusus Tahap Ini</label>
                            <textarea name="batch_notes" class="form-control custom-input w-100 bg-white" rows="1" placeholder="Tulis kerusakan, kehilangan, dll pada tahap ini..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SEKSI TABEL MANIFES MATRIX -->
        <div class="col-12 mb-4">
            <div class="form-card shadow-sm overflow-hidden">
                <div class="bg-light px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="form-header-title m-0"><i class="fa-solid fa-table me-1"></i> Matrix Penerimaan Barang</h6>
                    <span id="loading-indicator" class="spinner-border spinner-border-sm text-theme d-none" role="status"></span>
                </div>
                
                <div class="table-responsive">
                    <table class="table-form">
                        <thead>
                            <tr>
                                <th width="3%" class="text-center">No</th>
                                <th width="26%">Nama, Kode Materiil &amp; Rentang Seri</th>
                                <th width="6%" class="text-center">Sat</th>
                                <th width="8%" class="text-center">Banyaknya<br><small>(Angka)</small></th>
                                <th width="11%">Banyaknya<br><small>(Huruf)</small></th>
                                <th width="9%" class="text-end">Hrg Satuan<br><small>(Rp)</small></th>
                                <th width="9%" class="text-end">Total<br><small>(Rp)</small></th>
                                
                                @for($b=1; $b<=$maxBatches; $b++)
                                    <th width="12%" class="text-center th-real-batch col-tahap-{{ $b }} d-none">
                                        Tahap {{ $b }}
                                    </th>
                                @endfor
                                
                                <th width="7%" class="text-center th-sisa col-kekurangan d-none">Sisa<br><small>Kurang</small></th>
                                <th width="3%" class="text-center"><i class="fa-solid fa-trash text-danger opacity-75"></i></th>
                            </tr>
                        </thead>
                        <tbody id="inbound-items-container">
                            @if(isset($inbound))
                                @php 
                                    $noUrut = 1; 
                                    $isFirstSerial = true;
                                @endphp
                                @foreach($inbound->details as $index => $detail)
                                @php
                                    $isParent = is_null($detail->material->parent_id);
                                    $hasChildren = $detail->material->children()->count() > 0;
                                    $isJmlx = ($detail->material->jmlxinduk ?? 0) == 1;
                                    $isPasang = strtoupper(trim((string) ($detail->material->satuan ?? ''))) === 'PASANG';
                                    $serialMultiplier = $isPasang ? 2 : 1;

                                    $batch1Stocks = $firstBatchLog
                                        ? $firstBatchLog->stocks->where('material_id', $detail->material_id)->whereNotNull('serial_start')->values()
                                        : collect();

                                    if ($batch1Stocks->count() > 0) {
                                        $existingRanges = $batch1Stocks->map(fn($st) => [
                                            'prefix' => $st->serial_prefix,
                                            'start'  => $st->serial_start,
                                            'end'    => $st->serial_end,
                                        ])->toArray();
                                    } else {
                                        $existingRanges = [[
                                            'prefix' => $detail->sppm_serial_prefix,
                                            'start'  => $detail->sppm_serial_start,
                                            'end'    => $detail->sppm_serial_end,
                                        ]];
                                    }
                                @endphp
                                <tr class="inbound-item-row" data-index="{{ $index }}" data-name="{{ $detail->material->name }}" data-satuan="{{ strtoupper(trim((string) ($detail->material->satuan ?? ''))) }}" data-multiplier="{{ $serialMultiplier }}" data-pakaiseri="{{ $detail->material->pakai_seri ?? 0 }}" data-ismain="{{ $detail->material->ismain ?? 0 }}">
                                    <input type="hidden" name="items[{{ $index }}][material_id]" value="{{ $detail->material_id }}">
                                    <input type="hidden" name="items[{{ $index }}][is_linked]" id="is_linked_{{ $index }}" value="{{ $isJmlx ? 1 : 0 }}">
                                    
                                    <td class="text-center fw-bold text-muted row-number-span" style="font-size: 0.85rem;">{{ $isParent ? $noUrut++ : '' }}</td>
                                    
                                    <td>
                                        @if(!$isParent) <i class="fa-solid fa-turn-up fa-rotate-90 text-muted me-1 opacity-50"></i> @endif
                                        <span class="text-dark d-inline-block {{ $isParent ? 'fw-bold' : 'fw-semibold' }}" style="font-size: {{ $isParent ? '0.9rem' : '0.8rem' }};">{{ $detail->material->name }}</span>
                                        
                                        @if(!is_null($detail->material->code) && $detail->material->code !== '' && $detail->material->code !== '-')
                                            <div class="text-muted fw-bold mt-0.5" style="font-size: 0.72rem;">KODE : {{ $detail->material->code }}</div>
                                        @endif

                                        @if(!($isParent && $hasChildren) && ($detail->material->pakai_seri == 1))
                                            <div class="serial-box-wrapper" data-serial-group="sppm" data-index="{{ $index }}">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <small class="text-muted fw-bold" style="font-size:0.66rem;">
                                                        <i class="fa-solid fa-tags me-1"></i>Seri SPPM:
                                                        @if($isPasang)
                                                            <span class="badge bg-info bg-opacity-10 text-info border border-info ms-1" style="font-size:0.56rem;">2 Seri / Pasang</span>
                                                        @endif
                                                        @if($isFirstSerial)
                                                            <button type="button" class="btn btn-dark py-0 px-1 btn-copy-serial ms-1" style="font-size: 0.58rem; line-height: 1.3;">
                                                                <i class="fa-solid fa-copy"></i> Copy Semua
                                                            </button>
                                                            @php $isFirstSerial = false; @endphp
                                                        @endif
                                                    </small>
                                                    <button type="button" class="btn btn-outline-primary py-0 px-1 btn-add-serial-range" data-group="sppm" data-index="{{ $index }}" style="font-size: 0.62rem; line-height: 1.3;">
                                                        <i class="fa-solid fa-plus"></i> Rentang
                                                    </button>
                                                </div>

                                                <div class="serial-ranges-list" id="sppm-ranges-list-{{ $index }}">
                                                    @foreach($existingRanges as $rIdx => $rng)
                                                        <div class="serial-range-row" data-ridx="{{ $rIdx }}">
                                                            <input type="text" name="items[{{ $index }}][sppm_serials][{{ $rIdx }}][prefix]" class="form-control form-control-sm text-center serial-prefix-input fw-bold" style="font-size:0.7rem; padding:2px; max-width:42px;" value="{{ $rng['prefix'] ?? '' }}" placeholder="Kd">
                                                            <input type="text" name="items[{{ $index }}][sppm_serials][{{ $rIdx }}][start]" class="form-control form-control-sm serial-start-input format-seri" style="font-size:0.7rem; padding:2px 4px;" value="{{ !empty($rng['start']) ? str_pad($rng['start'], 9, '0', STR_PAD_LEFT) : '' }}" placeholder="Awal">
                                                            <input type="text" name="items[{{ $index }}][sppm_serials][{{ $rIdx }}][end]" class="form-control form-control-sm serial-end-input format-seri" data-manual="{{ !empty($rng['end']) ? 'true' : 'false' }}" style="font-size:0.7rem; padding:2px 4px;" value="{{ !empty($rng['end']) ? str_pad($rng['end'], 9, '0', STR_PAD_LEFT) : '' }}" placeholder="Akhir">
                                                            <span class="sub-range-qty-badge" title="Jumlah seri pada rentang ini">0</span>
                                                            @if($rIdx > 0)
                                                                <button type="button" class="btn btn-link text-danger p-0 btn-remove-serial-range" title="Hapus Rentang"><i class="fa-solid fa-xmark" style="font-size:0.75rem;"></i></button>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <div class="serial-summary-text" id="sppm-serial-summary-{{ $index }}">
                                                    <span class="text-muted">Total Seri: 0 / 0</span>
                                                    <span class="badge bg-secondary" style="font-size: 0.62rem;">Menunggu</span>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                    
                                    <td class="text-center fw-bold text-secondary" style="font-size: 0.8rem;">
                                        {{ $detail->material->satuan }}
                                    </td>
                                    
                                    @if($isParent && $hasChildren)
                                        <td></td><td></td><td></td><td></td>
                                        @for($b=1; $b<=$maxBatches; $b++) <td class="col-tahap-{{ $b }} d-none"></td> @endfor
                                        <td class="col-kekurangan d-none"></td>
                                    @else
                                        <td>
                                            <div class="d-flex justify-content-center align-items-center">
                                                <input type="number" name="items[{{ $index }}][target_qty]" id="target_{{ $index }}" class="form-control form-control-sm text-center fw-bold text-primary data-qty-input" style="max-width: 82px;" data-index="{{ $index }}" data-ismain="{{ $detail->material->ismain ?? 0 }}" data-jmlxinduk="{{ $detail->material->jmlxinduk ?? 0 }}" value="{{ $detail->target_qty }}" min="0" {{ $isJmlx ? 'readonly tabindex="-1"' : '' }}>
                                                @if($isJmlx)
                                                    <button type="button" class="btn btn-sm btn-link text-warning p-0 ms-1 btn-unlink-qty" title="Lepas Kuncian Induk" data-index="{{ $index }}" data-target="target_{{ $index }}">
                                                        <i class="fa-solid fa-link-slash"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span id="letter-span-{{ $index }}" class="text-letter-span">{{ $detail->qty_huruf ?: '-' }}</span>
                                            <input type="hidden" name="items[{{ $index }}][qty_huruf]" id="qty_huruf_hidden_{{ $index }}" value="{{ $detail->qty_huruf }}">
                                        </td>
                                        <td>
                                            @if(($detail->material->ismain ?? 0) == 1)
                                                <input type="number" name="items[{{ $index }}][harga_satuan]" id="price_{{ $index }}" step="0.01" class="form-control form-control-sm text-end text-secondary data-price-input" data-index="{{ $index }}" value="{{ number_format($detail->harga_satuan, 2, '.', '') }}" placeholder="0.00" min="0">
                                            @else
                                                <div class="text-center text-muted fw-bold">-</div>
                                                <input type="hidden" name="items[{{ $index }}][harga_satuan]" id="price_{{ $index }}" value="0">
                                            @endif
                                        </td>
                                        <td>
                                            @if(($detail->material->ismain ?? 0) == 1)
                                                <div class="text-end"><span id="total-span-{{ $index }}" class="text-price-total">Rp {{ number_format($detail->harga_total, 0, ',', '.') }}</span></div>
                                                <input type="hidden" name="items[{{ $index }}][harga_total]" id="harga_total_hidden_{{ $index }}" value="{{ $detail->harga_total }}">
                                            @else
                                                <div class="text-center text-muted fw-bold">-</div>
                                                <input type="hidden" name="items[{{ $index }}][harga_total]" id="harga_total_hidden_{{ $index }}" value="0">
                                            @endif
                                        </td>

                                        @php $totalReal = 0; @endphp
                                        @for($b=1; $b<=$maxBatches; $b++)
                                            <td class="td-real-batch col-tahap-{{ $b }} d-none">
                                                @if($b < $currentBatch)
                                                    @php
                                                        $oldLog = $inbound->logs->where('batch_number', $b)->first();
                                                        $oldStocks = $oldLog ? $oldLog->stocks->where('material_id', $detail->material_id) : collect();
                                                        $qty = $oldStocks->sum('qty_received');
                                                        $totalReal += $qty;
                                                    @endphp
                                                    <div class="text-center fw-bold text-dark">{{ number_format($qty, 0, ',', '.') }}</div>
                                                    @if($detail->material->pakai_seri == 1 && $oldStocks->count() > 0)
                                                        @foreach($oldStocks as $st)
                                                            @if($st->serial_start)
                                                                <div class="text-center text-muted mt-1" style="font-size:0.6rem;">
                                                                    {{ $st->serial_prefix ? $st->serial_prefix.'.' : '' }}{{ str_pad($st->serial_start, 9, '0', STR_PAD_LEFT) }} - {{ str_pad($st->serial_end, 9, '0', STR_PAD_LEFT) }}
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    @endif
                                                @elseif($b == $currentBatch)
                                                    @php
                                                        $sisaKurang = $detail->target_qty - $totalReal;
                                                        $defaultInput = $sisaKurang > 0 ? $sisaKurang : 0;
                                                    @endphp
                                                    <div class="d-flex justify-content-center align-items-center">
                                                        <input type="number" name="items[{{ $index }}][qty_received]" id="received_{{ $index }}" class="form-control form-control-sm text-center fw-bold border-warning text-warning data-real-input" style="max-width: 82px;" data-index="{{ $index }}" data-ismain="{{ $detail->material->ismain ?? 0 }}" data-jmlxinduk="{{ $detail->material->jmlxinduk ?? 0 }}" value="{{ $defaultInput }}" min="0" {{ $isJmlx ? 'readonly tabindex="-1"' : '' }}>
                                                        @if($isJmlx)
                                                            <button type="button" class="btn btn-sm btn-link text-warning p-0 ms-1 btn-unlink-qty" title="Lepas Kuncian Induk" data-index="{{ $index }}" data-target="received_{{ $index }}">
                                                                <i class="fa-solid fa-link-slash"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                    
                                                    @if($detail->material->pakai_seri == 1)
                                                        <div class="serial-box-wrapper" data-serial-group="real" data-index="{{ $index }}">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <small class="text-muted fw-bold" style="font-size:0.62rem;">Seri Masuk:</small>
                                                                <button type="button" class="btn btn-outline-warning text-dark py-0 px-1 btn-add-serial-range" data-group="real" data-index="{{ $index }}" style="font-size: 0.6rem; line-height: 1.2;">
                                                                    <i class="fa-solid fa-plus"></i> Rentang
                                                                </button>
                                                            </div>
                                                            <div class="serial-ranges-list" id="real-ranges-list-{{ $index }}">
                                                                <div class="serial-range-row" data-ridx="0">
                                                                    <input type="text" name="items[{{ $index }}][real_serials][0][prefix]" class="form-control form-control-sm text-center serial-prefix-input fw-bold" style="font-size:0.65rem; padding:2px; max-width:36px;" placeholder="Kd">
                                                                    <input type="text" name="items[{{ $index }}][real_serials][0][start]" class="form-control form-control-sm serial-start-input format-seri" style="font-size:0.65rem; padding:2px 3px;" placeholder="Awal">
                                                                    <input type="text" name="items[{{ $index }}][real_serials][0][end]" class="form-control form-control-sm serial-end-input format-seri" data-manual="false" style="font-size:0.65rem; padding:2px 3px;" placeholder="Akhir">
                                                                    <span class="sub-range-qty-badge">0</span>
                                                                </div>
                                                            </div>
                                                            <div class="serial-summary-text" id="real-serial-summary-{{ $index }}">
                                                                <span class="text-muted">Seri: 0 / 0</span>
                                                                <span class="badge bg-secondary" style="font-size: 0.6rem;">Menunggu</span>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>
                                        @endfor

                                        <td class="td-sisa col-kekurangan d-none">
                                            <span id="sisa-span-{{ $index }}" data-past="{{ $totalReal }}">{{ $detail->target_qty - $totalReal }}</span>
                                        </td>
                                    @endif
                                    
                                    <td class="text-center">
                                        <button type="button" class="btn btn-link text-danger p-0 btn-remove-row" title="Hapus Baris Ini">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="15" id="empty-state-row" class="text-center py-5 text-muted bg-white">
                                        <i class="fa-solid fa-arrow-pointer fs-3 mb-2 opacity-50"></i>
                                        <p class="mb-0 small">Silakan tentukan Kategori Komoditas terlebih dahulu untuk menggelar manifes barang.</p>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SEKSI LAMPIRAN DOKUMEN -->
        <div class="col-12 mb-4">
            <div class="form-card shadow-sm overflow-hidden">
                <div class="bg-light px-4 py-3 border-bottom">
                    <h6 class="form-header-title m-0"><i class="fa-solid fa-paperclip me-1"></i> Lampiran Dokumen SPPM Fisik</h6>
                </div>
                
                <div class="p-4">
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="field-label">Upload File (JPG, PNG, PDF | Maks 5MB)</label>
                            <input type="file" name="file_lampiran" id="file_lampiran" class="form-control custom-input w-100" accept=".jpg,.jpeg,.png,.pdf">
                            
                            @if(isset($inbound) && $inbound->file_lampiran)
                                <div class="mt-3 small text-muted p-2 bg-light border rounded">
                                    <i class="fa-solid fa-check-circle text-success me-1"></i> File tersimpan: 
                                    <a href="{{ asset('storage/' . $inbound->file_lampiran) }}" target="_blank" class="fw-bold text-decoration-none d-block mt-1 text-truncate">
                                        {{ basename($inbound->file_lampiran) }}
                                    </a>
                                </div>
                            @endif
                        </div>
                        
                        <div class="col-md-7">
                            <label class="field-label">Pratinjau Dokumen</label>
                            <div id="preview-container" class="border rounded d-flex align-items-center justify-content-center bg-light" style="height: 300px; overflow: hidden; position: relative;">
                                @if(isset($inbound) && $inbound->file_lampiran)
                                    @php $ext = pathinfo($inbound->file_lampiran, PATHINFO_EXTENSION); @endphp
                                    @if(in_array(strtolower($ext), ['jpg', 'jpeg', 'png']))
                                        <img src="{{ asset('storage/' . $inbound->file_lampiran) }}" class="img-fluid" style="max-height: 300px; width: auto; object-fit: contain;">
                                    @elseif(strtolower($ext) == 'pdf')
                                        <embed src="{{ asset('storage/' . $inbound->file_lampiran) }}" type="application/pdf" width="100%" height="100%">
                                    @else
                                        <div class="text-muted text-center"><i class="fa-solid fa-file fs-1 mb-2 d-block"></i> File Terlampir</div>
                                    @endif
                                @else
                                    <div class="text-muted text-center" id="preview-placeholder">
                                        <i class="fa-regular fa-image fs-1 mb-2 opacity-50 d-block"></i>
                                        <span class="small">Belum ada file yang diunggah</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-light p-3 border-top d-flex justify-content-end gap-2">
                    @if(!isset($inbound))
                        <button type="submit" name="submit_action" value="save_new" class="btn btn-sm btn-outline-dark fw-bold px-3" style="border-radius: 6px;">SIMPAN &amp; BARU</button>
                    @endif
                    <button type="submit" name="submit_action" value="save" class="btn btn-sm btn-theme fw-bold px-4" style="border-radius: 6px;">
                        {{ isset($inbound) ? 'SIMPAN PERUBAHAN' : 'SIMPAN' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- MODAL TAMBAH GUDANG BARU -->
<div class="modal fade" id="modalAddWarehouse" tabindex="-1" aria-labelledby="modalAddWarehouseLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom-0 pb-0">
                <h6 class="modal-title fw-bold" id="modalAddWarehouseLabel"><i class="fa-solid fa-warehouse me-2 text-theme"></i>Buat Gudang Baru</h6>
                <button type="button" class="btn-close shadow-none btn-cancel-warehouse" aria-label="Close"></button>
            </div>
            <div class="modal-body pb-2">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="field-label">Kode Gudang</label>
                        <input type="text" id="new_warehouse_code" class="form-control form-control-sm custom-input w-100" placeholder="Cth: GDG-A">
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="field-label">Nama Gudang <span class="text-danger">*</span></label>
                        <input type="text" id="new_warehouse_name" class="form-control form-control-sm custom-input w-100" placeholder="Misal: Gudang Utama">
                        <div id="warehouse_error" class="text-danger mt-1 d-none" style="font-size: 0.7rem;">Nama gudang wajib diisi.</div>
                    </div>
                    <div class="col-md-12 mb-2">
                        <label class="field-label">Lokasi</label>
                        <input type="text" id="new_warehouse_lokasi" class="form-control form-control-sm custom-input w-100" placeholder="Misal: Gedung B, Sayap Kanan">
                    </div>
                    <div class="col-md-12 mb-2">
                        <label class="field-label">Keterangan Tambahan</label>
                        <textarea id="new_warehouse_keterangan" class="form-control form-control-sm custom-input w-100" rows="2" placeholder="Catatan internal..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-sm btn-light border fw-bold btn-cancel-warehouse">Batal</button>
                <button type="button" id="btn-save-warehouse" class="btn btn-sm btn-theme fw-bold px-3">
                    <span class="spinner-border spinner-border-sm d-none me-1" id="warehouse-spinner" role="status" aria-hidden="true"></span>
                    Simpan
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const formMainInbound = document.getElementById('formMainInbound');
    const modeValueInput = document.getElementById('inbound_mode_value');
    const toggleModeCheckbox = document.getElementById('toggle-mode-checkbox');
    const categorySelector = document.getElementById('category-selector');
    const itemsContainer = document.getElementById('inbound-items-container');
    const loadingIndicator = document.getElementById('loading-indicator');
    
    const maxBatches = {{ $maxBatches }};
    const currentBatch = {{ $currentBatch }};
    const fmtNum = new Intl.NumberFormat('id-ID');

    document.addEventListener("wheel", function(event){
        if(document.activeElement.type === "number"){ document.activeElement.blur(); }
    });

    function getRowSerialMultiplier(index) {
        const row = itemsContainer.querySelector(`.inbound-item-row[data-index="${index}"]`);
        if (!row) return 1;
        const sat = (row.dataset.satuan || '').trim().toUpperCase();
        if (sat === 'PASANG') return 2;
        return parseInt(row.dataset.multiplier, 10) || 1;
    }

    function applyVisualFormat(value) {
        let numericVal = String(value).replace(/\D/g, '');
        if (!numericVal) return '';
        let paddedVal = numericVal.padStart(9, '0');
        return paddedVal.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function terbilang(n) {
        const bil = ["", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas"];
        n = Math.floor(Number(n));
        if (isNaN(n) || n <= 0) return "";
        if (n < 12) return bil[n];
        if (n < 20) return terbilang(n - 10) + " belas";
        if (n < 100) {
            const sisa = n % 10;
            return terbilang(Math.floor(n / 10)) + " puluh" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        if (n < 200) {
            const sisa = n - 100;
            return "seratus" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        if (n < 1000) {
            const sisa = n % 100;
            return terbilang(Math.floor(n / 100)) + " ratus" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        if (n < 2000) {
            const sisa = n - 1000;
            return "seribu" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        if (n < 1000000) {
            const sisa = n % 1000;
            return terbilang(Math.floor(n / 1000)) + " ribu" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        if (n < 1000000000) {
            const sisa = n % 1000000;
            return terbilang(Math.floor(n / 1000000)) + " juta" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        if (n < 1000000000000) {
            const sisa = n % 1000000000;
            return terbilang(Math.floor(n / 1000000000)) + " miliar" + (sisa > 0 ? " " + terbilang(sisa) : "");
        }
        const sisa = n % 1000000000000;
        return terbilang(Math.floor(n / 1000000000000)) + " triliun" + (sisa > 0 ? " " + terbilang(sisa) : "");
    }

    function formatRupiah(angka) {
        if(angka === 0) return "Rp 0";
        return "Rp " + Math.round(angka).toLocaleString('id-ID');
    }

    function recalculateRowNumbers() {
        let num = 1;
        itemsContainer.querySelectorAll('.row-number-span').forEach(span => {
            if(span.textContent.trim() !== '') { span.textContent = num++; }
        });
    }

    function autoFillEndSerial(targetRow, index, group) {
        const listEl = document.getElementById(`${group}-ranges-list-${index}`);
        const qtyInput = document.getElementById(group === 'sppm' ? `target_${index}` : `received_${index}`);
        if (!listEl || !qtyInput || !targetRow) return;

        const startInput = targetRow.querySelector('.serial-start-input');
        const endInput = targetRow.querySelector('.serial-end-input');
        if (!startInput || !endInput) return;

        if (endInput.dataset.manual === 'true') return;

        const startRaw = startInput.value.replace(/\D/g, '');
        if (startRaw === '') {
            endInput.value = '';
            return;
        }

        const multiplier = getRowSerialMultiplier(index);
        const expectedUnitQty = parseInt(qtyInput.value) || 0;
        const expectedSerialTotal = expectedUnitQty * multiplier;
        let usedSerialsByOtherRows = 0;

        listEl.querySelectorAll('.serial-range-row').forEach(row => {
            if (row === targetRow) return;
            const sRaw = row.querySelector('.serial-start-input')?.value.replace(/\D/g, '') || '';
            const eRaw = row.querySelector('.serial-end-input')?.value.replace(/\D/g, '') || '';
            if (sRaw !== '' && eRaw !== '') {
                const sNum = parseInt(sRaw, 10);
                const eNum = parseInt(eRaw, 10);
                if (eNum >= sNum) {
                    usedSerialsByOtherRows += (eNum - sNum) + 1;
                }
            }
        });

        const remainingSerials = expectedSerialTotal - usedSerialsByOtherRows;
        if (remainingSerials > 0) {
            const startNum = parseInt(startRaw, 10);
            const autoEndNum = startNum + remainingSerials - 1;
            endInput.value = applyVisualFormat(autoEndNum);
        }
    }

    function evaluateSerialGroup(index, group) {
        const listEl = document.getElementById(`${group}-ranges-list-${index}`);
        const summaryEl = document.getElementById(`${group}-serial-summary-${index}`);
        const qtyInput = document.getElementById(group === 'sppm' ? `target_${index}` : `received_${index}`);

        if (!listEl || !summaryEl || !qtyInput) return { valid: true, totalSerial: 0, expectedSerialTotal: 0, expectedUnitQty: 0, multiplier: 1 };

        const multiplier = getRowSerialMultiplier(index);
        const expectedUnitQty = parseInt(qtyInput.value) || 0;
        const expectedSerialTotal = expectedUnitQty * multiplier;

        let totalSerial = 0;
        let hasInvalidRange = false;
        let hasIncompleteRange = false;
        let hasOddPairRange = false;
        let filledCount = 0;

        listEl.querySelectorAll('.serial-range-row').forEach(row => {
            const startInput = row.querySelector('.serial-start-input');
            const endInput = row.querySelector('.serial-end-input');
            const badge = row.querySelector('.sub-range-qty-badge');

            const startRaw = startInput ? startInput.value.replace(/\D/g, '') : '';
            const endRaw = endInput ? endInput.value.replace(/\D/g, '') : '';

            if (startRaw === '' && endRaw === '') {
                if (badge) {
                    badge.textContent = '0';
                    badge.className = 'sub-range-qty-badge';
                }
                return;
            }

            if (startRaw === '' || endRaw === '') {
                hasIncompleteRange = true;
                if (badge) {
                    badge.textContent = '?';
                    badge.className = 'sub-range-qty-badge bg-warning text-dark border-warning';
                }
                return;
            }

            const startNum = parseInt(startRaw, 10);
            const endNum = parseInt(endRaw, 10);

            if (endNum < startNum) {
                hasInvalidRange = true;
                if (badge) {
                    badge.textContent = 'Err';
                    badge.className = 'sub-range-qty-badge bg-danger text-white border-danger';
                }
            } else {
                const subSerialCount = (endNum - startNum) + 1;
                totalSerial += subSerialCount;
                filledCount++;

                if (multiplier > 1 && (subSerialCount % multiplier !== 0)) {
                    hasOddPairRange = true;
                    if (badge) {
                        badge.textContent = `${fmtNum.format(subSerialCount)} (Ganjil!)`;
                        badge.className = 'sub-range-qty-badge bg-danger text-white border-danger';
                    }
                } else if (badge) {
                    if (multiplier > 1) {
                        const unitPair = Math.floor(subSerialCount / multiplier);
                        badge.textContent = `${fmtNum.format(unitPair)} psg (${fmtNum.format(subSerialCount)})`;
                    } else {
                        badge.textContent = fmtNum.format(subSerialCount);
                    }
                    badge.className = 'sub-range-qty-badge';
                }
            }
        });

        const diff = totalSerial - expectedSerialTotal;
        let statusHtml = '';
        let textClass = 'text-muted';
        let isValid = true;

        if (hasInvalidRange) {
            textClass = 'text-danger';
            statusHtml = `<span class="badge bg-danger" style="font-size:0.62rem;">Akhir &lt; Awal</span>`;
            isValid = false;
        } else if (hasIncompleteRange) {
            textClass = 'text-warning text-dark';
            statusHtml = `<span class="badge bg-warning text-dark" style="font-size:0.62rem;">Rentang Belum Lengkap</span>`;
            isValid = false;
        } else if (hasOddPairRange) {
            textClass = 'text-danger';
            statusHtml = `<span class="badge bg-danger" style="font-size:0.62rem;">Harus Kelipatan 2</span>`;
            isValid = false;
        } else if (expectedSerialTotal === 0 && filledCount === 0) {
            textClass = 'text-muted';
            statusHtml = `<span class="badge bg-secondary" style="font-size:0.62rem;">Kosong (0)</span>`;
            isValid = true;
        } else if (diff === 0 && expectedSerialTotal > 0) {
            textClass = 'text-success';
            statusHtml = `<span class="badge bg-success" style="font-size:0.62rem;"><i class="fa-solid fa-check me-1"></i>Cocok</span>`;
            isValid = true;
        } else {
            textClass = 'text-danger';
            const diffLabel = diff > 0 ? `Lebih +${fmtNum.format(diff)}` : `Selisih ${fmtNum.format(diff)}`;
            statusHtml = `<span class="badge bg-danger" style="font-size:0.62rem;">${diffLabel}</span>`;
            isValid = false;
        }

        const pairNote = multiplier > 1 ? ` (${fmtNum.format(expectedUnitQty)} psg)` : '';
        summaryEl.innerHTML = `
            <span class="${textClass}">Total Seri: ${fmtNum.format(totalSerial)} / ${fmtNum.format(expectedSerialTotal)}${pairNote}</span>
            ${statusHtml}
        `;

        return { valid: isValid, totalSerial, expectedSerialTotal, expectedUnitQty, multiplier, diff, hasOddPairRange };
    }

    function calculateRowValues(index) {
        const targetInput = document.getElementById(`target_${index}`);
        const priceInput = document.getElementById(`price_${index}`);
        const letterSpan = document.getElementById(`letter-span-${index}`);
        const totalSpan = document.getElementById(`total-span-${index}`);
        const hiddenHuruf = document.getElementById(`qty_huruf_hidden_${index}`);
        const hiddenTotal = document.getElementById(`harga_total_hidden_${index}`);
        const realInput = document.getElementById(`received_${index}`);
        const sisaSpan = document.getElementById(`sisa-span-${index}`);

        if (targetInput) {
            const qty = parseInt(targetInput.value) || 0;
            
            if(priceInput && priceInput.type !== 'hidden') {
                const price = parseFloat(priceInput.value) || 0;
                const total = qty * price;
                if(totalSpan) totalSpan.textContent = formatRupiah(total);
                if(hiddenTotal) hiddenTotal.value = total;
            }

            const teksHuruf = terbilang(qty);
            if(letterSpan) letterSpan.textContent = teksHuruf || '-';
            if(hiddenHuruf) hiddenHuruf.value = teksHuruf;

            const currentMode = modeValueInput ? modeValueInput.value : 'mode-1';
            if (currentMode === 'mode-1' && realInput) { 
                realInput.value = qty; 
            }

            if (sisaSpan) {
                let pastReceived = parseInt(sisaSpan.dataset.past) || 0;
                let currentReal = realInput ? (parseInt(realInput.value) || 0) : 0;
                let sisa = qty - (pastReceived + currentReal);
                sisaSpan.textContent = sisa;
                sisaSpan.style.color = (sisa === 0) ? '#16a34a' : '#dc2626';
            }

            ['sppm', 'real'].forEach(group => {
                const listEl = document.getElementById(`${group}-ranges-list-${index}`);
                if (listEl) {
                    listEl.querySelectorAll('.serial-range-row').forEach(row => {
                        autoFillEndSerial(row, index, group);
                    });
                }
                evaluateSerialGroup(index, group);
            });
        }
    }

    const appMaxBatch = {{ $maxBatch }}; 
    const appInboundMode = "{{ $activeInboundMode }}";

    function syncModeColumns() {
        const isPartialMode = (appInboundMode === 'mode-2') || (appInboundMode === 'mode-3' && toggleModeCheckbox && toggleModeCheckbox.checked);
        
        if (toggleModeCheckbox) {
            if (appInboundMode === 'mode-2') {
                toggleModeCheckbox.checked = true;
            } else if (appInboundMode === 'mode-1') {
                toggleModeCheckbox.checked = false;
            }
        }

        const mode = isPartialMode ? 'mode-2' : 'mode-1';
        if (modeValueInput) {
            modeValueInput.value = mode;
        }

        const dateSection = document.querySelector('.section-realita-date');
        const kekuranganCols = document.querySelectorAll('.col-kekurangan');

        // Aktifkan/Nonaktifkan seluruh input di kolom gelombang fisik agar tidak menghalangi validasi HTML5 saat Mode-1
        document.querySelectorAll('.td-real-batch input, .td-real-batch select, .td-real-batch textarea').forEach(el => {
            el.disabled = !isPartialMode;
        });
        if (dateSection) {
            dateSection.querySelectorAll('input, textarea').forEach(el => {
                el.disabled = !isPartialMode;
            });
        }

        if (isPartialMode) {
            if(dateSection) dateSection.classList.remove('d-none');
            kekuranganCols.forEach(col => col.classList.remove('d-none'));
            
            for(let b=1; b <= {{ $maxBatches }}; b++) {
                if (b <= appMaxBatch) {
                    document.querySelectorAll(`.col-tahap-${b}`).forEach(col => col.classList.remove('d-none'));
                } else {
                    document.querySelectorAll(`.col-tahap-${b}`).forEach(col => col.classList.add('d-none'));
                }
            }
        } else {
            if(dateSection) dateSection.classList.add('d-none');
            kekuranganCols.forEach(col => col.classList.add('d-none'));
            for(let b=1; b <= {{ $maxBatches }}; b++) { 
                document.querySelectorAll(`.col-tahap-${b}`).forEach(col => col.classList.add('d-none')); 
            }
        }

        document.querySelectorAll('.data-qty-input').forEach(el => { calculateRowValues(el.dataset.index); });
    }

    if(toggleModeCheckbox) { toggleModeCheckbox.addEventListener('change', syncModeColumns); }

    function reindexSerialRows(index, group) {
        const listEl = document.getElementById(`${group}-ranges-list-${index}`);
        if (!listEl) return;
        const fieldKey = group === 'sppm' ? 'sppm_serials' : 'real_serials';

        listEl.querySelectorAll('.serial-range-row').forEach((row, rIdx) => {
            row.dataset.ridx = rIdx;
            const pInput = row.querySelector('.serial-prefix-input');
            const sInput = row.querySelector('.serial-start-input');
            const eInput = row.querySelector('.serial-end-input');

            if (pInput) pInput.name = `items[${index}][${fieldKey}][${rIdx}][prefix]`;
            if (sInput) sInput.name = `items[${index}][${fieldKey}][${rIdx}][start]`;
            if (eInput) eInput.name = `items[${index}][${fieldKey}][${rIdx}][end]`;
        });
    }

    function createSerialRangeRowHtml(index, group, rIdx, prefixVal = '', startVal = '', endVal = '', isManualEnd = false) {
        const fieldKey = group === 'sppm' ? 'sppm_serials' : 'real_serials';
        const fontSize = group === 'sppm' ? '0.7rem' : '0.65rem';
        const maxWidth = group === 'sppm' ? '42px' : '36px';
        const isDisabledAttr = (group === 'real' && (modeValueInput?.value !== 'mode-2')) ? 'disabled' : '';
        const removeBtn = rIdx > 0
            ? `<button type="button" class="btn btn-link text-danger p-0 btn-remove-serial-range" title="Hapus Rentang"><i class="fa-solid fa-xmark" style="font-size:0.75rem;"></i></button>`
            : '';

        return `
            <div class="serial-range-row" data-ridx="${rIdx}">
                <input type="text" name="items[${index}][${fieldKey}][${rIdx}][prefix]" class="form-control form-control-sm text-center serial-prefix-input fw-bold" style="font-size:${fontSize}; padding:2px; max-width:${maxWidth};" value="${prefixVal}" placeholder="Kd" ${isDisabledAttr}>
                <input type="text" name="items[${index}][${fieldKey}][${rIdx}][start]" class="form-control form-control-sm serial-start-input format-seri" style="font-size:${fontSize}; padding:2px 4px;" value="${startVal}" placeholder="Awal" ${isDisabledAttr}>
                <input type="text" name="items[${index}][${fieldKey}][${rIdx}][end]" class="form-control form-control-sm serial-end-input format-seri" data-manual="${isManualEnd ? 'true' : 'false'}" style="font-size:${fontSize}; padding:2px 4px;" value="${endVal}" placeholder="Akhir" ${isDisabledAttr}>
                <span class="sub-range-qty-badge" title="Jumlah seri pada rentang ini">0</span>
                ${removeBtn}
            </div>
        `;
    }

    // EVENT LISTENER INPUT REAL-TIME
    itemsContainer.addEventListener('input', function(e) {
        if (e.target.classList.contains('data-qty-input') || e.target.classList.contains('data-price-input') || e.target.classList.contains('data-real-input')) {
            const idx = e.target.dataset.index;
            const isTargetQty = e.target.classList.contains('data-qty-input');
            const isRealQty = e.target.classList.contains('data-real-input');

            calculateRowValues(idx);

            if ((isTargetQty || isRealQty) && String(e.target.dataset.ismain) === "1") {
                const newValue = e.target.value;
                const selector = isTargetQty ? '.data-qty-input[data-jmlxinduk="1"]' : '.data-real-input[data-jmlxinduk="1"]';
                
                document.querySelectorAll(selector).forEach(childInput => {
                    childInput.value = newValue;
                    const childIdx = childInput.dataset.index;
                    calculateRowValues(childIdx);
                });
            }

            if (isRealQty) { e.target.dataset.edited = "true"; }
        }

        if (e.target.classList.contains('serial-start-input')) {
            const box = e.target.closest('.serial-box-wrapper');
            const row = e.target.closest('.serial-range-row');
            if (box && row) {
                autoFillEndSerial(row, box.dataset.index, box.dataset.serialGroup);
                evaluateSerialGroup(box.dataset.index, box.dataset.serialGroup);
            }
        }

        if (e.target.classList.contains('serial-end-input')) {
            const rawEnd = e.target.value.replace(/\D/g, '');
            e.target.dataset.manual = rawEnd === '' ? 'false' : 'true';

            const box = e.target.closest('.serial-box-wrapper');
            if (box) {
                evaluateSerialGroup(box.dataset.index, box.dataset.serialGroup);
            }
        }

        if (e.target.classList.contains('serial-prefix-input')) {
            const box = e.target.closest('.serial-box-wrapper');
            if (box) {
                evaluateSerialGroup(box.dataset.index, box.dataset.serialGroup);
            }
        }
    });

    itemsContainer.addEventListener('focusout', function(e) {
        if (e.target.classList.contains('format-seri')) {
            if (e.target.value) { e.target.value = applyVisualFormat(e.target.value); }
            const box = e.target.closest('.serial-box-wrapper');
            if (box) {
                evaluateSerialGroup(box.dataset.index, box.dataset.serialGroup);
            }
        }
    });

    itemsContainer.addEventListener('click', function(e) {
        const addSerialBtn = e.target.closest('.btn-add-serial-range');
        if (addSerialBtn) {
            e.preventDefault();
            const idx = addSerialBtn.dataset.index;
            const group = addSerialBtn.dataset.group;
            const listEl = document.getElementById(`${group}-ranges-list-${idx}`);
            if (listEl) {
                const nextRIdx = listEl.querySelectorAll('.serial-range-row').length;
                const firstPrefix = listEl.querySelector('.serial-prefix-input')?.value || '';
                listEl.insertAdjacentHTML('beforeend', createSerialRangeRowHtml(idx, group, nextRIdx, firstPrefix, '', '', false));
                evaluateSerialGroup(idx, group);
            }
            return;
        }

        const removeSerialBtn = e.target.closest('.btn-remove-serial-range');
        if (removeSerialBtn) {
            e.preventDefault();
            const box = removeSerialBtn.closest('.serial-box-wrapper');
            const row = removeSerialBtn.closest('.serial-range-row');
            if (box && row) {
                const idx = box.dataset.index;
                const group = box.dataset.serialGroup;
                row.remove();
                reindexSerialRows(idx, group);
                evaluateSerialGroup(idx, group);
            }
            return;
        }

        if (e.target.classList.contains('btn-remove-row') || e.target.closest('.btn-remove-row')) {
            e.preventDefault();
            const row = e.target.closest('tr');
            if (row) {
                row.remove();
                recalculateRowNumbers();
            }
            return;
        }

        if (e.target.classList.contains('btn-copy-serial') || e.target.closest('.btn-copy-serial')) {
            e.preventDefault();
            const firstBox = itemsContainer.querySelector('.serial-box-wrapper[data-serial-group="sppm"]');
            if (!firstBox) return;

            const sourceIdx = firstBox.dataset.index;
            const sourceMultiplier = getRowSerialMultiplier(sourceIdx);

            const sourceRanges = [];
            firstBox.querySelectorAll('.serial-range-row').forEach(r => {
                const endVal = r.querySelector('.serial-end-input')?.value || '';
                sourceRanges.push({
                    prefix: r.querySelector('.serial-prefix-input')?.value || '',
                    start: r.querySelector('.serial-start-input')?.value || '',
                    end: endVal,
                    isManualEnd: endVal.replace(/\D/g, '') !== '',
                });
            });

            itemsContainer.querySelectorAll('.serial-box-wrapper[data-serial-group="sppm"]').forEach(targetBox => {
                const targetIdx = targetBox.dataset.index;
                if (targetIdx === sourceIdx) return;

                const targetMultiplier = getRowSerialMultiplier(targetIdx);
                const targetQtyInput = document.getElementById(`target_${targetIdx}`);
                const targetQty = targetQtyInput ? (parseInt(targetQtyInput.value) || 0) : 0;
                const listEl = document.getElementById(`sppm-ranges-list-${targetIdx}`);

                if (listEl) {
                    const sameMultiplier = (sourceMultiplier === targetMultiplier);
                    listEl.innerHTML = sourceRanges.map((rng, rIdx) => {
                        const useAutoEnd = (!sameMultiplier && targetQty > 0);
                        return createSerialRangeRowHtml(
                            targetIdx,
                            'sppm',
                            rIdx,
                            rng.prefix,
                            rng.start,
                            useAutoEnd ? '' : rng.end,
                            useAutoEnd ? false : rng.isManualEnd
                        );
                    }).join('');

                    if (!sameMultiplier && targetQty > 0) {
                        listEl.querySelectorAll('.serial-range-row').forEach(row => {
                            autoFillEndSerial(row, targetIdx, 'sppm');
                        });
                    }
                    evaluateSerialGroup(targetIdx, 'sppm');
                }
            });
            return;
        }

        if (e.target.classList.contains('btn-unlink-qty') || e.target.closest('.btn-unlink-qty')) {
            e.preventDefault();
            const btn = e.target.closest('.btn-unlink-qty');
            const targetId = btn.dataset.target;
            const rowIdx = btn.dataset.index;
            const inputEl = document.getElementById(targetId);
            const linkedFlagEl = document.getElementById(`is_linked_${rowIdx}`);
            
            if (inputEl) {
                inputEl.removeAttribute('readonly');
                inputEl.removeAttribute('tabindex');
                inputEl.dataset.jmlxinduk = "0";
                if (linkedFlagEl) linkedFlagEl.value = "0";
                inputEl.classList.add('border-success', 'text-success');
                inputEl.classList.remove('text-primary');
                btn.remove();
                inputEl.focus();
                inputEl.select();
            }
        }
    });

    if (formMainInbound) {
        formMainInbound.addEventListener('submit', function(e) {
            const errors = [];
            const currentMode = modeValueInput ? modeValueInput.value : 'mode-1';

            let mainTargetQty = null;
            let mainRealQty = null;
            itemsContainer.querySelectorAll('.inbound-item-row').forEach(row => {
                const idx = row.dataset.index;
                if (String(row.dataset.ismain) === "1") {
                    const tEl = document.getElementById(`target_${idx}`);
                    const rEl = document.getElementById(`received_${idx}`);
                    if (tEl) mainTargetQty = parseInt(tEl.value) || 0;
                    if (rEl) mainRealQty = parseInt(rEl.value) || 0;
                }
            });

            itemsContainer.querySelectorAll('.inbound-item-row').forEach(row => {
                const idx = row.dataset.index;
                const matName = row.dataset.name || `Baris #${idx}`;
                const pakaiSeri = String(row.dataset.pakaiseri) === "1";
                const tEl = document.getElementById(`target_${idx}`);
                const rEl = document.getElementById(`received_${idx}`);

                if (!tEl) return;

                const targetQty = parseInt(tEl.value) || 0;
                const realQty = rEl ? (parseInt(rEl.value) || 0) : targetQty;

                if (String(tEl.dataset.jmlxinduk) === "1" && mainTargetQty !== null) {
                    if (targetQty !== mainTargetQty) {
                        errors.push(`${matName}: Jumlah SPPM (${fmtNum.format(targetQty)}) harus sama dengan total induk (${fmtNum.format(mainTargetQty)}).`);
                    }
                    if (currentMode === 'mode-2' && mainRealQty !== null && realQty !== mainRealQty) {
                        errors.push(`${matName}: Jumlah diterima (${fmtNum.format(realQty)}) harus sama dengan total induk (${fmtNum.format(mainRealQty)}).`);
                    }
                }

                if (pakaiSeri) {
                    const sppmCheck = evaluateSerialGroup(idx, 'sppm');
                    if (!sppmCheck.valid) {
                        if (sppmCheck.hasOddPairRange) {
                            errors.push(`${matName} (Seri SPPM): Materiil bersatuan PASANG wajib memiliki jumlah seri genap (kelipatan 2) pada setiap rentangnya.`);
                        } else {
                            errors.push(`${matName} (Seri SPPM): Total seri (${fmtNum.format(sppmCheck.totalSerial)}) tidak cocok dengan kebutuhan seri (${fmtNum.format(sppmCheck.expectedSerialTotal)}).`);
                        }
                    }

                    if (currentMode === 'mode-2') {
                        const realCheck = evaluateSerialGroup(idx, 'real');
                        if (!realCheck.valid) {
                            if (realCheck.hasOddPairRange) {
                                errors.push(`${matName} (Seri Masuk): Materiil bersatuan PASANG wajib memiliki jumlah seri genap (kelipatan 2) pada setiap rentangnya.`);
                            } else {
                                errors.push(`${matName} (Seri Masuk): Total seri (${fmtNum.format(realCheck.totalSerial)}) tidak cocok dengan kebutuhan seri diterima (${fmtNum.format(realCheck.expectedSerialTotal)}).`);
                            }
                        }
                    }
                }
            });

            const alertBox = document.getElementById('client-validation-alert');
            const alertList = document.getElementById('client-validation-list');

            if (errors.length > 0) {
                e.preventDefault();
                if (alertList && alertBox) {
                    alertList.innerHTML = errors.map(err => `<li>${err}</li>`).join('');
                    alertBox.classList.remove('d-none');
                    alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return false;
            } else if (alertBox) {
                alertBox.classList.add('d-none');
            }
        });
    }

    if (categorySelector) {
        categorySelector.addEventListener('change', function() {
            const categoryId = this.value;
            if (!categoryId) return;

            if(loadingIndicator) loadingIndicator.classList.remove('d-none');

            fetch("{{ url('inbound/materials-by-category') }}/" + categoryId)
                .then(response => response.json())
                .then(materials => {
                    if(loadingIndicator) loadingIndicator.classList.add('d-none');
                    itemsContainer.innerHTML = '';

                    let firstSerialRendered = false;

                    function buildRow(mat, gIndex, noText, isParent) {
                        const hasChildren = mat.children && mat.children.length > 0;
                        const hasCode = (mat.code && mat.code !== '' && mat.code !== '-');
                        const isPasang = String(mat.satuan || '').trim().toUpperCase() === 'PASANG';
                        let codeHtml = hasCode ? `<div class="text-muted fw-bold mt-0.5" style="font-size: ${isParent ? '0.78rem' : '0.7rem'};">KODE : ${mat.code}</div>` : '';

                        let sppmSerialHtml = '';
                        let realSerialHtml = '';

                        if(!(isParent && hasChildren) && mat.pakai_seri == 1) {
                            let copyBtnHtml = '';
                            let pairBadgeHtml = isPasang ? `<span class="badge bg-info bg-opacity-10 text-info border border-info ms-1" style="font-size:0.56rem;">2 Seri / Pasang</span>` : '';
                            if (!firstSerialRendered) {
                                copyBtnHtml = `<button type="button" class="btn btn-dark py-0 px-1 btn-copy-serial ms-1" style="font-size: 0.58rem; line-height: 1.3;"><i class="fa-solid fa-copy"></i> Copy Semua</button>`;
                                firstSerialRendered = true;
                            }
                            sppmSerialHtml = `
                            <div class="serial-box-wrapper" data-serial-group="sppm" data-index="${gIndex}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted fw-bold" style="font-size:0.66rem;">
                                        <i class="fa-solid fa-tags me-1"></i>Seri SPPM:${pairBadgeHtml}${copyBtnHtml}
                                    </small>
                                    <button type="button" class="btn btn-outline-primary py-0 px-1 btn-add-serial-range" data-group="sppm" data-index="${gIndex}" style="font-size: 0.62rem; line-height: 1.3;">
                                        <i class="fa-solid fa-plus"></i> Rentang
                                    </button>
                                </div>
                                <div class="serial-ranges-list" id="sppm-ranges-list-${gIndex}">
                                    ${createSerialRangeRowHtml(gIndex, 'sppm', 0)}
                                </div>
                                <div class="serial-summary-text" id="sppm-serial-summary-${gIndex}">
                                    <span class="text-muted">Total Seri: 0 / 0</span>
                                    <span class="badge bg-secondary" style="font-size: 0.62rem;">Kosong (0)</span>
                                </div>
                            </div>`;

                            realSerialHtml = `
                            <div class="serial-box-wrapper" data-serial-group="real" data-index="${gIndex}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted fw-bold" style="font-size:0.62rem;">Seri Masuk:</small>
                                    <button type="button" class="btn btn-outline-warning text-dark py-0 px-1 btn-add-serial-range" data-group="real" data-index="${gIndex}" style="font-size: 0.6rem; line-height: 1.2;">
                                        <i class="fa-solid fa-plus"></i> Rentang
                                    </button>
                                </div>
                                <div class="serial-ranges-list" id="real-ranges-list-${gIndex}">
                                    ${createSerialRangeRowHtml(gIndex, 'real', 0)}
                                </div>
                                <div class="serial-summary-text" id="real-serial-summary-${gIndex}">
                                    <span class="text-muted">Seri: 0 / 0</span>
                                    <span class="badge bg-secondary" style="font-size: 0.6rem;">Kosong (0)</span>
                                </div>
                            </div>`;
                        }

                        const isMainVal = mat.ismain || 0;
                        const isJmlxVal = mat.jmlxinduk || 0;

                        let html = `
                            <input type="hidden" name="items[${gIndex}][material_id]" value="${mat.id}">
                            <input type="hidden" name="items[${gIndex}][is_linked]" id="is_linked_${gIndex}" value="${isJmlxVal == 1 ? 1 : 0}">
                            <td class="text-center fw-bold text-muted row-number-span" style="font-size: 0.85rem;">${noText}</td>
                            <td>
                                ${!isParent ? '<i class="fa-solid fa-turn-up fa-rotate-90 text-muted me-1 opacity-50"></i>' : ''}
                                <span class="text-dark d-inline-block ${isParent ? 'fw-bold' : 'fw-semibold'}" style="font-size: ${isParent ? '0.9rem' : '0.8rem'};">${mat.name}</span>
                                ${codeHtml}
                                ${sppmSerialHtml}
                            </td>
                            <td class="text-center fw-bold text-secondary" style="font-size: 0.8rem;">${mat.satuan}</td>`;

                        if (isParent && hasChildren) {
                            html += `<td></td><td></td><td></td><td></td>`;
                            for(let b=1; b<=maxBatches; b++) { html += `<td class="col-tahap-${b} d-none"></td>`; }
                            html += `<td class="col-kekurangan d-none"></td>`;
                        } else {
                            const readonlyAttr = (isJmlxVal == 1) ? 'readonly tabindex="-1"' : '';
                            
                            let unlinkBtnHtml = '';
                            if (isJmlxVal == 1) {
                                unlinkBtnHtml = `
                                <button type="button" class="btn btn-sm btn-link text-warning p-0 ms-1 btn-unlink-qty" title="Lepas Kuncian Induk" data-index="${gIndex}" data-target="target_${gIndex}">
                                    <i class="fa-solid fa-link-slash"></i>
                                </button>`;
                            }

                            html += `
                            <td>
                                <div class="d-flex justify-content-center align-items-center">
                                    <input type="number" name="items[${gIndex}][target_qty]" id="target_${gIndex}" class="form-control form-control-sm text-center fw-bold text-primary data-qty-input" style="max-width: 82px;" data-index="${gIndex}" data-ismain="${isMainVal}" data-jmlxinduk="${isJmlxVal}" value="" min="0" ${readonlyAttr}>
                                    ${unlinkBtnHtml}
                                </div>
                            </td>
                            <td>
                                <span id="letter-span-${gIndex}" class="text-letter-span">-</span>
                                <input type="hidden" name="items[${gIndex}][qty_huruf]" id="qty_huruf_hidden_${gIndex}" value="">
                            </td>
                            <td>`;
                            
                            if (isMainVal == 1) {
                                html += `<input type="number" name="items[${gIndex}][harga_satuan]" id="price_${gIndex}" step="0.01" class="form-control form-control-sm text-end text-secondary data-price-input" data-index="${gIndex}" placeholder="0.00" min="0">`;
                            } else {
                                html += `<div class="text-center text-muted fw-bold">-</div>
                                         <input type="hidden" name="items[${gIndex}][harga_satuan]" id="price_${gIndex}" value="0">`;
                            }

                            html += `</td><td>`;
                            
                            if (isMainVal == 1) {
                                html += `<div class="text-end"><span id="total-span-${gIndex}" class="text-price-total">Rp 0</span></div>
                                         <input type="hidden" name="items[${gIndex}][harga_total]" id="harga_total_hidden_${gIndex}" value="0">`;
                            } else {
                                html += `<div class="text-center text-muted fw-bold">-</div>
                                         <input type="hidden" name="items[${gIndex}][harga_total]" id="harga_total_hidden_${gIndex}" value="0">`;
                            }
                            
                            html += `</td>`;

                            for(let b=1; b<=maxBatches; b++) {
                                if(b == currentBatch) {
                                    html += `<td class="td-real-batch col-tahap-${b} d-none">
                                        <div class="d-flex justify-content-center align-items-center">
                                            <input type="number" name="items[${gIndex}][qty_received]" id="received_${gIndex}" class="form-control form-control-sm text-center fw-bold border-warning text-warning data-real-input" style="max-width: 82px;" data-index="${gIndex}" data-ismain="${isMainVal}" data-jmlxinduk="${isJmlxVal}" value="" min="0" ${readonlyAttr}>
                                            ${unlinkBtnHtml.replace(`target_${gIndex}`, `received_${gIndex}`)}
                                        </div>
                                        ${realSerialHtml}
                                    </td>`;
                                } else {
                                    html += `<td class="td-real-batch col-tahap-${b} d-none"><div class="text-center text-muted">-</div></td>`;
                                }
                            }

                            html += `
                            <td class="td-sisa col-kekurangan d-none">
                                <span id="sisa-span-${gIndex}" data-past="0">0</span>
                            </td>`;
                        }

                        html += `
                            <td class="text-center">
                                <button type="button" class="btn btn-link text-danger p-0 btn-remove-row" title="Hapus Baris Ini">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </td>
                        `;

                        return html;
                    }

                    let globalIndex = 0;
                    let parentNo = 1;

                    materials.forEach((material) => {
                        const matSatuan = String(material.satuan || '').trim().toUpperCase();
                        let row = document.createElement('tr');
                        row.className = 'inbound-item-row';
                        row.dataset.index = globalIndex;
                        row.dataset.name = material.name;
                        row.dataset.satuan = matSatuan;
                        row.dataset.multiplier = matSatuan === 'PASANG' ? '2' : '1';
                        row.dataset.pakaiseri = material.pakai_seri || 0;
                        row.dataset.ismain = material.ismain || 0;

                        let currentNoText = (parentNo++); 
                        row.innerHTML = buildRow(material, globalIndex, currentNoText, true);
                        itemsContainer.appendChild(row);
                        globalIndex++;

                        if (material.children && material.children.length > 0) {
                            material.children.forEach(child => {
                                const childSatuan = String(child.satuan || '').trim().toUpperCase();
                                let childRow = document.createElement('tr');
                                childRow.className = 'inbound-item-row';
                                childRow.dataset.index = globalIndex;
                                childRow.dataset.name = child.name;
                                childRow.dataset.satuan = childSatuan;
                                childRow.dataset.multiplier = childSatuan === 'PASANG' ? '2' : '1';
                                childRow.dataset.pakaiseri = child.pakai_seri || 0;
                                childRow.dataset.ismain = child.ismain || 0;

                                childRow.innerHTML = buildRow(child, globalIndex, '', false);
                                itemsContainer.appendChild(childRow);
                                globalIndex++;
                            });
                        }
                    });

                    syncModeColumns();
                });
        });
    }

    document.querySelectorAll('.format-seri').forEach(el => {
        if(el.value) { el.value = applyVisualFormat(el.value); }
    });

    document.querySelectorAll('.data-qty-input').forEach(el => { calculateRowValues(el.dataset.index); });
    syncModeColumns();

    document.addEventListener("DOMContentLoaded", function() {
        const warehouseSelector = document.getElementById('warehouse-selector');
        let previousWarehouseValue = warehouseSelector ? warehouseSelector.value : '';
        
        let warehouseModalEl = document.getElementById('modalAddWarehouse');
        let warehouseModal;
        if(warehouseModalEl) {
            warehouseModal = new bootstrap.Modal(warehouseModalEl);
        }

        if (warehouseSelector) {
            warehouseSelector.addEventListener('focus', function() {
                previousWarehouseValue = this.value;
            });

            warehouseSelector.addEventListener('change', function() {
                if (this.value === 'create_new') {
                    warehouseModal.show();
                    this.value = previousWarehouseValue; 
                } else {
                    previousWarehouseValue = this.value;
                }
            });
        }

        const btnCancelList = document.querySelectorAll('.btn-cancel-warehouse');
        btnCancelList.forEach(btn => {
            btn.addEventListener('click', function() {
                warehouseModal.hide();
                document.getElementById('new_warehouse_name').value = '';
                document.getElementById('new_warehouse_code').value = '';
                document.getElementById('new_warehouse_lokasi').value = '';
                document.getElementById('new_warehouse_keterangan').value = '';
                document.getElementById('warehouse_error').classList.add('d-none');
            });
        });

        const btnSaveWarehouse = document.getElementById('btn-save-warehouse');
        if (btnSaveWarehouse) {
            btnSaveWarehouse.addEventListener('click', function() {
                const warehouseCode = document.getElementById('new_warehouse_code').value.trim();
                const warehouseName = document.getElementById('new_warehouse_name').value.trim();
                const warehouseLokasi = document.getElementById('new_warehouse_lokasi').value.trim();
                const warehouseKeterangan = document.getElementById('new_warehouse_keterangan').value.trim();
                
                const errorText = document.getElementById('warehouse_error');
                const spinner = document.getElementById('warehouse-spinner');

                if (warehouseName === '') {
                    errorText.textContent = "Nama gudang tidak boleh kosong.";
                    errorText.classList.remove('d-none');
                    return;
                }

                errorText.classList.add('d-none');
                btnSaveWarehouse.disabled = true;
                spinner.classList.remove('d-none');

                fetch("{{ route('warehouses.ajax.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ 
                        name: warehouseName,
                        code: warehouseCode,
                        lokasi: warehouseLokasi,
                        keterangan: warehouseKeterangan
                    })
                })
                .then(response => response.json())
                .then(data => {
                    btnSaveWarehouse.disabled = false;
                    spinner.classList.add('d-none');

                    if (data.success) {
                        const newOption = document.createElement('option');
                        newOption.value = data.warehouse.id;
                        newOption.text = data.warehouse.name;

                        const createNewOption = warehouseSelector.querySelector('option[value="create_new"]');
                        if (createNewOption) {
                            warehouseSelector.insertBefore(newOption, createNewOption);
                        } else {
                            warehouseSelector.appendChild(newOption);
                        }

                        warehouseSelector.value = data.warehouse.id;
                        previousWarehouseValue = data.warehouse.id;

                        warehouseModal.hide();
                        document.getElementById('new_warehouse_code').value = '';
                        document.getElementById('new_warehouse_name').value = '';
                        document.getElementById('new_warehouse_lokasi').value = '';
                        document.getElementById('new_warehouse_keterangan').value = '';
                    } else {
                        errorText.textContent = data.message || "Gagal menyimpan gudang.";
                        errorText.classList.remove('d-none');
                    }
                })
                .catch(error => {
                    btnSaveWarehouse.disabled = false;
                    spinner.classList.add('d-none');
                    errorText.textContent = "Terjadi kesalahan. Pastikan koneksi atau inputan Anda benar (tidak duplikat).";
                    errorText.classList.remove('d-none');
                });
            });
        }
    });

    const fileLampiran = document.getElementById('file_lampiran');
    const previewContainer = document.getElementById('preview-container');

    if (fileLampiran && previewContainer) {
        fileLampiran.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                const fileType = file.type;
                const fileUrl = URL.createObjectURL(file);

                if (fileType.startsWith('image/')) {
                    previewContainer.innerHTML = `<img src="${fileUrl}" class="img-fluid" style="max-height: 300px; width: auto; object-fit: contain;">`;
                } else if (fileType === 'application/pdf') {
                    previewContainer.innerHTML = `<embed src="${fileUrl}" type="application/pdf" width="100%" height="100%">`;
                } else {
                    previewContainer.innerHTML = `<div class="text-muted text-center"><i class="fa-solid fa-file fs-1 mb-2 d-block text-theme"></i><span class="small fw-bold">${file.name}</span></div>`;
                }
            } else {
                previewContainer.innerHTML = `
                    <div class="text-muted text-center" id="preview-placeholder">
                        <i class="fa-regular fa-image fs-1 mb-2 opacity-50 d-block"></i>
                        <span class="small">Belum ada file yang diunggah</span>
                    </div>`;
            }
        });
    }
</script>
@endpush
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
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0">
            <i class="fa-solid fa-shield-halved text-theme me-2"></i> Ketahanan Stok Gudang
        </h5>
        <small class="text-muted">Pemantauan estimasi ketahanan stok berdasarkan rata-rata penggunaan bulanan (<code>Rate Usage &gt; 0</code>) sebagai acuan order Inbound dari pusat.</small>
    </div>
    <div class="d-flex gap-2">
        @can('Setting Menu')
            <a href="{{ route('settings.rate.index') }}" class="btn btn-sm btn-outline-secondary fw-bold shadow-sm">
                <i class="fa-solid fa-sliders me-1"></i> Atur Rate Usage
            </a>
        @endcan
    </div>
</div>

<!-- KARTU RINGKASAN STATUS KETAHANAN -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('reports.ketahanan', array_filter(['category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ !$statusFilter ? 'border-primary active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">Total Dipantau</span>
                    <h4 class="fw-bold text-dark mb-0 mt-1">{{ number_format($summary['total_item'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Materiil aktif (Rate &gt; 0)</small>
                </div>
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-boxes-stacked fs-5"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('reports.ketahanan', array_filter(['status' => 'kritis', 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ $statusFilter === 'kritis' ? 'border-danger active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-danger fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">Kritis (&lt; 2 Bulan)</span>
                    <h4 class="fw-bold text-danger mb-0 mt-1">{{ number_format($summary['kritis'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Prioritas order pusat</small>
                </div>
                <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('reports.ketahanan', array_filter(['status' => 'waspada', 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ $statusFilter === 'waspada' ? 'border-warning active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-warning fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">Waspada (2 - 5 Bulan)</span>
                    <h4 class="fw-bold text-dark mb-0 mt-1">{{ number_format($summary['waspada'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Persiapan pengajuan</small>
                </div>
                <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-clock fs-5"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('reports.ketahanan', array_filter(['status' => 'aman', 'category_id' => $categoryId, 'search' => $search])) }}"
           class="stat-card p-3 shadow-sm {{ $statusFilter === 'aman' ? 'border-success active-filter' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-success fw-bold d-block" style="font-size: 0.72rem; text-transform: uppercase;">Aman (&gt; 5 Bulan)</span>
                    <h4 class="fw-bold text-success mb-0 mt-1">{{ number_format($summary['aman'], 0, ',', '.') }}</h4>
                    <small class="text-muted" style="font-size: 0.72rem;">Stok mencukupi</small>
                </div>
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                    <i class="fa-solid fa-circle-check fs-5"></i>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- TABEL PEMANTAUAN KETAHANAN -->
<div class="form-card shadow-sm p-4 mb-4">
    <form action="{{ route('reports.ketahanan') }}" method="GET" class="row g-2 align-items-center mb-3">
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
                <option value="kritis" {{ $statusFilter === 'kritis' ? 'selected' : '' }}>Kritis (&lt; 2 Bulan / Habis)</option>
                <option value="waspada" {{ $statusFilter === 'waspada' ? 'selected' : '' }}>Waspada (2 - 5 Bulan)</option>
                <option value="aman" {{ $statusFilter === 'aman' ? 'selected' : '' }}>Aman (&gt; 5 Bulan)</option>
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
                <a href="{{ route('reports.ketahanan') }}" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset
                </a>
            </div>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table-ketahanan">
            <thead>
                <tr>
                    <th width="4%" class="text-center">No</th>
                    <th width="26%">Nama Barang / Materiil</th>
                    <th width="11%">Kategori</th>
                    <th width="12%" class="text-end">Stok Gudang</th>
                    <th width="11%" class="text-end">Rate Usage</th>
                    <th width="14%" class="text-center">Estimasi Bertahan</th>
                    <th width="10%" class="text-center">Perkiraan Habis</th>
                    <th width="12%" class="text-end" title="Target buffer minimal 6 bulan pemakaian">Saran Order<br><small class="text-muted fw-normal">(Target 6 Bln)</small></th>
                </tr>
            </thead>
            <tbody>
                @forelse($ketahananMaterials as $index => $material)
                    @php
                        // Persentase bar visual (skala maksimal 6 bulan = 100%)
                        $percent = min(100, round(($material->months_left / 6) * 100));
                        $barColor = $material->status_code === 'kritis'
                            ? 'bg-danger'
                            : ($material->status_code === 'waspada' ? 'bg-warning' : 'bg-success');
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
                            <span class="badge {{ $material->badge_class }} px-2 py-1 mb-1" style="font-size: 0.75rem;">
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
                        <td class="text-end">
                            @if($material->rekomendasi_order > 0)
                                <span class="fw-bold text-danger" style="font-size: 0.85rem;">
                                    +{{ number_format($material->rekomendasi_order, 0, ',', '.') }}
                                </span>
                                <small class="text-muted d-block" style="font-size: 0.7rem;">{{ $material->satuan }}</small>
                            @else
                                <span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size: 0.72rem;">
                                    Stok Cukup
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted bg-white">
                            <i class="fa-solid fa-shield-halved fs-2 mb-2 opacity-25"></i>
                            <p class="mb-0 small">Tidak ada materiil dengan <code>rate_usage &gt; 0</code> yang sesuai dengan filter pencarian.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
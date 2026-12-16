@extends('layouts.app')
@section('title', 'Detail SPPM Inbound')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-theme"><i class="fa-solid fa-file-lines me-2"></i> Detail Dokumen SPPM</h4>
        <div class="text-muted small mt-1">Mode Read-Only untuk melihat rincian manifes masuk</div>
    </div>
    <a href="{{ route('inbound.index') }}" class="btn btn-sm btn-light border fw-bold px-3 shadow-sm"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
    <div class="card-body p-4">
        <div class="row mb-3">
            <div class="col-md-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td width="35%" class="text-muted fw-semibold">No. SPPM</td>
                        <td width="5%">:</td>
                        <td class="fw-bold text-dark">{{ $inbound->sppm_no }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Tanggal SPPM</td>
                        <td>:</td>
                        <td class="fw-bold text-dark">{{ \Carbon\Carbon::parse($inbound->sppm_date)->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Kategori Materiil</td>
                        <td>:</td>
                        <td class="fw-bold text-dark">
                            <span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">{{ $inbound->category->name ?? '-' }}</span>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td width="35%" class="text-muted fw-semibold">Lokasi Gudang</td>
                        <td width="5%">:</td>
                        <td class="fw-bold text-dark">{{ $inbound->warehouse->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Status Penerimaan</td>
                        <td>:</td>
                        <td>
                            @if($inbound->status == 'completed')
                                <span class="badge bg-success">SELESAI</span>
                            @elseif($inbound->status == 'partial')
                                <span class="badge bg-warning text-dark">PARSIAL</span>
                            @else
                                <span class="badge bg-secondary">TUNDA</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Pembaruan Terakhir</td>
                        <td>:</td>
                        <td>
                            <span class="text-dark fw-semibold">{{ $inbound->updated_at->format('d M Y, H:i') }}</span>
                            <span class="text-muted small">oleh {{ $inbound->updater->name ?? 'Sistem' }}</span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        @if($inbound->notes)
        <div class="bg-light p-3 rounded border">
            <div class="text-muted fw-semibold small mb-1">Catatan / Keterangan Manifes:</div>
            <div class="text-dark" style="font-size: 0.9rem;">{{ $inbound->notes }}</div>
        </div>
        @endif
    </div>
</div>

{{-- FITUR BARU: AUTO-PREVIEW LAMPIRAN PDF / GAMBAR --}}
@if($inbound->file_lampiran)
<div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-file-pdf me-2 text-danger"></i> Preview Scan Fisik SPPM</h6>
        <a href="{{ asset('storage/' . $inbound->file_lampiran) }}" target="_blank" class="btn btn-sm btn-outline-primary fw-bold px-3">
            <i class="fa-solid fa-external-link-alt me-1"></i> Buka Fullscreen
        </a>
    </div>
    <div class="card-body p-0 bg-light text-center" style="border-bottom-left-radius: 8px; border-bottom-right-radius: 8px; overflow: hidden;">
        @php
            $extension = strtolower(pathinfo($inbound->file_lampiran, PATHINFO_EXTENSION));
            $fileUrl = asset('storage/' . $inbound->file_lampiran);
        @endphp

        @if(in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
            <img src="{{ $fileUrl }}" alt="Lampiran SPPM" class="img-fluid m-3 shadow-sm border" style="max-height: 600px; object-fit: contain;">
        @elseif($extension === 'pdf')
            <iframe src="{{ $fileUrl }}" width="100%" height="600px" style="border: none;"></iframe>
        @else
            <div class="p-5 text-muted">
                <i class="fa-solid fa-file fs-1 mb-3 opacity-50"></i>
                <p class="mb-0">Format file <strong>.{{ $extension }}</strong> tidak mendukung preview otomatis.<br>Silakan klik tombol <strong>Buka Fullscreen</strong> untuk mengunduh/melihatnya.</p>
            </div>
        @endif
    </div>
</div>
@endif

<div class="card shadow-sm border-0" style="border-radius: 8px;">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-box-open me-2 text-theme"></i> Rincian Seluruh Barang Berdasarkan Master</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-nowrap" style="font-size: 0.9rem;">
                <thead class="bg-light">
                    <tr>
                        <th width="34%">Nama Barang / Varian</th>
                        <th width="12%" class="text-center">QTY SPPM</th>
                        <th width="14%" class="text-end">Harga Satuan</th>
                        <th width="14%" class="text-end">Total Harga</th>
                        <th width="26%">Info Seri Fisik</th>
                    </tr>
                </thead>
                <tbody>
                    @php 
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

                        $calcRangeCount = function($start, $end) {
                            if (is_null($start) || is_null($end)) return 0;
                            $s = (int) preg_replace('/\D/', '', (string) $start);
                            $e = (int) preg_replace('/\D/', '', (string) $end);
                            return $e >= $s ? ($e - $s) + 1 : 0;
                        };

                        $formatRangeBadge = function($serialCount, $isPasang) {
                            if ($serialCount <= 0) return '';
                            if ($isPasang) {
                                $unitPair = intdiv($serialCount, 2);
                                return number_format($unitPair, 0, ',', '.') . ' psg (' . number_format($serialCount, 0, ',', '.') . ' seri)';
                            }
                            return number_format($serialCount, 0, ',', '.');
                        };

                        $firstBatchLog = $inbound->logs->where('batch_number', 1)->first();

                        $renderSerialColumn = function($detailItem) use ($inbound, $firstBatchLog, $formatSeri, $calcRangeCount, $formatRangeBadge) {
                            if (!$detailItem->material || $detailItem->material->pakai_seri != 1) {
                                return '<span class="text-muted fst-italic">-</span>';
                            }

                            $isPasang = strtoupper(trim((string) ($detailItem->material->satuan ?? ''))) === 'PASANG';

                            $b1Stocks = $firstBatchLog
                                ? $firstBatchLog->stocks->where('material_id', $detailItem->material_id)
                                    ->filter(fn($st) => !is_null($st->serial_start) || !is_null($st->serial_end))
                                    ->values()
                                : collect();

                            $sppmRanges = [];
                            if ($b1Stocks->count() > 0 && $inbound->logs->count() <= 1 && $inbound->status !== 'partial') {
                                $sppmRanges = $b1Stocks->map(fn($st) => [
                                    'prefix' => $st->serial_prefix,
                                    'start'  => $st->serial_start,
                                    'end'    => $st->serial_end,
                                ])->toArray();
                            } else {
                                if (!is_null($detailItem->sppm_serial_start) || !is_null($detailItem->sppm_serial_end)) {
                                    $sppmRanges[] = [
                                        'prefix' => $detailItem->sppm_serial_prefix,
                                        'start'  => $detailItem->sppm_serial_start,
                                        'end'    => $detailItem->sppm_serial_end,
                                    ];
                                } elseif ($b1Stocks->count() > 0) {
                                    $sppmRanges = $b1Stocks->map(fn($st) => [
                                        'prefix' => $st->serial_prefix,
                                        'start'  => $st->serial_start,
                                        'end'    => $st->serial_end,
                                    ])->toArray();
                                }
                            }

                            $html = '';

                            if (count($sppmRanges) > 0) {
                                $html .= '<div class="d-flex flex-column gap-1">';
                                if ($inbound->status === 'partial' || $inbound->logs->count() > 1) {
                                    $html .= '<small class="text-muted fw-bold" style="font-size:0.68rem;">Seri SPPM:</small>';
                                }
                                foreach ($sppmRanges as $rng) {
                                    $cnt = $calcRangeCount($rng['start'], $rng['end']);
                                    $badgeLabel = $formatRangeBadge($cnt, $isPasang);
                                    $badgeHtml = $badgeLabel !== ''
                                        ? '<span class="badge bg-info bg-opacity-10 text-info border border-info ms-2" style="font-size:0.62rem;">' . $badgeLabel . '</span>'
                                        : '';
                                    $html .= '<small class="bg-white border rounded px-2 py-1 d-inline-flex align-items-center justify-content-between">'
                                        . '<span>' . $formatSeri($rng['prefix'], $rng['start'], $rng['end']) . '</span>'
                                        . $badgeHtml
                                        . '</small>';
                                }
                                $html .= '</div>';
                            }

                            if ($inbound->status === 'partial' || $inbound->logs->count() > 1) {
                                $batchHtml = '';
                                foreach ($inbound->logs as $log) {
                                    $logSerials = $log->stocks->where('material_id', $detailItem->material_id)
                                        ->filter(fn($st) => !is_null($st->serial_start) || !is_null($st->serial_end));
                                    if ($logSerials->count() > 0) {
                                        $batchHtml .= '<div class="mt-1">';
                                        $batchHtml .= '<small class="text-warning text-dark fw-bold d-block" style="font-size:0.66rem;">Tahap ' . $log->batch_number . ' (' . \Carbon\Carbon::parse($log->receive_date)->format('d/m/Y') . '):</small>';
                                        foreach ($logSerials as $st) {
                                            $cnt = $calcRangeCount($st->serial_start, $st->serial_end);
                                            $badgeLabel = $formatRangeBadge($cnt, $isPasang);
                                            $badgeHtml = $badgeLabel !== ''
                                                ? '<span class="badge bg-warning bg-opacity-10 text-dark border border-warning ms-2" style="font-size:0.6rem;">' . $badgeLabel . '</span>'
                                                : '';
                                            $batchHtml .= '<small class="bg-light border rounded px-2 py-0.5 d-flex align-items-center justify-content-between mt-1">'
                                                . '<span>' . $formatSeri($st->serial_prefix, $st->serial_start, $st->serial_end) . '</span>'
                                                . $badgeHtml
                                                . '</small>';
                                        }
                                        $batchHtml .= '</div>';
                                    }
                                }
                                $html .= $batchHtml;
                            }

                            return $html !== '' ? $html : '<span class="text-muted fst-italic">-</span>';
                        };

                        // Ekstrak Parent dan Child
                        $parents = $inbound->details->filter(function($d) {
                            return is_null($d->material->parent_id);
                        })->sortBy(function($d) {
                            return $d->material->nomor_urut ?? 9999;
                        });

                        $childrenGrouped = $inbound->details->filter(function($d) {
                            return !is_null($d->material->parent_id);
                        })->groupBy('material.parent_id');
                    @endphp

                    @forelse($parents as $parentDetail)
                        @php
                            $isParentHeader = $parentDetail->material->children()->count() > 0;
                        @endphp
                        
                        @if($isParentHeader)
                            {{-- BARIS INDUK (PARENT HEADER) --}}
                            <tr class="bg-light">
                                <td class="fw-bold text-dark text-uppercase" colspan="5">
                                    <i class="fa-solid fa-folder-open text-theme me-2 opacity-75"></i> {{ $parentDetail->material->name }}
                                </td>
                            </tr>
                            
                            {{-- RENDER ANAK-ANAKNYA --}}
                            @if(isset($childrenGrouped[$parentDetail->material_id]))
                                @php
                                    $sortedChildren = $childrenGrouped[$parentDetail->material_id]->sortBy(function($c) {
                                        return $c->material->nomor_urut ?? 9999;
                                    });
                                @endphp
                                @foreach($sortedChildren as $childDetail)
                                    <tr>
                                        <td class="fw-semibold align-middle">
                                            <span style="margin-left: 1.5rem;"><i class="fa-solid fa-turn-up fa-rotate-90 text-muted me-2 opacity-50"></i></span>
                                            {{ $childDetail->material->name ?? '-' }}
                                            <span class="text-muted fw-normal ms-1">({{ $childDetail->material->satuan ?? '-' }})</span>
                                        </td>
                                        <td class="text-center fw-bold text-primary align-middle">{{ $childDetail->target_qty > 0 ? number_format($childDetail->target_qty, 0, ',', '.') : '-' }}</td>
                                        <td class="text-end text-muted align-middle">{{ $childDetail->harga_satuan > 0 ? 'Rp ' . number_format($childDetail->harga_satuan, 0, ',', '.') : '-' }}</td>
                                        <td class="text-end fw-semibold text-secondary align-middle">{{ $childDetail->harga_total > 0 ? 'Rp ' . number_format($childDetail->harga_total, 0, ',', '.') : '-' }}</td>
                                        <td class="align-middle">
                                            {!! $renderSerialColumn($childDetail) !!}
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        @else
                            {{-- BARIS STANDALONE --}}
                            <tr>
                                <td class="fw-semibold align-middle">
                                    <i class="fa-solid fa-cube text-muted me-2 opacity-25"></i>
                                    {{ $parentDetail->material->name ?? '-' }}
                                    <span class="text-muted fw-normal ms-1">({{ $parentDetail->material->satuan ?? '-' }})</span>
                                </td>
                                <td class="text-center fw-bold text-primary align-middle">{{ $parentDetail->target_qty > 0 ? number_format($parentDetail->target_qty, 0, ',', '.') : '-' }}</td>
                                <td class="text-end text-muted align-middle">{{ $parentDetail->harga_satuan > 0 ? 'Rp ' . number_format($parentDetail->harga_satuan, 0, ',', '.') : '-' }}</td>
                                <td class="text-end fw-semibold text-secondary align-middle">{{ $parentDetail->harga_total > 0 ? 'Rp ' . number_format($parentDetail->harga_total, 0, ',', '.') : '-' }}</td>
                                <td class="align-middle">
                                    {!! $renderSerialColumn($parentDetail) !!}
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted fst-italic">Tidak ada rincian barang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
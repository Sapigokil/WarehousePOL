@extends('layouts.app')
@section('title', 'Laporan Distribusi Barang')

@push('styles')
<style>
    .header-banner { border-radius: 10px; padding: 20px 25px; color: white; margin-bottom: 16px; position: relative; overflow: hidden; background: linear-gradient(135deg, #1e40af, #3b82f6); }
    .header-banner-icon { position: absolute; right: -2%; top: 50%; transform: translateY(-50%); font-size: 10rem; color: #ffffff; opacity: 0.15; pointer-events: none; z-index: 1; }
    .header-content { position: relative; z-index: 2; }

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
        max-height: calc(100vh - 430px);
        min-height: 240px;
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

    /* Tabel Matriks Distribusi */
    .table-dense {
        width: 100%;
        border-collapse: collapse;
        background-color: #ffffff;
    }
    .table-dense-tab1 {
        min-width: 780px;
    }
    .table-dense-tab2 {
        min-width: 1120px;
    }
    .table-dense thead th {
        position: sticky;
        top: 0;
        z-index: 12;
        background-color: #f8fafc;
        box-shadow: inset 0 -2px 0 #e2e8f0;
        color: #475569;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 15px;
        font-weight: 700;
        vertical-align: middle;
        text-align: center;
        border-right: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .table-dense tbody tr {
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }
    .table-dense tbody tr:hover {
        background-color: #f8fafc;
    }
    .table-dense td {
        padding: 10px 15px;
        vertical-align: middle;
        color: #334155;
        font-size: 0.85rem;
        border-right: 1px solid #f1f5f9;
        text-align: center;
        white-space: nowrap;
    }
    .table-dense td.text-start {
        text-align: left;
    }

    /* Sticky Kolom Pertama (Kesatuan / Penerima) saat Scroll Horizontal */
    .table-dense th.sticky-col,
    .table-dense td.sticky-col {
        position: sticky;
        left: 0;
        z-index: 11;
        box-shadow: 2px 0 4px -2px rgba(15, 23, 42, 0.08);
    }
    .table-dense thead th.sticky-col {
        z-index: 15;
        background-color: #f8fafc;
    }
    .table-dense tbody td.sticky-col {
        background-color: #ffffff;
    }
    .table-dense tbody tr:hover td.sticky-col {
        background-color: #f8fafc;
    }

    /* Sticky Footer Total di Bawah Frame */
    .table-dense tfoot td {
        position: sticky;
        bottom: 0;
        z-index: 12;
        background-color: #f1f5f9;
        box-shadow: inset 0 2px 0 #cbd5e1;
        font-weight: 700;
        padding: 12px 15px;
        border-right: 1px solid #e2e8f0;
    }
    .table-dense tfoot td.sticky-col {
        z-index: 15;
        background-color: #f1f5f9;
    }
    
    /* Styling Nav Tabs Custom */
    .custom-tabs .nav-link { color: #64748b; font-weight: 600; border: none; border-bottom: 3px solid transparent; padding: 12px 20px; transition: all 0.2s; }
    .custom-tabs .nav-link:hover { color: #3b82f6; border-bottom-color: #bfdbfe; }
    .custom-tabs .nav-link.active { color: #1e40af; border-bottom-color: #1e40af; background: transparent; }

    /* Bilah Footer Ringkas */
    .distribusi-footer-bar {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 14px;
        margin-top: 10px;
        font-size: 0.8rem;
    }
</style>
@endpush

@section('content')

<div class="header-banner shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-3">
    <i class="fa-solid fa-chart-pie header-banner-icon"></i>
    
    <div class="header-content">
        <h4 class="fw-bold mb-1"><i class="fa-solid fa-chart-area me-2"></i> Laporan Distribusi</h4>
        <p class="mb-0 text-white-50 small">Peta sebaran material utama (Main Material) ke berbagai kesatuan.</p>
    </div>
    
    <!-- Tambahan Tombol Laporan -->
    <div class="header-content d-flex gap-2">
        <a href="{{ route('reports.simak') }}" class="btn btn-light fw-bold text-dark shadow-sm px-4 py-2" style="border-radius: 8px;">
            <i class="fa-solid fa-file-contract text-primary me-1"></i> Lihat Laporan SIMAK
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white border-bottom pt-2 pb-0 px-3 px-md-4">
        <ul class="nav nav-tabs custom-tabs border-bottom-0" id="distribusiTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab == 'tab1' ? 'active' : '' }}" id="tab1-tab" data-bs-toggle="tab" data-bs-target="#tab1" type="button" role="tab" aria-controls="tab1" aria-selected="{{ $activeTab == 'tab1' ? 'true' : 'false' }}">
                    <i class="fa-solid fa-layer-group me-2"></i> Data 1: Rekap Kategori per Tahun
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab == 'tab2' ? 'active' : '' }}" id="tab2-tab" data-bs-toggle="tab" data-bs-target="#tab2" type="button" role="tab" aria-controls="tab2" aria-selected="{{ $activeTab == 'tab2' ? 'true' : 'false' }}">
                    <i class="fa-solid fa-calendar-days me-2"></i> Data 2: Rekap Bulanan per Kategori
                </button>
            </li>
        </ul>
    </div>
    
    <div class="card-body p-3 p-md-4">
        <div class="tab-content" id="distribusiTabsContent">
            
            {{-- ========================================================== --}}
            {{-- TAB 1: DATA REKAP KATEGORI TAHUNAN --}}
            {{-- ========================================================== --}}
            <div class="tab-pane fade {{ $activeTab == 'tab1' ? 'show active' : '' }}" id="tab1" role="tabpanel" aria-labelledby="tab1-tab">
                
                <form method="GET" action="{{ route('distribusi.index') }}" class="mb-3 p-2 p-md-3 bg-light rounded border d-flex align-items-center flex-wrap gap-2 gap-md-3">
                    <input type="hidden" name="active_tab" value="tab1">
                    <label class="fw-bold text-secondary mb-0 small">Filter Data :</label>
                    <select name="year1" class="form-select form-select-sm w-auto shadow-none" onchange="this.form.submit()">
                        @foreach($years as $yr)
                            <option value="{{ $yr }}" {{ $year1 == $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="table-wrapper-box shadow-sm">
                    <!-- Scrollbar Horizontal Atas (Sinkron) -->
                    <div class="top-scroll-sync" id="topScrollSync1">
                        <div class="top-scroll-inner" id="topScrollInner1"></div>
                    </div>

                    <!-- Frame Utama Tabel Tab 1 -->
                    <div class="table-frame" id="distribusiFrame1">
                        <table class="table-dense table-dense-tab1" id="distribusiTable1">
                            <thead>
                                <tr>
                                    <th class="text-start sticky-col" style="min-width: 220px;">Kesatuan / Penerima</th>
                                    @foreach($categories as $cat)
                                        <th>{{ strtoupper($cat->name) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $grandTotal1 = [];
                                    foreach($categories as $cat) { $grandTotal1[$cat->id] = 0; }
                                @endphp

                                @forelse($destinations as $dest)
                                    <tr>
                                        <td class="text-start fw-bold text-dark sticky-col">
                                            <i class="fa-solid fa-map-location-dot text-muted me-2 opacity-50"></i>{{ $dest->name }}
                                        </td>
                                        @foreach($categories as $cat)
                                            @php
                                                $val = $data1[$dest->id][$cat->id] ?? 0;
                                                $grandTotal1[$cat->id] += $val;
                                            @endphp
                                            <td>
                                                @if($val > 0)
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary fs-6 px-2 py-1">
                                                        {{ number_format($val, 0, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="text-muted opacity-25">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $categories->count() + 1 }}" class="text-center py-4 text-muted">
                                            Belum ada data kesatuan / penerima terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="text-start text-uppercase sticky-col">Total Distribusi Keseluruhan</td>
                                    @foreach($categories as $cat)
                                        <td class="text-primary fs-6">
                                            {{ number_format($grandTotal1[$cat->id], 0, ',', '.') }}
                                        </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Footer Info Tab 1 -->
                <div class="distribusi-footer-bar d-flex justify-content-between align-items-center flex-wrap gap-2" id="distribusiFooter1">
                    <span class="text-muted">
                        Menampilkan rekap <strong class="text-dark">{{ $destinations->count() }}</strong> kesatuan/penerima across <strong class="text-dark">{{ $categories->count() }}</strong> kategori
                    </span>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">
                        Periode: Tahun {{ $year1 }}
                    </span>
                </div>
            </div>

            {{-- ========================================================== --}}
            {{-- TAB 2: DATA REKAP BULANAN --}}
            {{-- ========================================================== --}}
            <div class="tab-pane fade {{ $activeTab == 'tab2' ? 'show active' : '' }}" id="tab2" role="tabpanel" aria-labelledby="tab2-tab">
                
                <form method="GET" action="{{ route('distribusi.index') }}" class="mb-3 p-2 p-md-3 bg-light rounded border d-flex align-items-center flex-wrap gap-2 gap-md-3">
                    <input type="hidden" name="active_tab" value="tab2">
                    <label class="fw-bold text-secondary mb-0 small">Filter Data :</label>
                    <select name="year2" class="form-select form-select-sm w-auto shadow-none" onchange="this.form.submit()">
                        @foreach($years as $yr)
                            <option value="{{ $yr }}" {{ $year2 == $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                    <select name="category2" class="form-select form-select-sm w-auto shadow-none" onchange="this.form.submit()">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $category2 == $cat->id ? 'selected' : '' }}>Kategori: {{ strtoupper($cat->name) }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="table-wrapper-box shadow-sm">
                    <!-- Scrollbar Horizontal Atas (Sinkron) -->
                    <div class="top-scroll-sync" id="topScrollSync2">
                        <div class="top-scroll-inner" id="topScrollInner2"></div>
                    </div>

                    <!-- Frame Utama Tabel Tab 2 -->
                    <div class="table-frame" id="distribusiFrame2">
                        <table class="table-dense table-dense-tab2" id="distribusiTable2">
                            <thead>
                                <tr>
                                    <th class="text-start sticky-col" style="min-width: 220px;">Kesatuan / Penerima</th>
                                    @foreach($months as $num => $name)
                                        <th>{{ strtoupper(substr($name, 0, 3)) }}</th>
                                    @endforeach
                                    <th class="bg-light">TOTAL TAHUNAN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $grandTotalBulan = [];
                                    $grandTotalSemua = 0;
                                    foreach($months as $num => $name) { $grandTotalBulan[$num] = 0; }
                                @endphp

                                @forelse($destinations as $dest)
                                    @php $totalBaris = 0; @endphp
                                    <tr>
                                        <td class="text-start fw-bold text-dark sticky-col">
                                            <i class="fa-solid fa-map-location-dot text-muted me-2 opacity-50"></i>{{ $dest->name }}
                                        </td>
                                        @foreach($months as $num => $name)
                                            @php
                                                $val = $data2[$dest->id][$num] ?? 0;
                                                $totalBaris += $val;
                                                $grandTotalBulan[$num] += $val;
                                            @endphp
                                            <td>
                                                @if($val > 0)
                                                    <span class="text-dark fw-semibold">{{ number_format($val, 0, ',', '.') }}</span>
                                                @else
                                                    <span class="text-muted opacity-25">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="bg-light fw-bold text-primary">
                                            {{ number_format($totalBaris, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @php $grandTotalSemua += $totalBaris; @endphp
                                @empty
                                    <tr>
                                        <td colspan="{{ count($months) + 2 }}" class="text-center py-4 text-muted">
                                            Belum ada data kesatuan / penerima terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="text-start text-uppercase sticky-col">Total Distribusi Per Bulan</td>
                                    @foreach($months as $num => $name)
                                        <td class="text-dark fs-6">{{ number_format($grandTotalBulan[$num], 0, ',', '.') }}</td>
                                    @endforeach
                                    <td class="text-danger fs-6">{{ number_format($grandTotalSemua, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Footer Info Tab 2 -->
                @php
                    $activeCatName = optional($categories->firstWhere('id', $category2))->name ?? '-';
                @endphp
                <div class="distribusi-footer-bar d-flex justify-content-between align-items-center flex-wrap gap-2" id="distribusiFooter2">
                    <span class="text-muted">
                        Menampilkan rekap bulanan <strong class="text-dark">{{ $destinations->count() }}</strong> kesatuan/penerima (Jan–Des)
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border">
                            Kategori: {{ strtoupper($activeCatName) }}
                        </span>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">
                            Tahun {{ $year2 }}
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        function setupFrameSync(frameId, tableId, topScrollId, topInnerId, footerId) {
            const frame = document.getElementById(frameId);
            const table = document.getElementById(tableId);
            const topScroll = document.getElementById(topScrollId);
            const topInner = document.getElementById(topInnerId);
            const footer = document.getElementById(footerId);

            if (!frame || !table) return function() {};

            if (topScroll) {
                let isSyncingTop = false;
                let isSyncingBottom = false;

                topScroll.addEventListener("scroll", function() {
                    if (!isSyncingTop) {
                        isSyncingBottom = true;
                        frame.scrollLeft = topScroll.scrollLeft;
                    }
                    isSyncingTop = false;
                });

                frame.addEventListener("scroll", function() {
                    if (!isSyncingBottom) {
                        isSyncingTop = true;
                        topScroll.scrollLeft = frame.scrollLeft;
                    }
                    isSyncingBottom = false;
                });
            }

            return function adjust() {
                // Hanya hitung untuk tab yang sedang aktif/terlihat
                if (frame.offsetParent === null) return;

                const rectTop = frame.getBoundingClientRect().top;
                const footerHeight = footer ? footer.offsetHeight + 36 : 80;
                const availableHeight = window.innerHeight - rectTop - footerHeight;
                frame.style.maxHeight = Math.max(240, availableHeight) + "px";

                if (topScroll && topInner) {
                    topInner.style.width = table.scrollWidth + "px";
                    topScroll.style.display = table.scrollWidth > frame.clientWidth ? "block" : "none";
                }
            };
        }

        const adjustTab1 = setupFrameSync("distribusiFrame1", "distribusiTable1", "topScrollSync1", "topScrollInner1", "distribusiFooter1");
        const adjustTab2 = setupFrameSync("distribusiFrame2", "distribusiTable2", "topScrollSync2", "topScrollInner2", "distribusiFooter2");

        function adjustAllTabs() {
            adjustTab1();
            adjustTab2();
        }

        adjustAllTabs();
        window.addEventListener("resize", adjustAllTabs);

        // Hitung ulang saat berpindah tab Bootstrap
        document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(tabBtn => {
            tabBtn.addEventListener("shown.bs.tab", adjustAllTabs);
        });
    });
</script>
@endpush
@endsection
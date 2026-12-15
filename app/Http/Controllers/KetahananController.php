<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KetahananController extends Controller
{
    /**
     * Helper nama bulan singkat Bahasa Indonesia
     */
    private function getIndoMonthShort(int $month): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $months[$month] ?? '-';
    }

    /**
     * Menampilkan Halaman Analitik Ketahanan Stok Gudang (Tab Standar & Tab Experimental Opsi B)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $categoryId = $request->input('category_id');
        $statusFilter = $request->input('status');
        $activeTab = $request->input('tab', 'standar');
        if (!in_array($activeTab, ['standar', 'experimental'], true)) {
            $activeTab = 'standar';
        }

        // 1. Tarik Total Inbound per Material (in_details)
        $inTotals = DB::table('in_details')
            ->selectRaw('material_id, SUM(target_qty) as total')
            ->groupBy('material_id')
            ->pluck('total', 'material_id')
            ->toArray();

        // 2. Tarik Total Outbound Completed per Material (out_details)
        $outTotals = DB::table('out_details')
            ->join('out_sppms', 'out_details.out_sppm_id', '=', 'out_sppms.id')
            ->where('out_sppms.status', 'completed')
            ->selectRaw('material_id, SUM(target_qty) as total')
            ->groupBy('material_id')
            ->pluck('total', 'material_id')
            ->toArray();

        // 3. Tarik Histori Pengeluaran Tahun Berjalan (Jan - Des 2026) Berdasarkan Tanggal Riil (sppm_date)
        $now = Carbon::now();
        $baseYear = (int) $now->year; // 2026

        $baselineRows = DB::table('out_details')
            ->join('out_sppms', 'out_details.out_sppm_id', '=', 'out_sppms.id')
            ->join('materials', 'out_details.material_id', '=', 'materials.id')
            ->where('out_sppms.status', 'completed')
            ->whereNotNull('materials.rate_usage')
            ->where('materials.rate_usage', '>', 0)
            ->whereYear('out_sppms.sppm_date', $baseYear)
            ->selectRaw('
                out_details.material_id,
                MONTH(out_sppms.sppm_date) as mo,
                SUM(out_details.target_qty) as total_qty,
                COUNT(DISTINCT out_sppms.id) as sppm_count
            ')
            ->groupBy('out_details.material_id', DB::raw('MONTH(out_sppms.sppm_date)'))
            ->get();

        // Susun peta data Januari (1) s/d Desember (12) tahun acuan (2026)
        $baselineMap = [];
        foreach ($baselineRows as $row) {
            $matId = $row->material_id;
            $mo = (int) $row->mo;
            $qty = (int) $row->total_qty;
            $txCount = (int) $row->sppm_count;

            if (!isset($baselineMap[$matId])) {
                $baselineMap[$matId] = [
                    'by_month'      => array_fill(1, 12, 0),
                    'total_year'    => 0,
                    'active_months' => 0,
                    'tx_count'      => 0,
                    'peak_qty'      => 0,
                    'peak_mo'       => null,
                ];
            }

            $baselineMap[$matId]['by_month'][$mo] = $qty;
            $baselineMap[$matId]['total_year'] += $qty;
            $baselineMap[$matId]['tx_count'] += $txCount;

            if ($qty > 0) {
                $baselineMap[$matId]['active_months']++;
                if ($qty > $baselineMap[$matId]['peak_qty']) {
                    $baselineMap[$matId]['peak_qty'] = $qty;
                    $baselineMap[$matId]['peak_mo'] = $mo;
                }
            }
        }

        // Susun header 12 bulan maju ke depan (misal: Des 2026 .. Nov 2027)
        $forwardMonths = [];
        for ($step = 0; $step < 12; $step++) {
            $dt = $now->copy()->startOfMonth()->addMonths($step);
            $forwardMonths[] = [
                'step'  => $step,
                'month' => (int) $dt->month,
                'year'  => (int) $dt->year,
                'label' => $this->getIndoMonthShort((int) $dt->month) . ' ' . $dt->format('y'),
                'full'  => $this->getIndoMonthShort((int) $dt->month) . ' ' . $dt->year,
            ];
        }

        // 4. Tarik Material dengan rate_usage > 0 (di Tab 2 hanya sebagai filter item)
        $materialsQuery = Material::with(['category', 'parent'])
            ->select('materials.*')
            ->leftJoin('material_categories', 'materials.material_category_id', '=', 'material_categories.id')
            ->whereNotNull('materials.rate_usage')
            ->where('materials.rate_usage', '>', 0)
            ->where('materials.satuan', '!=', '-')
            ->when($categoryId, function ($q) use ($categoryId) {
                $q->where('materials.material_category_id', $categoryId);
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('materials.name', 'like', '%' . $search . '%')
                        ->orWhere('materials.code', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('material_categories.nomor_urut', 'asc')
            ->orderBy('materials.nomor_urut', 'asc')
            ->get();

        // Ringkasan Statistik
        $summaryStandar = [
            'total_item' => 0,
            'kritis'     => 0,
            'waspada'    => 0,
            'aman'       => 0,
        ];

        $summaryExp = [
            'total_item' => 0,
            'kritis'     => 0,
            'waspada'    => 0,
            'aman'       => 0,
        ];

        $standarMaterials = collect();
        $expMaterials = collect();

        foreach ($materialsQuery as $mat) {
            $in = $inTotals[$mat->id] ?? 0;
            $out = $outTotals[$mat->id] ?? 0;
            $stok = max(0, $in - $out);
            $rate = (int) $mat->rate_usage;

            $mat->current_stock = $stok;

            // =================================================================
            // A. PERHITUNGAN TAB 1: STANDAR (MENGGUNAKAN RATE USAGE)
            // =================================================================
            if ($stok <= 0) {
                $mat->months_left = 0;
                $mat->days_left = 0;
                $mat->std_status_code = 'kritis';
                $mat->std_badge_class = 'bg-danger';
                $mat->estimasi_habis = $now->translatedFormat('d M Y');
            } else {
                $months = round($stok / $rate, 1);
                $days = (int) round(($stok / $rate) * 30);

                $mat->months_left = $months;
                $mat->days_left = $days;
                $mat->estimasi_habis = $now->copy()->addDays($days)->translatedFormat('d M Y');

                if ($months < 2) {
                    $mat->std_status_code = 'kritis';
                    $mat->std_badge_class = 'bg-danger';
                } elseif ($months <= 5) {
                    $mat->std_status_code = 'waspada';
                    $mat->std_badge_class = 'bg-warning text-dark';
                } else {
                    $mat->std_status_code = 'aman';
                    $mat->std_badge_class = 'bg-success';
                }
            }

            $summaryStandar['total_item']++;
            $summaryStandar[$mat->std_status_code]++;

            if (!$statusFilter || $mat->std_status_code === $statusFilter) {
                $standarMaterials->push($mat);
            }

            // =================================================================
            // B. PERHITUNGAN TAB 2: EXPERIMENTAL (MURNI HISTORI 2026 + ROP H-3)
            //    Catatan: rate_usage TIDAK dipakai pada perhitungan tab ini
            // =================================================================
            $hist = $baselineMap[$mat->id] ?? [
                'by_month'      => array_fill(1, 12, 0),
                'total_year'    => 0,
                'active_months' => 0,
                'tx_count'      => 0,
                'peak_qty'      => 0,
                'peak_mo'       => null,
            ];

            $mat->exp_total_year = $hist['total_year'];
            $mat->exp_active_months = $hist['active_months'];
            $mat->exp_tx_count = $hist['tx_count'];
            $mat->exp_peak_qty = $hist['peak_qty'];
            $mat->exp_peak_label = $hist['peak_mo']
                ? $this->getIndoMonthShort($hist['peak_mo']) . ' ' . $baseYear
                : '-';

            // Skor Konsentrasi / Deteksi Lonjakan (Peak / Total 2026)
            $spikeRatio = $hist['total_year'] > 0
                ? round(($hist['peak_qty'] / $hist['total_year']) * 100)
                : 0;
            $mat->exp_spike_ratio = $spikeRatio;
            $mat->exp_is_spiky = ($hist['total_year'] > 0 && $spikeRatio >= 60);

            // Klasifikasi Karakter Distribusi 2026
            if ($hist['total_year'] <= 0) {
                $mat->exp_pattern = 'Nihil Keluar (' . $baseYear . ')';
            } elseif ($hist['active_months'] <= 2) {
                $mat->exp_pattern = 'Insidental (' . $hist['active_months'] . ' bln/' . $baseYear . ')';
            } elseif ($hist['active_months'] <= 5) {
                $mat->exp_pattern = 'Musiman (' . $hist['active_months'] . ' bln/' . $baseYear . ')';
            } else {
                $mat->exp_pattern = 'Rutin (' . $hist['active_months'] . ' bln/' . $baseYear . ')';
            }

            // Susun jadwal kebutuhan bulanan 24 bulan ke depan (step 0 = bulan berjalan s/d step 23)
            // Catatan: Bulan berjalan (step 0, Des 2026) sudah terpotong realisasinya di stok saat ini,
            // sehingga proyeksi kebutuhan baru mulai berjalan penuh sejak bulan depan (step 1 = Jan 2027).
            $forwardDemands24 = [];
            for ($step = 0; $step < 24; $step++) {
                $dt = $now->copy()->startOfMonth()->addMonths($step);
                $mo = (int) $dt->month;
                $forwardDemands24[$step] = ($step === 0) ? 0 : ($hist['by_month'][$mo] ?? 0);
            }

            // Cari titik habis stok dalam 24 bulan ke depan
            $depletionStep = null;
            $depletionDate = null;
            $shortageQty = 0;

            if ($stok <= 0) {
                $depletionStep = 0;
                $depletionDate = $now->copy();
                $shortageQty = $hist['peak_qty'];
            } elseif ($hist['total_year'] > 0) {
                $simStock = $stok;
                for ($step = 0; $step < 24; $step++) {
                    $demand = $forwardDemands24[$step];
                    if ($demand > 0) {
                        if ($simStock < $demand) {
                            $depletionStep = $step;
                            $depletionDate = $now->copy()->startOfMonth()->addMonths($step);
                            $shortageQty = $demand - $simStock;
                            break;
                        }
                        $simStock -= $demand;
                    }
                }
            }

            // Hitung Jadwal Wajib Order (3 Bulan Sebelum Stok Habis)
            if ($stok <= 0) {
                $mat->exp_depletion_label = 'Habis Sekarang';
                $mat->exp_order_label = 'ORDER SEKARANG';
                $mat->exp_order_urgent = true;
                $mat->exp_shortage_qty = $shortageQty;
                $mat->exp_status_code = 'kritis';
                $mat->exp_badge_class = 'bg-danger';
                $mat->exp_note = 'Stok gudang kosong (0). Segera ajukan order ke pusat.';
            } elseif ($hist['total_year'] <= 0) {
                $mat->exp_depletion_label = 'Nihil Keluar ' . $baseYear;
                $mat->exp_order_label = 'Belum Perlu';
                $mat->exp_order_urgent = false;
                $mat->exp_shortage_qty = 0;
                $mat->exp_status_code = 'aman';
                $mat->exp_badge_class = 'bg-success';
                $mat->exp_note = 'Tidak ada pengeluaran sepanjang ' . $baseYear . '; stok tersedia.';
            } elseif ($depletionStep !== null) {
                $mat->exp_depletion_label = $this->getIndoMonthShort((int) $depletionDate->month) . ' ' . $depletionDate->year;
                $mat->exp_shortage_qty = $shortageQty;

                if ($depletionStep <= 3) {
                    $mat->exp_order_label = 'ORDER SEKARANG';
                    $mat->exp_order_urgent = true;
                } else {
                    $orderStep = $depletionStep - 3;
                    $orderDate = $now->copy()->startOfMonth()->addMonths($orderStep);
                    $mat->exp_order_label = $this->getIndoMonthShort((int) $orderDate->month) . ' ' . $orderDate->year;
                    $mat->exp_order_urgent = false;
                }

                // Evaluasi Status Siklus & Peringatan Dini
                $isBelowPeak = ($hist['peak_qty'] > 0 && $stok < $hist['peak_qty']);
                $isBelowAnnual = ($stok < $hist['total_year']);

                if ($depletionStep <= 3) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $mat->exp_note = 'Masuk jendela H-3 order! Stok habis ' . $mat->exp_depletion_label . ' (defisit ' . number_format($shortageQty, 0, ',', '.') . ').';
                } elseif ($isBelowPeak) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $kurangPeak = $hist['peak_qty'] - $stok;
                    $mat->exp_note = 'Stok di bawah puncak ' . $mat->exp_peak_label . ' (kurang ' . number_format($kurangPeak, 0, ',', '.') . ').';
                } elseif ($depletionStep <= 6 || $isBelowAnnual) {
                    $mat->exp_status_code = 'waspada';
                    $mat->exp_badge_class = 'bg-warning text-dark';
                    if ($depletionStep <= 6) {
                        $mat->exp_note = 'Siapkan pengajuan order pada ' . $mat->exp_order_label . ' (H-3 sebelum habis).';
                    } else {
                        $mat->exp_note = 'Melewati puncak, namun stok di bawah total ' . $baseYear . ' (' . number_format($hist['total_year'], 0, ',', '.') . ').';
                    }
                } else {
                    $mat->exp_status_code = 'aman';
                    $mat->exp_badge_class = 'bg-success';
                    $mat->exp_note = 'Aman melewati puncak; jadwal order berikutnya ' . $mat->exp_order_label . '.';
                }
            } else {
                // Bertahan > 24 bulan
                $mat->exp_depletion_label = '> 24 Bulan';
                $mat->exp_order_label = 'Belum Perlu (> 2 Thn)';
                $mat->exp_order_urgent = false;
                $mat->exp_shortage_qty = 0;
                $mat->exp_status_code = 'aman';
                $mat->exp_badge_class = 'bg-success';
                $mat->exp_note = 'Stok sangat mencukupi (> 2 siklus tahunan ' . $baseYear . ').';
            }

            // Susun Matriks 12 Bulan Maju (Des 2026 .. Nov 2027) untuk Opsi B
            $matrixCells = [];
            $runningStock = $stok;
            foreach ($forwardMonths as $fm) {
                $st = $fm['step'];
                $dem = $forwardDemands24[$st];
                $ending = $runningStock - $dem;

                if ($runningStock <= 0 || $ending < 0) {
                    $cellStatus = 'habis';
                } elseif ($depletionStep !== null && $st >= max(0, $depletionStep - 3) && $st < $depletionStep) {
                    $cellStatus = 'order';
                } else {
                    $cellStatus = 'aman';
                }

                $matrixCells[] = [
                    'step'         => $st,
                    'label'        => $fm['label'],
                    'full'         => $fm['full'],
                    'demand'       => $dem,
                    'ending_stock' => $ending,
                    'status'       => $cellStatus,
                ];

                $runningStock = max(0, $ending);
            }

            $mat->exp_matrix_cells = $matrixCells;
            $mat->sim_payload = [
                'base_stock'  => $stok,
                'has_history' => ($hist['total_year'] > 0),
                'demands_24'  => $forwardDemands24,
                'months_12'   => array_map(fn($m) => ['step' => $m['step'], 'full' => $m['full']], $forwardMonths),
                'satuan'      => $mat->satuan,
            ];

            $summaryExp['total_item']++;
            $summaryExp[$mat->exp_status_code]++;

            if (!$statusFilter || $mat->exp_status_code === $statusFilter) {
                $expMaterials->push($mat);
            }
        }

        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();
        $activeSummary = $activeTab === 'experimental' ? $summaryExp : $summaryStandar;

        return view('reports.ketahanan.index', compact(
            'standarMaterials',
            'expMaterials',
            'categories',
            'summaryStandar',
            'summaryExp',
            'activeSummary',
            'activeTab',
            'baseYear',
            'forwardMonths',
            'search',
            'categoryId',
            'statusFilter'
        ));
    }
}
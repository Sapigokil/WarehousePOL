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
     * Helper nama bulan singkat Bahasa Indonesia (tanpa bergantung locale OS)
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
     * Menampilkan Halaman Analitik Ketahanan Stok Gudang (Tab Standar & Tab Experimental)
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

        // 3. Tarik Histori Pengeluaran 12 Bulan Terakhir Berdasarkan Tanggal Riil (out_sppms.sppm_date)
        $now = Carbon::now();
        $windowStart = $now->copy()->startOfMonth()->subMonths(11)->toDateString();
        $windowEnd = $now->copy()->endOfMonth()->toDateString();

        $monthlyRows = DB::table('out_details')
            ->join('out_sppms', 'out_details.out_sppm_id', '=', 'out_sppms.id')
            ->join('materials', 'out_details.material_id', '=', 'materials.id')
            ->where('out_sppms.status', 'completed')
            ->whereNotNull('materials.rate_usage')
            ->where('materials.rate_usage', '>', 0)
            ->whereBetween('out_sppms.sppm_date', [$windowStart, $windowEnd])
            ->selectRaw('
                out_details.material_id,
                YEAR(out_sppms.sppm_date) as yr,
                MONTH(out_sppms.sppm_date) as mo,
                SUM(out_details.target_qty) as total_qty,
                COUNT(DISTINCT out_sppms.id) as sppm_count
            ')
            ->groupBy('out_details.material_id', DB::raw('YEAR(out_sppms.sppm_date)'), DB::raw('MONTH(out_sppms.sppm_date)'))
            ->get();

        // Susun peta histori bulanan per material
        // Key bulan (1..12) untuk pola musiman + tracking khusus bulan berjalan
        $historyMap = [];
        $currentYear = (int) $now->year;
        $currentMonth = (int) $now->month;

        foreach ($monthlyRows as $row) {
            $matId = $row->material_id;
            $mo = (int) $row->mo;
            $yr = (int) $row->yr;
            $qty = (int) $row->total_qty;
            $txCount = (int) $row->sppm_count;

            if (!isset($historyMap[$matId])) {
                $historyMap[$matId] = [
                    'by_month'         => array_fill(1, 12, 0),
                    'current_mo_spent' => 0,
                    'total_12m'        => 0,
                    'active_months'    => 0,
                    'tx_count'         => 0,
                    'peak_qty'         => 0,
                    'peak_month'       => null,
                    'peak_year'        => null,
                ];
            }

            // Dalam window 12 bulan (startOfMonth()->subMonths(11) s/d endOfMonth()), setiap bulan 1..12 muncul tepat 1 kali
            $historyMap[$matId]['by_month'][$mo] = $qty;
            $historyMap[$matId]['total_12m'] += $qty;
            $historyMap[$matId]['tx_count'] += $txCount;

            if ($qty > 0) {
                $historyMap[$matId]['active_months']++;
                if ($qty > $historyMap[$matId]['peak_qty']) {
                    $historyMap[$matId]['peak_qty'] = $qty;
                    $historyMap[$matId]['peak_month'] = $mo;
                    $historyMap[$matId]['peak_year'] = $yr;
                }
            }

            if ($yr === $currentYear && $mo === $currentMonth) {
                $historyMap[$matId]['current_mo_spent'] += $qty;
            }
        }

        // 4. Tarik Material dengan rate_usage > 0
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

        // Ringkasan Statistik untuk masing-masing Tab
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
            // A. PERHITUNGAN TAB 1: STANDAR (BERDASARKAN RATE USAGE)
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
            // B. PERHITUNGAN TAB 2: EXPERIMENTAL (REPLAY BULANAN + PEAK/ANNUAL)
            // =================================================================
            $hist = $historyMap[$mat->id] ?? [
                'by_month'         => array_fill(1, 12, 0),
                'current_mo_spent' => 0,
                'total_12m'        => 0,
                'active_months'    => 0,
                'tx_count'         => 0,
                'peak_qty'         => 0,
                'peak_month'       => null,
                'peak_year'        => null,
            ];

            $mat->exp_total_12m = $hist['total_12m'];
            $mat->exp_active_months = $hist['active_months'];
            $mat->exp_tx_count = $hist['tx_count'];
            $mat->exp_peak_qty = $hist['peak_qty'];
            $mat->exp_peak_label = $hist['peak_month']
                ? $this->getIndoMonthShort($hist['peak_month']) . ' ' . $hist['peak_year']
                : '-';

            // Klasifikasi Pola Distribusi
            if ($hist['total_12m'] <= 0) {
                $mat->exp_pattern = 'Tidak Ada Keluar (1 Thn)';
            } elseif ($hist['active_months'] <= 2) {
                $mat->exp_pattern = 'Musiman / Insidental (' . $hist['active_months'] . ' bln/thn)';
            } elseif ($hist['active_months'] <= 6) {
                $mat->exp_pattern = 'Periodik (' . $hist['active_months'] . ' bln/thn)';
            } else {
                $mat->exp_pattern = 'Rutin (' . $hist['active_months'] . ' bln/thn)';
            }

            // Simulasi Bulan-ke-Bulan (24 bulan ke depan)
            if ($stok <= 0) {
                $mat->exp_sim_months = 0;
                $mat->exp_depletion_label = 'Habis Sekarang';
                $mat->exp_shortage_qty = $hist['peak_qty'] > 0 ? $hist['peak_qty'] : $rate;
                $mat->exp_status_code = 'kritis';
                $mat->exp_badge_class = 'bg-danger';
                $mat->exp_note = 'Stok gudang kosong.';
            } elseif ($hist['total_12m'] <= 0) {
                // Tidak ada histori 1 tahun terakhir -> fallback ke rate_usage
                $fallbackMonths = round($stok / $rate, 1);
                $mat->exp_sim_months = $fallbackMonths;
                $mat->exp_depletion_label = 'Belum ada histori keluar 1 thn';
                $mat->exp_shortage_qty = 0;

                if ($fallbackMonths < 2) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $mat->exp_note = 'Tanpa histori 1 thn; stok < 2 bln dari rate manual.';
                } elseif ($fallbackMonths <= 5) {
                    $mat->exp_status_code = 'waspada';
                    $mat->exp_badge_class = 'bg-warning text-dark';
                    $mat->exp_note = 'Tanpa histori 1 thn; mengacu rate manual.';
                } else {
                    $mat->exp_status_code = 'aman';
                    $mat->exp_badge_class = 'bg-success';
                    $mat->exp_note = 'Belum ada pengeluaran dalam 12 bulan terakhir.';
                }
            } else {
                $simStock = $stok;
                $depletionStep = null;
                $depletionDate = null;
                $shortageAtDepletion = 0;

                // Simulasi hingga 24 bulan (2 siklus tahunan)
                for ($step = 0; $step < 24; $step++) {
                    $targetDate = $now->copy()->startOfMonth()->addMonths($step);
                    $targetMo = (int) $targetDate->month;

                    $expectedDemand = $hist['by_month'][$targetMo] ?? 0;

                    // Untuk bulan berjalan (step 0), kurangi dengan realisasi yang sudah keluar bulan ini
                    if ($step === 0) {
                        $expectedDemand = max(0, $expectedDemand - $hist['current_mo_spent']);
                    }

                    if ($expectedDemand > 0) {
                        if ($simStock < $expectedDemand) {
                            $depletionStep = $step;
                            $depletionDate = $targetDate;
                            $shortageAtDepletion = $expectedDemand - $simStock;
                            break;
                        }
                        $simStock -= $expectedDemand;
                    }
                }

                if ($depletionStep !== null) {
                    $mat->exp_sim_months = $depletionStep;
                    $mat->exp_depletion_label = $this->getIndoMonthShort((int) $depletionDate->month) . ' ' . $depletionDate->year;
                    $mat->exp_shortage_qty = $shortageAtDepletion;
                } else {
                    $mat->exp_sim_months = 24;
                    $mat->exp_depletion_label = '> 24 Bulan (' . $this->getIndoMonthShort((int) $now->month) . ' ' . ($now->year + 2) . ')';
                    $mat->exp_shortage_qty = 0;
                }

                // Evaluasi Gabungan: Simulasi Kalender + Kecukupan Terhadap Peak & Kebutuhan Tahunan
                $isBelowPeak = ($hist['peak_qty'] > 0 && $stok < $hist['peak_qty']);
                $isBelowAnnual = ($stok < $hist['total_12m']);

                if ($depletionStep !== null && $depletionStep < 2) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $mat->exp_note = 'Akan habis pada ' . $mat->exp_depletion_label . ' (kurang ' . number_format($shortageAtDepletion, 0, ',', '.') . ').';
                } elseif ($isBelowPeak) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $kurangPeak = $hist['peak_qty'] - $stok;
                    $mat->exp_note = 'Stok di bawah puncak ' . $mat->exp_peak_label . ' (kurang ' . number_format($kurangPeak, 0, ',', '.') . ').';
                } elseif (($depletionStep !== null && $depletionStep <= 5) || $isBelowAnnual) {
                    $mat->exp_status_code = 'waspada';
                    $mat->exp_badge_class = 'bg-warning text-dark';
                    if ($depletionStep !== null && $depletionStep <= 5) {
                        $mat->exp_note = 'Cukup untuk puncak terdekat, tapi habis di ' . $mat->exp_depletion_label . '.';
                    } else {
                        $mat->exp_note = 'Aman melewati puncak, namun di bawah total 1 tahun (' . number_format($hist['total_12m'], 0, ',', '.') . ').';
                    }
                } else {
                    $mat->exp_status_code = 'aman';
                    $mat->exp_badge_class = 'bg-success';
                    $mat->exp_note = 'Mencukupi kebutuhan 1 tahun & lonjakan puncak.';
                }
            }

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
            'search',
            'categoryId',
            'statusFilter'
        ));
    }
}
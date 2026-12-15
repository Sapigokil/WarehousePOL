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
     * Menampilkan Halaman Analitik Ketahanan Stok Gudang (Tab Standar & Tab Experimental YoY 3-Line)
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

        // 3. Tarik Histori Pengeluaran Year-to-Year (Jan-Des Tahun Lalu & Jan-Des Tahun Ini)
        $now = Carbon::now();
        $thisYear = (int) $now->year;
        $lastYear = $thisYear - 1;
        $nextYear = $thisYear + 1;
        $currentMonth = (int) $now->month;

        $yoyRows = DB::table('out_details')
            ->join('out_sppms', 'out_details.out_sppm_id', '=', 'out_sppms.id')
            ->join('materials', 'out_details.material_id', '=', 'materials.id')
            ->where('out_sppms.status', 'completed')
            ->whereNotNull('materials.rate_usage')
            ->where('materials.rate_usage', '>', 0)
            ->whereIn(DB::raw('YEAR(out_sppms.sppm_date)'), [$lastYear, $thisYear])
            ->selectRaw('
                out_details.material_id,
                YEAR(out_sppms.sppm_date) as yr,
                MONTH(out_sppms.sppm_date) as mo,
                SUM(out_details.target_qty) as total_qty,
                COUNT(DISTINCT out_sppms.id) as sppm_count
            ')
            ->groupBy('out_details.material_id', DB::raw('YEAR(out_sppms.sppm_date)'), DB::raw('MONTH(out_sppms.sppm_date)'))
            ->get();

        // Susun peta data Januari (1) s/d Desember (12) untuk Tahun Lalu & Tahun Ini
        $yoyMap = [];
        foreach ($yoyRows as $row) {
            $matId = $row->material_id;
            $yr = (int) $row->yr;
            $mo = (int) $row->mo;
            $qty = (int) $row->total_qty;
            $txCount = (int) $row->sppm_count;

            if (!isset($yoyMap[$matId])) {
                $yoyMap[$matId] = [
                    'last_by_month' => array_fill(1, 12, 0),
                    'this_by_month' => array_fill(1, 12, 0),
                    'last_total'    => 0,
                    'this_total'    => 0,
                    'last_active'   => 0,
                    'this_active'   => 0,
                    'last_tx'       => 0,
                    'this_tx'       => 0,
                    'last_peak_qty' => 0,
                    'last_peak_mo'  => null,
                ];
            }

            if ($yr === $lastYear) {
                $yoyMap[$matId]['last_by_month'][$mo] = $qty;
                $yoyMap[$matId]['last_total'] += $qty;
                $yoyMap[$matId]['last_tx'] += $txCount;
                if ($qty > 0) {
                    $yoyMap[$matId]['last_active']++;
                    if ($qty > $yoyMap[$matId]['last_peak_qty']) {
                        $yoyMap[$matId]['last_peak_qty'] = $qty;
                        $yoyMap[$matId]['last_peak_mo'] = $mo;
                    }
                }
            } elseif ($yr === $thisYear) {
                $yoyMap[$matId]['this_by_month'][$mo] = $qty;
                $yoyMap[$matId]['this_total'] += $qty;
                $yoyMap[$matId]['this_tx'] += $txCount;
                if ($qty > 0) {
                    $yoyMap[$matId]['this_active']++;
                }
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
            // B. PERHITUNGAN TAB 2: EXPERIMENTAL (YEAR-TO-YEAR 3-LINE)
            // =================================================================
            $yoy = $yoyMap[$mat->id] ?? [
                'last_by_month' => array_fill(1, 12, 0),
                'this_by_month' => array_fill(1, 12, 0),
                'last_total'    => 0,
                'this_total'    => 0,
                'last_active'   => 0,
                'this_active'   => 0,
                'last_tx'       => 0,
                'this_tx'       => 0,
                'last_peak_qty' => 0,
                'last_peak_mo'  => null,
            ];

            $mat->exp_last_total = $yoy['last_total'];
            $mat->exp_this_total = $yoy['this_total'];
            $mat->exp_last_tx = $yoy['last_tx'];
            $mat->exp_this_tx = $yoy['this_tx'];
            $mat->exp_last_active = $yoy['last_active'];
            $mat->exp_peak_qty = $yoy['last_peak_qty'];
            $mat->exp_peak_label = $yoy['last_peak_mo']
                ? $this->getIndoMonthShort($yoy['last_peak_mo']) . ' ' . $lastYear
                : '-';

            // Klasifikasi Pola Distribusi Tahun Lalu
            if ($yoy['last_total'] <= 0) {
                $mat->exp_pattern = 'Tidak Ada Keluar (' . $lastYear . ')';
            } elseif ($yoy['last_active'] <= 2) {
                $mat->exp_pattern = 'Musiman / Insidental (' . $yoy['last_active'] . ' bln/' . $lastYear . ')';
            } elseif ($yoy['last_active'] <= 6) {
                $mat->exp_pattern = 'Periodik (' . $yoy['last_active'] . ' bln/' . $lastYear . ')';
            } else {
                $mat->exp_pattern = 'Rutin (' . $yoy['last_active'] . ' bln/' . $lastYear . ')';
            }

            // Susun 3 array grafik Jan-Des (index 0..11)
            // 1. Garis Merah: Tahun Lalu (Jan - Des penuh)
            $redSeries = array_values($yoy['last_by_month']);

            // 2. Garis Biru: Tahun Ini (Jan s/d bulan berjalan aktual, lalu proyeksi sisa tahun ini)
            $blueSeries = array_fill(0, 12, null);

            // 3. Garis Hijau: Tahun Depan (Jan - Des tahun depan jika stok masih bertahan melewati Des tahun ini)
            $greenSeries = array_fill(0, 12, null);

            $stopYear = null;        // 'this' atau 'next'
            $stopMonthIndex = null;  // 0..11 pada tahun tempat stok habis
            $depletionStep = null;
            $depletionDate = null;
            $shortageAtDepletion = 0;

            // Isi realisasi bulan-bulan sebelum bulan berjalan (Jan .. currentMonth - 1)
            for ($m = 1; $m < $currentMonth; $m++) {
                $blueSeries[$m - 1] = $yoy['this_by_month'][$m];
            }

            if ($stok <= 0) {
                // Stok sudah 0 sekarang: tampilkan realisasi bulan berjalan lalu STOP di Garis Biru
                $blueSeries[$currentMonth - 1] = $yoy['this_by_month'][$currentMonth];
                $stopYear = 'this';
                $stopMonthIndex = $currentMonth - 1;
                $depletionStep = 0;
                $depletionDate = $now->copy();
                $shortageAtDepletion = $yoy['last_peak_qty'] > 0 ? $yoy['last_peak_qty'] : $rate;

                $mat->exp_depletion_label = 'Habis Sekarang';
                $mat->exp_shortage_qty = $shortageAtDepletion;
                $mat->exp_status_code = 'kritis';
                $mat->exp_badge_class = 'bg-danger';
                $mat->exp_note = 'Stok gudang saat ini kosong (0).';
            } elseif ($yoy['last_total'] <= 0) {
                // Tidak ada histori keluar pada tahun lalu -> proyeksikan dengan rate_usage manual
                $simStock = $stok;

                // Simulasi Tahun Ini (Garis Biru)
                for ($m = $currentMonth; $m <= 12; $m++) {
                    $actualMo = ($m === $currentMonth) ? $yoy['this_by_month'][$m] : 0;
                    $remNeed = ($m === $currentMonth) ? max(0, $rate - $actualMo) : $rate;

                    if ($simStock <= $remNeed) {
                        $blueSeries[$m - 1] = $actualMo + $simStock;
                        $stopYear = 'this';
                        $stopMonthIndex = $m - 1;
                        $depletionStep = $m - $currentMonth;
                        $depletionDate = Carbon::create($thisYear, $m, 1);
                        $shortageAtDepletion = $remNeed - $simStock;
                        $simStock = 0;
                        break;
                    }

                    $blueSeries[$m - 1] = $actualMo + $remNeed;
                    $simStock -= $remNeed;
                }

                // Lanjut ke Tahun Depan (Garis Hijau) jika stok masih ada
                if ($stopYear === null && $simStock > 0) {
                    $monthsPassedThisYear = (12 - $currentMonth) + 1;
                    for ($m = 1; $m <= 12; $m++) {
                        if ($simStock <= $rate) {
                            $greenSeries[$m - 1] = $simStock;
                            $stopYear = 'next';
                            $stopMonthIndex = $m - 1;
                            $depletionStep = $monthsPassedThisYear + ($m - 1);
                            $depletionDate = Carbon::create($nextYear, $m, 1);
                            $shortageAtDepletion = $rate - $simStock;
                            $simStock = 0;
                            break;
                        }

                        $greenSeries[$m - 1] = $rate;
                        $simStock -= $rate;
                    }
                }

                $fallbackMonths = round($stok / $rate, 1);
                $mat->exp_shortage_qty = $shortageAtDepletion;

                if ($depletionDate !== null) {
                    $mat->exp_depletion_label = $this->getIndoMonthShort((int) $depletionDate->month) . ' ' . $depletionDate->year;
                } else {
                    $mat->exp_depletion_label = '> Des ' . $nextYear;
                }

                if ($fallbackMonths < 2) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $mat->exp_note = 'Nihil keluar di ' . $lastYear . '; acuan rate manual < 2 bulan.';
                } elseif ($fallbackMonths <= 5) {
                    $mat->exp_status_code = 'waspada';
                    $mat->exp_badge_class = 'bg-warning text-dark';
                    $mat->exp_note = 'Nihil keluar di ' . $lastYear . '; acuan rate manual 2-5 bulan.';
                } else {
                    $mat->exp_status_code = 'aman';
                    $mat->exp_badge_class = 'bg-success';
                    $mat->exp_note = 'Nihil keluar di ' . $lastYear . '; stok aman > 5 bulan dari rate manual.';
                }
            } else {
                // Simulasi Year-to-Year berbasis pola bulanan Tahun Lalu
                $simStock = $stok;

                // 1) Simulasi sisa Tahun Ini (Garis Biru: bulan berjalan s/d Desember)
                for ($m = $currentMonth; $m <= 12; $m++) {
                    $baselineDemand = $yoy['last_by_month'][$m];

                    if ($m === $currentMonth) {
                        $actualThisMo = $yoy['this_by_month'][$m];
                        $remDemand = max(0, $baselineDemand - $actualThisMo);

                        if ($remDemand > 0) {
                            if ($simStock <= $remDemand) {
                                $blueSeries[$m - 1] = $actualThisMo + $simStock;
                                $stopYear = 'this';
                                $stopMonthIndex = $m - 1;
                                $depletionStep = 0;
                                $depletionDate = Carbon::create($thisYear, $m, 1);
                                $shortageAtDepletion = $remDemand - $simStock;
                                $simStock = 0;
                                break;
                            }
                            $simStock -= $remDemand;
                            $blueSeries[$m - 1] = $actualThisMo + $remDemand;
                        } else {
                            $blueSeries[$m - 1] = $actualThisMo;
                        }
                    } else {
                        if ($baselineDemand > 0) {
                            if ($simStock <= $baselineDemand) {
                                $blueSeries[$m - 1] = $simStock;
                                $stopYear = 'this';
                                $stopMonthIndex = $m - 1;
                                $depletionStep = $m - $currentMonth;
                                $depletionDate = Carbon::create($thisYear, $m, 1);
                                $shortageAtDepletion = $baselineDemand - $simStock;
                                $simStock = 0;
                                break;
                            }
                            $simStock -= $baselineDemand;
                            $blueSeries[$m - 1] = $baselineDemand;
                        } else {
                            $blueSeries[$m - 1] = 0;
                        }
                    }
                }

                // 2) Simulasi Tahun Depan (Garis Hijau: Januari s/d Desember tahun depan) jika stok masih ada
                if ($stopYear === null && $simStock > 0) {
                    $monthsPassedThisYear = (12 - $currentMonth) + 1;
                    for ($m = 1; $m <= 12; $m++) {
                        $baselineDemand = $yoy['last_by_month'][$m];

                        if ($baselineDemand > 0) {
                            if ($simStock <= $baselineDemand) {
                                $greenSeries[$m - 1] = $simStock;
                                $stopYear = 'next';
                                $stopMonthIndex = $m - 1;
                                $depletionStep = $monthsPassedThisYear + ($m - 1);
                                $depletionDate = Carbon::create($nextYear, $m, 1);
                                $shortageAtDepletion = $baselineDemand - $simStock;
                                $simStock = 0;
                                break;
                            }
                            $simStock -= $baselineDemand;
                            $greenSeries[$m - 1] = $baselineDemand;
                        } else {
                            $greenSeries[$m - 1] = 0;
                        }
                    }
                }

                if ($depletionDate !== null) {
                    $mat->exp_depletion_label = $this->getIndoMonthShort((int) $depletionDate->month) . ' ' . $depletionDate->year;
                    $mat->exp_shortage_qty = $shortageAtDepletion;
                } else {
                    $mat->exp_depletion_label = '> Des ' . $nextYear;
                    $mat->exp_shortage_qty = 0;
                }

                // Evaluasi Gabungan: Simulasi Kalender YoY + Kecukupan Terhadap Peak & Total Tahun Lalu
                $isBelowPeak = ($yoy['last_peak_qty'] > 0 && $stok < $yoy['last_peak_qty']);
                $isBelowAnnual = ($stok < $yoy['last_total']);

                if ($depletionStep !== null && $depletionStep < 2) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $mat->exp_note = 'Akan habis pada ' . $mat->exp_depletion_label . ' (defisit ' . number_format($shortageAtDepletion, 0, ',', '.') . ').';
                } elseif ($isBelowPeak) {
                    $mat->exp_status_code = 'kritis';
                    $mat->exp_badge_class = 'bg-danger';
                    $kurangPeak = $yoy['last_peak_qty'] - $stok;
                    $mat->exp_note = 'Stok di bawah puncak ' . $mat->exp_peak_label . ' (kurang ' . number_format($kurangPeak, 0, ',', '.') . ').';
                } elseif (($depletionStep !== null && $depletionStep <= 5) || $isBelowAnnual) {
                    $mat->exp_status_code = 'waspada';
                    $mat->exp_badge_class = 'bg-warning text-dark';
                    if ($depletionStep !== null && $depletionStep <= 5) {
                        $mat->exp_note = 'Aman puncak terdekat, namun habis di ' . $mat->exp_depletion_label . '.';
                    } else {
                        $mat->exp_note = 'Melewati puncak, tetapi di bawah total ' . $lastYear . ' (' . number_format($yoy['last_total'], 0, ',', '.') . ').';
                    }
                } else {
                    $mat->exp_status_code = 'aman';
                    $mat->exp_badge_class = 'bg-success';
                    $mat->exp_note = 'Mencukupi kebutuhan 1 tahun & lonjakan puncak ' . $lastYear . '.';
                }
            }

            // Payload JSON untuk grafik kurva 3 garis tiap baris
            $mat->chart_payload = [
                'last_year_label' => 'Tahun Lalu (' . $lastYear . ')',
                'this_year_label' => 'Tahun Ini (' . $thisYear . ')',
                'next_year_label' => 'Tahun Depan (' . $nextYear . ')',
                'red_series'      => $redSeries,
                'blue_series'     => $blueSeries,
                'green_series'    => $greenSeries,
                'current_mo_idx'  => $currentMonth - 1,
                'stop_year'       => $stopYear,
                'stop_mo_idx'     => $stopMonthIndex,
                'satuan'          => $mat->satuan,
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
            'thisYear',
            'lastYear',
            'nextYear',
            'search',
            'categoryId',
            'statusFilter'
        ));
    }
}
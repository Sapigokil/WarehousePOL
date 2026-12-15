<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KetahananController extends Controller
{
    /**
     * Menampilkan Halaman Analitik Ketahanan Stok Gudang
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $categoryId = $request->input('category_id');
        $statusFilter = $request->input('status');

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

        // 3. Tarik Material yang memiliki rate_usage > 0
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
        $summary = [
            'total_item' => 0,
            'kritis'     => 0, // Stok habis atau < 2 bulan
            'waspada'    => 0, // 2 s/d 5 bulan
            'aman'       => 0, // > 5 bulan
        ];

        $ketahananMaterials = collect();

        foreach ($materialsQuery as $mat) {
            $in = $inTotals[$mat->id] ?? 0;
            $out = $outTotals[$mat->id] ?? 0;
            $stok = max(0, $in - $out);
            $rate = (int) $mat->rate_usage;

            $mat->current_stock = $stok;

            if ($stok <= 0) {
                $mat->months_left = 0;
                $mat->days_left = 0;
                $mat->status_code = 'kritis';
                $mat->status_label = 'STOK HABIS (SEGERA ORDER)';
                $mat->badge_class = 'bg-danger';
                $mat->estimasi_habis = now()->translatedFormat('d M Y');
            } else {
                $months = round($stok / $rate, 1);
                $days = (int) round(($stok / $rate) * 30);

                $mat->months_left = $months;
                $mat->days_left = $days;
                $mat->estimasi_habis = now()->addDays($days)->translatedFormat('d M Y');

                if ($months < 2) {
                    $mat->status_code = 'kritis';
                    $mat->status_label = 'KRITIS (< 2 BLN)';
                    $mat->badge_class = 'bg-danger';
                } elseif ($months <= 5) {
                    $mat->status_code = 'waspada';
                    $mat->status_label = 'WASPADA (2 - 5 BLN)';
                    $mat->badge_class = 'bg-warning text-dark';
                } else {
                    $mat->status_code = 'aman';
                    $mat->status_label = 'AMAN (> 5 BLN)';
                    $mat->badge_class = 'bg-success';
                }
            }

            // Rekomendasi kebutuhan order untuk ketahanan minimal 6 bulan ke depan
            $targetIdeal6Bulan = $rate * 6;
            $mat->rekomendasi_order = max(0, $targetIdeal6Bulan - $stok);

            // Hitung ke summary keseluruhan (sebelum filter status diterapkan)
            $summary['total_item']++;
            $summary[$mat->status_code]++;

            // Terapkan filter status jika dipilih user
            if ($statusFilter && $mat->status_code !== $statusFilter) {
                continue;
            }

            $ketahananMaterials->push($mat);
        }

        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();

        return view('reports.ketahanan.index', compact(
            'ketahananMaterials',
            'categories',
            'summary',
            'search',
            'categoryId',
            'statusFilter'
        ));
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\OutSppm;
use App\Models\OutDetail;
use App\Models\OutLog;
use App\Models\OutStock;
use App\Models\InStock;
use App\Models\InLog;
use App\Models\InSppm;
use App\Models\InDetail;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Destination;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OutboundController extends Controller
{
    /**
     * Fungsi Helper Privat untuk Mencatat Log Sistem
     */
    private function recordLog($action, $tableName, $recordId, $oldValues, $newValues)
    {
        SystemLog::create([
            'user_id'    => auth()->id(),
            'username'   => auth()->user()->name ?? 'Sistem',
            'action'     => strtoupper($action),
            'table_name' => strtoupper($tableName),
            'record_id'  => (string) $recordId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Menentukan pengali nomor seri berdasarkan satuan materiil (PASANG = 2 seri per 1 unit)
     */
    private function getSerialMultiplier(?Material $material): int
    {
        if (!$material || is_null($material->satuan)) {
            return 1;
        }

        return strtoupper(trim((string) $material->satuan)) === 'PASANG' ? 2 : 1;
    }

    /**
     * Fungsi Helper Privat untuk Kalkulasi Set Difference (Ledger)
     */
    private function subtractRanges($ranges, $subtract)
    {
        $result = [];
        foreach ($ranges as $r) {
            if ($subtract['end'] < $r['start'] || $subtract['start'] > $r['end']) {
                $result[] = $r;
            } else if ($subtract['start'] <= $r['start'] && $subtract['end'] >= $r['end']) {
                continue;
            } else if ($subtract['start'] > $r['start'] && $subtract['end'] < $r['end']) {
                $result[] = ['start' => $r['start'], 'end' => $subtract['start'] - 1];
                $result[] = ['start' => $subtract['end'] + 1, 'end' => $r['end']];
            } else if ($subtract['start'] <= $r['start'] && $subtract['end'] >= $r['start']) {
                $result[] = ['start' => $subtract['end'] + 1, 'end' => $r['end']];
            } else if ($subtract['start'] <= $r['end'] && $subtract['end'] >= $r['end']) {
                $result[] = ['start' => $r['start'], 'end' => $subtract['start'] - 1];
            }
        }
        return $result;
    }

    /**
     * Helper mencari in_stock_id yang cocok jika input dilakukan manual (tanpa klik wizard)
     */
    private function resolveInStockId(int $materialId, ?string $prefix, int $startNum, int $endNum): ?int
    {
        $query = InStock::where('material_id', $materialId)
            ->whereNotNull('serial_start')
            ->whereNotNull('serial_end')
            ->where('serial_start', '<=', $startNum)
            ->where('serial_end', '>=', $endNum)
            ->orderBy('id', 'asc');

        if ($prefix === null || $prefix === '') {
            $query->where(function ($q) {
                $q->whereNull('serial_prefix')->orWhere('serial_prefix', '');
            });
        } else {
            $query->where('serial_prefix', $prefix);
        }

        $matched = $query->first();
        return $matched ? (int) $matched->id : null;
    }

    /**
     * Fungsi Helper Privat untuk Mendapatkan Antrean Stok Tersedia (Untuk Wizard Frontend)
     * Mendukung percabangan allow_double_serial (Jalur A: per prefix, Jalur B: per in_stock_id / batch SPPM)
     */
    private function calculateMaterialStock($mat)
    {
        // 1. HITUNG SISA STOK MURNI BERDASARKAN DOKUMEN (SAMA SEPERTI DI STOCK INDEX)
        $totalInDetail = InDetail::where('material_id', $mat->id)->sum('target_qty');

        // Hanya hitung dokumen SPPM Outbound yang sudah 'completed'
        $totalOutDetail = OutDetail::where('material_id', $mat->id)
            ->whereHas('outSppm', function ($q) {
                $q->where('status', 'completed');
            })->sum('target_qty');

        // Ini adalah nilai baku/absolut yang akan muncul sebagai total ketersediaan di form
        $mat->current_stock = $totalInDetail - $totalOutDetail;
        $fifoQueue = [];
        $multiplier = $this->getSerialMultiplier($mat);
        $allowDoubleSerial = (int) ($mat->allow_double_serial ?? 0) === 1;

        // 2. JIKA ADA STOK, DAN BARANG MENGGUNAKAN SERI, KITA RENDER WIZARD-NYA DARI STOK FISIK
        if ($mat->current_stock > 0) {
            if ($mat->pakai_seri == 1) {
                // Tarik data seri masuk (fisik)
                $inStocks = InStock::where('material_id', $mat->id)->orderBy('id', 'asc')->get();

                // Map metadata SPPM Masuk & Harga Satuan dari InLog, InSppm, dan InDetail
                $logIds = $inStocks->pluck('in_log_id')->filter()->unique();
                $logsMap = InLog::whereIn('id', $logIds)->get()->keyBy('id');

                $sppmIds = $logsMap->pluck('in_sppm_id')->filter()->unique();
                $sppmsMap = InSppm::whereIn('id', $sppmIds)->get()->keyBy('id');

                $detailsMap = InDetail::where('material_id', $mat->id)
                    ->whereIn('in_sppm_id', $sppmIds)
                    ->get()
                    ->keyBy('in_sppm_id');

                // Tarik data seri keluar (fisik) dari SPPM yang completed
                $outStocks = OutStock::where('material_id', $mat->id)
                    ->whereHas('outLog.outSppm', function ($q) {
                        $q->where('status', 'completed');
                    })->get();

                $normalizePrefix = function ($val) {
                    if (is_null($val)) return null;
                    $trimmed = strtoupper(trim((string) $val));
                    return $trimmed !== '' ? $trimmed : null;
                };

                $getBatchMeta = function ($in) use ($logsMap, $sppmsMap, $detailsMap) {
                    $log = $logsMap->get($in->in_log_id);
                    $sppm = $log ? $sppmsMap->get($log->in_sppm_id) : null;
                    $detail = $sppm ? $detailsMap->get($sppm->id) : null;

                    $sppmNo = $sppm ? $sppm->sppm_no : 'SPPM Masuk #' . ($log->in_sppm_id ?? $in->id);
                    $rawDate = $sppm?->sppm_date ?? $log?->receive_date;
                    $sppmDate = $rawDate ? \Carbon\Carbon::parse($rawDate)->format('d/m/Y') : '-';
                    $sppmDateSort = $rawDate ? \Carbon\Carbon::parse($rawDate)->format('Y-m-d') : '9999-12-31';
                    $batchNumber = $log ? (int) $log->batch_number : 1;
                    $hargaSatuan = $detail && (float) $detail->harga_satuan > 0
                        ? (float) $detail->harga_satuan
                        : (float) ($in->harga_satuan ?? 0);

                    return [
                        'sppm_no'        => $sppmNo,
                        'sppm_date'      => $sppmDate,
                        'sppm_date_sort' => $sppmDateSort,
                        'batch_number'   => $batchNumber,
                        'harga_satuan'   => $hargaSatuan,
                    ];
                };

                if ($allowDoubleSerial) {
                    // ==============================================================
                    // JALUR B (allow_double_serial = 1):
                    // Kalkulasi sisa seri dikunci per masing-masing in_stock_id
                    // ==============================================================
                    foreach ($inStocks as $in) {
                        if (is_null($in->serial_start) || is_null($in->serial_end)) continue;

                        $availRanges = [['start' => (int) $in->serial_start, 'end' => (int) $in->serial_end]];
                        $prefix = $normalizePrefix($in->serial_prefix);

                        $outForThisStock = $outStocks->filter(function ($o) use ($in) {
                            return !is_null($o->in_stock_id) && (int) $o->in_stock_id === (int) $in->id;
                        });

                        foreach ($outForThisStock as $out) {
                            if (is_null($out->seri_awal) || is_null($out->seri_akhir)) continue;
                            $availRanges = $this->subtractRanges($availRanges, [
                                'start' => (int) $out->seri_awal,
                                'end'   => (int) $out->seri_akhir,
                            ]);
                        }

                        $meta = $getBatchMeta($in);

                        foreach ($availRanges as $r) {
                            if ($r['start'] <= $r['end']) {
                                $serialCount = $r['end'] - $r['start'] + 1;
                                $unitQty = intdiv($serialCount, $multiplier);
                                if ($unitQty > 0) {
                                    $fifoQueue[] = [
                                        'id'             => $in->id,
                                        'in_stock_id'    => $in->id,
                                        'qty'            => $unitQty,
                                        'price'          => $meta['harga_satuan'],
                                        'harga_satuan'   => $meta['harga_satuan'],
                                        'prefix'         => $prefix,
                                        'seri_awal'      => $r['start'],
                                        'seri_akhir'     => $r['end'],
                                        'sppm_no'        => $meta['sppm_no'],
                                        'sppm_date'      => $meta['sppm_date'],
                                        'sppm_date_sort' => $meta['sppm_date_sort'],
                                        'batch_number'   => $meta['batch_number'],
                                    ];
                                }
                            }
                        }
                    }
                } else {
                    // ==============================================================
                    // JALUR A (allow_double_serial = 0):
                    // Pengelompokan berdasarkan prefix (logika eksisting)
                    // ==============================================================
                    $prefixes = $inStocks->pluck('serial_prefix')->map($normalizePrefix)
                                ->merge($outStocks->pluck('prefix')->map($normalizePrefix))
                                ->unique();

                    foreach ($prefixes as $prefix) {
                        $inForPrefix = $inStocks->filter(function ($i) use ($prefix, $normalizePrefix) {
                            return $normalizePrefix($i->serial_prefix) === $prefix;
                        });

                        $outForPrefix = $outStocks->filter(function ($o) use ($prefix, $normalizePrefix) {
                            return $normalizePrefix($o->prefix) === $prefix;
                        })->map(function ($o) {
                            return ['start' => (int) $o->seri_awal, 'end' => (int) $o->seri_akhir];
                        })->toArray();

                        foreach ($inForPrefix as $in) {
                            if (is_null($in->serial_start) || is_null($in->serial_end)) continue;

                            $availRanges = [['start' => (int) $in->serial_start, 'end' => (int) $in->serial_end]];

                            foreach ($outForPrefix as $out) {
                                if (is_null($out['start']) || is_null($out['end'])) continue;
                                $availRanges = $this->subtractRanges($availRanges, $out);
                            }

                            $meta = $getBatchMeta($in);

                            foreach ($availRanges as $r) {
                                if ($r['start'] <= $r['end']) {
                                    $serialCount = $r['end'] - $r['start'] + 1;
                                    $unitQty = intdiv($serialCount, $multiplier);
                                    if ($unitQty > 0) {
                                        $fifoQueue[] = [
                                            'id'             => $in->id,
                                            'in_stock_id'    => $in->id,
                                            'qty'            => $unitQty,
                                            'price'          => $meta['harga_satuan'],
                                            'harga_satuan'   => $meta['harga_satuan'],
                                            'prefix'         => $prefix,
                                            'seri_awal'      => $r['start'],
                                            'seri_akhir'     => $r['end'],
                                            'sppm_no'        => $meta['sppm_no'],
                                            'sppm_date'      => $meta['sppm_date'],
                                            'sppm_date_sort' => $meta['sppm_date_sort'],
                                            'batch_number'   => $meta['batch_number'],
                                        ];
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                // Untuk barang non-seri (Curah), langsung berikan slot sesuai $current_stock
                $fifoQueue[] = [
                    'id'             => 1,
                    'in_stock_id'    => null,
                    'qty'            => $mat->current_stock,
                    'price'          => 0,
                    'harga_satuan'   => 0,
                    'prefix'         => null,
                    'seri_awal'      => null,
                    'seri_akhir'     => null,
                    'sppm_no'        => null,
                    'sppm_date'      => null,
                    'sppm_date_sort' => '9999-12-31',
                    'batch_number'   => 1,
                ];
            }
        }

        // Urutkan FIFO:
        // - Jika allow_double_serial aktif: urutkan berdasarkan Tanggal SPPM Masuk terlama, lalu ID batch masuk, lalu seri terkecil
        // - Jika reguler: urutkan berdasarkan Code (Prefix) dan Seri Terkecil
        usort($fifoQueue, function ($a, $b) use ($allowDoubleSerial) {
            if ($allowDoubleSerial) {
                $dateA = $a['sppm_date_sort'] ?? '9999-12-31';
                $dateB = $b['sppm_date_sort'] ?? '9999-12-31';
                if ($dateA !== $dateB) {
                    return strcmp($dateA, $dateB);
                }

                if ($a['id'] !== $b['id']) {
                    return $a['id'] <=> $b['id'];
                }
            }

            $codeA = strtoupper(trim((string) ($a['prefix'] ?? '')));
            $codeB = strtoupper(trim((string) ($b['prefix'] ?? '')));

            $hasCodeA = ($codeA !== '');
            $hasCodeB = ($codeB !== '');

            if ($hasCodeA !== $hasCodeB) {
                return $hasCodeA ? -1 : 1;
            }

            if ($hasCodeA && $hasCodeB && $codeA !== $codeB) {
                return strnatcasecmp($codeA, $codeB);
            }

            $seriA = $a['seri_awal'] ?? PHP_INT_MAX;
            $seriB = $b['seri_awal'] ?? PHP_INT_MAX;

            if ($seriA !== $seriB) {
                return $seriA <=> $seriB;
            }

            return $a['id'] <=> $b['id'];
        });

        $mat->fifo_queue = $fifoQueue;

        if ($mat->pakai_seri == 1 && count($fifoQueue) > 0) {
            $mat->next_prefix = $fifoQueue[0]['prefix'];
            $mat->next_seri = $fifoQueue[0]['seri_awal'];
        } else {
            $mat->next_prefix = null;
            $mat->next_seri = null;
        }
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $limit = $request->input('limit', 10);

        $categoryId = $request->input('category_id');
        $destinationId = $request->input('destination_id');
        $yearFilter = $request->input('year', date('Y'));

        $sortBy = $request->input('sort_by', 'sppm_no');
        $sortDir = $request->input('sort_dir', 'desc');

        $allowedSortColumns = ['sppm_no', 'sppm_date', 'created_at', 'destination_name'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'sppm_no';
        }

        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $modelTable = (new OutSppm)->getTable();
        $query = OutSppm::with(['destination', 'details.material.category', 'logs.outStocks', 'updater'])
                    ->select($modelTable . '.*');

        if ($search) {
            $query->where(function ($q) use ($search, $modelTable) {
                $q->where($modelTable . '.sppm_no', 'like', "%{$search}%")
                ->orWhereHas('destination', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($categoryId) {
            $query->whereHas('details.material', function ($q) use ($categoryId) {
                $q->where('material_category_id', $categoryId);
            });
        }

        if ($destinationId) {
            $query->where($modelTable . '.destination_id', $destinationId);
        }

        if ($yearFilter) {
            $query->whereYear($modelTable . '.sppm_date', $yearFilter);
        }

        if ($sortBy === 'destination_name') {
            $query->leftJoin('destinations', $modelTable . '.destination_id', '=', 'destinations.id')
                ->orderBy('destinations.name', $sortDir);
        } elseif ($sortBy === 'sppm_no') {
            $query->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(" . $modelTable . ".sppm_no, '/', 2), '/', -1) AS UNSIGNED) $sortDir");
        } else {
            $query->orderBy($modelTable . '.' . $sortBy, $sortDir);
        }

        $outbounds = $query->paginate($limit)->withQueryString();

        $outbounds->getCollection()->transform(function ($sppm) {
            $firstValidDetail = $sppm->details->first(function ($detail) {
                return (int) $detail->target_qty > 0;
            });

            $sppm->main_category = $firstValidDetail?->material?->category?->name ?? '-';
            $sppm->main_qty = $firstValidDetail ? $firstValidDetail->target_qty : 0;
            $sppm->main_satuan = $firstValidDetail?->material?->satuan ?? '';
            return $sppm;
        });

        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();
        $destinations = Destination::orderBy('nomor_urut', 'asc')->get();

        $years = OutSppm::selectRaw('YEAR(sppm_date) as year')
                    ->distinct()
                    ->orderBy('year', 'desc')
                    ->pluck('year');

        $currentYear = (int) date('Y');
        if (!$years->contains($currentYear)) {
            $years->prepend($currentYear);
        }

        return view('outbound.index', compact('outbounds', 'search', 'limit', 'categories', 'destinations', 'sortBy', 'sortDir', 'categoryId', 'destinationId', 'years', 'yearFilter'));
    }

    public function create()
    {
        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();
        $destinations = Destination::orderBy('nomor_urut', 'asc')->get();

        $currentYear = date('Y');
        $currentMonth = date('n');

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        $romanMonth = $romanMonths[$currentMonth];

        $latestSppm = OutSppm::where('sppm_no', 'like', "SPPM/%/%/{$currentYear}/DITLANTAS")
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;

        if ($latestSppm) {
            $parts = explode('/', $latestSppm->sppm_no);
            if (isset($parts[1]) && is_numeric($parts[1])) {
                $nextNumber = (int) $parts[1] + 1;
            }
        }

        $generatedSppm = "SPPM/{$nextNumber}/{$romanMonth}/{$currentYear}/DITLANTAS";
        $isLocked = false;

        return view('outbound.form', compact('categories', 'destinations', 'generatedSppm', 'isLocked'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'sppm_no'             => 'required|string|unique:out_sppms,sppm_no',
            'sppm_date'           => 'required|date',
            'destination_id'      => 'required|exists:destinations,id',
            'action_type'         => 'required|in:draft,final',
            'items'               => 'required|array',
            'items.*.material_id' => 'required|exists:materials,id',
            'items.*.target_qty'  => 'nullable|numeric|min:0',
        ]);

        $allowMinusStock = \App\Models\Setting::where('key', 'allow_minus_stock')->value('value') == '1';

        DB::beginTransaction();
        try {
            $action = $request->input('action_type');
            $destination = Destination::find($request->destination_id);

            $sppm = OutSppm::create([
                'sppm_no'        => $request->sppm_no,
                'sppm_date'      => $request->sppm_date,
                'destination_id' => $request->destination_id,
                'keterangan'     => $request->keterangan,
                'nama_bamat'     => $destination->nama ?? null,
                'pangkat'        => $destination->pangkat_nrp ?? null,
                'jabatan'        => $destination->jabatan ?? null,
                'status'         => $action === 'final' ? 'completed' : 'pending',
                'created_by'     => Auth::id(),
                'updated_by'     => Auth::id(),
            ]);

            $log = null;
            if ($action === 'final') {
                $log = OutLog::create([
                    'out_sppm_id'  => $sppm->id,
                    'batch_number' => 1,
                    'tgl_keluar'   => $request->sppm_date,
                    'keterangan'   => 'Realisasi keluar manual.',
                ]);
            }

            $hasItems = false;

            foreach ($request->items as $item) {
                $qty = (int) ($item['target_qty'] ?? 0);
                if ($qty <= 0) continue;

                $hasItems = true;
                $material = Material::find($item['material_id']);
                $serialMultiplier = $this->getSerialMultiplier($material);

                $seriesList = [];
                $isSerialized = false;

                if ($material->pakai_seri == 1 && !empty($item['serials'])) {
                    $isSerialized = true;
                    $totalUnitFromSeri = 0;

                    foreach ($item['serials'] as $idxSeri => $seriReq) {
                        $pfx = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $seriReq['prefix'] ?? ''));
                        $sAw = preg_replace('/[^0-9]/', '', $seriReq['start'] ?? '');
                        $sAk = preg_replace('/[^0-9]/', '', $seriReq['end'] ?? '');
                        $inStockId = !empty($seriReq['in_stock_id']) ? (int) $seriReq['in_stock_id'] : null;

                        if ($sAw !== '' && $sAk !== '') {
                            $startNum = (int) $sAw;
                            $endNum = (int) $sAk;

                            if ($endNum < $startNum) {
                                throw new \Exception("GAGAL! Nomor seri Akhir ({$sAk}) tidak boleh lebih kecil dari Awal ({$sAw}) pada materiil [{$material->name}].");
                            }

                            $serialCount = ($endNum - $startNum) + 1;

                            if ($serialMultiplier > 1 && ($serialCount % $serialMultiplier !== 0)) {
                                throw new \Exception("GAGAL! Rentang seri ke-" . ($idxSeri + 1) . " ({$sAw} - {$sAk}) pada materiil [{$material->name}] bersatuan PASANG harus berjumlah genap ({$serialMultiplier} nomor seri per 1 pasang), saat ini berjumlah " . number_format($serialCount, 0, ',', '.') . " seri.");
                            }

                            $normalizedPfx = $pfx !== '' ? $pfx : null;
                            if (is_null($inStockId)) {
                                $inStockId = $this->resolveInStockId($material->id, $normalizedPfx, $startNum, $endNum);
                            }

                            $sqty = intdiv($serialCount, $serialMultiplier);
                            $seriesList[] = [
                                'in_stock_id' => $inStockId,
                                'prefix'      => $normalizedPfx,
                                'awal'        => $startNum,
                                'akhir'       => $endNum,
                                'qty'         => $sqty,
                            ];
                            $totalUnitFromSeri += $sqty;
                        }
                    }

                    if ($totalUnitFromSeri > 0) {
                        $qty = $totalUnitFromSeri;
                    }
                }

                $hargaSatuan = $item['harga_satuan'] ?? 0;
                $hargaTotal = $qty * $hargaSatuan;

                OutDetail::create([
                    'out_sppm_id'  => $sppm->id,
                    'material_id'  => $material->id,
                    'target_qty'   => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'harga_total'  => $hargaTotal,
                ]);

                if ($action === 'final') {
                    $inQty = InStock::where('material_id', $material->id)->sum('qty_received');
                    $outQty = OutStock::where('material_id', $material->id)->sum('qty_keluar');
                    $availableStock = $inQty - $outQty;

                    if (!$allowMinusStock && $qty > $availableStock) {
                        throw new \Exception("GAGAL DISIMPAN: Jumlah keluar [{$material->name}] adalah {$qty}, sedangkan stok tersedia hanya {$availableStock}. Mode Transaksi Stok Minus Dinonaktifkan.");
                    }

                    if ($isSerialized && !empty($seriesList)) {
                        foreach ($seriesList as $seri) {
                            OutStock::create([
                                'out_log_id'  => $log->id,
                                'in_stock_id' => $seri['in_stock_id'],
                                'material_id' => $material->id,
                                'qty_keluar'  => $seri['qty'],
                                'prefix'      => $seri['prefix'],
                                'seri_awal'   => $seri['awal'],
                                'seri_akhir'  => $seri['akhir'],
                            ]);
                        }
                    } else {
                        OutStock::create([
                            'out_log_id'  => $log->id,
                            'in_stock_id' => null,
                            'material_id' => $material->id,
                            'qty_keluar'  => $qty,
                            'prefix'      => null,
                            'seri_awal'   => null,
                            'seri_akhir'  => null,
                        ]);
                    }
                }
            }

            if (!$hasItems) {
                throw new \Exception("SPPM harus memiliki minimal satu barang dengan target jumlah keluar lebih dari 0.");
            }

            if (method_exists($this, 'recordLog')) {
                $this->recordLog('CREATED', 'DOKUMEN SPPM KELUAR', $sppm->id, null, [
                    'Nomor SPPM' => $sppm->sppm_no,
                    'Tanggal'    => $sppm->sppm_date,
                    'Tujuan'     => $destination->name ?? 'Unknown',
                    'Status'     => $sppm->status
                ]);
            }

            DB::commit();
            $msg = $action === 'final' ? 'Dokumen berhasil disimpan dan dibukukan ke Ledger.' : 'Dokumen berhasil disimpan sebagai DRAFT.';
            return redirect()->route('outbounds.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors($e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'sppm_no'             => 'required|string|unique:out_sppms,sppm_no,' . $id,
            'sppm_date'           => 'required|date',
            'destination_id'      => 'required|exists:destinations,id',
            'action_type'         => 'required|in:draft,final',
            'items'               => 'required|array',
            'items.*.material_id' => 'required|exists:materials,id',
            'items.*.target_qty'  => 'nullable|numeric|min:0',
        ]);

        $sppm = OutSppm::with('details.material', 'logs.outStocks')->findOrFail($id);

        $allowMinusStock = \App\Models\Setting::where('key', 'allow_minus_stock')->value('value') == '1';
        $destination = Destination::find($request->destination_id);

        $oldDetails = $sppm->details->keyBy('material_id');
        $oldChanges = [];
        $newChanges = [];

        if ($sppm->sppm_no != $request->sppm_no) {
            $oldChanges['Nomor SPPM'] = $sppm->sppm_no;
            $newChanges['Nomor SPPM'] = $request->sppm_no;
        }
        if ($sppm->sppm_date != $request->sppm_date) {
            $oldChanges['Tanggal SPPM'] = $sppm->sppm_date;
            $newChanges['Tanggal SPPM'] = $request->sppm_date;
        }
        if ($sppm->destination_id != $request->destination_id) {
            $oldChanges['Tujuan'] = Destination::find($sppm->destination_id)->name ?? '-';
            $newChanges['Tujuan'] = $destination->name ?? '-';
        }

        foreach ($request->items as $item) {
            if (array_key_exists('target_qty', $item)) {
                $matId = $item['material_id'];
                $newQty = (int) ($item['target_qty'] ?? 0);
                $oldDetail = $oldDetails->get($matId);

                $matName = $oldDetail ? $oldDetail->material->name : (Material::find($matId)->name ?? 'Barang');
                $oldQty = $oldDetail ? (int) $oldDetail->target_qty : 0;

                if ($oldQty !== $newQty) {
                    $oldChanges["Jml " . strtoupper($matName)] = $oldQty;
                    $newChanges["Jml " . strtoupper($matName)] = $newQty;
                }
            }
        }

        DB::beginTransaction();
        try {
            $action = $request->input('action_type');

            $sppm->update([
                'sppm_no'        => $request->sppm_no,
                'sppm_date'      => $request->sppm_date,
                'destination_id' => $request->destination_id,
                'keterangan'     => $request->keterangan,
                'nama_bamat'     => $destination->nama ?? null,
                'pangkat'        => $destination->pangkat_nrp ?? null,
                'jabatan'        => $destination->jabatan ?? null,
                'status'         => $action === 'final' ? 'completed' : 'pending',
                'updated_by'     => Auth::id(),
            ]);

            // 1. Bersihkan Detail Lama (Dokumen)
            $sppm->details()->delete();

            // 2. BEBASKAN STOK LAMA (Clear OutStock) agar tidak bentrok saat validasi ulang ketersediaan
            foreach ($sppm->logs as $existingLog) {
                $existingLog->outStocks()->delete();
            }

            // 3. Atur Induk Log
            $log = $sppm->logs()->first();
            if ($action === 'final') {
                if (!$log) {
                    $log = OutLog::create([
                        'out_sppm_id'  => $sppm->id,
                        'batch_number' => 1,
                        'tgl_keluar'   => $request->sppm_date,
                        'keterangan'   => 'Realisasi keluar otomatis (Pembaruan).',
                    ]);
                } else {
                    $log->update(['tgl_keluar' => $request->sppm_date]);
                }
            } else {
                if ($log) {
                    $log->delete();
                    $log = null;
                }
            }

            $hasItems = false;

            foreach ($request->items as $item) {
                $qty = (int) ($item['target_qty'] ?? 0);
                if ($qty <= 0) continue;

                $hasItems = true;
                $material = Material::find($item['material_id']);
                $serialMultiplier = $this->getSerialMultiplier($material);

                $seriesList = [];
                $isSerialized = false;

                if ($material->pakai_seri == 1 && !empty($item['serials'])) {
                    $isSerialized = true;
                    $totalUnitFromSeri = 0;

                    foreach ($item['serials'] as $idxSeri => $seriReq) {
                        $pfx = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $seriReq['prefix'] ?? ''));
                        $sAw = preg_replace('/[^0-9]/', '', $seriReq['start'] ?? '');
                        $sAk = preg_replace('/[^0-9]/', '', $seriReq['end'] ?? '');
                        $inStockId = !empty($seriReq['in_stock_id']) ? (int) $seriReq['in_stock_id'] : null;

                        if ($sAw !== '' && $sAk !== '') {
                            $startNum = (int) $sAw;
                            $endNum = (int) $sAk;

                            if ($endNum < $startNum) {
                                throw new \Exception("GAGAL! Nomor seri Akhir ({$sAk}) tidak boleh lebih kecil dari Awal ({$sAw}) pada materiil [{$material->name}].");
                            }

                            $serialCount = ($endNum - $startNum) + 1;

                            if ($serialMultiplier > 1 && ($serialCount % $serialMultiplier !== 0)) {
                                throw new \Exception("GAGAL! Rentang seri ke-" . ($idxSeri + 1) . " ({$sAw} - {$sAk}) pada materiil [{$material->name}] bersatuan PASANG harus berjumlah genap ({$serialMultiplier} nomor seri per 1 pasang), saat ini berjumlah " . number_format($serialCount, 0, ',', '.') . " seri.");
                            }

                            $normalizedPfx = $pfx !== '' ? $pfx : null;
                            if (is_null($inStockId)) {
                                $inStockId = $this->resolveInStockId($material->id, $normalizedPfx, $startNum, $endNum);
                            }

                            $sqty = intdiv($serialCount, $serialMultiplier);
                            $seriesList[] = [
                                'in_stock_id' => $inStockId,
                                'prefix'      => $normalizedPfx,
                                'awal'        => $startNum,
                                'akhir'       => $endNum,
                                'qty'         => $sqty,
                            ];
                            $totalUnitFromSeri += $sqty;
                        }
                    }

                    if ($totalUnitFromSeri > 0) {
                        $qty = $totalUnitFromSeri;
                    }
                }

                $hargaSatuan = $item['harga_satuan'] ?? 0;
                $hargaTotal = $qty * $hargaSatuan;

                OutDetail::create([
                    'out_sppm_id'  => $sppm->id,
                    'material_id'  => $material->id,
                    'target_qty'   => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'harga_total'  => $hargaTotal,
                ]);

                if ($action === 'final') {
                    // Karena stok lama sudah dihapus di atas, $outQty saat ini murni sisa stok yang benar-benar ada
                    $inQty = InStock::where('material_id', $material->id)->sum('qty_received');
                    $outQty = OutStock::where('material_id', $material->id)->sum('qty_keluar');
                    $availableStock = $inQty - $outQty;

                    if (!$allowMinusStock && $qty > $availableStock) {
                        throw new \Exception("GAGAL DISIMPAN: Jumlah keluar [{$material->name}] adalah {$qty}, sedangkan sisa stok tersedia hanya {$availableStock}.");
                    }

                    if ($isSerialized && !empty($seriesList)) {
                        foreach ($seriesList as $seri) {
                            OutStock::create([
                                'out_log_id'  => $log->id,
                                'in_stock_id' => $seri['in_stock_id'],
                                'material_id' => $material->id,
                                'qty_keluar'  => $seri['qty'],
                                'prefix'      => $seri['prefix'],
                                'seri_awal'   => $seri['awal'],
                                'seri_akhir'  => $seri['akhir'],
                            ]);
                        }
                    } else {
                        OutStock::create([
                            'out_log_id'  => $log->id,
                            'in_stock_id' => null,
                            'material_id' => $material->id,
                            'qty_keluar'  => $qty,
                            'prefix'      => null,
                            'seri_awal'   => null,
                            'seri_akhir'  => null,
                        ]);
                    }
                }
            }

            if (!$hasItems) {
                throw new \Exception("SPPM harus memiliki minimal satu barang dengan target jumlah keluar lebih dari 0.");
            }

            if (empty($oldChanges) && empty($newChanges) && $action === 'final') {
                $newChanges['Status'] = 'Di-Finalisasi atau diperbarui, tercatat di Ledger.';
            }

            if (method_exists($this, 'recordLog') && (!empty($oldChanges) || !empty($newChanges))) {
                $this->recordLog('UPDATED', 'DOKUMEN SPPM KELUAR', $sppm->id, $oldChanges, $newChanges);
            }

            DB::commit();
            $msg = $action === 'final' ? 'Dokumen & Stok berhasil diperbarui di Ledger.' : 'DRAFT berhasil diperbarui.';
            return redirect()->route('outbounds.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors($e->getMessage());
        }
    }

    public function edit($id)
    {
        $outbound = OutSppm::with(['details.material', 'logs.outStocks'])->findOrFail($id);

        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();
        $destinations = Destination::orderBy('nomor_urut', 'asc')->get();

        $firstDetail = $outbound->details->first();
        $selectedCategoryId = $firstDetail ? $firstDetail->material->material_category_id : null;

        $isReadonly = false;

        return view('outbound.form', compact('categories', 'destinations', 'outbound', 'selectedCategoryId', 'isReadonly'));
    }

    public function show($id)
    {
        $outbound = OutSppm::with(['destination', 'details.material', 'logs.outStocks', 'updater'])->findOrFail($id);

        return view('outbound.show', compact('outbound'));
    }

    public function destroy($id)
    {
        $sppm = OutSppm::with('logs.outStocks')->findOrFail($id);

        $deletedSppmNo = $sppm->sppm_no;
        $deletedSppmDate = $sppm->sppm_date;

        DB::beginTransaction();
        try {
            foreach ($sppm->logs as $log) {
                $log->outStocks()->delete();
                $log->delete();
            }

            if (method_exists($this, 'recordLog')) {
                $this->recordLog('DELETED', 'DOKUMEN SPPM KELUAR', $sppm->id, [
                    'Nomor SPPM Dihapus' => $deletedSppmNo,
                    'Tanggal SPPM'       => $deletedSppmDate
                ], null);
            }

            $sppm->details()->delete();
            $sppm->delete();

            DB::commit();
            return redirect()->route('outbounds.index')->with('success', 'Dokumen Keluar berhasil dihapus dan stok dikembalikan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors('Gagal membatalkan transaksi: ' . $e->getMessage());
        }
    }

    public function massDestroy(Request $request)
    {
        $ids = $request->input('ids');

        if (empty($ids) || !is_array($ids)) {
            return redirect()->back()->with('error', 'Tidak ada data SPPM yang dipilih untuk dihapus.');
        }

        DB::beginTransaction();
        try {
            $deletedCount = 0;
            $deletedDocs = [];

            foreach ($ids as $id) {
                $sppm = OutSppm::with('logs.outStocks')->find($id);
                if (!$sppm) continue;

                $deletedSppmNo = $sppm->sppm_no;
                $deletedDocs[] = $deletedSppmNo;

                foreach ($sppm->logs as $log) {
                    $log->outStocks()->delete();
                    $log->delete();
                }

                if (method_exists($this, 'recordLog')) {
                    $this->recordLog('DELETED_MASS', 'DOKUMEN SPPM KELUAR', $sppm->id, [
                        'Nomor SPPM Dihapus' => $deletedSppmNo,
                    ], null);
                }

                $sppm->details()->delete();
                $sppm->delete();
                $deletedCount++;
            }

            DB::commit();
            return redirect()->route('outbounds.index')->with('success', "Sebanyak $deletedCount Dokumen SPPM Keluar berhasil dihapus massal.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors('Gagal melakukan penghapusan massal: ' . $e->getMessage());
        }
    }

    public function getMaterialsByCategory($category_id)
    {
        $materials = Material::with(['children' => function ($q) {
            $q->orderBy('nomor_urut', 'asc');
        }])
        ->where('material_category_id', $category_id)
        ->whereNull('parent_id')
        ->orderBy('nomor_urut', 'asc')
        ->get();

        $materials->each(function ($mat) {
            $this->calculateMaterialStock($mat);

            if ($mat->children) {
                $mat->children->each(function ($child) {
                    $this->calculateMaterialStock($child);
                });
            }
        });

        return response()->json($materials);
    }

    public function print($id)
    {
        $sppm = OutSppm::with([
            'destination',
            'details.material',
            'logs.outStocks',
            'creator'
        ])->findOrFail($id);

        if ($sppm->status !== 'completed') {
            abort(403, 'Hanya dokumen yang sudah berstatus FINAL yang dapat dicetak.');
        }

        if (method_exists($this, 'recordLog')) {
            $this->recordLog('PRINT', 'DOKUMEN SPPM KELUAR', $sppm->id, null, [
                'Aksi'       => 'Mencetak dokumen fisik SPPM',
                'Nomor SPPM' => $sppm->sppm_no
            ]);
        }

        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        $signatory = [
            'name'     => $settings['signatory_name'] ?? 'NAMA DIREKTUR',
            'nrp'      => $settings['signatory_nrp'] ?? 'NRP. 00000000',
            'position' => $settings['signatory_position'] ?? 'JABATAN',
        ];

        return view('outbound.print', compact('sppm', 'signatory'));
    }

    public function fixOldDataOutbound()
    {
        if (!auth()->user()->can('Setting Menu')) {
            abort(403, 'Anda tidak memiliki otorisasi untuk mengeksekusi script ini.');
        }

        DB::beginTransaction();
        try {
            $sppms = OutSppm::with('details.material')->get();
            $insertedCount = 0;

            foreach ($sppms as $sppm) {
                $firstDetail = $sppm->details->first();

                if ($firstDetail && $firstDetail->material) {
                    $categoryId = $firstDetail->material->material_category_id;
                    $materials = Material::where('material_category_id', $categoryId)->get();
                    $existingMaterialIds = $sppm->details->pluck('material_id')->toArray();

                    foreach ($materials as $material) {
                        if (!in_array($material->id, $existingMaterialIds)) {
                            OutDetail::create([
                                'out_sppm_id'  => $sppm->id,
                                'material_id'  => $material->id,
                                'target_qty'   => 0,
                                'harga_satuan' => 0,
                                'harga_total'  => 0,
                            ]);
                            $insertedCount++;
                        }
                    }
                }
            }

            DB::commit();
            return redirect()->route('outbounds.index')->with('success', "Proses Auto-Fix Outbound Selesai! Sebanyak {$insertedCount} baris materiil (QTY 0) berhasil disuntikkan.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('outbounds.index')->with('error', "Gagal melakukan Auto-Fix: " . $e->getMessage());
        }
    }
}
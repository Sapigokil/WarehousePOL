<?php

namespace App\Http\Controllers;

use App\Models\InSppm;
use App\Models\InDetail;
use App\Models\InLog;
use App\Models\InStock;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\StockBuku;
use App\Models\Warehouse;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\InboundImport;

class InboundController extends Controller
{
    private $inboundMode = 'mode-1';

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
     * Helper Parsing & Validasi Ketat Multi Rentang Seri per Item
     */
    private function parseAndValidateSerialRanges(array $rawRanges, int $expectedQty, string $materialName, string $contextLabel, int $serialMultiplier = 1): array
    {
        $parsed = [];
        $totalSerialQty = 0;
        $expectedSerialTotal = $expectedQty * $serialMultiplier;

        foreach ($rawRanges as $idx => $range) {
            $prefix = isset($range['prefix']) && trim((string) $range['prefix']) !== '' ? strtoupper(trim((string) $range['prefix'])) : null;
            $startStr = isset($range['start']) ? preg_replace('/\D/', '', (string) $range['start']) : '';
            $endStr = isset($range['end']) ? preg_replace('/\D/', '', (string) $range['end']) : '';

            if ($startStr === '' && $endStr === '') {
                continue;
            }

            if ($startStr === '' || $endStr === '') {
                throw new \InvalidArgumentException("GAGAL! Rentang seri ke-" . ($idx + 1) . " ({$contextLabel}) pada materiil {$materialName} belum lengkap (Seri Awal & Akhir wajib diisi).");
            }

            $start = (int) $startStr;
            $end = (int) $endStr;

            if ($end < $start) {
                throw new \InvalidArgumentException("GAGAL! Nomor seri Akhir ({$endStr}) tidak boleh lebih kecil dari Awal ({$startStr}) pada materiil {$materialName} ({$contextLabel}).");
            }

            $rangeSerialCount = ($end - $start) + 1;

            if ($serialMultiplier > 1 && ($rangeSerialCount % $serialMultiplier !== 0)) {
                throw new \InvalidArgumentException("GAGAL! Rentang seri ke-" . ($idx + 1) . " ({$startStr} - {$endStr}) pada materiil {$materialName} bersatuan PASANG harus berjumlah genap ({$serialMultiplier} nomor seri per 1 pasang), saat ini berjumlah " . number_format($rangeSerialCount, 0, ',', '.') . " seri.");
            }

            foreach ($parsed as $prev) {
                if ($prev['prefix'] === $prefix && $prev['start'] <= $end && $prev['end'] >= $start) {
                    throw new \InvalidArgumentException("GAGAL! Terdapat rentang seri yang bertabrakan/tumpang tindih secara internal ({$startStr} - {$endStr}) pada materiil {$materialName} ({$contextLabel}).");
                }
            }

            $unitQty = intdiv($rangeSerialCount, $serialMultiplier);

            $parsed[] = [
                'prefix'       => $prefix,
                'start'        => $start,
                'end'          => $end,
                'serial_count' => $rangeSerialCount,
                'qty'          => $unitQty,
            ];
            $totalSerialQty += $rangeSerialCount;
        }

        if ($expectedQty > 0 && count($parsed) === 0) {
            throw new \InvalidArgumentException("GAGAL! Materiil {$materialName} ({$contextLabel}) memiliki jumlah " . number_format($expectedQty, 0, ',', '.') . " tetapi rentang nomor seri belum diisi.");
        }

        if ($totalSerialQty !== $expectedSerialTotal) {
            $diff = $totalSerialQty - $expectedSerialTotal;
            $diffText = $diff > 0 ? "lebih +" . number_format($diff, 0, ',', '.') : "kurang " . number_format($diff, 0, ',', '.');
            $unitNote = $serialMultiplier > 1
                ? " (" . number_format($expectedQty, 0, ',', '.') . " PASANG x {$serialMultiplier} seri)"
                : "";
            throw new \InvalidArgumentException("DITOLAK! Jumlah rentang seri {$materialName} ({$contextLabel}) adalah " . number_format($totalSerialQty, 0, ',', '.') . " seri, tidak cocok dengan kebutuhan " . number_format($expectedSerialTotal, 0, ',', '.') . " seri{$unitNote} ({$diffText}).");
        }

        return $parsed;
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $limit = $request->input('limit', 10);
        $category_id = $request->input('category_id');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun', date('Y'));
        $perPage = $limit === 'all' ? 999999 : $limit;

        $sortBy = $request->input('sort_by', 'sppm_no');
        $sortDir = $request->input('sort_dir', 'desc');

        $allowedSortColumns = ['sppm_no', 'sppm_date', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'sppm_no';
        }

        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $query = InSppm::with([
                'category', 'warehouse', 'details.material',
                'logs' => function($q) { $q->orderBy('batch_number', 'asc'); },
                'logs.stocks', 'updater', 'creator'
            ])
            ->when($search, function ($query, $search) {
                return $query->where(function($q) use ($search) {
                    $cleanSearch = str_replace('.', '', $search);
                    $q->where('sppm_no', 'like', '%' . $search . '%')
                    ->orWhereHas('details.material', function($q2) use ($search) {
                        $q2->where('name', 'like', '%' . $search . '%')
                            ->orWhere('code', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('details', function($q3) use ($search, $cleanSearch) {
                        $q3->where('sppm_serial_start', 'like', '%' . $cleanSearch . '%')
                            ->orWhere('sppm_serial_end', 'like', '%' . $cleanSearch . '%')
                            ->orWhere('sppm_serial_prefix', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('logs.stocks', function($q4) use ($search, $cleanSearch) {
                        $q4->where('serial_start', 'like', '%' . $cleanSearch . '%')
                            ->orWhere('serial_end', 'like', '%' . $cleanSearch . '%')
                            ->orWhere('serial_prefix', 'like', '%' . $search . '%');
                    });
                });
            })
            ->when($category_id, function ($query, $category_id) {
                return $query->where('material_category_id', $category_id);
            })
            ->when($bulan, function ($query, $bulan) {
                return $query->whereMonth('sppm_date', $bulan);
            })
            ->when($tahun, function ($query, $tahun) {
                return $query->whereYear('sppm_date', $tahun);
            });

        if ($sortBy === 'sppm_no') {
            $query->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(sppm_no, '/', 2), '/', -1) AS UNSIGNED) $sortDir");
        } else {
            $query->orderBy($sortBy, $sortDir);
        }

        $sppms = $query->paginate($perPage)->withQueryString();
        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();

        $availableYears = InSppm::selectRaw('YEAR(sppm_date) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        $currentYear = (int) date('Y');
        if (!$availableYears->contains($currentYear)) {
            $availableYears->prepend($currentYear);
        }

        $sppms->getCollection()->transform(function ($sppm) {
            $firstValidDetail = $sppm->details->first(function ($detail) {
                return (int) $detail->target_qty > 0;
            });

            $sppm->main_qty = $firstValidDetail ? $firstValidDetail->target_qty : 0;
            $sppm->main_satuan = $firstValidDetail?->material?->satuan ?? '';
            return $sppm;
        });

        return view('inbound.index', compact(
            'sppms', 'categories', 'search', 'limit',
            'category_id', 'bulan', 'tahun', 'availableYears',
            'sortBy', 'sortDir'
        ));
    }

    public function create()
    {
        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();
        $warehouses = Warehouse::orderBy('id', 'asc')->get();
        $inboundMode = $this->inboundMode;

        $inboundSetting = \App\Models\Setting::where('key', 'inbound_mode')->value('value') ?? 'mode-1';
        $maxBatchSetting = \App\Models\Setting::where('key', 'max_batch')->value('value') ?? 5;

        return view('inbound.form', compact('categories', 'warehouses', 'inboundMode', 'inboundSetting', 'maxBatchSetting'))->with('inbound', null);
    }

    public function store(Request $request)
    {
        $request->validate([
            'sppm_no'              => 'required|string|max:255|unique:in_sppms,sppm_no',
            'sppm_date'            => 'required|date',
            'material_category_id' => 'required|exists:material_categories,id',
            'warehouse_id'         => 'required|exists:warehouses,id',
            'inbound_mode'         => 'required|string|in:mode-1,mode-2',
            'file_lampiran'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'items'                => 'required|array',
            'items.*.material_id'  => 'required|exists:materials,id',
            'items.*.target_qty'   => 'nullable|numeric|min:0',
        ]);

        $currentMode = $request->input('inbound_mode');
        $batchDate = $currentMode === 'mode-2' ? $request->input('batch_date') : $request->sppm_date;

        $materialsMap = Material::whereIn('id', collect($request->items)->pluck('material_id'))->get()->keyBy('id');

        // Cari kuantitas induk (ismain = 1) untuk validasi item linked (jmlxinduk = 1)
        $mainTargetQty = null;
        $mainReceivedQty = null;
        foreach ($request->items as $item) {
            $mat = $materialsMap->get($item['material_id']);
            if ($mat && (int) $mat->ismain === 1 && isset($item['target_qty'])) {
                $mainTargetQty = (int) $item['target_qty'];
                $mainReceivedQty = $currentMode === 'mode-1' ? $mainTargetQty : (int) ($item['qty_received'] ?? 0);
                break;
            }
        }

        // Validasi menyeluruh seluruh baris sebelum penyimpanan
        $validatedItems = [];
        try {
            foreach ($request->items as $key => $item) {
                $matId = $item['material_id'];
                $mat = $materialsMap->get($matId);
                $matName = $mat ? $mat->name : "Material #{$matId}";
                $hasTargetInput = array_key_exists('target_qty', $item);

                $targetQty = $hasTargetInput ? (int) ($item['target_qty'] ?? 0) : 0;
                $qtyReceived = $hasTargetInput
                    ? ($currentMode === 'mode-1' ? $targetQty : (int) ($item['qty_received'] ?? 0))
                    : 0;

                // Cek sinkronisasi item linked
                $isLinkedActive = isset($item['is_linked']) ? ((int) $item['is_linked'] === 1) : ((int) ($mat->jmlxinduk ?? 0) === 1);
                if ($hasTargetInput && $isLinkedActive && $mainTargetQty !== null) {
                    if ($targetQty !== $mainTargetQty) {
                        throw new \InvalidArgumentException("DITOLAK! Jumlah SPPM item turunan/linked ({$matName}: {$targetQty}) tidak sesuai dengan total induk ({$mainTargetQty}).");
                    }
                    if ($currentMode === 'mode-2' && $mainReceivedQty !== null && $qtyReceived !== $mainReceivedQty) {
                        throw new \InvalidArgumentException("DITOLAK! Jumlah diterima item turunan/linked ({$matName}: {$qtyReceived}) tidak sesuai dengan total induk ({$mainReceivedQty}).");
                    }
                }

                $sppmRanges = [];
                $realRanges = [];
                $serialMultiplier = $this->getSerialMultiplier($mat);

                if ($hasTargetInput && $mat && (int) $mat->pakai_seri === 1) {
                    $rawSppmRanges = $item['sppm_serials'] ?? [];
                    if (empty($rawSppmRanges) && (isset($item['sppm_serial_start']) || isset($item['sppm_serial_end']))) {
                        $rawSppmRanges = [[
                            'prefix' => $item['sppm_serial_prefix'] ?? null,
                            'start'  => $item['sppm_serial_start'] ?? null,
                            'end'    => $item['sppm_serial_end'] ?? null,
                        ]];
                    }
                    $sppmRanges = $this->parseAndValidateSerialRanges($rawSppmRanges, $targetQty, $matName, 'Seri SPPM', $serialMultiplier);

                    if ($currentMode === 'mode-2') {
                        $rawRealRanges = $item['real_serials'] ?? [];
                        if (empty($rawRealRanges) && (isset($item['serial_start']) || isset($item['serial_end']))) {
                            $rawRealRanges = [[
                                'prefix' => $item['serial_prefix'] ?? null,
                                'start'  => $item['serial_start'] ?? null,
                                'end'    => $item['serial_end'] ?? null,
                            ]];
                        }
                        $realRanges = $this->parseAndValidateSerialRanges($rawRealRanges, $qtyReceived, $matName, 'Seri Masuk Tahap 1', $serialMultiplier);
                    } else {
                        $realRanges = $sppmRanges;
                    }

                    // Cek Overlap di Database InStock hanya jika allow_double_serial == 0
                    if ((int) ($mat->allow_double_serial ?? 0) === 0) {
                        foreach ($realRanges as $rng) {
                            $isOverlap = InStock::where('material_id', $matId)
                                ->where('serial_prefix', $rng['prefix'])
                                ->whereNotNull('serial_start')
                                ->whereNotNull('serial_end')
                                ->where('serial_start', '<=', $rng['end'])
                                ->where('serial_end', '>=', $rng['start'])
                                ->exists();

                            if ($isOverlap) {
                                $pLabel = $rng['prefix'] ?: '-';
                                throw new \InvalidArgumentException("GAGAL! Rentang Nomor Seri ({$rng['start']} s/d {$rng['end']}) pada {$matName} (Prefix: {$pLabel}) tumpang tindih dengan stok yang sudah terdaftar.");
                            }
                        }
                    }
                }

                $validatedItems[$key] = [
                    'material_id'  => $matId,
                    'target_qty'   => $targetQty,
                    'qty_received' => $qtyReceived,
                    'qty_huruf'    => $item['qty_huruf'] ?? null,
                    'harga_satuan' => $item['harga_satuan'] ?? 0,
                    'harga_total'  => $item['harga_total'] ?? 0,
                    'sppm_ranges'  => $sppmRanges,
                    'real_ranges'  => $realRanges,
                ];
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $lampiranPath = null;
        if ($request->hasFile('file_lampiran')) {
            $file = $request->file('file_lampiran');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9\.\-]/', '_', $file->getClientOriginalName());
            $lampiranPath = $file->storeAs('inbound_attachments', $filename, 'public');
        }

        DB::transaction(function () use ($request, $currentMode, $batchDate, $lampiranPath, $validatedItems) {
            $sppm = InSppm::create([
                'sppm_no'              => $request->sppm_no,
                'sppm_date'            => $request->sppm_date,
                'material_category_id' => $request->material_category_id,
                'warehouse_id'         => $request->warehouse_id,
                'notes'                => $request->notes_manifes,
                'file_lampiran'        => $lampiranPath,
                'status'               => $currentMode === 'mode-1' ? 'completed' : 'pending',
                'created_by'           => auth()->id(),
                'updated_by'           => auth()->id()
            ]);

            $log = InLog::create([
                'in_sppm_id'   => $sppm->id,
                'batch_number' => 1,
                'receive_date' => $batchDate,
                'receiver_name'=> auth()->user()->name ?? 'Admin Gudang',
                'notes'        => $request->batch_notes ?? 'Penerimaan awal Tahap 1.'
            ]);

            $isAllCompleted = true;

            foreach ($validatedItems as $vItem) {
                $firstSppm = $vItem['sppm_ranges'][0] ?? null;

                InDetail::create([
                    'in_sppm_id'         => $sppm->id,
                    'material_id'        => $vItem['material_id'],
                    'target_qty'         => $vItem['target_qty'],
                    'qty_huruf'          => $vItem['qty_huruf'],
                    'harga_satuan'       => $vItem['harga_satuan'],
                    'harga_total'        => $vItem['harga_total'],
                    'sppm_serial_prefix' => $firstSppm['prefix'] ?? null,
                    'sppm_serial_start'  => $firstSppm['start'] ?? null,
                    'sppm_serial_end'    => $firstSppm['end'] ?? null,
                ]);

                if ($vItem['qty_received'] < $vItem['target_qty']) {
                    $isAllCompleted = false;
                }

                if ($vItem['qty_received'] > 0) {
                    if (!empty($vItem['real_ranges'])) {
                        foreach ($vItem['real_ranges'] as $rng) {
                            InStock::create([
                                'in_log_id'     => $log->id,
                                'material_id'   => $vItem['material_id'],
                                'qty_received'  => $rng['qty'],
                                'serial_prefix' => $rng['prefix'],
                                'serial_start'  => $rng['start'],
                                'serial_end'    => $rng['end'],
                            ]);
                        }
                    } else {
                        InStock::create([
                            'in_log_id'     => $log->id,
                            'material_id'   => $vItem['material_id'],
                            'qty_received'  => $vItem['qty_received'],
                            'serial_prefix' => null,
                            'serial_start'  => null,
                            'serial_end'    => null,
                        ]);
                    }
                }
            }

            if ($currentMode === 'mode-2') {
                $sppm->update(['status' => $isAllCompleted ? 'completed' : 'partial']);
            }

            $this->recordLog('CREATED', 'DOKUMEN SPPM', $sppm->id, null, [
                'Nomor SPPM'        => $sppm->sppm_no,
                'Tanggal SPPM'      => $sppm->sppm_date,
                'Kategori Material' => $sppm->category->name ?? $sppm->material_category_id,
                'Lampiran'          => $lampiranPath ? 'Ada Lampiran' : 'Kosong',
                'Status'            => $sppm->status,
                'Keterangan'        => $sppm->notes
            ]);
        });

        $redirect = $request->input('submit_action') === 'save_new' ? route('inbound.create') : route('inbound.index');
        return redirect($redirect)->with('success', 'Data berhasil diverifikasi dan disimpan.');
    }

    public function edit($id)
    {
        $inbound = InSppm::with(['details.material', 'logs' => function($q){
            $q->orderBy('batch_number', 'asc');
        }, 'logs.stocks'])->findOrFail($id);

        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();
        $warehouses = Warehouse::orderBy('id', 'asc')->get();
        $inboundMode = $this->inboundMode ?? 'mode-1';

        return view('inbound.form', compact('inbound', 'categories', 'warehouses', 'inboundMode'));
    }

    public function update(Request $request, $id)
    {
        $sppm = InSppm::with('details.material', 'logs.stocks')->findOrFail($id);
        $currentMode = $request->input('inbound_mode', 'mode-1');

        if ($currentMode === 'mode-2') {
            $request->validate([
                'batch_date' => 'required|date',
                'items'      => 'required|array',
            ]);
        } else {
            $request->validate([
                'sppm_no'              => 'required|string|max:255|unique:in_sppms,sppm_no,' . $sppm->id,
                'sppm_date'            => 'required|date',
                'warehouse_id'         => 'required|exists:warehouses,id',
                'material_category_id' => 'required|exists:material_categories,id',
                'file_lampiran'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'items'                => 'required|array',
            ], [
                'sppm_no.required'              => 'Nomor SPPM wajib diisi.',
                'sppm_no.unique'                => 'Nomor SPPM sudah digunakan oleh dokumen lain.',
                'sppm_date.required'            => 'Tanggal SPPM wajib diisi.',
                'material_category_id.required' => 'Kategori komoditas wajib dipilih.',
                'items.required'                => 'Rincian item barang wajib diisi.'
            ]);
        }

        $materialsMap = Material::whereIn('id', collect($request->items)->pluck('material_id'))->get()->keyBy('id');

        $mainTargetQty = null;
        $mainReceivedQty = null;
        foreach ($request->items as $key => $item) {
            $matId = $item['material_id'] ?? $key;
            $mat = $materialsMap->get($matId);
            if ($mat && (int) $mat->ismain === 1) {
                if (isset($item['target_qty'])) {
                    $mainTargetQty = (int) $item['target_qty'];
                }
                if (isset($item['qty_received'])) {
                    $mainReceivedQty = (int) $item['qty_received'];
                }
                break;
            }
        }

        $validatedItems = [];
        try {
            foreach ($request->items as $key => $item) {
                $matId = $item['material_id'] ?? $key;
                $mat = $materialsMap->get($matId);
                $matName = $mat ? $mat->name : "Material #{$matId}";

                $hasTargetInput = array_key_exists('target_qty', $item);
                $hasReceivedInput = array_key_exists('qty_received', $item);

                $targetQty = $hasTargetInput ? (int) ($item['target_qty'] ?? 0) : 0;
                $qtyReceived = $hasReceivedInput ? (int) ($item['qty_received'] ?? 0) : $targetQty;

                $isLinkedActive = isset($item['is_linked']) ? ((int) $item['is_linked'] === 1) : ((int) ($mat->jmlxinduk ?? 0) === 1);

                if ($currentMode === 'mode-1' && $hasTargetInput && $isLinkedActive && $mainTargetQty !== null && $targetQty !== $mainTargetQty) {
                    throw new \InvalidArgumentException("DITOLAK! Jumlah SPPM item turunan/linked ({$matName}: {$targetQty}) tidak sesuai dengan total induk ({$mainTargetQty}).");
                }
                if ($currentMode === 'mode-2' && $hasReceivedInput && $isLinkedActive && $mainReceivedQty !== null && $qtyReceived !== $mainReceivedQty) {
                    throw new \InvalidArgumentException("DITOLAK! Jumlah masuk item turunan/linked ({$matName}: {$qtyReceived}) tidak sesuai dengan total induk ({$mainReceivedQty}).");
                }

                $sppmRanges = [];
                $realRanges = [];
                $serialMultiplier = $this->getSerialMultiplier($mat);

                if ($mat && (int) $mat->pakai_seri === 1) {
                    if ($currentMode === 'mode-1' && $hasTargetInput) {
                        $rawSppmRanges = $item['sppm_serials'] ?? [];
                        if (empty($rawSppmRanges) && (isset($item['sppm_serial_start']) || isset($item['sppm_serial_end']))) {
                            $rawSppmRanges = [[
                                'prefix' => $item['sppm_serial_prefix'] ?? null,
                                'start'  => $item['sppm_serial_start'] ?? null,
                                'end'    => $item['sppm_serial_end'] ?? null,
                            ]];
                        }
                        $sppmRanges = $this->parseAndValidateSerialRanges($rawSppmRanges, $targetQty, $matName, 'Seri SPPM', $serialMultiplier);
                        $realRanges = $sppmRanges;
                    } elseif ($currentMode === 'mode-2' && $hasReceivedInput) {
                        $rawRealRanges = $item['real_serials'] ?? [];
                        if (empty($rawRealRanges) && (isset($item['serial_start']) || isset($item['serial_end']))) {
                            $rawRealRanges = [[
                                'prefix' => $item['serial_prefix'] ?? null,
                                'start'  => $item['serial_start'] ?? null,
                                'end'    => $item['serial_end'] ?? null,
                            ]];
                        }
                        $realRanges = $this->parseAndValidateSerialRanges($rawRealRanges, $qtyReceived, $matName, 'Seri Masuk Tahap Baru', $serialMultiplier);
                    }

                    // Cek Overlap di Database InStock hanya jika allow_double_serial == 0
                    if ((int) ($mat->allow_double_serial ?? 0) === 0) {
                        foreach ($realRanges as $rng) {
                            $overlapQuery = InStock::where('material_id', $matId)
                                ->where('serial_prefix', $rng['prefix'])
                                ->whereNotNull('serial_start')
                                ->whereNotNull('serial_end')
                                ->where('serial_start', '<=', $rng['end'])
                                ->where('serial_end', '>=', $rng['start']);

                            if ($currentMode === 'mode-1') {
                                $overlapQuery->whereHas('log', function ($q) use ($sppm) {
                                    $q->where('in_sppm_id', '!=', $sppm->id);
                                });
                            }

                            if ($overlapQuery->exists()) {
                                $pLabel = $rng['prefix'] ?: '-';
                                throw new \InvalidArgumentException("GAGAL UPDATE! Rentang Seri ({$rng['start']} s/d {$rng['end']}) pada {$matName} (Prefix: {$pLabel}) duplikat dengan dokumen lain.");
                            }
                        }
                    }
                }

                $validatedItems[$key] = [
                    'material_id'      => $matId,
                    'has_target_input' => $hasTargetInput,
                    'target_qty'       => $targetQty,
                    'qty_received'     => $qtyReceived,
                    'qty_huruf'        => $item['qty_huruf'] ?? null,
                    'harga_satuan'     => $item['harga_satuan'] ?? 0,
                    'harga_total'      => $item['harga_total'] ?? 0,
                    'sppm_ranges'      => $sppmRanges,
                    'real_ranges'      => $realRanges,
                ];
            }
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // ==========================================
        // EKSEKUSI PENYIMPANAN MODE-2 (BATCH / PARSIAL)
        // ==========================================
        if ($currentMode === 'mode-2') {
            DB::transaction(function () use ($request, $sppm, $validatedItems) {
                $nextBatch = $sppm->logs()->max('batch_number') + 1;

                $log = InLog::create([
                    'in_sppm_id'   => $sppm->id,
                    'batch_number' => $nextBatch,
                    'receive_date' => $request->batch_date,
                    'receiver_name'=> auth()->user()->name ?? 'Admin Gudang',
                    'notes'        => $request->batch_notes ?? "Penerimaan fisik parsial Tahap {$nextBatch}."
                ]);

                $isAllCompleted = true;
                $receivedItemsLog = [];

                foreach ($validatedItems as $vItem) {
                    $matId = $vItem['material_id'];
                    $qtyReceived = $vItem['qty_received'];

                    if ($qtyReceived > 0) {
                        $matName = Material::find($matId)->name ?? 'Barang';
                        $receivedItemsLog["Masuk: {$matName}"] = $qtyReceived;

                        if (!empty($vItem['real_ranges'])) {
                            foreach ($vItem['real_ranges'] as $rng) {
                                InStock::create([
                                    'in_log_id'     => $log->id,
                                    'material_id'   => $matId,
                                    'qty_received'  => $rng['qty'],
                                    'serial_prefix' => $rng['prefix'],
                                    'serial_start'  => $rng['start'],
                                    'serial_end'    => $rng['end'],
                                ]);
                            }
                        } else {
                            InStock::create([
                                'in_log_id'     => $log->id,
                                'material_id'   => $matId,
                                'qty_received'  => $qtyReceived,
                                'serial_prefix' => null,
                                'serial_start'  => null,
                                'serial_end'    => null,
                            ]);
                        }
                    }

                    $detail = $sppm->details->where('material_id', $matId)->first();
                    $target = $detail ? $detail->target_qty : 0;

                    $pastReceived = 0;
                    foreach ($sppm->logs as $oldLog) {
                        $pastReceived += $oldLog->stocks->where('material_id', $matId)->sum('qty_received');
                    }

                    if (($pastReceived + $qtyReceived) < $target) {
                        $isAllCompleted = false;
                    }
                }

                $sppm->update([
                    'status'     => $isAllCompleted ? 'completed' : 'partial',
                    'updated_by' => auth()->id()
                ]);

                StockBuku::where('in_sppm_id', $sppm->id)->delete();

                $newValuesLog = array_merge([
                    'Nomor SPPM'  => $sppm->sppm_no,
                    'Aktivitas'   => "Penerimaan Fisik Gelombang ke-{$nextBatch}",
                    'Tgl Terima'  => $request->batch_date,
                    'Status Baru' => $sppm->status
                ], $receivedItemsLog);

                if (method_exists($this, 'recordLog')) {
                    $this->recordLog('UPDATED', 'DOKUMEN SPPM', $sppm->id, ['Status Sebelumnya' => 'partial'], $newValuesLog);
                }
            });

            return redirect()->route('inbound.index')->with('success', 'Penerimaan fisik Tahap Baru berhasil dicatat.');
        }

        // ==========================================
        // EKSEKUSI PENYIMPANAN MODE-1 (KOREKSI / REVISI SPPM)
        // ==========================================
        $lampiranPath = $sppm->file_lampiran;
        if ($request->hasFile('file_lampiran')) {
            if ($sppm->file_lampiran && Storage::disk('public')->exists($sppm->file_lampiran)) {
                Storage::disk('public')->delete($sppm->file_lampiran);
            }
            $file = $request->file('file_lampiran');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9\.\-]/', '_', $file->getClientOriginalName());
            $lampiranPath = $file->storeAs('inbound_attachments', $filename, 'public');
        }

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
        if ($sppm->warehouse_id != $request->warehouse_id) {
            $oldChanges['Gudang'] = $sppm->warehouse->name ?? $sppm->warehouse_id;
            $newChanges['Gudang'] = Warehouse::find($request->warehouse_id)->name ?? $request->warehouse_id;
        }
        if ($sppm->material_category_id != $request->material_category_id) {
            $oldChanges['Kategori'] = $sppm->category->name ?? $sppm->material_category_id;
            $newChanges['Kategori'] = MaterialCategory::find($request->material_category_id)->name ?? $request->material_category_id;
        }
        if ($sppm->file_lampiran != $lampiranPath) {
            $oldChanges['Lampiran'] = $sppm->file_lampiran ? 'Ada Lampiran' : 'Kosong';
            $newChanges['Lampiran'] = $lampiranPath ? 'Lampiran Baru Diunggah' : 'Kosong';
        }

        foreach ($validatedItems as $vItem) {
            if ($vItem['has_target_input']) {
                $matId = $vItem['material_id'];
                $newQty = $vItem['target_qty'];
                $oldDetail = $oldDetails->get($matId);

                $matName = $oldDetail ? $oldDetail->material->name : (Material::find($matId)->name ?? "Barang ID {$matId}");
                $oldQty = $oldDetail ? (int) $oldDetail->target_qty : 0;

                if ($oldQty !== $newQty) {
                    $oldChanges["Jml " . strtoupper($matName)] = $oldQty;
                    $newChanges["Jml " . strtoupper($matName)] = $newQty;
                }
            }
        }

        if (empty($oldChanges) && empty($newChanges)) {
            $newChanges['Keterangan'] = 'Update dilakukan namun tidak terdeteksi perubahan kuantitas/nomor SPPM.';
        }

        DB::transaction(function () use ($request, $sppm, $oldChanges, $newChanges, $lampiranPath, $validatedItems) {
            $sppm->update([
                'sppm_no'              => $request->sppm_no,
                'sppm_date'            => $request->sppm_date,
                'warehouse_id'         => $request->warehouse_id,
                'material_category_id' => $request->material_category_id,
                'notes'                => $request->notes_manifes,
                'file_lampiran'        => $lampiranPath,
                'updated_by'           => auth()->id()
            ]);

            $firstLog = $sppm->logs()->where('batch_number', 1)->first();
            $submittedMaterialIds = [];

            foreach ($validatedItems as $vItem) {
                $matId = $vItem['material_id'];
                $submittedMaterialIds[] = $matId;
                $firstSppm = $vItem['sppm_ranges'][0] ?? null;

                InDetail::updateOrCreate(
                    ['in_sppm_id' => $sppm->id, 'material_id' => $matId],
                    [
                        'target_qty'         => $vItem['target_qty'],
                        'qty_huruf'          => $vItem['qty_huruf'],
                        'harga_satuan'       => $vItem['harga_satuan'],
                        'harga_total'        => $vItem['harga_total'],
                        'sppm_serial_prefix' => $firstSppm['prefix'] ?? null,
                        'sppm_serial_start'  => $firstSppm['start'] ?? null,
                        'sppm_serial_end'    => $firstSppm['end'] ?? null,
                    ]
                );

                if ($firstLog) {
                    InStock::where('in_log_id', $firstLog->id)->where('material_id', $matId)->delete();

                    if ($vItem['target_qty'] > 0) {
                        if (!empty($vItem['real_ranges'])) {
                            foreach ($vItem['real_ranges'] as $rng) {
                                InStock::create([
                                    'in_log_id'     => $firstLog->id,
                                    'material_id'   => $matId,
                                    'qty_received'  => $rng['qty'],
                                    'serial_prefix' => $rng['prefix'],
                                    'serial_start'  => $rng['start'],
                                    'serial_end'    => $rng['end'],
                                ]);
                            }
                        } else {
                            InStock::create([
                                'in_log_id'     => $firstLog->id,
                                'material_id'   => $matId,
                                'qty_received'  => $vItem['target_qty'],
                                'serial_prefix' => null,
                                'serial_start'  => null,
                                'serial_end'    => null,
                            ]);
                        }
                    }
                }
            }

            InDetail::where('in_sppm_id', $sppm->id)
                ->whereNotIn('material_id', $submittedMaterialIds)
                ->delete();

            if ($firstLog) {
                InStock::where('in_log_id', $firstLog->id)
                    ->whereNotIn('material_id', $submittedMaterialIds)
                    ->delete();
            }

            StockBuku::where('in_sppm_id', $sppm->id)->delete();

            if (method_exists($this, 'recordLog')) {
                $this->recordLog('UPDATED', 'DOKUMEN SPPM', $sppm->id, $oldChanges, $newChanges);
            }
        });

        return redirect()->route('inbound.index')->with('success', 'Pembaruan Dokumen & Seri berhasil disimpan.');
    }

    public function destroy($id)
    {
        $sppm = InSppm::with('logs')->findOrFail($id);

        $deletedSppmNo = $sppm->sppm_no;
        $deletedSppmDate = $sppm->sppm_date;

        DB::transaction(function () use ($sppm, $deletedSppmNo, $deletedSppmDate) {
            StockBuku::where('in_sppm_id', $sppm->id)->delete();

            foreach ($sppm->logs as $log) {
                InStock::where('in_log_id', $log->id)->delete();
            }
            $sppm->logs()->delete();
            $sppm->details()->delete();

            if ($sppm->file_lampiran && Storage::disk('public')->exists($sppm->file_lampiran)) {
                Storage::disk('public')->delete($sppm->file_lampiran);
            }

            $this->recordLog('DELETED', 'DOKUMEN SPPM', $sppm->id, [
                'Nomor SPPM Dihapus' => $deletedSppmNo,
                'Tanggal SPPM'       => $deletedSppmDate
            ], null);

            $sppm->delete();
        });

        return redirect()->route('inbound.index')->with('success', 'Dokumen Barang Masuk terkait berhasil dihapus.');
    }

    public function massDestroy(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:in_sppms,id'
        ]);

        $sppms = InSppm::with('logs')->whereIn('id', $request->ids)->get();

        try {
            DB::beginTransaction();

            foreach ($sppms as $sppm) {
                $deletedSppmNo = $sppm->sppm_no;
                $deletedSppmDate = $sppm->sppm_date;

                StockBuku::where('in_sppm_id', $sppm->id)->delete();

                foreach ($sppm->logs as $log) {
                    InStock::where('in_log_id', $log->id)->delete();
                }
                $sppm->logs()->delete();
                $sppm->details()->delete();

                if ($sppm->file_lampiran && Storage::disk('public')->exists($sppm->file_lampiran)) {
                    Storage::disk('public')->delete($sppm->file_lampiran);
                }

                $this->recordLog('DELETED', 'DOKUMEN SPPM', $sppm->id, [
                    'Nomor SPPM Dihapus' => $deletedSppmNo,
                    'Tanggal SPPM'       => $deletedSppmDate,
                    'Keterangan'         => 'Dihapus melalui aksi Hapus Massal'
                ], null);

                $sppm->delete();
            }

            DB::commit();
            return redirect()->back()->with('success', count($request->ids) . ' Dokumen Barang Masuk beserta riwayatnya berhasil dihapus secara permanen.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menghapus dokumen secara massal. Pesan Error: ' . $e->getMessage());
        }
    }

    public function getMaterialsByCategory($category_id)
    {
        $materials = Material::with(['children' => function($q) { $q->orderBy('nomor_urut', 'asc'); }])
            ->where('material_category_id', $category_id)->whereNull('parent_id')->orderBy('nomor_urut', 'asc')->get();
        return response()->json($materials);
    }

    public function storeWarehouseAjax(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:255|unique:warehouses,name',
            'code'       => 'nullable|string|max:255',
            'lokasi'     => 'nullable|string|max:255',
            'keterangan' => 'nullable|string'
        ]);

        $lastUrut = Warehouse::max('nomor_urut');
        $nextUrut = $lastUrut ? $lastUrut + 1 : 1;

        $warehouse = Warehouse::create([
            'nomor_urut' => $nextUrut,
            'name'       => $request->name,
            'code'       => $request->code,
            'lokasi'     => $request->lokasi,
            'keterangan' => $request->keterangan,
        ]);

        $this->recordLog('CREATED', 'GUDANG', $warehouse->id, null, [
            'Nama Gudang' => $warehouse->name,
            'Kode Gudang' => $warehouse->code,
            'Lokasi'      => $warehouse->lokasi
        ]);

        return response()->json([
            'success'   => true,
            'message'   => 'Gudang berhasil ditambahkan',
            'warehouse' => $warehouse
        ]);
    }

    public function downloadTemplate(Request $request)
    {
        $request->validate(['category_id' => 'required|exists:material_categories,id']);

        $categoryId = $request->input('category_id');
        $category = \App\Models\MaterialCategory::findOrFail($categoryId);

        $topLevelMaterials = \App\Models\Material::with(['children' => function($q) {
                $q->orderBy('nomor_urut', 'asc');
            }])
            ->where('material_category_id', $categoryId)
            ->whereNull('parent_id')
            ->orderBy('nomor_urut', 'asc')
            ->get();

        if ($topLevelMaterials->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak bisa mengunduh template: Kategori ini belum memiliki data Master Barang.');
        }

        $flatMaterials = collect();
        $hasChildren = false;

        foreach ($topLevelMaterials as $parent) {
            if ($parent->children->count() > 0) {
                $hasChildren = true;
                foreach ($parent->children as $child) {
                    $flatMaterials->push($child);
                }
            } else {
                $flatMaterials->push($parent);
            }
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $spreadsheet->getDefaultStyle()->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $spreadsheet->getDefaultStyle()->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        $colString = function($c) {
            return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
        };

        $headerRows = $hasChildren ? 3 : 2;

        $headersAwal = [
            'NO',
            "TGL PENERIMAAN\n(YYYY-MM-DD)",
            "TGL SPPM\n(YYYY-MM-DD)",
            'NO. SPPM KORLANTAS',
            'NOMOR SERI',
            'NO. BAPPM'
        ];

        $col = 1;
        foreach ($headersAwal as $head) {
            $sheet->setCellValue($colString($col) . '1', $head);
            $sheet->mergeCells($colString($col) . '1:' . $colString($col) . $headerRows);
            $sheet->getStyle($colString($col) . '1')->getFont()->setBold(true);
            $sheet->getStyle($colString($col) . "1:" . $colString($col) . $headerRows)
                  ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setARGB('FFF8F9FA');
            $col++;
        }

        $startColBarang = $col;
        $endColBarang = $col + $flatMaterials->count() - 1;

        $sheet->setCellValue($colString($startColBarang) . '1', 'RINCIAN BARANG KATEGORI: ' . strtoupper($category->name) . ' (QTY)');
        $sheet->mergeCells($colString($startColBarang) . '1:' . $colString($endColBarang) . '1');
        $sheet->getStyle($colString($startColBarang) . '1')->getFont()->setBold(true);
        $sheet->getStyle($colString($startColBarang) . '1')
              ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFD1E7DD');

        $colHarga = $endColBarang + 1;
        $sheet->setCellValue($colString($colHarga) . '1', "HARGA SATUAN\n(Rp)");
        $sheet->mergeCells($colString($colHarga) . '1:' . $colString($colHarga) . $headerRows);
        $sheet->getStyle($colString($colHarga) . '1')->getFont()->setBold(true);
        $sheet->getStyle($colString($colHarga) . "1:" . $colString($colHarga) . $headerRows)
              ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFF8F9FA');

        $subCol = $startColBarang;

        foreach ($topLevelMaterials as $mat) {
            $anakCount = $mat->children->count();

            if ($anakCount > 0) {
                $sheet->setCellValue($colString($subCol) . '2', strtoupper($mat->name));
                $sheet->mergeCells($colString($subCol) . '2:' . $colString($subCol + $anakCount - 1) . '2');
                $sheet->getStyle($colString($subCol) . '2')->getFont()->setBold(true);
                $sheet->getStyle($colString($subCol) . '2:' . $colString($subCol + $anakCount - 1) . '2')
                      ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                      ->getStartColor()->setARGB('FFBADCE3');

                $childCol = $subCol;
                foreach ($mat->children as $child) {
                    $sheet->setCellValue($colString($childCol) . '3', $child->name);
                    $sheet->getStyle($colString($childCol) . '3')->getFont()->setBold(true);
                    $sheet->getStyle($colString($childCol) . '3')
                          ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                          ->getStartColor()->setARGB('FFE2E3E5');
                    $childCol++;
                }
                $subCol += $anakCount;
            } else {
                $sheet->setCellValue($colString($subCol) . '2', strtoupper($mat->name));

                if ($hasChildren) {
                    $sheet->mergeCells($colString($subCol) . '2:' . $colString($subCol) . '3');
                }

                $sheet->getStyle($colString($subCol) . '2')->getFont()->setBold(true);
                $sheet->getStyle($colString($subCol) . '2:' . $colString($subCol) . ($hasChildren ? '3' : '2'))
                      ->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                      ->getStartColor()->setARGB('FFD1E7DD');
                $subCol++;
            }
        }

        $rowDummy = $headerRows + 1;

        $sheet->setCellValue('A' . $rowDummy, '1');
        $sheet->setCellValue('B' . $rowDummy, date('Y-m-d'));
        $sheet->setCellValue('C' . $rowDummy, date('Y-m-d'));
        $sheet->setCellValue('D' . $rowDummy, 'SPPM/001/VII/' . date('Y'));
        $sheet->setCellValue('E' . $rowDummy, 'H. 01.300.001 - 01.400.000');
        $sheet->setCellValue('F' . $rowDummy, 'BAPPM-001');

        $colData = 7;
        foreach ($flatMaterials as $mat) {
            $sheet->setCellValue($colString($colData) . $rowDummy, '500');
            $colData++;
        }

        $sheet->setCellValue($colString($colData) . $rowDummy, '150000');

        $maxColAlpha = $colString($colHarga);

        $sheet->getStyle("A1:{$maxColAlpha}{$rowDummy}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        foreach (range(1, $colHarga) as $columnID) {
            $sheet->getColumnDimension($colString($columnID))->setAutoSize(true);
        }

        $sheet->getStyle("B1:C1")->getAlignment()->setWrapText(true);
        $sheet->getStyle("{$maxColAlpha}1")->getAlignment()->setWrapText(true);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Template_Inbound_' . str_replace(' ', '_', strtoupper($category->name)) . '_' . date('Ymd') . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:material_categories,id',
            'excel_file'  => 'required|file|mimes:xls,xlsx,csv'
        ]);

        $categoryId = $request->input('category_id');
        $file = $request->file('excel_file');

        try {
            Excel::import(new InboundImport($categoryId), $file);
            return redirect()->route('inbound.index')->with('success', "Data Inbound berhasil diimport. Sistem juga telah melakukan Auto-Reconciliation pada utang stok jika ada.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memproses file import: ' . $e->getMessage());
        }
    }

    public function fixOldDataInbound()
    {
        if (!auth()->user()->can('Setting Menu')) {
            abort(403, 'Anda tidak memiliki otorisasi untuk mengeksekusi script ini.');
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $sppms = \App\Models\InSppm::with('details')->get();
            $insertedCount = 0;

            foreach ($sppms as $sppm) {
                $categoryId = $sppm->material_category_id;
                $materials = \App\Models\Material::where('material_category_id', $categoryId)->get();
                $existingMaterialIds = $sppm->details->pluck('material_id')->toArray();

                foreach ($materials as $material) {
                    if (!in_array($material->id, $existingMaterialIds)) {
                        \App\Models\InDetail::create([
                            'in_sppm_id'         => $sppm->id,
                            'material_id'        => $material->id,
                            'target_qty'         => 0,
                            'qty_huruf'          => null,
                            'harga_satuan'       => 0,
                            'harga_total'        => 0,
                            'sppm_serial_prefix' => null,
                            'sppm_serial_start'  => null,
                            'sppm_serial_end'    => null,
                        ]);
                        $insertedCount++;
                    }
                }
            }

            \Illuminate\Support\Facades\DB::commit();
            return redirect()->route('inbound.index')->with('success', "Proses Auto-Fix Inbound Selesai! Sebanyak {$insertedCount} baris materiil (QTY 0) berhasil disuntikkan ke dalam dokumen lama.");

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return redirect()->route('inbound.index')->with('error', "Gagal melakukan Auto-Fix: " . $e->getMessage());
        }
    }

    public function show($id)
    {
        $inbound = InSppm::with([
            'category',
            'warehouse',
            'details.material',
            'logs' => function($q) {
                $q->orderBy('batch_number', 'asc');
            },
            'logs.stocks',
            'creator',
            'updater'
        ])->findOrFail($id);

        return view('inbound.show', compact('inbound'));
    }
}
<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use App\Models\InSppm;
use App\Models\InDetail;
use App\Models\InLog;
use App\Models\InStock;
use App\Models\Material;
use App\Models\Warehouse;
use App\Models\SystemLog;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class InboundImport implements ToCollection
{
    protected $categoryId;
    protected $originalFileName;

    public function __construct($categoryId)
    {
        $this->categoryId = $categoryId;
    }

    /**
     * Helper untuk memparsing tanggal Excel (bisa berupa serial number excel atau string bahasa Indo/Eng)
     */
    private function parseDate($value)
    {
        if (empty(trim($value))) return null;

        // Jika berupa angka murni (Serial Number Excel)
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        // Kamus Terjemahan Bulan Bahasa Indonesia ke Bahasa Inggris
        $bulanIndo = [
            'Januari'  => 'January',  'Februari' => 'February', 'Pebruari' => 'February',
            'Maret'    => 'March',    'April'    => 'April',    'Mei'      => 'May',
            'Juni'     => 'June',     'Juli'     => 'July',     'Agustus'  => 'August',
            'September'=> 'September','Oktober'  => 'October',  'November' => 'November',
            'Nopember' => 'November', 'Desember' => 'December'
        ];

        // Lakukan pencarian dan pergantian string (Case Insensitive)
        $tglEng = str_ireplace(array_keys($bulanIndo), array_values($bulanIndo), trim($value));
        
        // Ubah menjadi format standar database
        $parsed = date('Y-m-d', strtotime($tglEng));
        
        // Jika strtotime gagal membaca, akan menghasilkan 1970-01-01, kembalikan tanggal hari ini
        if ($parsed === '1970-01-01' || !$parsed) {
            return date('Y-m-d');
        }

        return $parsed;
    }

    public function collection(Collection $rows)
    {
        // 1. Ambil hierarki material persis seperti di downloadTemplate
        $topLevelMaterials = Material::with(['children' => function($q) {
                $q->orderBy('nomor_urut', 'asc');
            }])
            ->where('material_category_id', $this->categoryId)
            ->whereNull('parent_id')
            ->orderBy('nomor_urut', 'asc')
            ->get();

        if ($topLevelMaterials->isEmpty()) {
            throw new \Exception('Kategori ini tidak memiliki daftar material Master Barang.');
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

        // Tentukan jumlah baris header yang harus dilewati (2 atau 3)
        $headerRowsToSkip = $hasChildren ? 3 : 2;

        $parseSerial = function($string) {
            $result = ['prefix' => null, 'start' => null, 'end' => null];
            if (empty(trim($string)) || trim($string) === '-') return $result;

            $parts = explode('-', $string);
            if (count($parts) == 2) {
                $left = trim($parts[0]);
                if (preg_match('/^([a-zA-Z\.\s]+)?([\d\.]+)$/', $left, $matches)) {
                    if (isset($matches[1])) {
                        $cleanPrefix = preg_replace('/[^a-zA-Z]/', '', $matches[1]);
                        $result['prefix'] = $cleanPrefix !== '' ? strtoupper($cleanPrefix) : null;
                    } else {
                        $result['prefix'] = null;
                    }
                    
                    $result['start'] = (int) str_replace('.', '', $matches[2]);
                }
                $result['end'] = (int) str_replace('.', '', trim($parts[1]));
            }
            return $result;
        };

        $insertedDataCount = 0;
        $importedSppms = []; 

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                // Lewati baris header template
                if ($index < $headerRowsToSkip) continue; 

                // Lewati jika kolom kurang dari 6 (tidak valid)
                if (count($row) < 6) continue;

                $tglPenerimaanStr = $row[1] ?? null;
                $tglSppmStr       = $row[2] ?? null;
                $noSppm           = trim($row[3] ?? '');
                $nomorSeriStr     = trim($row[4] ?? '');
                $noBappm          = trim($row[5] ?? '');

                // Abaikan baris kosong
                if (empty($noSppm) || empty(trim($tglPenerimaanStr))) continue; 

                $tglPenerimaan = $this->parseDate($tglPenerimaanStr);
                $tglSppm = !empty(trim($tglSppmStr)) ? $this->parseDate($tglSppmStr) : $tglPenerimaan;

                $defaultWarehouse = Warehouse::first();
                $warehouseId = $defaultWarehouse ? $defaultWarehouse->id : 1;

                // Cek duplikasi SPPM
                $existingSppm = InSppm::where('sppm_no', $noSppm)->first();
                if ($existingSppm) {
                    throw new \Exception("Ditemukan duplikat SPPM di dalam database untuk nomor: {$noSppm}");
                }

                $sppm = InSppm::create([
                    'sppm_no'              => $noSppm,
                    'sppm_date'            => $tglSppm,
                    'no_bappm'             => $noBappm, 
                    'material_category_id' => $this->categoryId,
                    'warehouse_id'         => $warehouseId,
                    'notes'                => 'Import otomatis via Excel',
                    'status'               => 'completed',
                    'created_by'           => auth()->id(),
                    'updated_by'           => auth()->id()
                ]);

                $log = InLog::create([
                    'in_sppm_id'   => $sppm->id,
                    'batch_number' => 1,
                    'receive_date' => $tglPenerimaan,
                    'receiver_name'=> auth()->user()->name ?? 'Admin Gudang',
                    'notes'        => 'Import otomatis via Excel'
                ]);

                $serialParsed = $parseSerial($nomorSeriStr);

                // Tangkap Harga Satuan dari kolom paling kanan (Kolom indeks ke: 6 + Total Jenis Material)
                $priceIndex = 6 + $flatMaterials->count();
                $rawGlobalPrice = $row[$priceIndex] ?? 0;
                $globalPrice = is_numeric($rawGlobalPrice) ? (float) $rawGlobalPrice : (float) str_replace(['.', ','], '', $rawGlobalPrice);

                // Mulai membaca kolom materiil dinamis (Dimulai dari index ke-6)
                foreach ($flatMaterials as $idx => $material) {
                    $colQtyIndex = 6 + $idx; 
                    
                    // Bersihkan angka Qty
                    $rawQty = $row[$colQtyIndex] ?? 0;
                    $qty = is_numeric($rawQty) ? (int) $rawQty : (int) str_replace(['.', ','], '', $rawQty);

                    // Terapkan harga HANYA jika materiel ini adalah Ismain (Induk)
                    $isMain = ($material->ismain == 1 || $material->is_main == 1);
                    $price = $isMain ? $globalPrice : 0;
                    $totalPrice = $qty * $price;

                    // Siapkan data Prefix dan Seri 
                    $isSerialized = ($material->pakai_seri == 1);
                    $finalPrefix = $isSerialized ? $serialParsed['prefix'] : null;
                    $finalStart  = $isSerialized ? $serialParsed['start'] : null;
                    $finalEnd    = $isSerialized ? $serialParsed['end'] : null;

                    // Selalu Rekam InDetail (Termasuk saat QTY 0)
                    InDetail::create([
                        'in_sppm_id'        => $sppm->id,
                        'material_id'       => $material->id,
                        'target_qty'        => $qty,
                        'qty_huruf'         => null,
                        'harga_satuan'      => $price,
                        'harga_total'       => $totalPrice,
                        'sppm_serial_prefix'=> $finalPrefix,
                        'sppm_serial_start' => $finalStart,
                        'sppm_serial_end'   => $finalEnd,
                    ]);

                    // Proses fisik stok masuk ke InStock HANYA jika QTY > 0
                    if ($qty > 0) {
                        InStock::create([
                            'in_log_id'    => $log->id,
                            'material_id'  => $material->id,
                            'qty_received' => $qty,
                            'serial_prefix'=> $finalPrefix,
                            'serial_start' => $finalStart,
                            'serial_end'   => $finalEnd,
                        ]);
                    }
                }
                
                $insertedDataCount++;
                $importedSppms[] = $noSppm; 
            }
            
            if ($insertedDataCount === 0) {
                throw new \Exception("Sistem membaca file, tetapi tidak ada baris data yang valid. Pastikan TGL PENERIMAAN dan NO. SPPM terisi, serta susunan kolom tidak diubah.");
            }

            // --- CATAT LOG SISTEM ---
            SystemLog::create([
                'user_id'    => auth()->id(),
                'username'   => auth()->user()->name ?? 'Sistem',
                'action'     => 'IMPORT',
                'table_name' => 'DOKUMEN SPPM',
                'new_values' => [
                    'Total Baris Sukses'  => $insertedDataCount,
                    'Daftar SPPM Masuk'   => implode(', ', $importedSppms)
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e; 
        }
    }
}
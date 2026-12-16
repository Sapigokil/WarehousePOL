<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaterialController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $limit = $request->input('limit', 10);
        $category_id = $request->input('category_id');

        // Trik agar tetap menggunakan LengthAwarePaginator saat memilih 'ALL'
        $perPage = $limit === 'all' ? 999999 : $limit;

        $materials = Material::with(['category', 'children' => function($query) {
                $query->orderBy('nomor_urut', 'ASC');
            }])
            ->select('materials.*')
            ->leftJoin('material_categories', 'materials.material_category_id', '=', 'material_categories.id')
            ->whereNull('materials.parent_id')
            ->when($search, function ($query, $search) {
                return $query->where(function($q) use ($search) {
                    $q->where('materials.name', 'like', '%' . $search . '%')
                      ->orWhere('materials.code', 'like', '%' . $search . '%')
                      ->orWhereHas('category', function ($cq) use ($search) {
                          $cq->where('name', 'like', '%' . $search . '%');
                      })
                      ->orWhereHas('children', function ($cq) use ($search) {
                          $cq->where('name', 'like', '%' . $search . '%');
                      });
                });
            })
            ->when($category_id, function ($query, $category_id) {
                return $query->where('materials.material_category_id', $category_id);
            })
            ->orderBy('material_categories.nomor_urut', 'ASC')
            ->orderBy('materials.nomor_urut', 'ASC')
            ->paginate($perPage)
            ->withQueryString();

        $categories = MaterialCategory::orderBy('nomor_urut', 'asc')->get();

        return view('materials.index', compact('materials', 'categories', 'search', 'limit', 'category_id'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id'            => 'nullable|exists:materials,id',
            'code'                 => 'nullable|string|max:50|unique:materials,code',
            'name'                 => 'required_if:tipe_input,tunggal|string|max:255|nullable',
            'material_category_id' => 'required|exists:material_categories,id',
            'satuan'               => 'nullable|string|max:50',
            'minimal_stok'         => 'nullable|numeric',
            'rate_usage'           => 'nullable|integer|min:0',
            'pakai_seri'           => 'nullable|boolean',
            'tanpa_prefix'         => 'nullable|boolean',
            'ismain'               => 'nullable|integer|in:0,1',
            'jmlxinduk'            => 'nullable|integer|in:0,1',
            'keterangan'           => 'nullable|string',
            'is_harga'             => 'nullable|boolean',
        ]);

        $tipeInput = $request->input('tipe_input', 'tunggal');

        if ($tipeInput == 'tunggal') {
            // --- LOGIKA PENYIMPANAN BARANG TUNGGAL ---
            $validated['ismain'] = $request->input('ismain', 0);
            $validated['jmlxinduk'] = ($validated['ismain'] == 1) ? 0 : $request->input('jmlxinduk', 0);
            $validated['pakai_seri'] = $request->input('pakai_seri') == 1 ? 1 : 0;
            $validated['tanpa_prefix'] = ($validated['pakai_seri'] == 1 && $request->input('tanpa_prefix') == 1) ? 1 : 0;
            $validated['is_harga'] = $request->input('is_harga') == 1 ? 1 : 0;
            $validated['rate_usage'] = $request->input('rate_usage', 0) ?? 0;
            
            if (!$request->filled('nomor_urut')) {
                $maxUrut = Material::where('material_category_id', $validated['material_category_id'])->max('nomor_urut');
                $validated['nomor_urut'] = $maxUrut ? $maxUrut + 1 : 1;
            } else {
                $validated['nomor_urut'] = $request->input('nomor_urut');
            }

            Material::create($validated);

        } else {
            // --- LOGIKA PENYIMPANAN BARANG BERKELOMPOK (INDUK + VARIAN) ---
            $request->validate([
                'parent_name'             => 'required|string|max:255',
                'variants'                => 'required|array|min:1',
                'variants.*.name'         => 'required|string|max:255',
                'variants.*.satuan'       => 'nullable|string',
                'variants.*.minimal_stok' => 'nullable|numeric',
                'variants.*.rate_usage'   => 'nullable|integer|min:0',
            ]);

            // Gunakan DB Transaction agar aman jika ada satu anak yang gagal
            DB::transaction(function () use ($request, $validated) {
                
                // 1. Siapkan & Buat Induk (Parent)
                $parentData = [
                    'name'                 => $request->input('parent_name'),
                    'code'                 => $request->input('parent_code'),
                    'material_category_id' => $validated['material_category_id'],
                    'satuan'               => '-', // Induk diset strip
                    'keterangan'           => $request->input('parent_keterangan'),
                    'is_harga'             => $request->input('parent_is_harga', 0) == 1 ? 1 : 0,
                    'ismain'               => 0,
                    'jmlxinduk'            => 0,
                    'pakai_seri'           => 0,
                    'tanpa_prefix'         => 0,
                    'rate_usage'           => $request->input('parent_rate_usage', 0) ?? 0,
                ];

                if (!$request->filled('nomor_urut')) {
                    $maxUrut = Material::where('material_category_id', $validated['material_category_id'])->max('nomor_urut');
                    $parentData['nomor_urut'] = $maxUrut ? $maxUrut + 1 : 1;
                } else {
                    $parentData['nomor_urut'] = $request->input('nomor_urut');
                }

                $parentMaterial = Material::create($parentData);

                // 2. Buat Anak-anaknya (Variants)
                $childUrut = 1;
                
                foreach ($request->variants as $variant) {
                    $pakaiSeri = isset($variant['pakai_seri']) && $variant['pakai_seri'] == 1 ? 1 : 0;
                    $tanpaPrefix = ($pakaiSeri == 1 && isset($variant['tanpa_prefix']) && $variant['tanpa_prefix'] == 1) ? 1 : 0;

                    Material::create([
                        'parent_id'            => $parentMaterial->id,
                        'name'                 => $variant['name'],
                        'code'                 => null, 
                        'keterangan'           => null, 
                        'material_category_id' => $validated['material_category_id'],
                        'satuan'               => $variant['satuan'] ?? '-',
                        'minimal_stok'         => $variant['minimal_stok'] ?? 0,
                        'rate_usage'           => $variant['rate_usage'] ?? 0,
                        'pakai_seri'           => $pakaiSeri,
                        'tanpa_prefix'         => $tanpaPrefix,
                        'is_harga'             => isset($variant['is_harga']) && $variant['is_harga'] == 1 ? 1 : 0,
                        'ismain'               => 0,
                        'jmlxinduk'            => 0,
                        'nomor_urut'           => $childUrut++,
                    ]);
                }
            });
        }

        if ($request->input('submit_action') == 'save_new') {
            return redirect()->back()->with('success', 'Material berhasil ditambahkan. Silakan tambah data lagi.')->withInput();
        }

        return redirect()->back()->with('success', 'Material berhasil ditambahkan.');
    }

    public function update(Request $request, Material $material)
    {
        $hasChildren = $material->children()->exists();

        // 1. Sesuaikan aturan validasi dinamis berdasarkan jenis datanya
        $validated = $request->validate([
            'parent_id'            => 'nullable|exists:materials,id',
            'code'                 => 'nullable|string|max:50|unique:materials,code,' . $material->id,
            'name'                 => $hasChildren ? 'nullable' : 'required|string|max:255',
            'parent_name'          => $hasChildren ? 'required|string|max:255' : 'nullable',
            'material_category_id' => 'required|exists:material_categories,id',
            'satuan'               => 'nullable|string|max:50',
            'minimal_stok'         => 'nullable|numeric',
            'rate_usage'           => 'nullable|integer|min:0',
            'pakai_seri'           => 'nullable|boolean',
            'tanpa_prefix'         => 'nullable|boolean',
            'ismain'               => 'nullable|integer|in:0,1',
            'jmlxinduk'            => 'nullable|integer|in:0,1',
            'keterangan'           => 'nullable|string',
            'is_harga'             => 'nullable|boolean', 
            'nomor_urut'           => 'nullable|integer',
        ]);

        // 2. Jika ini kelompok, pindahkan isi parent_name ke index 'name' agar tersimpan ke kolom database 'name'
        if ($hasChildren && $request->filled('parent_name')) {
            $validated['name'] = $request->input('parent_name');
        }

        // Aturan logika ismain & jmlxinduk
        if ($hasChildren || !empty($material->parent_id)) {
            $validated['ismain'] = 0;
            $validated['jmlxinduk'] = 0;
        } else {
            $validated['ismain'] = $request->input('ismain', 0);
            if ($validated['ismain'] == 1) {
                $validated['jmlxinduk'] = 0;
            } else {
                $validated['jmlxinduk'] = $request->input('jmlxinduk', 0);
            }
        }

        $validated['pakai_seri'] = $request->input('pakai_seri') == 1 ? 1 : 0;
        $validated['tanpa_prefix'] = ($validated['pakai_seri'] == 1 && $request->input('tanpa_prefix') == 1) ? 1 : 0;
        $validated['is_harga'] = $request->input('is_harga') == 1 ? 1 : 0; 
        $validated['rate_usage'] = $request->input('rate_usage', 0) ?? 0;
        
        if ($request->filled('nomor_urut')) {
             $validated['nomor_urut'] = $request->input('nomor_urut');
        }

        $material->update($validated);

        if ($hasChildren) {
            $material->children()->update([
                'material_category_id' => $validated['material_category_id']
            ]);
        }

        return redirect()->back()->with('success', 'Material berhasil diperbarui.');
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'items'              => 'required|array',
            'items.*.id'         => 'required|exists:materials,id',
            'items.*.nomor_urut' => 'required|numeric'
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->items as $item) {
                Material::where('id', $item['id'])->update([
                    'nomor_urut' => $item['nomor_urut']
                ]);
            }
        });

        return response()->json(['status' => 'success', 'message' => 'Urutan komoditas berhasil disinkronisasi.']);
    }

    public function destroy($id)
    {
        $material = Material::findOrFail($id);
        Material::where('parent_id', $material->id)->delete();
        $material->delete();

        return redirect()->route('materials.index')->with('success', 'Data master barang berhasil dihapus.');
    }
}
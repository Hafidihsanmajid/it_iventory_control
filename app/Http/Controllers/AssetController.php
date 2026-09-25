<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function create(): View
    {
        return view('assets.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::table('assets')->insert($data);

        return redirect()->route('assets.index')->with('success', 'Data aset berhasil ditambahkan.');
    }

    public function edit(int $asset): View
    {
        $item = DB::table('assets')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
            ->select('assets.*', 'locations.name as location', 'employees.name as user_name')
            ->where('assets.id', $asset)
            ->whereNull('assets.deleted_at')
            ->firstOrFail();

        return view('assets.form', [...$this->formData(), 'item' => $item]);
    }

    public function update(Request $request, int $asset): RedirectResponse
    {
        $data = $this->validated($request, $asset);
        $data['updated_at'] = now();

        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->update($data);

        return back()->with('success', 'Data aset berhasil diperbarui.');
    }

    public function distribute(Request $request, int $asset): RedirectResponse
    {
        $currentAsset = DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->firstOrFail();

        $data = $request->validate([
            'department_id' => ['nullable', 'exists:departments,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'user_name' => ['nullable', 'string', 'max:255'],
            'distribution_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $locationId = null;

        if (! empty($data['department_id'])) {
            $department = DB::table('departments')->where('id', $data['department_id'])->first();
            if ($department) {
                $location = DB::table('locations')
                    ->where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', [strtolower($department->name)])
                    ->first();

                if (! $location) {
                    $locationId = DB::table('locations')->insertGetId([
                        'code' => 'LOC-' . strtoupper(substr(uniqid(), -8)),
                        'name' => $department->name,
                        'type' => 'office',
                        'description' => 'Departemen ' . $department->name,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $locationId = $location->id;
                }
            }
        } elseif (! empty($data['location_id'])) {
            $locationId = $data['location_id'];
        } elseif (! empty($data['location_name'])) {
            $locationName = trim($data['location_name']);
            $locationId = DB::table('locations')
                ->where('is_active', true)
                ->whereRaw('LOWER(name) = ?', [strtolower($locationName)])
                ->value('id');

            if (! $locationId) {
                $locationId = DB::table('locations')->insertGetId([
                    'code' => 'LOC-' . strtoupper(substr(uniqid(), -8)),
                    'name' => $locationName,
                    'type' => 'office',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $employeeId = $data['employee_id'] ?? null;
        if (! $employeeId && ! empty($data['user_name'])) {
            $userName = trim($data['user_name']);
            $employeeId = DB::table('employees')
                ->where('is_active', true)
                ->whereRaw('LOWER(name) = ?', [strtolower($userName)])
                ->value('id');

            if (! $employeeId) {
                $departmentId = DB::table('departments')->where('is_active', true)->value('id');
                $employeeId = DB::table('employees')->insertGetId([
                    'employee_number' => 'AUTO-' . strtoupper(substr(uniqid(), -8)),
                    'name' => $userName,
                    'department_id' => $departmentId,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (! $locationId || ! $employeeId) {
            return back()->withErrors(['message' => 'Lokasi tujuan dan penerima harus dipilih atau diisi.']);
        }

        $distributionDate = $data['distribution_date'];
        $movementDate = Carbon::parse($distributionDate)->setTime(now()->hour, now()->minute, now()->second);

        DB::transaction(function () use ($data, $asset, $request, $currentAsset, $locationId, $employeeId, $distributionDate, $movementDate): void {
            DB::table('assets')->where('id', $asset)->update([
                'location_id' => $locationId,
                'employee_id' => $employeeId,
                'status' => 'assigned',
                'distribution_date' => $distributionDate,
                'is_returned' => false,
                'updated_at' => now(),
            ]);

            DB::table('asset_movements')->insert([
                'asset_id' => $asset,
                'movement_type' => 'assign',
                'from_location_id' => $currentAsset->location_id,
                'to_location_id' => $locationId,
                'from_employee_id' => $currentAsset->employee_id,
                'to_employee_id' => $employeeId,
                'movement_date' => $movementDate,
                'notes' => $data['notes'] ?? null,
                'performed_by' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('assets.distribution')->with('success', 'Aset berhasil didistribusikan.');
    }

    public function relocate(Request $request, int $asset): RedirectResponse
    {
        $currentAsset = DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->firstOrFail();

        $isStorageIt = $request->input('department_id') === 'storage_it';

        $rules = [
            'department_id' => ['required', function ($attribute, $value, $fail) {
                if ($value !== 'storage_it' && ! DB::table('departments')->where('id', $value)->exists()) {
                    $fail('Departemen tujuan tidak valid.');
                }
            }],
            'employee_id' => [$isStorageIt ? 'nullable' : 'required', $isStorageIt ? 'nullable' : 'exists:employees,id'],
            'distribution_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ];

        $data = $request->validate($rules, [
            'department_id.required' => 'Departemen tujuan wajib dipilih.',
            'employee_id.required' => 'Penerima baru wajib dipilih.',
            'distribution_date.required' => 'Tanggal pindah wajib diisi.',
        ]);

        $movementDate = Carbon::parse($data['distribution_date'])->setTime(now()->hour, now()->minute, now()->second);

        if ($isStorageIt) {
            $storageLocation = DB::table('locations')
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('code', 'IT-WH')
                        ->orWhereRaw('LOWER(name) = ?', ['storage it']);
                })
                ->orderBy('id')
                ->first();

            $locationId = $storageLocation ? $storageLocation->id : 1;

            DB::transaction(function () use ($data, $asset, $request, $currentAsset, $locationId, $movementDate): void {
                DB::table('assets')->where('id', $asset)->update([
                    'location_id' => $locationId,
                    'employee_id' => null,
                    'distribution_date' => null,
                    'status' => 'available',
                    'is_returned' => true,
                    'updated_at' => now(),
                ]);

                DB::table('asset_movements')->insert([
                    'asset_id' => $asset,
                    'movement_type' => 'return',
                    'from_location_id' => $currentAsset->location_id,
                    'to_location_id' => $locationId,
                    'from_employee_id' => $currentAsset->employee_id,
                    'to_employee_id' => null,
                    'movement_date' => $movementDate,
                    'notes' => $data['notes'] ?: 'Kembali ke Storage IT',
                    'performed_by' => $request->user()?->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return back()->with('success', 'Aset berhasil dipindahkan ke Storage IT.');
        }

        $department = DB::table('departments')->where('id', $data['department_id'])->firstOrFail();

        $location = DB::table('locations')
            ->where('is_active', true)
            ->whereRaw('LOWER(name) = ?', [strtolower($department->name)])
            ->first();

        if (! $location) {
            $locationId = DB::table('locations')->insertGetId([
                'code' => 'LOC-' . strtoupper(substr(uniqid(), -8)),
                'name' => $department->name,
                'type' => 'office',
                'description' => 'Departemen ' . $department->name,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $locationId = $location->id;
        }

        DB::transaction(function () use ($data, $asset, $request, $currentAsset, $locationId, $movementDate, $department): void {
            DB::table('assets')->where('id', $asset)->update([
                'location_id' => $locationId,
                'employee_id' => $data['employee_id'],
                'distribution_date' => $data['distribution_date'],
                'status' => 'assigned',
                'is_returned' => false,
                'updated_at' => now(),
            ]);

            DB::table('asset_movements')->insert([
                'asset_id' => $asset,
                'movement_type' => 'relocate',
                'from_location_id' => $currentAsset->location_id,
                'to_location_id' => $locationId,
                'from_employee_id' => $currentAsset->employee_id,
                'to_employee_id' => $data['employee_id'],
                'movement_date' => $movementDate,
                'notes' => $data['notes'] ?: 'Pindah aset ke ' . $department->name,
                'performed_by' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Aset berhasil dipindahkan.');
    }

    public function destroy(int $asset): RedirectResponse
    {
        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Data aset berhasil dihapus.');
    }

    public function scrapIndex(Request $request): View|RedirectResponse
    {
        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', 'all');
        $condition = (string) $request->query('condition', 'all');
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        if ($filter === 'sold') {
            return redirect()->route('scrapt.history');
        }

        $fiveYearsAgo = Carbon::now()->subYears(5)->format('Y-m-d');

        // Base query for actual fix assets (assigned devices) that are not sold
        $baseScrapQuery = DB::table('assets')
            ->whereNull('deleted_at')
            ->whereNotNull('employee_id')
            ->where(function ($q) {
                $q->whereNull('scrap_status')
                    ->orWhere('scrap_status', '!=', 'sold');
            })
            ->where('status', '!=', 'disposed');

        // Summary metrics
        $totalAssets = (clone $baseScrapQuery)->count();
        $recommendedCount = (clone $baseScrapQuery)
            ->where(function ($q) use ($fiveYearsAgo) {
                $q->where('condition', 'damaged')
                    ->orWhere(function ($sub) use ($fiveYearsAgo) {
                        $sub->whereNotNull('purchase_date')
                            ->where('purchase_date', '<', $fiveYearsAgo);
                    });
            })
            ->count();
        $readyCount = (clone $baseScrapQuery)->where('scrap_status', 'ready_to_sell')->count();

        // Sold metrics for riwayat scrapt reference
        $soldQuery = DB::table('assets')
            ->whereNull('deleted_at')
            ->where('scrap_status', 'sold');
        $soldCount = (clone $soldQuery)->count();
        $totalSoldPrice = (float) (clone $soldQuery)->sum('scrap_price');

        $query = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select(
                'assets.*',
                'asset_categories.name as asset_category',
                'locations.name as location',
                'employees.name as user_name',
                'employees.employee_number as user_employee_number',
                'departments.name as user_department'
            )
            ->whereNull('assets.deleted_at')
            ->whereNotNull('assets.employee_id')
            ->where(function ($q) {
                $q->whereNull('assets.scrap_status')
                    ->orWhere('assets.scrap_status', '!=', 'sold');
            })
            ->where('assets.status', '!=', 'disposed');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('assets.device_name', 'like', $like)
                    ->orWhere('assets.asset_code', 'like', $like)
                    ->orWhere('assets.serial_number', 'like', $like)
                    ->orWhere('assets.model', 'like', $like)
                    ->orWhere('assets.scrap_buyer', 'like', $like)
                    ->orWhere('assets.scrap_notes', 'like', $like)
                    ->orWhere('locations.name', 'like', $like)
                    ->orWhere('employees.name', 'like', $like)
                    ->orWhere('asset_categories.name', 'like', $like);
            });
        }

        if ($filter === 'recommendation') {
            $query->where(function ($q) use ($fiveYearsAgo) {
                $q->where('assets.condition', 'damaged')
                    ->orWhere(function ($sub) use ($fiveYearsAgo) {
                        $sub->whereNotNull('purchase_date')
                            ->where('purchase_date', '<', $fiveYearsAgo);
                    });
            });
        } elseif ($filter === 'ready') {
            $query->where('assets.scrap_status', 'ready_to_sell');
        }

        if ($condition !== 'all' && $condition !== '') {
            $query->where('assets.condition', $condition);
        }

        if ($categoryId) {
            $query->where('assets.asset_category_id', $categoryId);
        }

        if ($filter === 'recommendation') {
            $query->orderByRaw("CASE WHEN assets.condition = 'damaged' THEN 0 ELSE 1 END")
                ->orderBy('assets.purchase_date');
        } else {
            $query->orderByDesc('assets.is_scrap')->orderBy('assets.asset_code');
        }

        $items = $query->paginate($perPage)->withQueryString();

        $categories = DB::table('asset_categories')->where('is_active', true)->orderBy('name')->get();

        return view('assets.scrap', [
            'title' => 'Srap Aset',
            'description' => 'Daftar aset IT aktual untuk evaluasi dan penjualan aset lama & rusak (Scrap Aset).',
            'items' => $items,
            'categories' => $categories,
            'search' => $search,
            'filter' => $filter,
            'condition' => $condition,
            'categoryId' => $categoryId,
            'perPage' => $perPage,
            'totalAssets' => $totalAssets,
            'recommendedCount' => $recommendedCount,
            'readyCount' => $readyCount,
            'soldCount' => $soldCount,
            'totalSoldPrice' => $totalSoldPrice,
        ]);
    }

    public function sellScrap(Request $request, int $asset): RedirectResponse
    {
        $currentAsset = DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->firstOrFail();

        $data = $request->validate([
            'scrap_status' => ['required', 'in:ready_to_sell,sold'],
            'condition' => ['nullable', 'string', 'max:30'],
            'scrap_date' => ['required', 'date'],
            'scrap_price' => ['nullable', 'numeric', 'min:0'],
            'scrap_buyer' => ['nullable', 'string', 'max:255'],
            'scrap_notes' => ['nullable', 'string'],
        ], [
            'scrap_status.required' => 'Status penjualan wajib dipilih.',
            'scrap_date.required' => 'Tanggal penjualan wajib diisi.',
        ]);

        DB::transaction(function () use ($data, $asset, $request, $currentAsset): void {
            $updateData = [
                'is_scrap' => true,
                'scrap_status' => $data['scrap_status'],
                'scrap_date' => $data['scrap_date'],
                'scrap_price' => $data['scrap_price'] ?? null,
                'scrap_buyer' => $data['scrap_buyer'] ?? null,
                'scrap_notes' => $data['scrap_notes'] ?? null,
                'updated_at' => now(),
            ];

            if (! empty($data['condition'])) {
                $updateData['condition'] = $data['condition'];
            }

            if ($data['scrap_status'] === 'sold') {
                $updateData['status'] = 'disposed';
            }

            DB::table('assets')->where('id', $asset)->update($updateData);

            if ($data['scrap_status'] === 'sold') {
                $priceFormatted = ! empty($data['scrap_price']) ? 'Rp ' . number_format((float) $data['scrap_price'], 0, ',', '.') : '-';
                $buyer = $data['scrap_buyer'] ?: 'Pengepul / Pembeli';
                $notes = "Penjualan Aset Scrap ({$buyer}, Harga: {$priceFormatted})";
                if (! empty($data['scrap_notes'])) {
                    $notes .= ". Catatan: " . $data['scrap_notes'];
                }

                DB::table('asset_movements')->insert([
                    'asset_id' => $asset,
                    'movement_type' => 'scrap',
                    'from_location_id' => $currentAsset->location_id,
                    'to_location_id' => null,
                    'from_employee_id' => $currentAsset->employee_id,
                    'to_employee_id' => null,
                    'movement_date' => Carbon::parse($data['scrap_date'])->setTime(now()->hour, now()->minute, now()->second),
                    'notes' => $notes,
                    'performed_by' => $request->user()?->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $msg = $data['scrap_status'] === 'sold'
            ? 'Aset berhasil dicatat sebagai terjual (scrap) dan dipindahkan ke Riwayat Scrapt.'
            : 'Aset berhasil ditandai sebagai Siap Dijual.';

        return back()->with('success', $msg);
    }

    public function cancelScrap(int $asset): RedirectResponse
    {
        $currentAsset = DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->firstOrFail();

        DB::table('assets')->where('id', $asset)->update([
            'is_scrap' => false,
            'scrap_status' => null,
            'scrap_date' => null,
            'scrap_price' => null,
            'scrap_buyer' => null,
            'scrap_notes' => null,
            'status' => $currentAsset->employee_id ? 'assigned' : 'available',
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status scrap / penjualan aset berhasil dibatalkan.');
    }

    public function exportScrap(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', 'all');
        $condition = (string) $request->query('condition', 'all');
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        $fiveYearsAgo = Carbon::now()->subYears(5)->format('Y-m-d');

        $query = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
            ->select(
                'assets.*',
                'asset_categories.name as asset_category',
                'locations.name as location',
                'employees.name as user_name'
            )
            ->whereNull('assets.deleted_at')
            ->whereNotNull('assets.employee_id')
            ->where(function ($q) {
                $q->whereNull('assets.scrap_status')
                    ->orWhere('assets.scrap_status', '!=', 'sold');
            })
            ->where('assets.status', '!=', 'disposed');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('assets.device_name', 'like', $like)
                    ->orWhere('assets.asset_code', 'like', $like)
                    ->orWhere('assets.serial_number', 'like', $like)
                    ->orWhere('assets.model', 'like', $like)
                    ->orWhere('assets.scrap_buyer', 'like', $like)
                    ->orWhere('assets.scrap_notes', 'like', $like)
                    ->orWhere('locations.name', 'like', $like)
                    ->orWhere('employees.name', 'like', $like)
                    ->orWhere('asset_categories.name', 'like', $like);
            });
        }

        if ($filter === 'recommendation') {
            $query->where(function ($q) use ($fiveYearsAgo) {
                $q->where('assets.condition', 'damaged')
                    ->orWhere(function ($sub) use ($fiveYearsAgo) {
                        $sub->whereNotNull('assets.purchase_date')
                            ->where('assets.purchase_date', '<', $fiveYearsAgo);
                    });
            });
        } elseif ($filter === 'ready') {
            $query->where('assets.scrap_status', 'ready_to_sell');
        }

        if ($condition !== 'all' && $condition !== '') {
            $query->where('assets.condition', $condition);
        }

        if ($categoryId) {
            $query->where('assets.asset_category_id', $categoryId);
        }

        $items = $query->orderBy('assets.asset_code')->get();

        return response()->streamDownload(function () use ($items): void {
            echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:10pt}th{background:#b34d38;color:#fff;font-weight:bold;text-align:center}th,td{border:1px solid #d9c4bf;padding:7px 10px}td{vertical-align:top}tr:nth-child(even){background:#fcf5f3}</style></head><body><h2>Daftar Srap Aset &amp; Penjualan Aset IT</h2><table><thead><tr><th style="width:45px">No.</th><th style="width:130px">No. Aset</th><th style="width:160px">Nama Device</th><th style="width:140px">Kategori</th><th style="width:140px">Serial Number</th><th style="width:120px">Tgl Beli</th><th style="width:100px">Usia Aset</th><th style="width:100px">Kondisi</th><th style="width:130px">Lokasi / Pemakai</th><th style="width:120px">Status Jual</th><th style="width:120px">Tgl Jual/Scrap</th><th style="width:130px">Harga Jual (Rp)</th><th style="width:160px">Pembeli / Pengepul</th><th style="width:200px">Catatan / Alasan</th></tr></thead><tbody>';
            foreach ($items as $index => $item) {
                $age = '-';
                if ($item->purchase_date) {
                    $pDate = Carbon::parse($item->purchase_date);
                    $y = (int) $pDate->diffInYears(now());
                    $m = (int) ($pDate->diffInMonths(now()) % 12);
                    $age = $y > 0 ? "{$y} thn {$m} bln" : "{$m} bln";
                }
                $cond = match ($item->condition) {
                    'damaged' => 'Rusak',
                    'good' => 'Baik',
                    'normal' => 'Normal',
                    default => ucfirst((string) $item->condition),
                };
                $scrapStatus = match ($item->scrap_status) {
                    'ready_to_sell' => 'Siap Dijual',
                    'sold' => 'Terjual',
                    default => 'Belum Dijual',
                };
                $price = $item->scrap_price ? number_format((float) $item->scrap_price, 0, ',', '.') : '-';
                $soldDate = $item->scrap_date ? Carbon::parse($item->scrap_date)->format('d/m/Y') : '-';
                $purchDate = $item->purchase_date ? Carbon::parse($item->purchase_date)->format('d/m/Y') : '-';
                $locUser = ($item->location ?: '-') . ($item->user_name ? ' (' . $item->user_name . ')' : '');

                echo '<tr>';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . e($item->asset_code) . '</td>';
                echo '<td>' . e($item->device_name ?: '-') . '</td>';
                echo '<td>' . e($item->asset_category ?: '-') . '</td>';
                echo '<td>' . e($item->serial_number ?: '-') . '</td>';
                echo '<td>' . e($purchDate) . '</td>';
                echo '<td>' . e($age) . '</td>';
                echo '<td>' . e($cond) . '</td>';
                echo '<td>' . e($locUser) . '</td>';
                echo '<td>' . e($scrapStatus) . '</td>';
                echo '<td>' . e($soldDate) . '</td>';
                echo '<td style="text-align:right">' . e($price) . '</td>';
                echo '<td>' . e($item->scrap_buyer ?: '-') . '</td>';
                echo '<td>' . e($item->scrap_notes ?: '-') . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, 'data-srap-aset-' . now()->format('YmdHis') . '.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    public function scraptHistory(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $baseQuery = DB::table('assets')
            ->whereNull('deleted_at')
            ->where('scrap_status', 'sold');

        $totalScrapped = (clone $baseQuery)->count();
        $totalScrapPrice = (float) (clone $baseQuery)->sum('scrap_price');
        $avgScrapPrice = $totalScrapped > 0 ? (float) ($totalScrapPrice / $totalScrapped) : 0;
        $uniqueBuyers = (clone $baseQuery)->whereNotNull('scrap_buyer')->where('scrap_buyer', '!=', '')->distinct('scrap_buyer')->count('scrap_buyer');

        $query = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
            ->select(
                'assets.*',
                'asset_categories.name as asset_category',
                'locations.name as location',
                'employees.name as user_name'
            )
            ->whereNull('assets.deleted_at')
            ->where('assets.scrap_status', 'sold');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('assets.device_name', 'like', $like)
                    ->orWhere('assets.asset_code', 'like', $like)
                    ->orWhere('assets.serial_number', 'like', $like)
                    ->orWhere('assets.model', 'like', $like)
                    ->orWhere('assets.scrap_buyer', 'like', $like)
                    ->orWhere('assets.scrap_notes', 'like', $like)
                    ->orWhere('asset_categories.name', 'like', $like);
            });
        }

        if ($categoryId) {
            $query->where('assets.asset_category_id', $categoryId);
        }

        if (! empty($startDate)) {
            $query->whereDate('assets.scrap_date', '>=', $startDate);
        }

        if (! empty($endDate)) {
            $query->whereDate('assets.scrap_date', '<=', $endDate);
        }

        $items = $query->orderByDesc('assets.scrap_date')->orderByDesc('assets.id')->paginate($perPage)->withQueryString();

        $categories = DB::table('asset_categories')->where('is_active', true)->orderBy('name')->get();

        return view('assets.scrap-history', [
            'title' => 'Riwayat Scrapt',
            'description' => 'Riwayat lengkap aset yang telah diproses scrap / terjual beserta informasi pembeli dan nilai penjualan.',
            'items' => $items,
            'categories' => $categories,
            'search' => $search,
            'categoryId' => $categoryId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'perPage' => $perPage,
            'totalScrapped' => $totalScrapped,
            'totalScrapPrice' => $totalScrapPrice,
            'avgScrapPrice' => $avgScrapPrice,
            'uniqueBuyers' => $uniqueBuyers,
        ]);
    }

    public function exportScraptHistory(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
            ->select(
                'assets.*',
                'asset_categories.name as asset_category',
                'locations.name as location',
                'employees.name as user_name'
            )
            ->whereNull('assets.deleted_at')
            ->where('assets.scrap_status', 'sold');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('assets.device_name', 'like', $like)
                    ->orWhere('assets.asset_code', 'like', $like)
                    ->orWhere('assets.serial_number', 'like', $like)
                    ->orWhere('assets.model', 'like', $like)
                    ->orWhere('assets.scrap_buyer', 'like', $like)
                    ->orWhere('assets.scrap_notes', 'like', $like)
                    ->orWhere('asset_categories.name', 'like', $like);
            });
        }

        if ($categoryId) {
            $query->where('assets.asset_category_id', $categoryId);
        }

        if (! empty($startDate)) {
            $query->whereDate('assets.scrap_date', '>=', $startDate);
        }

        if (! empty($endDate)) {
            $query->whereDate('assets.scrap_date', '<=', $endDate);
        }

        $items = $query->orderByDesc('assets.scrap_date')->orderByDesc('assets.id')->get();

        return response()->streamDownload(function () use ($items): void {
            echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:10pt}th{background:#b34d38;color:#fff;font-weight:bold;text-align:center}th,td{border:1px solid #d9c4bf;padding:7px 10px}td{vertical-align:top}tr:nth-child(even){background:#fcf5f3}</style></head><body><h2>Riwayat Scrapt &amp; Penjualan Aset IT</h2><table><thead><tr><th style="width:45px">No.</th><th style="width:130px">No. Aset</th><th style="width:160px">Nama Device</th><th style="width:140px">Kategori</th><th style="width:140px">Serial Number</th><th style="width:120px">Tgl Terjual / Scrap</th><th style="width:130px">Harga Jual (Rp)</th><th style="width:170px">Pembeli / Pengepul</th><th style="width:100px">Kondisi</th><th style="width:220px">Catatan / Alasan Scrap</th></tr></thead><tbody>';
            foreach ($items as $index => $item) {
                $cond = match ($item->condition) {
                    'damaged' => 'Rusak',
                    'good' => 'Baik',
                    'normal' => 'Normal',
                    default => ucfirst((string) $item->condition),
                };
                $price = $item->scrap_price ? number_format((float) $item->scrap_price, 0, ',', '.') : '-';
                $soldDate = $item->scrap_date ? Carbon::parse($item->scrap_date)->format('d/m/Y') : '-';

                echo '<tr>';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . e($item->asset_code) . '</td>';
                echo '<td>' . e($item->device_name ?: '-') . '</td>';
                echo '<td>' . e($item->asset_category ?: '-') . '</td>';
                echo '<td>' . e($item->serial_number ?: '-') . '</td>';
                echo '<td>' . e($soldDate) . '</td>';
                echo '<td style="text-align:right">' . e($price) . '</td>';
                echo '<td>' . e($item->scrap_buyer ?: '-') . '</td>';
                echo '<td>' . e($cond) . '</td>';
                echo '<td>' . e($item->scrap_notes ?: '-') . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, 'riwayat-scrapt-' . now()->format('YmdHis') . '.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    private function formData(): array
    {
        return [
            'categories' => DB::table('asset_categories')->where('is_active', true)->orderBy('name')->get(),
            'brands' => DB::table('brands')->orderBy('name')->get(),
            'suppliers' => DB::table('suppliers')->where('is_active', true)->orderBy('name')->get(),
            'locations' => DB::table('locations')->where('is_active', true)->orderBy('name')->get(),
            'departments' => DB::table('departments')->where('is_active', true)->orderBy('code')->get(),
            'employees' => DB::table('employees')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?int $asset = null): array
    {
        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:50', 'unique:assets,asset_code,' . $asset],
            'serial_number' => ['nullable', 'string', 'max:255', 'unique:assets,serial_number,' . $asset],
            'asset_category_id' => ['required', 'exists:asset_categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string'],
            'purchase_date' => ['nullable', 'date'],
            'distribution_date' => ['nullable', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'user_name' => ['nullable', 'string', 'max:255'],
            'condition' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
        ]);

        foreach (['serial_number', 'brand_id', 'supplier_id', 'device_name', 'model', 'employee_id', 'purchase_date', 'distribution_date', 'notes'] as $field) {
            if (($data[$field] ?? null) === '') {
                $data[$field] = null;
            }
        }

        $locationName = trim((string) ($data['location_name'] ?? ''));
        $locationId = null;

        if (! empty($data['department_id'])) {
            $department = DB::table('departments')->where('id', $data['department_id'])->first();
            if ($department) {
                $location = DB::table('locations')->where('is_active', true)->whereRaw('LOWER(name) = ?', [strtolower($department->name)])->first();
                $locationId = $location?->id;
                if (! $locationId) {
                    $locationId = DB::table('locations')->insertGetId([
                        'code' => 'LOC-' . strtoupper(substr(uniqid(), -8)),
                        'name' => $department->name,
                        'type' => 'office',
                        'description' => 'Departemen ' . $department->name,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (! $locationId) {
            if ($locationName !== '') {
                $location = DB::table('locations')->whereRaw('LOWER(name) = ?', [strtolower($locationName)])->first();
                $locationId = $location?->id;
            } elseif ($asset) {
                $locationId = DB::table('assets')->where('id', $asset)->value('location_id');
            } else {
                $locationId = DB::table('locations')
                    ->where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', ['storage it'])
                    ->value('id');
            }

            if (! $locationId) {
                $locationName = $locationName !== '' ? $locationName : 'Storage IT';
                $locationId = DB::table('locations')->insertGetId([
                    'code' => 'LOC-' . strtoupper(substr(uniqid(), -8)),
                    'name' => $locationName,
                    'type' => 'storage',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $data['location_id'] = $locationId;
        unset($data['location_name'], $data['department_id']);

        if ($request->has('employee_id')) {
            $data['employee_id'] = ! empty($data['employee_id']) ? (int) $data['employee_id'] : null;
        } elseif (! empty($data['user_name'])) {
            $userName = trim($data['user_name']);
            $employeeId = DB::table('employees')->whereRaw('LOWER(name) = ?', [strtolower($userName)])->value('id');

            if (! $employeeId) {
                $departmentId = DB::table('departments')->where('is_active', true)->value('id');
                $employeeId = DB::table('employees')->insertGetId([
                    'employee_number' => 'AUTO-' . strtoupper(substr(uniqid(), -8)),
                    'name' => $userName,
                    'department_id' => $departmentId,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $data['employee_id'] = $employeeId;
        } elseif ($asset) {
            $data['employee_id'] = DB::table('assets')->where('id', $asset)->value('employee_id');
        } else {
            $data['employee_id'] = null;
        }
        unset($data['user_name']);

        if ($request->has('distribution_date')) {
            $data['distribution_date'] = ! empty($data['distribution_date']) ? $data['distribution_date'] : null;
        } elseif ($asset) {
            $data['distribution_date'] = DB::table('assets')->where('id', $asset)->value('distribution_date');
        }

        $data['condition'] = $data['condition'] ?? 'good';
        $data['status'] = $data['status'] ?? ($data['employee_id'] ? 'assigned' : 'available');

        return $data;
    }
}
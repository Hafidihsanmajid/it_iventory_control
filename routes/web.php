<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\SupplyController;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'session.idle'])->group(function () {
    Route::get('/', function () {
        $baseAssets = DB::table('assets')
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('scrap_status')
                    ->orWhere('scrap_status', '!=', 'sold');
            })
            ->where('status', '!=', 'disposed');

        $activeAssetCount = (clone $baseAssets)->whereNotNull('employee_id')->count();
        $totalAssetCount = (clone $baseAssets)->count();
        $storageAssetCount = (clone $baseAssets)->whereNull('employee_id')->count();

        return view('welcome', [
            'activeAssetCount' => $activeAssetCount,
            'totalAssetCount' => $totalAssetCount,
            'storageAssetCount' => $storageAssetCount,
            'assetCount' => $totalAssetCount,
            'supplyCount' => DB::table('supply_items')->count(),
            'stockCount' => DB::table('supply_stocks')->sum('quantity'),
            'locationCount' => DB::table('locations')->count(),
            'activeLocationCount' => DB::table('locations')->where('is_active', true)->count(),
        ]);
    })->name('dashboard');

    Route::get('/maintenance/schedule-preventive', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $latestRepair = DB::table('repairs')
            ->select('asset_id', DB::raw('MAX(reported_at) as reported_at'))
            ->groupBy('asset_id');

        $items = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoinSub($latestRepair, 'latest_repairs', function ($join) {
                $join->on('assets.id', '=', 'latest_repairs.asset_id');
            })
            ->select('assets.id', 'assets.preventive_check_date', 'assets.checksheet_processed_at', 'asset_categories.name as asset_category', 'assets.device_name', 'assets.model', 'locations.name as location')
            ->whereNull('assets.deleted_at')
            ->when($categoryId, fn ($query) => $query->where('assets.asset_category_id', $categoryId))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($query) use ($like) {
                    $query->where('assets.asset_code', 'like', $like)
                        ->orWhere('assets.device_name', 'like', $like)
                        ->orWhere('asset_categories.name', 'like', $like)
                        ->orWhere('locations.name', 'like', $like)
                        ->orWhere('assets.model', 'like', $like);
                });
            })
            ->orderBy('assets.asset_code')
            ->paginate($perPage)
            ->withQueryString();

        return view('maintenance.index', [
            'title' => 'Maintenance',
            'items' => $items,
            'categories' => DB::table('asset_categories')->where('is_active', true)->orderBy('name')->get(),
        ]);
    })->name('schedule-preventive.index');

    Route::patch('/maintenance/schedule-preventive/{asset}', function (Request $request, int $asset) {
        $clearDate = $request->boolean('clear_date');
        $data = $request->validate([
            'preventive_check_date' => [$clearDate ? 'nullable' : 'required', 'date'],
        ]);

        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->update([
            'preventive_check_date' => $clearDate ? null : $data['preventive_check_date'],
            'checksheet_processed_at' => null,
            'actual_check_date' => null,
            'checksheet_notes' => null,
            'updated_at' => now(),
        ]);

        return redirect()->route('schedule-preventive.index', $request->only(['search', 'category_id', 'per_page']))->with('success', $clearDate ? 'Rencana pengecekan berhasil dihapus.' : 'Rencana pengecekan berhasil disimpan.');
    })->name('schedule-preventive.update');

    Route::post('/maintenance/schedule-preventive/{asset}/process', function (Request $request, int $asset) {
        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->whereNotNull('preventive_check_date')->update([
            'checksheet_processed_at' => now(),
            'actual_check_date' => null,
            'checksheet_notes' => null,
            'updated_at' => now(),
        ]);

        return redirect()->route('schedule-preventive.index', $request->only(['search', 'category_id', 'per_page']))->with('success', 'Data berhasil diproses ke checksheet.');
    })->name('schedule-preventive.process');

    Route::patch('/maintenance/checksheet/{asset}/condition', function (Request $request, int $asset) {
        $data = $request->validate([
            'condition' => ['required', 'in:good,normal,damaged'],
        ]);

        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->update([
            'condition' => $data['condition'],
            'updated_at' => now(),
        ]);

        return redirect()->route('checksheet.index')->with('success', 'Kondisi aset berhasil diperbarui.');
    })->name('checksheet.condition.update');

    Route::patch('/maintenance/checksheet/{asset}/check-date', function (Request $request, int $asset) {
        $data = $request->validate([
            'actual_check_date' => ['required', 'date'],
        ]);

        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->update([
            'actual_check_date' => $data['actual_check_date'],
            'updated_at' => now(),
        ]);

        return redirect()->route('checksheet.index')->with('success', 'Tanggal pengecekan berhasil diperbarui.');
    })->name('checksheet.date.update');

    Route::patch('/maintenance/checksheet/{asset}/notes', function (Request $request, int $asset) {
        $data = $request->validate([
            'checksheet_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::table('assets')->where('id', $asset)->whereNull('deleted_at')->update([
            'checksheet_notes' => ! empty($data['checksheet_notes']) ? trim($data['checksheet_notes']) : null,
            'updated_at' => now(),
        ]);

        return redirect()->route('checksheet.index')->with('success', 'Catatan checksheet berhasil diperbarui.');
    })->name('checksheet.notes.update');

    Route::get('/maintenance', function () {
        return redirect()->route('schedule-preventive.index');
    })->name('maintenance.index');

    Route::get('/maintenance/checksheet', function (Request $request) {
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        $items = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->whereNull('assets.deleted_at')
            ->whereNotNull('assets.preventive_check_date')
            ->whereNotNull('assets.checksheet_processed_at')
            ->when($categoryId, fn ($query) => $query->where('assets.asset_category_id', $categoryId))
            ->select('assets.id', 'assets.preventive_check_date', 'assets.actual_check_date', 'asset_categories.name as asset_category', 'assets.device_name', 'assets.model', 'locations.name as location', 'assets.condition', 'assets.checksheet_notes')
            ->orderBy('assets.preventive_check_date')
            ->get();

        $categories = DB::table('asset_categories')->where('is_active', true)->orderBy('name')->get();

        return view('maintenance.checksheet', [
            'title' => 'Checksheet',
            'items' => $items,
            'categories' => $categories,
            'selectedCategoryId' => $categoryId,
        ]);
    })->name('checksheet.index');

    Route::get('/maintenance/checksheet/export', function (Request $request) {
        $categoryId = $request->query('category_id');
        $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;

        $items = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->whereNull('assets.deleted_at')
            ->whereNotNull('assets.preventive_check_date')
            ->whereNotNull('assets.checksheet_processed_at')
            ->when($categoryId, fn ($query) => $query->where('assets.asset_category_id', $categoryId))
            ->select('assets.id', 'assets.preventive_check_date', 'assets.actual_check_date', 'asset_categories.name as asset_category', 'assets.device_name', 'assets.model', 'locations.name as location', 'assets.condition', 'assets.checksheet_notes')
            ->orderBy('assets.preventive_check_date')
            ->get();

        return response()->streamDownload(function () use ($items) {
            echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:10pt}th{background:#183a34;color:#fff;font-weight:bold;text-align:center}th,td{border:1px solid #b7c9bd;padding:7px 10px}td{vertical-align:top}tr:nth-child(even){background:#f2f7f3}</style></head><body><h2>Data Checksheet Aset IT</h2><table><thead><tr><th style="width:45px">No.</th><th style="width:160px">Kategori Aset</th><th style="width:160px">Nama Device</th><th style="width:200px">Model</th><th style="width:150px">Lokasi</th><th style="width:140px">Rencana Pengecekan</th><th style="width:140px">Tanggal Pengecekan</th><th style="width:100px">Kondisi</th><th style="width:220px">Catatan</th></tr></thead><tbody>';
            foreach ($items as $index => $item) {
                $cond = match ($item->condition) {
                    'good' => 'Bagus',
                    'normal' => 'Normal',
                    'damaged' => 'Rusak',
                    default => '-'
                };
                $rencana = $item->preventive_check_date ? \Carbon\Carbon::parse($item->preventive_check_date)->format('d/m/Y') : '-';
                $aktual = $item->actual_check_date ? \Carbon\Carbon::parse($item->actual_check_date)->format('d/m/Y') : '-';
                echo '<tr><td style="text-align:center">' . ($index + 1) . '</td><td>' . e($item->asset_category ?: '-') . '</td><td>' . e($item->device_name ?: '-') . '</td><td>' . e($item->model ?: '-') . '</td><td>' . e($item->location ?: '-') . '</td><td style="text-align:center">' . $rencana . '</td><td style="text-align:center">' . $aktual . '</td><td style="text-align:center">' . $cond . '</td><td>' . e($item->checksheet_notes ?: '-') . '</td></tr>';
            }
            echo '</tbody></table></body></html>';
        }, 'data-checksheet-' . now()->format('YmdHis') . '.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    })->name('checksheet.export');

    Route::get('/manajemen-sistem', function (Request $request) {
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 25, 50], true) ? $perPage : 10;

        $assetCodes = DB::table('asset_categories')->pluck('code');
        $maxAssetNum = 0;
        foreach ($assetCodes as $c) {
            if (preg_match('/^kset-(\d+)$/i', (string) $c, $matches)) {
                $maxAssetNum = max($maxAssetNum, (int) $matches[1]);
            }
        }
        $nextAssetCategoryCode = 'kset-' . str_pad((string) ($maxAssetNum + 1), 3, '0', STR_PAD_LEFT);

        $supplyCodes = DB::table('supply_categories')->pluck('code');
        $maxSupplyNum = 0;
        foreach ($supplyCodes as $c) {
            if (preg_match('/^kasu-(\d+)$/i', (string) $c, $matches)) {
                $maxSupplyNum = max($maxSupplyNum, (int) $matches[1]);
            }
        }
        $nextSupplyCategoryCode = 'kasu-' . str_pad((string) ($maxSupplyNum + 1), 3, '0', STR_PAD_LEFT);

        $deptCodes = DB::table('departments')->pluck('code');
        $maxDeptNum = 0;
        foreach ($deptCodes as $c) {
            if (preg_match('/^dept-(\d+)$/i', (string) $c, $matches)) {
                $maxDeptNum = max($maxDeptNum, (int) $matches[1]);
            }
        }
        $nextDepartmentCode = 'dept-' . str_pad((string) ($maxDeptNum + 1), 3, '0', STR_PAD_LEFT);

        $categories = DB::table('asset_categories')
            ->orderBy('code')
            ->paginate($perPage, ['*'], 'asset_page')
            ->withQueryString();

        $supplyCategories = DB::table('supply_categories')
            ->orderBy('code')
            ->paginate($perPage, ['*'], 'supply_page')
            ->withQueryString();

        $departments = DB::table('departments')
            ->orderBy('code')
            ->paginate($perPage, ['*'], 'dept_page')
            ->withQueryString();

        $employees = DB::table('employees')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select(
                'employees.*',
                'departments.code as department_code',
                'departments.name as department_name'
            )
            ->orderBy('employees.id', 'desc')
            ->paginate($perPage, ['*'], 'emp_page')
            ->withQueryString();

        $allDepartments = DB::table('departments')->orderBy('code')->get();

        return view('system-management.index', [
            'title' => 'Manajemen Sistem',
            'categories' => $categories,
            'supplyCategories' => $supplyCategories,
            'departments' => $departments,
            'employees' => $employees,
            'allDepartments' => $allDepartments,
            'nextAssetCategoryCode' => $nextAssetCategoryCode,
            'nextSupplyCategoryCode' => $nextSupplyCategoryCode,
            'nextDepartmentCode' => $nextDepartmentCode,
            'perPage' => $perPage,
        ]);
    })->name('system-management.index');

    Route::get('/data-barang/aset/kategori', function () {
        $assetCodes = DB::table('asset_categories')->pluck('code');
        $maxAssetNum = 0;
        foreach ($assetCodes as $c) {
            if (preg_match('/^kset-(\d+)$/i', (string) $c, $matches)) {
                $maxAssetNum = max($maxAssetNum, (int) $matches[1]);
            }
        }
        $nextAssetCategoryCode = 'kset-' . str_pad((string) ($maxAssetNum + 1), 3, '0', STR_PAD_LEFT);

        return view('asset-categories.index', [
            'title' => 'Kategori Aset',
            'categories' => DB::table('asset_categories')->orderBy('code')->get(),
            'nextAssetCategoryCode' => $nextAssetCategoryCode,
        ]);
    })->name('asset-categories.index');

    Route::post('/data-barang/aset/kategori', function (Request $request) {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:asset_categories,code'],
            'name' => ['required', 'string', 'max:255', 'unique:asset_categories,name'],
            'description' => ['nullable', 'string'],
        ], [
            'code.unique' => 'Kode kategori aset sudah terdaftar.',
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori aset sudah terdaftar.',
        ]);

        $codes = DB::table('asset_categories')->pluck('code');
        $maxNumber = 0;
        foreach ($codes as $c) {
            if (preg_match('/^kset-(\d+)$/i', (string) $c, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }
        $autoCode = 'kset-' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
        $code = ! empty($data['code']) ? strtolower(trim($data['code'])) : $autoCode;

        while (DB::table('asset_categories')->where('code', $code)->exists()) {
            $maxNumber++;
            $code = 'kset-' . str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT);
        }

        DB::table('asset_categories')->insert([
            'code' => $code,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kategori aset berhasil ditambahkan.');
    })->name('asset-categories.store');

    Route::get('/manajemen-sistem/kategori-supplies', function () {
        $supplyCodes = DB::table('supply_categories')->pluck('code');
        $maxSupplyNum = 0;
        foreach ($supplyCodes as $c) {
            if (preg_match('/^kasu-(\d+)$/i', (string) $c, $matches)) {
                $maxSupplyNum = max($maxSupplyNum, (int) $matches[1]);
            }
        }
        $nextSupplyCategoryCode = 'kasu-' . str_pad((string) ($maxSupplyNum + 1), 3, '0', STR_PAD_LEFT);

        return view('supply-categories.index', [
            'title' => 'Kategori Supplies',
            'categories' => DB::table('supply_categories')->orderBy('code')->get(),
            'nextSupplyCategoryCode' => $nextSupplyCategoryCode,
        ]);
    })->name('supply-categories.index');

    Route::post('/manajemen-sistem/kategori-supplies', function (Request $request) {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:supply_categories,code'],
            'name' => ['required', 'string', 'max:255', 'unique:supply_categories,name'],
            'description' => ['nullable', 'string'],
        ], [
            'code.unique' => 'Kode kategori supplies sudah terdaftar.',
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori supplies sudah terdaftar.',
        ]);

        $codes = DB::table('supply_categories')->pluck('code');
        $maxNumber = 0;
        foreach ($codes as $c) {
            if (preg_match('/^kasu-(\d+)$/i', (string) $c, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }
        $autoCode = 'kasu-' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
        $code = ! empty($data['code']) ? strtolower(trim($data['code'])) : $autoCode;

        while (DB::table('supply_categories')->where('code', $code)->exists()) {
            $maxNumber++;
            $code = 'kasu-' . str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT);
        }

        DB::table('supply_categories')->insert([
            'code' => $code,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kategori supplies berhasil ditambahkan.');
    })->name('supply-categories.store');

    Route::post('/manajemen-sistem/departemen', function (Request $request) {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],
        ], [
            'code.unique' => 'Kode departemen sudah terdaftar.',
            'name.required' => 'Nama departemen wajib diisi.',
            'name.unique' => 'Nama departemen sudah terdaftar.',
        ]);

        $name = trim($data['name']);

        $codes = DB::table('departments')->pluck('code');
        $maxNumber = 0;
        foreach ($codes as $c) {
            if (preg_match('/^dept-(\d+)$/i', (string) $c, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }
        $autoCode = 'dept-' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);

        $code = ! empty($data['code']) ? strtolower(trim($data['code'])) : $autoCode;

        while (DB::table('departments')->where('code', $code)->exists()) {
            $maxNumber++;
            $code = 'dept-' . str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT);
        }

        DB::table('departments')->insert([
            'code' => $code,
            'name' => $name,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('system-management.index')->with('success', 'Departemen berhasil ditambahkan.');
    })->name('departments.store');

    Route::post('/manajemen-sistem/karyawan', function (Request $request) {
        $data = $request->validate([
            'user_id' => ['required', 'string', 'max:30', 'unique:employees,employee_number'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'department_id' => ['required'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'user_id.required' => 'User ID wajib diisi.',
            'user_id.unique' => 'User ID sudah terdaftar.',
            'name.required' => 'Nama karyawan wajib diisi.',
            'department_id.required' => 'Departemen wajib dipilih.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $departmentId = $data['department_id'];
        if (! is_numeric($departmentId)) {
            $departmentId = DB::table('departments')->where('code', $departmentId)->value('id');
        }

        if (! $departmentId || ! DB::table('departments')->where('id', $departmentId)->exists()) {
            return redirect()->back()->withInput()->withErrors(['department_id' => 'Departemen yang dipilih tidak valid.']);
        }

        $userId = trim($data['user_id']);
        $linkedUserId = null;
        if (! empty($data['email'])) {
            $linkedUserId = DB::table('users')->where('email', trim($data['email']))->value('id');
        }
        if (! $linkedUserId && is_numeric($userId)) {
            $linkedUserId = DB::table('users')->where('id', (int) $userId)->value('id');
        }

        DB::table('employees')->insert([
            'employee_number' => $userId,
            'name' => trim($data['name']),
            'email' => ! empty($data['email']) ? trim($data['email']) : null,
            'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
            'department_id' => (int) $departmentId,
            'user_id' => $linkedUserId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('system-management.index')->with('success', 'Data karyawan berhasil ditambahkan.');
    })->name('employees.store');

    Route::get('/data-barang/aset', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $isDistribution = $request->query('mode') === 'distribution';
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $buildQuery = function () use ($search) {
            return DB::table('assets')
                ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
                ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
                ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
                ->select(
                    'assets.id as asset_id',
                    'assets.asset_category_id',
                    'assets.location_id',
                    'assets.employee_id',
                    'assets.is_returned',
                    'asset_categories.name as asset_category',
                    'assets.device_name as device_name',
                    'assets.asset_code',
                    'assets.serial_number',
                    'assets.purchase_date',
                    'assets.distribution_date',
                    'assets.model',
                    'locations.name as location',
                    'employees.name as user_name',
                )
                ->whereNull('assets.deleted_at')
                ->where(function ($q) {
                    $q->whereNull('assets.scrap_status')
                        ->orWhere('assets.scrap_status', '!=', 'sold');
                })
                ->where('assets.status', '!=', 'disposed')
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $like = '%' . $search . '%';
                        $query->where('asset_categories.name', 'like', $like)
                            ->orWhere('assets.device_name', 'like', $like)
                            ->orWhere('assets.asset_code', 'like', $like)
                            ->orWhere('assets.model', 'like', $like)
                            ->orWhere('locations.name', 'like', $like)
                            ->orWhere('employees.name', 'like', $like);
                    });
                })
                ->orderBy('assets.asset_code');
        };

        if ($isDistribution) {
            $items = $buildQuery()
                ->whereNotNull('assets.employee_id')
                ->paginate($perPage)
                ->withQueryString();
            $returnedItems = null;
        } else {
            $items = $buildQuery()
                ->whereNull('assets.employee_id')
                ->where(function ($q) {
                    $q->where('assets.is_returned', false)
                        ->orWhereNull('assets.is_returned');
                })
                ->paginate($perPage, ['*'], 'page')
                ->withQueryString();

            $returnedItems = $buildQuery()
                ->whereNull('assets.employee_id')
                ->where('assets.is_returned', true)
                ->paginate($perPage, ['*'], 'returned_page')
                ->withQueryString();
        }

        return view('inventory.index', [
            'title' => $isDistribution ? 'Fix Aset' : 'Aset',
            'description' => $isDistribution ? 'Daftar perangkat dan aset IT yang telah didistribusikan.' : 'Daftar perangkat dan aset IT yang tercatat.',
            'type' => 'assets',
            'distribution' => $isDistribution,
            'items' => $items,
            'returnedItems' => $returnedItems,
            'categories' => DB::table('asset_categories')->where('is_active', true)->orderBy('name')->get(),
            'locations' => DB::table('locations')->where('is_active', true)->orderBy('name')->get(),
            'departments' => DB::table('departments')->where('is_active', true)->orderBy('code')->get(),
            'employees' => DB::table('employees')->where('is_active', true)->orderBy('name')->get(),
        ]);
    })->name('assets.index');
    Route::get('/data-barang/aset/distribusi', function (Request $request) {
        return redirect()->route('assets.index', array_merge(['mode' => 'distribution'], $request->query()));
    })->name('assets.distribution');
    Route::get('/scrapt-device/data-aset', [AssetController::class, 'scrapIndex'])->name('scrapt.index');
    Route::get('/scrapt-device/riwayat', [AssetController::class, 'scraptHistory'])->name('scrapt.history');
    Route::get('/scrapt-device/riwayat/export', [AssetController::class, 'exportScraptHistory'])->name('scrapt.history.export');
    Route::get('/data-barang/aset/srap-aset', [AssetController::class, 'scrapIndex'])->name('assets.scrap');
    Route::get('/data-barang/aset/srap-aset/export', [AssetController::class, 'exportScrap'])->name('assets.scrap.export');
    Route::post('/data-barang/aset/{asset}/jual', [AssetController::class, 'sellScrap'])->name('assets.sell');
    Route::post('/data-barang/aset/{asset}/batalkan-scrap', [AssetController::class, 'cancelScrap'])->name('assets.cancel-scrap');
    Route::get('/data-barang/aset/find-device', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $assetId = $request->query('asset_id');
        $assetId = is_numeric($assetId) ? (int) $assetId : null;
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = DB::table('asset_movements')
            ->join('assets', 'asset_movements.asset_id', '=', 'assets.id')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('employees as to_emp', 'asset_movements.to_employee_id', '=', 'to_emp.id')
            ->leftJoin('departments as to_dept', 'to_emp.department_id', '=', 'to_dept.id')
            ->leftJoin('employees as from_emp', 'asset_movements.from_employee_id', '=', 'from_emp.id')
            ->leftJoin('departments as from_dept', 'from_emp.department_id', '=', 'from_dept.id')
            ->leftJoin('locations as to_loc', 'asset_movements.to_location_id', '=', 'to_loc.id')
            ->leftJoin('locations as from_loc', 'asset_movements.from_location_id', '=', 'from_loc.id')
            ->leftJoin('users as perf_user', 'asset_movements.performed_by', '=', 'perf_user.id')
            ->select(
                'asset_movements.*',
                'assets.device_name',
                'assets.asset_code',
                'assets.serial_number',
                'assets.model',
                'assets.status as asset_status',
                'asset_categories.name as category_name',
                'to_emp.name as to_employee_name',
                'to_emp.employee_number as to_employee_number',
                'to_dept.name as to_employee_department',
                'to_dept.code as to_employee_department_code',
                'from_emp.name as from_employee_name',
                'from_emp.employee_number as from_employee_number',
                'from_dept.name as from_employee_department',
                'to_loc.name as to_location_name',
                'from_loc.name as from_location_name',
                'perf_user.name as performed_by_name'
            )
            ->whereNull('assets.deleted_at')
            ->when($assetId, fn ($q) => $q->where('asset_movements.asset_id', $assetId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('assets.device_name', 'like', $like)
                        ->orWhere('assets.asset_code', 'like', $like)
                        ->orWhere('assets.serial_number', 'like', $like)
                        ->orWhere('assets.model', 'like', $like)
                        ->orWhere('to_emp.name', 'like', $like)
                        ->orWhere('to_emp.employee_number', 'like', $like)
                        ->orWhere('from_emp.name', 'like', $like)
                        ->orWhere('from_emp.employee_number', 'like', $like)
                        ->orWhere('to_loc.name', 'like', $like)
                        ->orWhere('from_loc.name', 'like', $like)
                        ->orWhere('to_dept.name', 'like', $like)
                        ->orWhere('from_dept.name', 'like', $like)
                        ->orWhere('asset_movements.notes', 'like', $like);
                });
            })
            ->orderByDesc('asset_movements.movement_date')
            ->orderByDesc('asset_movements.id');

        $movements = $query->paginate($perPage)->withQueryString();

        $allAssets = DB::table('assets')
            ->whereNull('deleted_at')
            ->select('id', 'asset_code', 'device_name', 'model', 'serial_number')
            ->orderBy('asset_code')
            ->get();

        $selectedAsset = $assetId ? DB::table('assets')->where('id', $assetId)->whereNull('deleted_at')->first() : null;

        return view('assets.find-device', [
            'title' => 'Find Device',
            'movements' => $movements,
            'allAssets' => $allAssets,
            'selectedAsset' => $selectedAsset,
            'selectedAssetId' => $assetId,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    })->name('assets.find-device');
    Route::get('/data-barang/aset/export', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $items = DB::table('assets')
            ->leftJoin('asset_categories', 'assets.asset_category_id', '=', 'asset_categories.id')
            ->leftJoin('locations', 'assets.location_id', '=', 'locations.id')
            ->leftJoin('employees', 'assets.employee_id', '=', 'employees.id')
            ->select('asset_categories.name as asset_category', 'assets.device_name as device_name', 'assets.asset_code', 'assets.serial_number', 'assets.purchase_date', 'assets.distribution_date', 'assets.model', 'locations.name as location', 'employees.name as user_name')
            ->whereNull('assets.deleted_at')
            ->where(function ($q) {
                $q->whereNull('assets.scrap_status')
                    ->orWhere('assets.scrap_status', '!=', 'sold');
            })
            ->where('assets.status', '!=', 'disposed')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($query) use ($like) {
                    $query->where('asset_categories.name', 'like', $like)
                        ->orWhere('assets.device_name', 'like', $like)
                        ->orWhere('assets.asset_code', 'like', $like)
                        ->orWhere('assets.model', 'like', $like)
                        ->orWhere('locations.name', 'like', $like)
                        ->orWhere('employees.name', 'like', $like);
                });
            })
            ->orderBy('assets.asset_code')
            ->get();

        return response()->streamDownload(function () use ($items) {
            echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:11pt}th{background:#217346;color:#fff;font-weight:bold;text-align:center}th,td{border:1px solid #b7c9bd;padding:7px 10px}td{vertical-align:top}tr:nth-child(even){background:#f2f7f3}</style></head><body><table><thead><tr><th style="width:45px">No.</th><th style="width:160px">Nama Device</th><th style="width:150px">Kategori Aset</th><th style="width:120px">No. Aset</th><th style="width:180px">Serial Number</th><th style="width:260px">Model</th><th style="width:180px">Tanggal Pembelian</th><th style="width:150px">Lokasi</th></tr></thead><tbody>';
            foreach ($items as $index => $item) {
                echo '<tr><td>' . ($index + 1) . '</td><td>' . e($item->device_name ?: '-') . '</td><td>' . e($item->asset_category ?: '-') . '</td><td>' . e($item->asset_code) . '</td><td>' . e($item->serial_number ?: '-') . '</td><td>' . e($item->location ?: 'Storage IT') . '</td><td>' . e($item->model ?: '-') . '</td><td>' . e($item->purchase_date ?: '-') . '</td></tr>';
            }
            echo '</tbody></table></body></html>';
        }, 'data-aset-' . now()->format('YmdHis') . '.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    })->name('assets.export');
    Route::get('/data-barang/aset/tambah', [AssetController::class, 'create'])->name('assets.create');
    Route::post('/data-barang/aset', [AssetController::class, 'store'])->name('assets.store');
    Route::post('/data-barang/aset/{asset}/distribusi', [AssetController::class, 'distribute'])->name('assets.distribute');
    Route::post('/data-barang/aset/{asset}/pindah', [AssetController::class, 'relocate'])->name('assets.relocate');
    Route::get('/data-barang/aset/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
    Route::put('/data-barang/aset/{asset}', [AssetController::class, 'update'])->name('assets.update');
    Route::delete('/data-barang/aset/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');

    Route::get('/data-barang/supplies', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $items = DB::table('supply_items')
            ->leftJoin('supply_categories', 'supply_items.supply_category_id', '=', 'supply_categories.id')
            ->leftJoin('units', 'supply_items.unit_id', '=', 'units.id')
            ->leftJoin('supply_stocks', 'supply_items.id', '=', 'supply_stocks.supply_item_id')
            ->leftJoin('locations', 'supply_stocks.location_id', '=', 'locations.id')
            ->select('supply_items.id as supply_id', 'supply_items.supply_category_id', 'supply_items.unit_id', 'supply_items.item_code', 'supply_items.name', 'supply_categories.name as category', DB::raw("GROUP_CONCAT(DISTINCT locations.name) as location"), DB::raw('MAX(supply_stocks.location_id) as location_id'), 'units.symbol as unit', DB::raw('COALESCE(SUM(supply_stocks.quantity), 0) as stock'))
            ->whereNull('supply_items.deleted_at')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $like = '%' . $search . '%';
                    $query->where('supply_items.item_code', 'like', $like)
                        ->orWhere('supply_items.name', 'like', $like)
                        ->orWhere('supply_categories.name', 'like', $like)
                        ->orWhere('locations.name', 'like', $like);
                });
            })
            ->groupBy('supply_items.id', 'supply_items.supply_category_id', 'supply_items.unit_id', 'supply_items.item_code', 'supply_items.name', 'supply_categories.name', 'units.symbol')
            ->orderBy('supply_items.item_code')
            ->paginate($perPage)
            ->withQueryString();

        return view('inventory.index', [
            'title' => 'Stok Supplies',
            'description' => 'Daftar perlengkapan dan stok supplies IT.',
            'type' => 'supplies',
            'items' => $items,
            'categories' => DB::table('supply_categories')->where('is_active', true)->orderBy('name')->get(),
            'units' => DB::table('units')->orderBy('name')->get(),
            'locations' => DB::table('locations')->where('is_active', true)->orderBy('name')->get(),
            'departments' => DB::table('departments')->where('is_active', true)->orderBy('code')->get(),
            'employees' => DB::table('employees')->where('is_active', true)->orderBy('name')->get(),
        ]);
    })->name('supplies.index');
    Route::get('/data-barang/supplies/riwayat', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $supplyItemId = $request->query('supply_item_id');
        $supplyItemId = is_numeric($supplyItemId) ? (int) $supplyItemId : null;
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = DB::table('supply_stock_movements')
            ->join('supply_items', 'supply_stock_movements.supply_item_id', '=', 'supply_items.id')
            ->leftJoin('supply_categories', 'supply_items.supply_category_id', '=', 'supply_categories.id')
            ->leftJoin('units', 'supply_items.unit_id', '=', 'units.id')
            ->leftJoin('employees', 'supply_stock_movements.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'supply_stock_movements.department_id', '=', 'departments.id')
            ->leftJoin('locations', 'supply_stock_movements.location_id', '=', 'locations.id')
            ->leftJoin('users as perf_user', 'supply_stock_movements.performed_by', '=', 'perf_user.id')
            ->select(
                'supply_stock_movements.*',
                'supply_items.item_code',
                'supply_items.name as supply_name',
                'supply_categories.name as category_name',
                'units.symbol as default_unit',
                'employees.name as employee_name',
                'employees.employee_number',
                'departments.name as department_name',
                'departments.code as department_code',
                'locations.name as location_name',
                'perf_user.name as performed_by_name'
            )
            ->whereNull('supply_items.deleted_at')
            ->where('supply_stock_movements.movement_type', 'distribution')
            ->when($supplyItemId, fn ($q) => $q->where('supply_stock_movements.supply_item_id', $supplyItemId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('supply_items.name', 'like', $like)
                        ->orWhere('supply_items.item_code', 'like', $like)
                        ->orWhere('supply_categories.name', 'like', $like)
                        ->orWhere('employees.name', 'like', $like)
                        ->orWhere('employees.employee_number', 'like', $like)
                        ->orWhere('departments.name', 'like', $like)
                        ->orWhere('departments.code', 'like', $like)
                        ->orWhere('supply_stock_movements.recipient', 'like', $like)
                        ->orWhere('supply_stock_movements.unit', 'like', $like)
                        ->orWhere('supply_stock_movements.notes', 'like', $like);
                });
            })
            ->orderByDesc('supply_stock_movements.movement_date')
            ->orderByDesc('supply_stock_movements.id');

        $movements = $query->paginate($perPage)->withQueryString();

        $allItems = DB::table('supply_items')
            ->whereNull('deleted_at')
            ->select('id', 'item_code', 'name')
            ->orderBy('item_code')
            ->get();

        $selectedItem = $supplyItemId ? DB::table('supply_items')->where('id', $supplyItemId)->whereNull('deleted_at')->first() : null;

        return view('supplies.history', [
            'title' => 'Riwayat Distribusi Supplies',
            'movements' => $movements,
            'allItems' => $allItems,
            'selectedItem' => $selectedItem,
            'selectedItemId' => $supplyItemId,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    })->name('supplies.history');
    Route::get('/data-barang/supplies/export', function (Request $request) {
        $search = trim((string) $request->query('search', ''));
        $items = DB::table('supply_items')
            ->leftJoin('supply_categories', 'supply_items.supply_category_id', '=', 'supply_categories.id')
            ->leftJoin('units', 'supply_items.unit_id', '=', 'units.id')
            ->leftJoin('supply_stocks', 'supply_items.id', '=', 'supply_stocks.supply_item_id')
            ->leftJoin('locations', 'supply_stocks.location_id', '=', 'locations.id')
            ->select('supply_items.item_code', 'supply_items.name', 'supply_categories.name as category', DB::raw("GROUP_CONCAT(DISTINCT locations.name) as location"), DB::raw('COALESCE(SUM(supply_stocks.quantity), 0) as stock'), 'units.symbol as unit')
            ->whereNull('supply_items.deleted_at')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(function ($query) use ($like) {
                    $query->where('supply_items.item_code', 'like', $like)
                        ->orWhere('supply_items.name', 'like', $like)
                        ->orWhere('supply_categories.name', 'like', $like)
                        ->orWhere('locations.name', 'like', $like);
                });
            })
            ->groupBy('supply_items.id', 'supply_items.item_code', 'supply_items.name', 'supply_categories.name', 'units.symbol')
            ->orderBy('supply_items.item_code')
            ->get();

        return response()->streamDownload(function () use ($items) {
            echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse;font-family:Arial,sans-serif;font-size:11pt}th{background:#217346;color:#fff;font-weight:bold;text-align:center}th,td{border:1px solid #b7c9bd;padding:7px 10px}td{vertical-align:top}tr:nth-child(even){background:#f2f7f3}</style></head><body><table><thead><tr><th style="width:45px">No.</th><th style="width:120px">Kode</th><th style="width:220px">Nama</th><th style="width:180px">Kategori</th><th style="width:180px">Lokasi</th><th style="width:90px">Stok</th><th style="width:90px">Satuan</th></tr></thead><tbody>';
            foreach ($items as $index => $item) {
                echo '<tr><td>' . ($index + 1) . '</td><td>' . e($item->item_code) . '</td><td>' . e($item->name) . '</td><td>' . e($item->category ?: '-') . '</td><td>' . e($item->location ?: '-') . '</td><td>' . e($item->stock) . '</td><td>' . e($item->unit ?: '-') . '</td></tr>';
            }
            echo '</tbody></table></body></html>';
        }, 'data-supplies-' . now()->format('YmdHis') . '.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    })->name('supplies.export');
    Route::get('/data-barang/supplies/tambah', [SupplyController::class, 'create'])->name('supplies.create');
    Route::post('/data-barang/supplies', [SupplyController::class, 'store'])->name('supplies.store');
    Route::post('/data-barang/supplies/{supply}/distribusi', [SupplyController::class, 'distribute'])->name('supplies.distribute');
    Route::get('/data-barang/supplies/{supply}/edit', [SupplyController::class, 'edit'])->name('supplies.edit');
    Route::put('/data-barang/supplies/{supply}', [SupplyController::class, 'update'])->name('supplies.update');
    Route::delete('/data-barang/supplies/{supply}', [SupplyController::class, 'destroy'])->name('supplies.destroy');

    Route::post('/session/ping', function () {
        return response()->noContent();
    })->name('session.ping');

    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});

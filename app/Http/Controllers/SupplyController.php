<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplyController extends Controller
{
    public function create(): View
    {
        return view('supplies.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $stock = $data['stock'];
        $locationId = $this->locationId($data['location_name']);
        unset($data['stock'], $data['location_name']);

        $supplyId = DB::table('supply_items')->insertGetId([
            ...$data,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stocks')->insert([
            'supply_item_id' => $supplyId,
            'location_id' => $locationId,
            'quantity' => $stock,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('supplies.index')->with('success', 'Data supplies berhasil ditambahkan.');
    }

    public function edit(int $supply): View
    {
        $item = DB::table('supply_items')
            ->leftJoin('supply_categories', 'supply_items.supply_category_id', '=', 'supply_categories.id')
            ->leftJoin('units', 'supply_items.unit_id', '=', 'units.id')
            ->leftJoin('supply_stocks', 'supply_items.id', '=', 'supply_stocks.supply_item_id')
            ->leftJoin('locations', 'supply_stocks.location_id', '=', 'locations.id')
            ->select('supply_items.*', 'supply_categories.name as category', 'units.symbol as unit', 'locations.name as location', 'locations.id as location_id', 'supply_stocks.quantity as stock')
            ->where('supply_items.id', $supply)
            ->whereNull('supply_items.deleted_at')
            ->firstOrFail();

        return view('supplies.form', [...$this->formData(), 'item' => $item]);
    }

    public function update(Request $request, int $supply): RedirectResponse
    {
        $data = $this->validated($request);
        $stock = $data['stock'];
        $locationId = $this->locationId($data['location_name']);
        unset($data['stock'], $data['location_name']);

        DB::table('supply_items')->where('id', $supply)->whereNull('deleted_at')->update([...$data, 'updated_at' => now()]);
        DB::table('supply_stocks')->updateOrInsert(
            ['supply_item_id' => $supply, 'location_id' => $locationId],
            ['quantity' => $stock, 'updated_at' => now(), 'created_at' => now()]
        );

        return redirect()->route('supplies.index')->with('success', 'Data supplies berhasil diperbarui.');
    }

    public function destroy(int $supply): RedirectResponse
    {
        DB::table('supply_items')->where('id', $supply)->whereNull('deleted_at')->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('supplies.index')->with('success', 'Data supplies berhasil dihapus.');
    }

    public function distribute(Request $request, int $supply): RedirectResponse
    {
        $supplyItem = DB::table('supply_items')->where('id', $supply)->whereNull('deleted_at')->first();
        if (! $supplyItem) {
            abort(404);
        }

        $totalStock = (int) DB::table('supply_stocks')->where('supply_item_id', $supply)->sum('quantity');

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:' . max(1, $totalStock)],
            'unit' => ['required', 'string', 'max:30'],
            'distribution_date' => ['required', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'recipient' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ], [
            'quantity.required' => 'Jumlah stok wajib diisi.',
            'quantity.min' => 'Jumlah stok minimal 1.',
            'quantity.max' => 'Jumlah stok melebihi stok yang tersedia (' . $totalStock . ').',
            'unit.required' => 'Satuan wajib dipilih.',
            'distribution_date.required' => 'Tanggal distribusi wajib diisi.',
        ]);

        if ($totalStock < $data['quantity']) {
            return back()->withInput()->withErrors(['quantity' => 'Stok tidak mencukupi untuk didistribusikan.']);
        }

        $recipientName = null;
        if (! empty($data['employee_id'])) {
            $emp = DB::table('employees')->where('id', $data['employee_id'])->first();
            if ($emp) {
                $recipientName = $emp->name;
                if (empty($data['department_id']) && $emp->department_id) {
                    $data['department_id'] = $emp->department_id;
                }
            }
        } elseif (! empty($data['recipient'])) {
            $recipientName = trim($data['recipient']);
        }

        $movementDate = Carbon::parse($data['distribution_date'])->setTime(now()->hour, now()->minute, now()->second);

        DB::transaction(function () use ($data, $supply, $request, $recipientName, $movementDate): void {
            $qtyToDeduct = $data['quantity'];

            $stocks = DB::table('supply_stocks')
                ->where('supply_item_id', $supply)
                ->where('quantity', '>', 0)
                ->orderBy('quantity', 'desc')
                ->get();

            $primaryLocationId = null;

            foreach ($stocks as $stk) {
                if ($primaryLocationId === null) {
                    $primaryLocationId = $stk->location_id;
                }

                if ($qtyToDeduct <= 0) {
                    break;
                }

                $deduct = min($stk->quantity, $qtyToDeduct);
                DB::table('supply_stocks')->where('id', $stk->id)->decrement('quantity', $deduct);
                $qtyToDeduct -= $deduct;
            }

            if (! $primaryLocationId) {
                $primaryLocationId = DB::table('locations')->value('id') ?? 1;
            }

            DB::table('supply_stock_movements')->insert([
                'supply_item_id' => $supply,
                'location_id' => $primaryLocationId,
                'movement_type' => 'distribution',
                'quantity' => $data['quantity'],
                'unit' => $data['unit'],
                'recipient' => $recipientName,
                'department_id' => $data['department_id'] ?? null,
                'employee_id' => $data['employee_id'] ?? null,
                'reference_number' => 'DIST-' . strtoupper(substr(uniqid(), -8)),
                'movement_date' => $movementDate,
                'notes' => $data['notes'] ?? null,
                'performed_by' => $request->user()?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('supplies.history')->with('success', 'Supplies berhasil didistribusikan.');
    }

    private function formData(): array
    {
        return [
            'categories' => DB::table('supply_categories')->where('is_active', true)->orderBy('name')->get(),
            'units' => DB::table('units')->orderBy('name')->get(),
            'locations' => DB::table('locations')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'item_code' => ['required', 'string', 'max:50', 'unique:supply_items,item_code,' . $request->route('supply')],
            'name' => ['required', 'string', 'max:255'],
            'supply_category_id' => ['required', 'exists:supply_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'location_name' => ['required', 'string', 'max:255'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function locationId(string $name): int
    {
        $name = trim($name);
        $locationId = DB::table('locations')->whereRaw('LOWER(name) = ?', [strtolower($name)])->value('id');

        return $locationId ?: DB::table('locations')->insertGetId([
            'code' => 'LOC-' . strtoupper(substr(uniqid(), -8)),
            'name' => $name,
            'type' => 'storage',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
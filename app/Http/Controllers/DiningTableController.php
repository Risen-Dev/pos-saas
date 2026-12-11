<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Table board for food businesses: who is seated where, plus a short list to manage tables. */
class DiningTableController extends Controller
{
    public function index()
    {
        $tables = DiningTable::with('currentOrder:id,grand_total,invoice_number,kitchen_status')->orderBy('sort')->orderBy('name')->get();

        return view('tables.index', [
            'plan' => DiningTable::planData(),
            'tables' => $tables,
            'areas' => $tables->groupBy(fn ($table) => $table->area ?: 'Semua meja'),
            'occupied' => $tables->whereNotNull('occupied_since')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:30', Rule::unique('dining_tables')->where('tenant_id', $tenantId)],
            'area' => 'nullable|string|max:40',
            'seats' => 'nullable|integer|min:1|max:50',
            'count' => 'nullable|integer|min:1|max:50',
        ], [], ['name' => 'nama meja', 'count' => 'jumlah meja']);
        if (empty($data['name'])) {
            // Tambah beberapa meja bernomor sekaligus, melanjutkan nomor yang sudah ada.
            $existing = DiningTable::pluck('name')->all();
            $added = 0;
            for ($number = 1; $added < ($data['count'] ?? 1) && $number < 500; $number++) {
                $name = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
                if (! in_array($name, $existing, true)) {
                    DiningTable::create(['tenant_id' => $tenantId, 'name' => $name, 'area' => $data['area'] ?? null, 'seats' => $data['seats'] ?? null, 'sort' => $number]);
                    $added++;
                }
            }
        } else {
            DiningTable::create(['tenant_id' => $tenantId, 'name' => trim($data['name']), 'area' => $data['area'] ?? null, 'seats' => $data['seats'] ?? null, 'sort' => (int) DiningTable::max('sort') + 1]);
        }

        return back()->with('success', 'Meja ditambahkan.');
    }

    /** Status meja terbaru untuk denah di kasir (dibuka saat memilih meja). */
    public function plan()
    {
        return response()->json(['tables' => DiningTable::planData()]);
    }

    /** Simpan posisi dan bentuk kotak meja dari editor denah. */
    public function layout(Request $request)
    {
        $data = $request->validate([
            'tables' => 'required|array|max:500',
            'tables.*.id' => 'required|integer|distinct',
            'tables.*.x' => 'required|integer|min:0|max:1000',
            'tables.*.y' => 'required|integer|min:0|max:1000',
            'tables.*.shape' => ['required', Rule::in(array_keys(DiningTable::SHAPES))],
        ]);
        $tables = DiningTable::whereIn('id', array_column($data['tables'], 'id'))->get()->keyBy('id');
        abort_if($tables->count() !== count($data['tables']), 422, 'Ada meja yang tidak ditemukan. Muat ulang halaman.');
        foreach ($data['tables'] as $row) {
            $tables[$row['id']]->update(['pos_x' => $row['x'], 'pos_y' => $row['y'], 'shape' => $row['shape']]);
        }

        return response()->json(['success' => true, 'message' => 'Denah meja tersimpan.']);
    }

    public function clear(DiningTable $table)
    {
        $table->update(['occupied_since' => null, 'current_order_id' => null]);

        return back()->with('success', 'Meja '.$table->name.' kosong lagi.');
    }

    public function destroy(DiningTable $table)
    {
        abort_if($table->occupied_since, 422, 'Kosongkan meja dulu sebelum menghapusnya.');
        $table->delete();

        return back()->with('success', 'Meja dihapus.');
    }
}

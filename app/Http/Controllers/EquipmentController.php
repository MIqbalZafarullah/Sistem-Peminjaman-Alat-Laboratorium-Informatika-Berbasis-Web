<?php

namespace App\Http\Controllers;

use App\Http\Requests\Equipment\StoreEquipmentRequest;
use App\Http\Requests\Equipment\UpdateEquipmentRequest;
use App\Http\Requests\Loan\AvailabilityCheckRequest;
use App\Models\Equipment;
use App\Services\LoanAvailabilityService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EquipmentController extends Controller
{
    public function __construct(
        private readonly LoanAvailabilityService $availabilityService
    ) {
    }

    /**
     * Display the equipment catalog along with date-range availability.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'condition' => ['nullable', 'in:baik,rusak_ringan'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'condition.in' => 'Kondisi harus bernilai baik atau rusak_ringan.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.date' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $startDate = $filters['start_date'] ?? now()->toDateString();
        $endDate = $filters['end_date'] ?? $startDate;

        $equipments = Equipment::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $bookedMap = $this->availabilityService->getBookedQuantitiesForEquipments(
            $equipments->getCollection()->pluck('id'),
            $startDate,
            $endDate
        );

        $equipments->getCollection()->transform(function (Equipment $equipment) use ($bookedMap, $startDate, $endDate) {
            $bookedStock = $bookedMap[$equipment->id] ?? 0;
            $equipment->setAttribute('booked_stock', $bookedStock);
            $equipment->setAttribute('available_stock', max(0, $equipment->total_stock - $bookedStock));
            $equipment->setAttribute('availability_start_date', $startDate);
            $equipment->setAttribute('availability_end_date', $endDate);

            return $equipment;
        });

        $categories = Equipment::query()
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $isAdminRoute = $request->routeIs('admin.*');
        $view = $isAdminRoute ? 'admin.equipments.index' : 'equipments.index';

        return $this->respondViewOrJson($request, $view, [
            'equipments' => $equipments,
            'categories' => $categories,
            'filters' => [
                'search' => $filters['search'] ?? null,
                'category' => $filters['category'] ?? null,
                'condition' => $filters['condition'] ?? null,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ], 'Daftar alat laboratorium.');
    }

    /**
     * Show detail of a single equipment and its availability.
     */
    public function show(Request $request, Equipment $equipment): Response
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $startDate = $filters['start_date'] ?? now()->toDateString();
        $endDate = $filters['end_date'] ?? $startDate;
        $availability = $this->availabilityService->checkAvailability($equipment, $startDate, $endDate);

        return $this->respondViewOrJson($request, 'equipments.show', [
            'equipment' => $equipment,
            'availability' => $availability,
        ], 'Detail alat laboratorium.');
    }

    /**
     * Check available stock for a specific equipment within a requested date range.
     */
    public function checkAvailability(AvailabilityCheckRequest $request, Equipment $equipment): Response
    {
        $validated = $request->validated();
        $quantity = (int) ($validated['quantity'] ?? 1);

        $availability = $this->availabilityService->checkAvailability(
            $equipment,
            $validated['start_date'],
            $validated['end_date'],
            $quantity
        );

        return response()->json([
            'success' => true,
            'message' => $availability['is_available']
                ? 'Stok alat tersedia pada rentang tanggal tersebut.'
                : 'Stok alat tidak mencukupi pada rentang tanggal tersebut.',
            'data' => [
                'equipment' => $equipment,
                'availability' => $availability,
            ],
        ]);
    }

    /**
     * Show equipment creation form (admin).
     */
    public function create(Request $request): Response
    {
        return $this->respondViewOrJson($request, 'admin.equipments.create', [
            'conditions' => [
                Equipment::CONDITION_BAIK,
                Equipment::CONDITION_RUSAK_RINGAN,
            ],
        ], 'Form tambah alat laboratorium.');
    }

    /**
     * Store a new equipment record (admin).
     */
    public function store(StoreEquipmentRequest $request): Response
    {
        $equipment = Equipment::create($request->validated());

        return $this->respondAction(
            $request,
            'admin.equipments.index',
            'Data alat berhasil ditambahkan.',
            ['equipment' => $equipment],
            201
        );
    }

    /**
     * Show equipment edit form (admin).
     */
    public function edit(Request $request, Equipment $equipment): Response
    {
        return $this->respondViewOrJson($request, 'admin.equipments.edit', [
            'equipment' => $equipment,
            'conditions' => [
                Equipment::CONDITION_BAIK,
                Equipment::CONDITION_RUSAK_RINGAN,
            ],
        ], 'Form edit alat laboratorium.');
    }

    /**
     * Update an existing equipment record (admin).
     */
    public function update(UpdateEquipmentRequest $request, Equipment $equipment): Response
    {
        $equipment->update($request->validated());

        return $this->respondAction(
            $request,
            'admin.equipments.index',
            'Data alat berhasil diperbarui.',
            ['equipment' => $equipment->fresh()]
        );
    }

    /**
     * Delete an equipment if it has no loan records (admin).
     */
    public function destroy(Request $request, Equipment $equipment): Response
    {
        if ($equipment->loans()->exists()) {
            return $this->respondError(
                $request,
                'Alat tidak dapat dihapus karena masih memiliki riwayat atau pengajuan peminjaman.',
                422
            );
        }

        $equipment->delete();

        return $this->respondAction(
            $request,
            'admin.equipments.index',
            'Data alat berhasil dihapus.'
        );
    }
}

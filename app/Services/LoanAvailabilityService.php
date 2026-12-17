<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanAvailabilityService
{
    /**
     * Calculate the peak concurrent booked quantity for an equipment within [startDate, endDate].
     *
     * Uses the inclusive date-range overlap predicate:
     * loan.start_date <= requested.end_date AND loan.end_date >= requested.start_date
     */
    public function getBookedQuantity(
        int $equipmentId,
        string $startDate,
        string $endDate,
        ?int $excludeLoanId = null
    ): int {
        $overlappingLoans = Loan::query()
            ->where('equipment_id', $equipmentId)
            ->approved()
            ->occupyingWindow($startDate, $endDate)
            ->when($excludeLoanId !== null, fn ($query) => $query->where('id', '!=', $excludeLoanId))
            ->get(['id', 'quantity', 'start_date', 'end_date', 'returned_at']);

        return $this->calculatePeakConcurrent($overlappingLoans, $startDate, $endDate);
    }

    /**
     * Batch-compute peak booked quantities for multiple equipments in a single query.
     *
     * @param  array<int, int>|Collection<int, int>  $equipmentIds
     * @return array<int, int> Map of [equipment_id => booked_quantity]
     */
    public function getBookedQuantitiesForEquipments(
        array|Collection $equipmentIds,
        string $startDate,
        string $endDate
    ): array {
        $ids = collect($equipmentIds)->filter()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $groupedLoans = Loan::query()
            ->whereIn('equipment_id', $ids)
            ->approved()
            ->occupyingWindow($startDate, $endDate)
            ->get(['id', 'equipment_id', 'quantity', 'start_date', 'end_date', 'returned_at'])
            ->groupBy('equipment_id');

        $result = [];
        foreach ($ids as $id) {
            $loans = $groupedLoans->get($id, collect());
            $result[(int) $id] = $this->calculatePeakConcurrent($loans, $startDate, $endDate);
        }

        return $result;
    }

    /**
     * Check available stock for a given equipment, date range, and requested quantity.
     *
     * @return array<string, mixed>
     */
    public function checkAvailability(
        Equipment $equipment,
        string $startDate,
        string $endDate,
        int $requestedQuantity = 1,
        ?int $excludeLoanId = null
    ): array {
        $bookedStock = $this->getBookedQuantity(
            $equipment->id,
            $startDate,
            $endDate,
            $excludeLoanId
        );

        $totalStock = (int) $equipment->total_stock;
        $availableStock = max(0, $totalStock - $bookedStock);

        return [
            'equipment_id' => $equipment->id,
            'start_date' => Carbon::parse($startDate)->toDateString(),
            'end_date' => Carbon::parse($endDate)->toDateString(),
            'total_stock' => $totalStock,
            'booked_stock' => $bookedStock,
            'available_stock' => $availableStock,
            'requested_quantity' => $requestedQuantity,
            'is_available' => $requestedQuantity > 0 && $availableStock >= $requestedQuantity,
        ];
    }

    /**
     * Create a new pending loan request after verifying date-range availability.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createLoan(User $user, array $data): Loan
    {
        return DB::transaction(function () use ($user, $data) {
            $equipment = Equipment::whereKey($data['equipment_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = (int) $data['quantity'];
            $startDate = Carbon::parse($data['start_date'])->toDateString();
            $endDate = Carbon::parse($data['end_date'])->toDateString();

            $availability = $this->checkAvailability($equipment, $startDate, $endDate, $quantity);

            if (! $availability['is_available']) {
                throw ValidationException::withMessages([
                    'quantity' => [
                        "Stok {$equipment->name} tidak mencukupi pada rentang tanggal {$startDate} s/d {$endDate}. Tersedia {$availability['available_stock']} unit dari total {$availability['total_stock']} unit.",
                    ],
                ]);
            }

            $loan = Loan::create([
                'user_id' => $user->id,
                'equipment_id' => $equipment->id,
                'quantity' => $quantity,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => Loan::STATUS_PENDING,
                'purpose' => $data['purpose'],
                'returned_at' => null,
            ]);

            return $loan->load(['user:id,name,npm_or_nip,email,role', 'equipment']);
        });
    }

    /**
     * Approve a pending loan inside a transaction with row locking and re-checked stock.
     *
     * @throws ValidationException
     */
    public function approveLoan(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            // Lock parent equipment first to serialize concurrent approvals for the same equipment.
            $equipment = Equipment::whereKey($loan->equipment_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedLoan = Loan::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan berstatus pending yang dapat disetujui.'],
                ]);
            }

            $startDate = $lockedLoan->start_date->toDateString();
            $endDate = $lockedLoan->end_date->toDateString();

            $availability = $this->checkAvailability(
                $equipment,
                $startDate,
                $endDate,
                (int) $lockedLoan->quantity,
                $lockedLoan->id
            );

            if (! $availability['is_available']) {
                throw ValidationException::withMessages([
                    'quantity' => [
                        "Pengajuan tidak dapat disetujui karena stok {$equipment->name} pada {$startDate} s/d {$endDate} tidak mencukupi (tersedia {$availability['available_stock']} unit, diminta {$lockedLoan->quantity} unit).",
                    ],
                ]);
            }

            $lockedLoan->status = Loan::STATUS_APPROVED;
            $lockedLoan->save();

            return $lockedLoan->load(['user:id,name,npm_or_nip,email,role', 'equipment']);
        });
    }

    /**
     * Reject a pending loan request.
     *
     * @throws ValidationException
     */
    public function rejectLoan(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan berstatus pending yang dapat ditolak.'],
                ]);
            }

            $lockedLoan->status = Loan::STATUS_REJECTED;
            $lockedLoan->save();

            return $lockedLoan->load(['user:id,name,npm_or_nip,email,role', 'equipment']);
        });
    }

    /**
     * Record equipment return for an approved loan.
     *
     * @throws ValidationException
     */
    public function markReturned(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya peminjaman berstatus approved yang dapat dicatat pengembaliannya.'],
                ]);
            }

            $lockedLoan->status = Loan::STATUS_RETURNED;
            $lockedLoan->returned_at = now();
            $lockedLoan->save();

            return $lockedLoan->load(['user:id,name,npm_or_nip,email,role', 'equipment']);
        });
    }

    /**
     * Cancel and remove a pending loan request.
     *
     * @throws ValidationException
     */
    public function cancelLoan(Loan $loan): void
    {
        DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan berstatus pending yang dapat dibatalkan.'],
                ]);
            }

            $lockedLoan->delete();
        });
    }

    /**
     * Compute maximum concurrent quantity booked on any single day inside [startDate, endDate].
     *
     * @param  Collection<int, Loan>  $overlappingLoans
     */
    private function calculatePeakConcurrent(
        Collection $overlappingLoans,
        string $startDate,
        string $endDate
    ): int {
        if ($overlappingLoans->isEmpty()) {
            return 0;
        }

        $reqStart = Carbon::parse($startDate)->startOfDay();
        $reqEnd = Carbon::parse($endDate)->startOfDay();
        $today = now()->startOfDay();
        $events = [];

        foreach ($overlappingLoans as $loan) {
            $loanStart = $loan->start_date->copy()->startOfDay();
            $loanEnd = $loan->end_date->copy()->startOfDay();

            // Overdue unreturned loans still physically occupy stock through today.
            if ($loan->returned_at === null && $loanEnd->lt($today)) {
                $loanEnd = $today->copy();
            }

            // Clamp each approved loan interval to the requested window [reqStart, reqEnd].
            $effectiveStart = $loanStart->gt($reqStart) ? $loanStart : $reqStart;
            $effectiveEnd = $loanEnd->lt($reqEnd) ? $loanEnd : $reqEnd;

            if ($effectiveStart->gt($effectiveEnd)) {
                continue;
            }

            $startKey = $effectiveStart->toDateString();
            // Inclusive end date: stock is released the day after effectiveEnd.
            $releaseKey = $effectiveEnd->copy()->addDay()->toDateString();

            $qty = (int) $loan->quantity;
            $events[$startKey] = ($events[$startKey] ?? 0) + $qty;
            $events[$releaseKey] = ($events[$releaseKey] ?? 0) - $qty;
        }

        ksort($events);

        $current = 0;
        $peak = 0;

        foreach ($events as $delta) {
            $current += $delta;
            if ($current > $peak) {
                $peak = $current;
            }
        }

        return $peak;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Services\LoanAvailabilityService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminLoanController extends Controller
{
    public function __construct(
        private readonly LoanAvailabilityService $availabilityService
    ) {
    }

    /**
     * Display all loan requests with optional status, overdue, user, or equipment filters.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected,returned'],
            'overdue' => ['nullable', 'boolean'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipments,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $loans = Loan::query()
            ->with(['user:id,name,npm_or_nip,email,role', 'equipment'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['equipment_id'] ?? null, fn ($query, $id) => $query->where('equipment_id', $id))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($request->boolean('overdue'), fn ($query) => $query->overdue())
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return $this->respondViewOrJson($request, 'admin.loans.index', [
            'loans' => $loans,
            'filters' => [
                'status' => $filters['status'] ?? null,
                'overdue' => $request->boolean('overdue'),
                'equipment_id' => $filters['equipment_id'] ?? null,
                'user_id' => $filters['user_id'] ?? null,
            ],
        ], 'Daftar seluruh pengajuan peminjaman.');
    }

    /**
     * Display all approved loans that have passed end_date without being returned.
     */
    public function overdue(Request $request): Response
    {
        $loans = Loan::query()
            ->with(['user:id,name,npm_or_nip,email,role', 'equipment'])
            ->overdue()
            ->orderBy('end_date')
            ->paginate(15)
            ->withQueryString();

        return $this->respondViewOrJson($request, 'admin.loans.overdue', [
            'loans' => $loans,
        ], 'Daftar peminjaman terlambat (overdue).');
    }

    /**
     * View a single loan detail along with real-time stock availability for its date range.
     */
    public function show(Request $request, Loan $loan): Response
    {
        $loan->load(['user:id,name,npm_or_nip,email,role', 'equipment']);

        $availability = $this->availabilityService->checkAvailability(
            $loan->equipment,
            $loan->start_date->toDateString(),
            $loan->end_date->toDateString(),
            $loan->quantity,
            $loan->id
        );

        return $this->respondViewOrJson($request, 'admin.loans.show', [
            'loan' => $loan,
            'availability' => $availability,
        ], 'Detail peminjaman.');
    }

    /**
     * Approve a pending loan after transactional stock re-verification.
     */
    public function approve(Request $request, Loan $loan): Response
    {
        $approvedLoan = $this->availabilityService->approveLoan($loan);

        return $this->respondAction(
            $request,
            'admin.loans.index',
            'Pengajuan peminjaman berhasil disetujui.',
            ['loan' => $approvedLoan]
        );
    }

    /**
     * Reject a pending loan.
     */
    public function reject(Request $request, Loan $loan): Response
    {
        $rejectedLoan = $this->availabilityService->rejectLoan($loan);

        return $this->respondAction(
            $request,
            'admin.loans.index',
            'Pengajuan peminjaman berhasil ditolak.',
            ['loan' => $rejectedLoan]
        );
    }

    /**
     * Record the return of an approved loan (sets status = returned and returned_at = now).
     */
    public function markReturned(Request $request, Loan $loan): Response
    {
        $returnedLoan = $this->availabilityService->markReturned($loan);

        return $this->respondAction(
            $request,
            'admin.loans.index',
            'Pengembalian alat berhasil dicatat.',
            ['loan' => $returnedLoan]
        );
    }
}

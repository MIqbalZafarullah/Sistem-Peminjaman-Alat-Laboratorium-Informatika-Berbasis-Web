<?php

namespace App\Http\Controllers;

use App\Http\Requests\Loan\StoreLoanRequest;
use App\Models\Equipment;
use App\Models\Loan;
use App\Services\LoanAvailabilityService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoanController extends Controller
{
    public function __construct(
        private readonly LoanAvailabilityService $availabilityService
    ) {
    }

    /**
     * Display the authenticated student's own loan history.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected,returned'],
            'overdue' => ['nullable', 'boolean'],
        ]);

        $loans = $request->user()
            ->loans()
            ->with(['equipment'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($request->boolean('overdue'), fn ($query) => $query->overdue())
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return $this->respondViewOrJson($request, 'loans.index', [
            'loans' => $loans,
            'filters' => [
                'status' => $filters['status'] ?? null,
                'overdue' => $request->boolean('overdue'),
            ],
        ], 'Riwayat peminjaman saya.');
    }

    /**
     * Show loan request form data (available equipment list) for student.
     */
    public function create(Request $request): Response
    {
        $equipments = Equipment::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'category', 'total_stock', 'condition']);

        return $this->respondViewOrJson($request, 'loans.create', [
            'equipments' => $equipments,
        ], 'Form pengajuan peminjaman alat.');
    }

    /**
     * Submit a new loan request after date-range stock availability verification.
     */
    public function store(StoreLoanRequest $request): Response
    {
        $loan = $this->availabilityService->createLoan(
            $request->user(),
            $request->validated()
        );

        return $this->respondAction(
            $request,
            'loans.index',
            'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan admin.',
            ['loan' => $loan],
            201
        );
    }

    /**
     * View a single loan owned by the authenticated student.
     */
    public function show(Request $request, Loan $loan): Response
    {
        if ($loan->user_id !== $request->user()->id) {
            return $this->respondForbidden($request);
        }

        $loan->load(['user:id,name,npm_or_nip,email,role', 'equipment']);

        return $this->respondViewOrJson($request, 'loans.show', [
            'loan' => $loan,
        ], 'Detail peminjaman.');
    }

    /**
     * Cancel a pending loan request owned by the authenticated student.
     */
    public function cancel(Request $request, Loan $loan): Response
    {
        if ($loan->user_id !== $request->user()->id) {
            return $this->respondForbidden($request);
        }

        $this->availabilityService->cancelLoan($loan);

        return $this->respondAction(
            $request,
            'loans.index',
            'Pengajuan peminjaman berhasil dibatalkan.'
        );
    }

    /**
     * Alias for resource destroy route to cancel a pending loan.
     */
    public function destroy(Request $request, Loan $loan): Response
    {
        return $this->cancel($request, $loan);
    }

    /**
     * Consistently reject access to another user's loan record.
     */
    private function respondForbidden(Request $request): Response
    {
        $message = 'Anda tidak berhak mengakses atau mengubah data peminjaman pengguna lain.';

        if ($this->isApiOrJson($request)) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }
}

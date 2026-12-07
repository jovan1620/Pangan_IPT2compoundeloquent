<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'string'],
        ]);
        $selectedType = $filters['type'] ?? null;
        $types = Loan::query()
            ->select('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        $loans = Loan::query()
            ->with('debtor')
            ->when($selectedType !== null, function (Builder $query) use ($selectedType): void {
                $query->where('type', $selectedType);
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('loans.index', [
            'loans' => $loans,
            'selectedType' => $selectedType,
            'types' => $types,
        ]);
    }

    public function show(Loan $loan): View
    {
        $loan->load('debtor');

        $payments = Payment::query()
            ->whereHas('paidPaymentSchedules.paymentSchedule', function (Builder $query) use ($loan): void {
                $query->where('loan_id', $loan->id);
            })
            ->orderByDesc('paid_at')
            ->get();

        return view('loans.show', [
            'loan' => $loan,
            'payments' => $payments,
        ]);
    }
}

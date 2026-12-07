<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_browse_loans_with_their_debtor_names(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);

        $this->get(route('loans.index'))
            ->assertOk()
            ->assertSeeText((string) $loanId)
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('monthly')
            ->assertSeeText('12')
            ->assertSeeText('₱10,000.00')
            ->assertSee(route('loans.show', $loanId));
    }

    public function test_guests_can_filter_the_loan_list_by_type(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $monthlyLoanId = $this->insertLoan($debtorId);
        $weeklyLoanId = $this->insertLoan($debtorId, 'weekly');

        $this->get(route('loans.index', ['type' => 'weekly']))
            ->assertOk()
            ->assertSeeText('Weekly')
            ->assertSee(route('loans.show', $weeklyLoanId))
            ->assertDontSee(route('loans.show', $monthlyLoanId));
    }

    public function test_guests_can_view_loan_details_and_unique_recorded_payments(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);
        $firstScheduleId = $this->insertSchedule($loanId, '2026-02-01');
        $secondScheduleId = $this->insertSchedule($loanId, '2026-03-01');
        $paymentId = $this->insertPayment();

        DB::table('paid_payment_schedules')->insert([
            [
                'payment_id' => $paymentId,
                'payment_schedule_id' => $firstScheduleId,
                'amount' => 500,
                'principal' => 400,
                'interest' => 100,
            ],
            [
                'payment_id' => $paymentId,
                'payment_schedule_id' => $secondScheduleId,
                'amount' => 500,
                'principal' => 400,
                'interest' => 100,
            ],
        ]);

        $response = $this->get(route('loans.show', $loanId));

        $response->assertOk()
            ->assertViewIs('loans.show')
            ->assertSeeText('Loan #'.$loanId)
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Payments')
            ->assertSeeText('Date')
            ->assertSeeText('OR No')
            ->assertSeeText('Payee')
            ->assertSeeText('Amount')
            ->assertSeeText('2026-02-15')
            ->assertSeeText('800000001')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('₱1,000.00');

        $this->assertSame(1, substr_count($response->getContent(), '800000001'));
    }

    public function test_the_loan_page_returns_not_found_for_a_missing_loan(): void
    {
        $this->get(route('loans.show', 1))->assertNotFound();
    }

    private function insertDebtor(): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => 'Ana',
            'lname' => 'Reyes',
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => 'ana@example.test',
            'cell_no' => '09000000001',
            'reference' => 'Leo Reyes',
            'reference_no' => '09000000002',
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId, string $type = 'monthly'): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => $type,
            'principal' => 10000,
            'terms' => 12,
            'interest_rate' => 12,
            'start_date' => '2026-01-01',
            'end_date' => '2027-01-01',
            'status' => 'approved',
            'release_date' => '2026-01-01',
        ]);
    }

    private function insertSchedule(int $loanId, string $date): int
    {
        return DB::table('payment_schedules')->insertGetId([
            'loan_id' => $loanId,
            'date' => $date,
            'payable' => 500,
            'principal' => 400,
            'interest' => 100,
            'balance' => 0,
        ]);
    }

    private function insertPayment(): int
    {
        return DB::table('payments')->insertGetId([
            'receipt_no' => 800000001,
            'paid_at' => '2026-02-15 12:00:00',
            'method' => 'cash',
            'amount' => 1000,
            'payor' => 'Ana Reyes',
        ]);
    }
}

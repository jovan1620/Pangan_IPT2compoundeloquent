<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DebtorControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_browse_debtors_and_find_the_view_link(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();

        $response = $this->get(route('debtors.index'));

        $response->assertOk()
            ->assertSeeText('ID')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Poblacion, Dauis, Bohol')
            ->assertSeeText('09000000001')
            ->assertSee(route('debtors.show', $debtorId));
    }

    public function test_the_debtor_directory_is_paginated(): void
    {
        $this->withoutVite();

        for ($number = 1; $number <= 26; $number++) {
            $lastDebtorId = $this->insertDebtor($number);
        }

        $this->get(route('debtors.index'))
            ->assertOk()
            ->assertDontSee(route('debtors.show', $lastDebtorId));

        $this->get(route('debtors.index', ['page' => 2]))
            ->assertOk()
            ->assertSee(route('debtors.show', $lastDebtorId));
    }

    public function test_guests_see_an_empty_state_when_there_are_no_debtors(): void
    {
        $this->withoutVite();

        $this->get(route('debtors.index'))
            ->assertOk()
            ->assertSeeText('No debtors to display.');
    }

    public function test_guests_can_view_a_debtor_and_their_loans(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);

        $response = $this->get(route('debtors.show', $debtorId));

        $response->assertOk()
            ->assertViewIs('debtors.show')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Poblacion, Dauis, Bohol')
            ->assertSeeText('Teacher')
            ->assertSeeText('monthly')
            ->assertSee(route('loans.show', $loanId));
    }

    public function test_the_view_page_returns_not_found_for_a_missing_debtor(): void
    {
        $this->get(route('debtors.show', 1))->assertNotFound();
    }

    public function test_the_legacy_plural_debtor_url_redirects_to_the_current_page(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();

        $this->get("/debtors/{$debtorId}")
            ->assertRedirect(route('debtors.show', $debtorId));
    }

    private function insertDebtor(int $number = 1): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => 'Ana',
            'lname' => 'Reyes',
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => $number === 1 ? 'ana@example.test' : "ana{$number}@example.test",
            'cell_no' => sprintf('0900000%04d', $number),
            'reference' => 'Leo Reyes',
            'reference_no' => sprintf('0900001%04d', $number),
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => 'monthly',
            'principal' => 10000,
            'terms' => 12,
            'interest_rate' => 12,
            'start_date' => '2026-01-01',
            'end_date' => '2027-01-01',
            'status' => 'approved',
            'release_date' => '2026-01-01',
        ]);
    }
}

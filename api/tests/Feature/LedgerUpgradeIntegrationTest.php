<?php

namespace Tests\Feature;

use Fleetbase\Ledger\Models\Journal;
use Fleetbase\Models\Company;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LedgerUpgradeIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    private function journal(Company $company, string $number): Journal
    {
        $journal = new Journal();
        $journal->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'journal_' . Str::random(16),
            'company_uuid' => $company->uuid, 'number' => $number,
            'amount' => 0, 'currency' => 'INR', 'entry_date' => today(),
            'type' => 'general', 'status' => 'draft',
        ])->saveQuietly();

        return $journal;
    }

    public function test_journal_numbers_are_company_scoped_and_console_reads_remain_isolated(): void
    {
        $company = Company::withoutEvents(fn () => Company::create([
            'uuid' => (string) Str::uuid(), 'public_id' => 'company_' . Str::random(16), 'name' => 'Ledger upgrade ' . Str::random(10),
        ]));
        $foreign = Company::withoutEvents(fn () => Company::create([
            'uuid' => (string) Str::uuid(), 'public_id' => 'company_' . Str::random(16), 'name' => 'Ledger other tenant ' . Str::random(10),
        ]));
        $user = new User();
        $user->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'user_' . Str::random(16),
            'company_uuid' => $company->uuid, 'name' => 'Ledger upgrade operator',
            'email' => Str::random(16) . '@example.test', 'password' => Str::random(40),
            'type' => 'user', 'status' => 'active', 'email_verified_at' => now(),
        ])->saveQuietly();
        $membership = CompanyUser::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);
        $membership->assignPolicy('AdministratorAccess');
        $user->setRelation('companyUser', $membership);
        $number = 'JE-UPGRADE-' . Str::random(12);
        $own = $this->journal($company, $number);
        $theirs = $this->journal($foreign, $number);

        Sanctum::actingAs($user, ['*']);
        $this->withSession(['company' => $company->uuid, 'user' => $user->uuid]);
        $this->getJson('/ledger/int/v1/journals')->assertOk()->assertSee($own->public_id)->assertDontSee($theirs->public_id);
        $this->getJson('/ledger/int/v1/journals/' . $theirs->uuid)->assertNotFound();

        // MySQL must permit the same human number in another company but keep
        // rejecting duplicate numbers inside one company after the migration.
        $this->expectException(UniqueConstraintViolationException::class);
        $this->journal($company, $number);
    }
}

<?php

namespace Tests\Feature\Catalog;

use App\Models\Asset;
use App\Models\AssetConditionRecord;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\MaintenanceTicket;
use App\Models\Membership;
use Tests\Support\TenantTestCase;

/**
 * A04: aset pensiun tidak boleh dihidupkan kembali oleh alur operasional dan
 * tidak boleh dipensiunkan saat masih dipinjam atau terkunci ticket.
 */
class AssetRetirementGuardTest extends TenantTestCase
{
    public function test_retire_is_blocked_while_a_blocking_loan_exists(): void
    {
        $asset = $this->asset();
        $borrower = $this->member(Membership::ROLE_BORROWER);
        $admin = $this->member(Membership::ROLE_ADMIN);

        $loan = Loan::factory()->approved()->create([
            'organization_id' => $this->organization->getKey(),
            'borrower_id' => $borrower->getKey(),
        ]);
        LoanItem::query()->create([
            'loan_id' => $loan->getKey(),
            'asset_id' => $asset->getKey(),
        ]);

        $this->actingAs($admin)
            ->postJson('/api/assets/'.$asset->getKey().'/retire', ['reason' => 'Akan dijual'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('asset');

        $this->assertSame(Asset::LIFECYCLE_ACTIVE, $asset->fresh()->lifecycle_status);
        $this->assertDatabaseMissing('audit_events', ['action' => 'asset.retired']);
    }

    public function test_retire_is_blocked_while_a_blocking_ticket_exists(): void
    {
        $asset = $this->asset();
        $admin = $this->member(Membership::ROLE_ADMIN);

        MaintenanceTicket::factory()->create([
            'organization_id' => $this->organization->getKey(),
            'asset_id' => $asset->getKey(),
            'status' => MaintenanceTicket::STATUS_IN_PROGRESS,
        ]);

        $this->actingAs($admin)
            ->postJson('/api/assets/'.$asset->getKey().'/retire', ['reason' => 'Akan dijual'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('asset');

        $this->assertSame(Asset::LIFECYCLE_ACTIVE, $asset->fresh()->lifecycle_status);
    }

    public function test_inspection_cannot_revive_a_retired_asset(): void
    {
        $asset = $this->asset(attributes: ['lifecycle_status' => Asset::LIFECYCLE_RETIRED]);
        $operator = $this->member(Membership::ROLE_OPERATOR);

        $this->actingAs($operator)
            ->postJson('/api/assets/'.$asset->getKey().'/inspection', ['notes' => 'Masih layak'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertSame(Asset::LIFECYCLE_RETIRED, $asset->fresh()->lifecycle_status);
        $this->assertDatabaseCount('asset_condition_records', 0);
    }

    public function test_checkin_keeps_a_retired_asset_retired(): void
    {
        $asset = $this->asset(attributes: ['lifecycle_status' => Asset::LIFECYCLE_RETIRED]);
        $borrower = $this->member(Membership::ROLE_BORROWER);
        $operator = $this->member(Membership::ROLE_OPERATOR);

        $loan = Loan::factory()->checkedOut()->create([
            'organization_id' => $this->organization->getKey(),
            'borrower_id' => $borrower->getKey(),
        ]);
        LoanItem::query()->create([
            'loan_id' => $loan->getKey(),
            'asset_id' => $asset->getKey(),
        ]);

        $this->actingAs($operator)
            ->postJson('/api/loans/'.$loan->getKey().'/return', [
                'items' => [['asset_id' => $asset->getKey(), 'condition' => Asset::CONDITION_GOOD]],
            ])
            ->assertOk();

        $this->assertSame(Asset::LIFECYCLE_RETIRED, $asset->fresh()->lifecycle_status);
        $this->assertDatabaseHas('asset_condition_records', [
            'asset_id' => $asset->getKey(),
            'source' => AssetConditionRecord::SOURCE_CHECKIN,
            'loan_id' => $loan->getKey(),
        ]);
    }

    public function test_verification_does_not_revive_a_retired_asset(): void
    {
        $asset = $this->asset(attributes: ['lifecycle_status' => Asset::LIFECYCLE_RETIRED]);
        $operator = $this->member(Membership::ROLE_OPERATOR);

        $ticket = MaintenanceTicket::factory()->create([
            'organization_id' => $this->organization->getKey(),
            'asset_id' => $asset->getKey(),
            'status' => MaintenanceTicket::STATUS_AWAITING_VERIFICATION,
            'assigned_to' => null,
        ]);

        $this->actingAs($operator)
            ->postJson('/api/maintenance-tickets/'.$ticket->getKey().'/verify', [
                'condition' => Asset::CONDITION_GOOD,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', MaintenanceTicket::STATUS_RESOLVED);

        $this->assertSame(Asset::LIFECYCLE_RETIRED, $asset->fresh()->lifecycle_status);
    }

    public function test_cancelling_a_ticket_does_not_revive_a_retired_asset(): void
    {
        $asset = $this->asset(attributes: ['lifecycle_status' => Asset::LIFECYCLE_RETIRED]);
        $operator = $this->member(Membership::ROLE_OPERATOR);

        $ticket = MaintenanceTicket::factory()->create([
            'organization_id' => $this->organization->getKey(),
            'asset_id' => $asset->getKey(),
            'status' => MaintenanceTicket::STATUS_OPEN,
        ]);

        $this->actingAs($operator)
            ->postJson('/api/maintenance-tickets/'.$ticket->getKey().'/cancel', [
                'reason' => 'Aset sudah dipensiunkan.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', MaintenanceTicket::STATUS_CANCELLED);

        $this->assertSame(Asset::LIFECYCLE_RETIRED, $asset->fresh()->lifecycle_status);
    }
}

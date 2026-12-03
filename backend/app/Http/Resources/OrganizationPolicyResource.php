<?php

namespace App\Http\Resources;

use App\Models\OrganizationPolicy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrganizationPolicy
 */
class OrganizationPolicyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'organization_id' => $this->organization_id,
            'max_loan_duration_days' => $this->max_loan_duration_days
                ?? OrganizationPolicy::DEFAULT_MAX_LOAN_DURATION_DAYS,
            'min_loan_duration_hours' => $this->min_loan_duration_hours
                ?? OrganizationPolicy::DEFAULT_MIN_LOAN_DURATION_HOURS,
            'max_advance_days' => $this->max_advance_days
                ?? OrganizationPolicy::DEFAULT_MAX_ADVANCE_DAYS,
            'min_notice_hours' => $this->min_notice_hours
                ?? OrganizationPolicy::DEFAULT_MIN_NOTICE_HOURS,
            'pickup_window_hours' => $this->pickup_window_hours
                ?? OrganizationPolicy::DEFAULT_PICKUP_WINDOW_HOURS,
            'max_active_loans' => $this->max_active_loans
                ?? OrganizationPolicy::DEFAULT_MAX_ACTIVE_LOANS,
            // Flag yang belum ditegakkan di service sengaja tidak diekspor agar
            // UI tidak menjanjikan perilaku yang tidak ada. Kolom tetap di DB.
            'allow_borrower_cancel' => $this->allow_borrower_cancel
                ?? OrganizationPolicy::DEFAULT_ALLOW_BORROWER_CANCEL,
        ];
    }
}

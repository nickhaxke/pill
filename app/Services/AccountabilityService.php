<?php

namespace App\Services;

use App\Models\ExpenseDisbursement;
use App\Models\User;
use Illuminate\Support\Collection;

class AccountabilityService
{
    /**
     * Get overdue unretired disbursements for a user (or all users if null),
     * optionally scoped in SQL to authorized centre IDs.
     *
     * @param  array<int, int>|null  $centreIds
     * @return Collection<int, ExpenseDisbursement>
     */
    public function overdueUnretiredDisbursements(?int $custodianUserId = null, ?array $centreIds = null): Collection
    {
        return ExpenseDisbursement::query()
            ->with(['requisition.centre', 'custodian', 'retirement'])
            ->when($custodianUserId !== null, fn ($q) => $q->where('custodian_user_id', $custodianUserId))
            ->when($centreIds !== null, fn ($q) => $q->whereHas('requisition', fn ($rq) => $rq->whereIn('centre_id', $centreIds)))
            ->where('retirement_due_at', '<', now())
            ->whereDoesntHave('retirement')
            ->orderBy('retirement_due_at')
            ->get();
    }

    public function hasOverdueAdvances(User $user): bool
    {
        return $this->overdueUnretiredDisbursements($user->id)->isNotEmpty();
    }
}

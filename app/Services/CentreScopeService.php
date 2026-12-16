<?php

namespace App\Services;

use App\Models\Centre;
use App\Models\User;
use Illuminate\Support\Collection;

class CentreScopeService
{
    /**
     * Get centres accessible to the authenticated user.
     *
     * @return Collection<int, Centre>
     */
    public function accessibleCentres(User $user): Collection
    {
        $ids = $user->accessibleCentreIds();
        if (empty($ids)) {
            return collect();
        }

        return Centre::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();
    }

    /**
     * Resolve currently selected centre IDs for queries.
     * Global users (or multi-centre clinical users) can select a single centre OR 'all'.
     *
     * @return array<int, int>
     */
    public function activeScopeCentreIds(User $user): array
    {
        $accessibleIds = $user->accessibleCentreIds();
        if (empty($accessibleIds)) {
            return [];
        }

        $selected = session('active_centre_id');

        if ($selected === 'all') {
            if ($user->isGlobalRole() || count($accessibleIds) > 1) {
                return $accessibleIds;
            }
        }

        if (is_numeric($selected) && in_array((int) $selected, $accessibleIds, true)) {
            return [(int) $selected];
        }

        if ($user->isGlobalRole()) {
            return $accessibleIds;
        }

        return count($accessibleIds) > 1 ? $accessibleIds : [$accessibleIds[0]];
    }

    /**
     * Resolve a single concrete centre ID for write/create forms.
     */
    public function activeFormCentreId(User $user, ?int $requestedCentreId = null): int
    {
        $accessibleIds = $user->accessibleCentreIds();
        abort_if(empty($accessibleIds), 403, 'No centre assigned to your account.');

        if ($requestedCentreId !== null) {
            abort_unless(in_array($requestedCentreId, $accessibleIds, true), 403, 'Unauthorized centre access.');

            return $requestedCentreId;
        }

        $selected = session('active_centre_id');
        if (is_numeric($selected) && in_array((int) $selected, $accessibleIds, true)) {
            return (int) $selected;
        }

        return $accessibleIds[0];
    }

    public function assertCanAccessCentre(User $user, int $centreId): void
    {
        abort_unless($user->canAccessCentre($centreId), 403, 'You are not authorized for this centre.');
    }
}

<?php

namespace App\Services;

use App\Models\Branch;
use Illuminate\Support\Facades\Auth;

class BranchContext
{
    /**
     * Returns the effective branch ID for the current user, or null for all-branch view (Chief Pathologist).
     */
    public static function activeBranchId(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($user->isChiefPathologist()) {
            $selected = session('active_branch_id');
            return $selected ? (int) $selected : null;
        }

        return $user->branch_id ? (int) $user->branch_id : null;
    }

    /**
     * Returns the active Branch model if scoped to a single branch.
     */
    public static function activeBranch(): ?Branch
    {
        $id = static::activeBranchId();
        return $id ? Branch::find($id) : null;
    }

    /**
     * Aborts with 403 if the current user is isolated to a different branch.
     */
    public static function authorizeBranch(?int $recordBranchId): void
    {
        $activeId = static::activeBranchId();
        if ($activeId !== null && $recordBranchId !== null && (int) $recordBranchId !== $activeId) {
            abort(403, 'Access denied: record belongs to another branch.');
        }
    }
}

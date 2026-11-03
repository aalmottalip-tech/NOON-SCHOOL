<?php

namespace App\Policies;

use App\Models\FeeInvoice;
use App\Models\User;

class FeeInvoicePolicy
{
    /**
     * Determine whether the user can view any fee invoices.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the fee invoice.
     */
    public function view(User $user, FeeInvoice $invoice): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Student viewing their own invoice
        if ($user->isStudent() && $invoice->enrollment->user_id === $user->id) {
            return true;
        }

        // Guardian viewing their child's invoice
        if ($user->isGuardian()) {
            if ($invoice->guardian_id === $user->id) {
                return true;
            }

            return $user->children()->where('users.id', $invoice->enrollment->user_id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create or update fee invoices.
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}

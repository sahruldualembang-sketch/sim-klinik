<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.view');
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.create');
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.pay');
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
<?php

namespace App\Policies;

use App\Data\Account;
use App\Enums\Role;
use Illuminate\Auth\Access\Response;

class AuditEventPolicy
{
    public function viewAny(Account $account): Response
    {
        return ($account->is(Role::PM) || $account->is(Role::TL))
            ? Response::allow()
            : Response::deny('Hanya PM atau TL yang dapat melihat jejak audit');
    }
}

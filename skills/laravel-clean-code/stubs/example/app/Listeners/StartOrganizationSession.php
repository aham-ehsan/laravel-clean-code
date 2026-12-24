<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

class StartOrganizationSession
{
    public function handle(Login $event): void
    {
        session(['organization_id' => $event->user->organization_id]);
    }
}

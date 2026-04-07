<?php

namespace App\Middleware;

class Auth
{
    public function handle(): void
    {
        require_auth();
    }
}

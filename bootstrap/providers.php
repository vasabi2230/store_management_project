<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
];
   Gate::before(fn ($user) => $user?->isAdmin() ? true : null);

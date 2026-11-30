<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    /**
     * Works out the permission from the route name, so you do not have to touch every route:
     *   sales.index    -> sales.view
     *   sales.store    -> sales.create
     *   sales.update   -> sales.edit
     *   sales.destroy  -> sales.delete
     * Route names whose first word is not in config/permissions.php are left alone.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $name = $request->route()?->getName();

        if (!$user || !$name || $user->isAdmin()) {
            return $next($request);
        }

        $parts  = explode('.', $name);
        $module = config('permissions.aliases.' . $parts[0], $parts[0]);

        if (!array_key_exists($module, config('permissions.modules', []))) {
            return $next($request);
        }

        $action = config('permissions.action_map.' . end($parts), 'view');

        abort_unless($user->hasPermission($module . '.' . $action), 403, 'You do not have permission to do this.');

        return $next($request);
    }
}
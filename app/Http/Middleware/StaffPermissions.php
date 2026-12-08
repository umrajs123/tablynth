<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffPermissions
{
    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->user()?->role;
        abort_unless(in_array($role, ['owner', 'manager', 'cashier', 'kitchen'], true), 403);
        if ($request->is('manager/staff', 'manager/staff/*')) {
            abort_unless($role === 'owner', 403);
        } elseif ($request->is('manager/menu', 'manager/menu/*', 'manager/tables', 'manager/tables/*', 'api/menu/*')) {
            abort_unless(in_array($role, ['owner', 'manager'], true), 403);
        } elseif ($request->is('manager/bills*', 'manager/receipts/*')) {
            abort_unless(in_array($role, ['owner', 'manager', 'cashier'], true), 403);
        } elseif ($request->is('manager')) {
            abort_unless(in_array($role, ['owner', 'manager', 'cashier'], true), 403);
        } elseif ($request->is('kitchen')) {
            abort_unless(in_array($role, ['owner', 'manager', 'kitchen'], true), 403);
        } elseif ($request->is('api/orders/*') && $request->isMethod('patch')) {
            if ($request->exists('paid')) {
                abort_unless(in_array($role, ['owner', 'manager', 'cashier'], true), 403);
            }
            if ($request->exists('status')) {
                abort_unless(in_array($role, ['owner', 'manager', 'kitchen'], true), 403);
            }
        }

        return $next($request);
    }
}

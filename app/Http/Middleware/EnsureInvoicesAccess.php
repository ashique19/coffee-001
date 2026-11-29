<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class EnsureInvoicesAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('tenant');

        if ($user === null) {
            abort(403, 'Invoice access required.');
        }


        if ($user->can('invoices.issue') || $user->can('reports.view')) {
            return $next($request);
        }

        if ($user->can('pos.access') && ($request->routeIs('admin.invoices.print') || $request->routeIs('admin.invoices.pdf'))) {
            return $next($request);
        }

        abort(403, 'Invoice access required.');

        return $next($request);
    }
}

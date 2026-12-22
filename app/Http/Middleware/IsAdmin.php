<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = Auth::user();

        // يجب أن يكون المستخدم موظفاً نشطاً (أو مديراً) للوصول إلى لوحة التحكم.
        if (! $user || ! $user->isStaff() || ! $user->is_active) {
            abort(403, 'عذراً، هذا القسم مخصص لإدارة المتجر فقط.');
        }

        if ($permission && ! $user->hasPermission($permission)) {
            abort(403, 'عذراً، ليس لديك صلاحية للوصول إلى هذا القسم.');
        }

        return $next($request);
    }
}

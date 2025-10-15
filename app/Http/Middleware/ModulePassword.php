<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ModulePassword
{
    public function handle(Request $request, Closure $next, string $module)
    {
        // Always require password - clear any existing unlock status
        $request->session()->forget("unlocked_$module");
        
        // Tell Blade the module is locked
        $request->merge(['moduleLocked' => true]);
        $request->merge(['moduleKey' => $module]);

        return $next($request);
    }
}
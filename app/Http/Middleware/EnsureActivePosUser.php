<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePosUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() && Schema::hasTable('users')) {
            $sessionUserId = $request->session()->get('active_user_id');

            $user = $sessionUserId
                ? User::find($sessionUserId)
                : null;

            if (! $user) {
                $user = User::where('email', 'admin@pos.local')->first()
                    ?? User::query()->orderBy('id')->first();
            }

            if ($user) {
                Auth::login($user);
                $request->session()->put('active_user_id', $user->id);
            }
        }

        return $next($request);
    }
}

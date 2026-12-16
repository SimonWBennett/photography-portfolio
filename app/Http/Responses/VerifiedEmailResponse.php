<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Symfony\Component\HttpFoundation\Response;

final class VerifiedEmailResponse implements VerifyEmailResponse
{
    public function toResponse($request): Response
    {
        $request->session()->forget('url.intended');
        if ($request->wantsJson()) {
            return response()->noContent();
        }
        $user = $request->user();
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return to_route('two-factor.setup');
        }

        return to_route($user->can('access-admin') ? 'admin.home' : 'home');
    }
}

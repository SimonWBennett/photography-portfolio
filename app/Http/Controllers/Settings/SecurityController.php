<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\GetSecuritySettingsAction;
use App\Actions\Settings\UpdatePasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SecurityController extends Controller
{
    public function setup(TwoFactorAuthenticationRequest $request): Response
    {
        return Inertia::render('auth/two-factor-setup', [
            'twoFactorEnabled' => $request->user()->hasEnabledTwoFactorAuthentication(),
        ]);
    }

    /**
     * Show the user's security settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request, GetSecuritySettingsAction $getSecuritySettings): Response
    {
        return Inertia::render('settings/security', $getSecuritySettings->handle($request));
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request, UpdatePasswordAction $updatePassword): RedirectResponse
    {
        $updatePassword->handle($request->user(), $request->validated('password'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }
}

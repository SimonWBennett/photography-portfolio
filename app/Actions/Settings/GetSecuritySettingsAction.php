<?php

namespace App\Actions\Settings;

use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Features;

class GetSecuritySettingsAction
{
    /** @return array<string, mixed> */
    public function handle(TwoFactorAuthenticationRequest $request): array
    {
        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $request->user()->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return $props;
    }
}

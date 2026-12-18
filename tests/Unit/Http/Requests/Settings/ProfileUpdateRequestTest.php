<?php

use App\Http\Requests\Settings\ProfileUpdateRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('rejects profile validation with 401 if the account is no longer available', function () {
    $request = ProfileUpdateRequest::create('/admin/settings/profile', 'PATCH');
    $request->setUserResolver(fn () => null);

    expect(fn () => $request->rules())->toThrow(function (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(401);
    });
});

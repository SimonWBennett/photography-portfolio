<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\ValidationException;

final class PwnedPasswordVerifier extends NotPwnedVerifier
{
    /**
     * @param  string  $hashPrefix
     * @return Collection<int, non-falsy-string>
     */
    protected function search($hashPrefix): Collection
    {
        try {
            $response = $this->factory
                ->withHeaders(['Add-Padding' => 'true'])
                ->connectTimeout($this->timeout)
                ->timeout($this->timeout)
                ->withoutRedirecting()
                ->get('https://api.pwnedpasswords.com/range/'.$hashPrefix);
        } catch (ConnectionException) {
            throw $this->unavailable();
        }

        if (! $response->ok()) {
            throw $this->unavailable();
        }

        $lines = explode("\n", str_replace("\r\n", "\n", $response->body()));
        if (end($lines) === '' && count($lines) > 1) {
            array_pop($lines);
        }

        $suffixes = [];
        foreach ($lines as $line) {
            if (preg_match('/\A([A-F0-9]{35}):[0-9]+\z/', $line, $matches) !== 1 || isset($suffixes[$matches[1]])) {
                throw $this->unavailable();
            }

            $suffixes[$matches[1]] = true;
        }

        return collect($lines);
    }

    private function unavailable(): ValidationException
    {
        return ValidationException::withMessages([
            'password' => __('Password screening is temporarily unavailable. Please try again later.'),
        ]);
    }
}

<?php

namespace App\Concerns;

use Carbon\CarbonImmutable;

trait ValidatesPublicationTime
{
    /** @return list<string> */
    private function publicationRules(): array
    {
        return [
            'nullable', 'string',
            'date_format:Y-m-d H:i:s,Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z,Y-m-d\TH:i:s.u\Z,Y-m-d\TH:i:s.v\Z',
        ];
    }

    private function publicationTime(?CarbonImmutable $current): ?CarbonImmutable
    {
        $input = $this->safe();
        if (! $input->has('published_at')) {
            return $current;
        }

        return $input->filled('published_at')
            ? CarbonImmutable::parse($input->string('published_at')->toString())->utc()
            : null;
    }
}

import { usePage } from '@inertiajs/react';
import type { Ability } from '@/types/auth';
export function useCan(ability: Ability) {
    return usePage().props.auth.abilities[ability];
}

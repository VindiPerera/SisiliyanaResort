import { usePage } from '@inertiajs/react';
import type { Resort } from './types';

export const useResort = () => usePage<{ resort: Resort }>().props.resort;

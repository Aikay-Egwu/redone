import type { Auth } from '@/types/auth';
import type { CommandPaletteData } from '@/types/command-palette';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            commandPalette?: CommandPaletteData | null;
            [key: string]: unknown;
        };
    }
}

import { createInertiaApp } from '@inertiajs/react';
import { ConfirmDialogHost } from '@/components/confirm-dialog';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthShowcaseLayout from '@/layouts/auth/auth-showcase-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { setupEcho } from '@/lib/echo';

// Realtime notifications over Reverb (see lib/echo.ts).
setupEcho();

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            // Pages seen without an account, including the assessment signing
            // pages reached from a WhatsApp link and the error page: no
            // signed-in shell.
            case name === 'welcome':
            case name === 'error':
            case name.startsWith('public-monitoring/'):
            case name.startsWith('assessment-signing/'):
                return null;
            case name === 'auth/login':
                return AuthShowcaseLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
                <ConfirmDialogHost />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();

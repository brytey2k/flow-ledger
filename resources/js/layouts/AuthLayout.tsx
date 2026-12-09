import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';

/**
 * The signed-out layout of the sign-in, password and two-step pages, for workspaces and the landlord area alike:
 * the pitch panel on large screens, the
 * page's form beside it. Pages under Auth/ get it from app.tsx.
 *
 * `grow self-start` stand in for the old layout's body, which was not a flex container: the panel fills the width,
 * and is as tall as the screen or its content, whichever is taller.
 */
export function AuthLayout({ children }: { children: ReactNode }) {
    const { t } = useTranslation();
    const { app } = usePage().props;

    return (
        <div className="grid min-h-full grow self-start lg:grid-cols-[1fr_1.05fr]">
            <div className="hidden flex-col bg-auth-panel-background p-12 text-auth-panel-foreground lg:flex">
                <div className="flex items-center">
                    <img className="h-6 w-auto" src="/assets/media/app/flowledger_logo_dark.png" alt={app.name} />
                </div>
                <div className="mt-auto">
                    <p className="mb-6 max-w-[26ch] text-2xl leading-snug tracking-tight text-balance">{t('auth.pitch')}</p>
                    <div className="grid gap-3.5 text-sm text-auth-panel-muted">
                        {pitchPoints(t).map((point) => (
                            <div key={point} className="flex items-baseline gap-2.5">
                                <span className="inline-block size-[5px] shrink-0 rounded-full bg-primary" />
                                {point}
                            </div>
                        ))}
                    </div>
                </div>
                <div className="mt-11 border-t border-auth-panel-border pt-5 font-mono text-[11px] text-auth-panel-caption">{t('auth.secured_by')}</div>
            </div>
            <div className="flex flex-col items-center justify-center p-6 lg:p-12">
                <div className="mb-8 flex items-center justify-center lg:hidden">
                    <img className="h-6 w-auto dark:hidden" src="/assets/media/app/flowledger_logo_light.png" alt={app.name} />
                    <img className="hidden h-6 w-auto dark:block" src="/assets/media/app/flowledger_logo_dark.png" alt={app.name} />
                </div>
                <div className="w-full max-w-[404px]">{children}</div>
            </div>
        </div>
    );
}

/** The lines of `auth.pitch_points`, a list the export flattens to `auth.pitch_points.0`, `.1`, … */
function pitchPoints(t: (key: string) => string): string[] {
    const points: string[] = [];

    for (let index = 0; ; index++) {
        const key = `auth.pitch_points.${index}`;
        const point = t(key);
        if (point === key) {
            return points;
        }
        points.push(point);
    }
}

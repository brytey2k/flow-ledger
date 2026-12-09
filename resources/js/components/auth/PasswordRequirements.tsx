import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';

/** The shortest password Password::defaults() accepts (AppServiceProvider). */
export const MIN_PASSWORD_LENGTH = 12;

export type PasswordRequirement = 'length' | 'lower' | 'upper' | 'number' | 'symbol' | 'match';

/**
 * Which of the password policy's rules `password` meets, in the order the checklist lists them. The rules mirror
 * Password::defaults() (letters in both cases, a number, a symbol, the minimum length); `match` is only checked when
 * there is a confirmation field (`confirmation` not null).
 */
export function passwordChecks(password: string, confirmation: string | null): { requirement: PasswordRequirement; met: boolean }[] {
    const checks: { requirement: PasswordRequirement; met: boolean }[] = [
        { requirement: 'length', met: Array.from(password).length >= MIN_PASSWORD_LENGTH },
        { requirement: 'lower', met: /\p{Ll}/u.test(password) },
        { requirement: 'upper', met: /\p{Lu}/u.test(password) },
        { requirement: 'number', met: /\p{N}/u.test(password) },
        { requirement: 'symbol', met: /[\p{P}\p{S}\p{Z}]/u.test(password) },
    ];

    if (confirmation !== null) {
        checks.push({ requirement: 'match', met: password.length > 0 && password === confirmation });
    }

    return checks;
}

/**
 * The live checklist of the password policy under a new password field, as <x-password-requirements> drew it: each
 * rule turns to a tick or a cross as the person types. Leave `confirmation` out when there is no confirmation field.
 */
export function PasswordRequirements({ inputId, password, confirmation = null }: { inputId: string; password: string; confirmation?: string | null }) {
    const { t } = useTranslation();
    const labels: Record<PasswordRequirement, string> = {
        length: t('auth.pw_req_length', { count: MIN_PASSWORD_LENGTH }),
        lower: t('auth.pw_req_lower'),
        upper: t('auth.pw_req_upper'),
        number: t('auth.pw_req_number'),
        symbol: t('auth.pw_req_symbol'),
        match: t('auth.pw_req_match'),
    };

    return (
        <div className="mt-2">
            <p className="mb-1 text-xs font-medium text-secondary-foreground">{t('auth.pw_req_title')}</p>
            <ul id={`pw-req-${inputId}`} className="flex flex-col gap-1" aria-live="polite">
                {passwordChecks(password, confirmation).map(({ requirement, met }) => (
                    <li
                        key={requirement}
                        data-req={requirement}
                        className={cn(
                            'flex items-center gap-2 text-xs',
                            met && 'text-success',
                            !met && password !== '' && 'text-destructive',
                            !met && password === '' && 'text-muted-foreground',
                        )}
                    >
                        <span aria-hidden="true" style={{ display: 'inline-block', width: '1rem', textAlign: 'center', fontWeight: 700 }}>
                            {password === '' ? '○' : met ? '✓' : '✕'}
                        </span>
                        <span>{labels[requirement]}</span>
                        <span className="sr-only">{met ? t('auth.pw_req_met') : t('auth.pw_req_not_met')}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

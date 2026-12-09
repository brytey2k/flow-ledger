import { useTranslation } from '@/lib/i18n';

/** The countries a phone number can be entered for, as <x-phone-input> offered them. */
export const PHONE_COUNTRIES: { value: string; label: string }[] = [
    { value: 'GH', label: 'Ghana (+233)' },
    { value: 'NG', label: 'Nigeria (+234)' },
    { value: 'KE', label: 'Kenya (+254)' },
    { value: 'ZA', label: 'South Africa (+27)' },
    { value: 'CI', label: "Côte d'Ivoire (+225)" },
    { value: 'GN', label: 'Guinea (+224)' },
    { value: 'SN', label: 'Senegal (+221)' },
    { value: 'CM', label: 'Cameroon (+237)' },
    { value: 'TZ', label: 'Tanzania (+255)' },
    { value: 'UG', label: 'Uganda (+256)' },
    { value: 'ET', label: 'Ethiopia (+251)' },
    { value: 'EG', label: 'Egypt (+20)' },
    { value: 'US', label: 'United States (+1)' },
    { value: 'CA', label: 'Canada (+1)' },
    { value: 'GB', label: 'United Kingdom (+44)' },
    { value: 'DE', label: 'Germany (+49)' },
    { value: 'FR', label: 'France (+33)' },
    { value: 'IT', label: 'Italy (+39)' },
    { value: 'NL', label: 'Netherlands (+31)' },
];

/**
 * A phone number as a country and the local number, as <x-phone-input> drew it. Sends `{name}_country` and
 * `{name}_number` (also their ids), and shows the errors for those two fields and for the assembled number, which the
 * server checks under `errorKey` (`name` by default).
 */
export function PhoneInput({
    name = 'phone',
    errorKey = name,
    label,
    defaultCountry = 'GH',
    defaultNumber = '',
    errors,
    required = false,
    disabled = false,
}: {
    name?: string;
    errorKey?: string;
    label: string;
    defaultCountry?: string;
    defaultNumber?: string;
    errors: Partial<Record<string, string>>;
    required?: boolean;
    disabled?: boolean;
}) {
    const { t } = useTranslation();
    const countryName = `${name}_country`;
    const numberName = `${name}_number`;
    const messages = [errors[countryName], errors[numberName], errors[errorKey]].filter((message): message is string => Boolean(message));
    const hintId = `${numberName}-hint`;
    const errorId = `${numberName}-error`;

    return (
        <div>
            <label htmlFor={numberName} className="sgh-form-label mb-2 block">
                {label}
                {required && (
                    <>
                        {' '}
                        <span className="text-destructive">*</span>
                    </>
                )}
            </label>
            <div className="flex flex-col gap-2 sm:flex-row">
                <select
                    id={countryName}
                    name={countryName}
                    defaultValue={defaultCountry || 'GH'}
                    className="sgh-select w-full sm:w-40 sm:shrink-0"
                    aria-label={t('common.country_code')}
                    disabled={disabled}
                >
                    {PHONE_COUNTRIES.map((country) => (
                        <option key={country.value} value={country.value}>
                            {country.label}
                        </option>
                    ))}
                </select>
                <input
                    id={numberName}
                    type="tel"
                    name={numberName}
                    defaultValue={defaultNumber}
                    className="sgh-input w-full min-w-0"
                    placeholder="246227810"
                    required={required}
                    disabled={disabled}
                    aria-invalid={messages.length > 0 || undefined}
                    aria-describedby={messages.length > 0 ? `${hintId} ${errorId}` : hintId}
                />
            </div>
            <p id={hintId} className="mt-1 text-xs text-muted-foreground">
                {t('common.phone_hint')}
            </p>
            {messages.length > 0 && (
                <div id={errorId}>
                    {messages.map((message) => (
                        <p key={message} className="mt-1 text-sm text-destructive">
                            {message}
                        </p>
                    ))}
                </div>
            )}
        </div>
    );
}

import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconInfoSquareRoundedFilled, IconListDetails, IconPlugConnected } from '@tabler/icons-react';
import { type ReactNode, useCallback, useRef, useState } from 'react';
import { Card } from '@/components/ui/Card';
import { PageHeader } from '@/components/ui/PageHeader';
import { RemotePicker } from '@/components/ui/RemotePicker';
import { useTranslation } from '@/lib/i18n';
import { accounts, test, update } from '@/routes/accounting-integration';
import { index as postings } from '@/routes/ledger-postings';
import type { AccountingRecordAccountData, AccountingSettingsProps, BusinessAccountData } from '@/generated/data';

/** One account as the search endpoint answers it. */
interface FoundAccount {
    id: number;
    code: string;
    name: string;
}

type Picks = Record<string, BusinessAccountData | null>;

/**
 * The form field of each picker, keyed by its validation key: `accounts.staff_advances` is sent as
 * `accounts[staff_advances]`.
 */
const fieldName = (key: string): string => key.replace(/\.(\w+)/, '[$1]');
const fieldId = (key: string): string => key.replace('.', '-');

export default function Settings({
    enabled,
    baseUrl,
    liveFrom,
    resource,
    organisationAccounts,
    branchAccounts,
    costCodeAccounts,
    waitingOnAccounts,
    canViewPostings,
}: AccountingSettingsProps) {
    const { t, tChoice } = useTranslation();
    const baseUrlInput = useRef<HTMLInputElement>(null);
    /** Bumped when the Business address changes, so answers to searches made for the old address are dropped. */
    const generation = useRef(0);
    const [status, setStatus] = useState('');
    const [picks, setPicks] = useState<Picks>(() => ({
        ...Object.fromEntries(organisationAccounts.map((item) => [`accounts.${item.role}`, item.account])),
        ...Object.fromEntries(branchAccounts.map((item) => [`branch_accounts.${item.id}`, item.account])),
        ...Object.fromEntries(costCodeAccounts.map((item) => [`cost_code_accounts.${item.id}`, item.account])),
    }));

    const search = useCallback(
        async (query: string, signal: AbortSignal): Promise<BusinessAccountData[]> => {
            const asked = generation.current;
            const url = accounts.url({ query: { base_url: baseUrlInput.current?.value ?? '', search: query } });

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal });
                if (!response.ok) {
                    throw new Error('Account search unavailable');
                }
                const result: { data?: FoundAccount[] } = await response.json();
                if (!Array.isArray(result.data)) {
                    throw new Error('Unexpected account list');
                }
                if (asked !== generation.current) {
                    return [];
                }
                setStatus('');

                return result.data.map((account) => ({ id: account.id, text: `${account.code} — ${account.name}` }));
            } catch (error) {
                if (!signal.aborted && asked === generation.current) {
                    setStatus(t('accounting.settings.lookup_failed'));
                }
                throw error;
            }
        },
        [t],
    );

    /** The Business address the picks belong to. */
    const pickedFor = useRef(baseUrl ?? '');

    /** Account ids belong to one Business organisation, so a new address clears every pick (once the field is left). */
    const destinationChanged = (address: string) => {
        if (address === pickedFor.current) {
            return;
        }
        pickedFor.current = address;
        generation.current += 1;
        setPicks((current) => Object.fromEntries(Object.keys(current).map((key) => [key, null])));
        setStatus(t('accounting.settings.destination_changed'));
    };

    return (
        <>
            <Head title={t('accounting.settings.title')} />
            <PageHeader
                title={t('accounting.settings.title')}
                subtitle={t('accounting.settings.subtitle')}
                actions={
                    <>
                        {canViewPostings && (
                            <Link href={postings()} className="sgh-btn sgh-btn-outline">
                                <IconListDetails aria-hidden />
                                {t('accounting.settings.view_postings')}
                            </Link>
                        )}
                        <Form action={test()} options={{ preserveScroll: true }}>
                            {({ processing }) => (
                                <button type="submit" className="sgh-btn sgh-btn-outline" disabled={processing}>
                                    <IconPlugConnected aria-hidden />
                                    {t('accounting.settings.test')}
                                </button>
                            )}
                        </Form>
                    </>
                }
            />

            <div className="sgh-container-fixed">
                {waitingOnAccounts > 0 && (
                    <div className="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
                        <span className="sgh-alert-icon">
                            <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                        </span>
                        <div className="sgh-alert-content">
                            <div className="sgh-alert-description">{tChoice('accounting.settings.waiting_on_accounts', waitingOnAccounts, { count: waitingOnAccounts })}</div>
                        </div>
                    </div>
                )}

                <Form action={update()} className="grid gap-5 lg:gap-7.5" options={{ preserveScroll: true }}>
                    {({ errors, processing }) => {
                        const picker = (key: string, describedBy?: string) => (
                            <>
                                <RemotePicker<BusinessAccountData>
                                    id={fieldId(key)}
                                    name={fieldName(key)}
                                    load={search}
                                    value={picks[key] ?? null}
                                    onChange={(account) => setPicks((current) => ({ ...current, [key]: account }))}
                                    placeholder={t('accounting.settings.search_accounts')}
                                    invalid={Boolean(errors[key])}
                                    aria-describedby={describedBy}
                                />
                                {errors[key] && <p className="mt-1 text-sm text-destructive">{errors[key]}</p>}
                            </>
                        );

                        return (
                            <>
                                <p role="status" aria-live="polite" className="text-sm text-destructive empty:hidden">
                                    {status}
                                </p>

                                <Card title={t('accounting.settings.connection_card')} contentClassName="grid gap-5">
                                    <div className="flex items-start gap-3">
                                        <input type="hidden" name="enabled" value="0" />
                                        <input type="checkbox" id="enabled" name="enabled" value="1" className="mt-1" defaultChecked={enabled} />
                                        <div>
                                            <label className="sgh-form-label mb-0" htmlFor="enabled">
                                                {t('accounting.settings.enabled')}
                                            </label>
                                            <p className="mt-1 text-xs text-muted-foreground">{t('accounting.settings.enabled_hint')}</p>
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                        <div>
                                            <label className="sgh-form-label mb-2 block" htmlFor="base_url">
                                                {t('accounting.settings.base_url')}
                                            </label>
                                            <input
                                                ref={baseUrlInput}
                                                id="base_url"
                                                name="base_url"
                                                type="url"
                                                maxLength={2000}
                                                className="sgh-input w-full"
                                                defaultValue={baseUrl ?? ''}
                                                placeholder="https://acme.business.example.com"
                                                aria-describedby="base_url_hint"
                                                aria-invalid={errors.base_url ? true : false}
                                                onBlur={(event) => destinationChanged(event.target.value)}
                                            />
                                            <div id="base_url_hint" className="mt-1 text-xs text-muted-foreground">
                                                {t('accounting.settings.base_url_hint')}
                                            </div>
                                            {errors.base_url && <p className="mt-1 text-sm text-destructive">{errors.base_url}</p>}
                                        </div>

                                        <div>
                                            <label className="sgh-form-label mb-2 block" htmlFor="resource">
                                                {t('accounting.settings.resource')}
                                            </label>
                                            <input id="resource" type="text" readOnly className="sgh-input w-full" value={resource ?? ''} aria-describedby="resource_hint" />
                                            <div id="resource_hint" className="mt-1 text-xs text-muted-foreground">
                                                {resource === null ? t('accounting.settings.resource_missing') : t('accounting.settings.resource_hint')}
                                            </div>
                                        </div>

                                        <div>
                                            <label className="sgh-form-label mb-2 block" htmlFor="live_from">
                                                {t('accounting.settings.live_from')}
                                            </label>
                                            <input
                                                id="live_from"
                                                name="live_from"
                                                type="date"
                                                className="sgh-input w-full"
                                                defaultValue={liveFrom ?? ''}
                                                aria-describedby="live_from_hint"
                                                aria-invalid={errors.live_from ? true : false}
                                            />
                                            <div id="live_from_hint" className="mt-1 text-xs text-muted-foreground">
                                                {t('accounting.settings.live_from_hint')}
                                            </div>
                                            {errors.live_from && <p className="mt-1 text-sm text-destructive">{errors.live_from}</p>}
                                        </div>
                                    </div>
                                </Card>

                                <Card title={t('accounting.settings.organisation_accounts_card')} contentClassName="grid gap-5">
                                    <p className="text-sm text-secondary-foreground">{t('accounting.settings.organisation_accounts_hint')}</p>
                                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                                        {organisationAccounts.map(({ role }) => (
                                            <div key={role}>
                                                <label className="sgh-form-label mb-2 block" htmlFor={`accounts-${role}`}>
                                                    {t(`accounting.settings.roles.${role}`)}
                                                </label>
                                                {picker(`accounts.${role}`, `hint-${role}`)}
                                                <div id={`hint-${role}`} className="mt-1 text-xs text-muted-foreground">
                                                    {t(`accounting.settings.roles.${role}_hint`)}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </Card>

                                <RecordAccounts
                                    title={t('accounting.settings.branch_accounts_card')}
                                    hint={t('accounting.settings.branch_accounts_hint')}
                                    empty={t('accounting.settings.empty_branches')}
                                    records={branchAccounts}
                                    field="branch_accounts"
                                    picker={picker}
                                />

                                <RecordAccounts
                                    title={t('accounting.settings.cost_code_accounts_card')}
                                    hint={t('accounting.settings.cost_code_accounts_hint')}
                                    empty={t('accounting.settings.empty_cost_codes')}
                                    records={costCodeAccounts}
                                    field="cost_code_accounts"
                                    picker={picker}
                                />

                                <div className="flex items-center justify-start gap-2.5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconCheckFilled aria-hidden />
                                        {t('common.save')}
                                    </button>
                                </div>
                            </>
                        );
                    }}
                </Form>
            </div>
        </>
    );
}

/**
 * A card of records (branches or cost codes) with an account picker for each.
 */
function RecordAccounts({
    title,
    hint,
    empty,
    records,
    field,
    picker,
}: {
    title: string;
    hint: string;
    empty: string;
    records: AccountingRecordAccountData[];
    field: 'branch_accounts' | 'cost_code_accounts';
    picker: (key: string) => ReactNode;
}) {
    return (
        <Card title={title} contentClassName="grid gap-5">
            <p className="text-sm text-secondary-foreground">{hint}</p>
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                {records.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                ) : (
                    records.map((record) => (
                        <div key={record.id}>
                            <label className="sgh-form-label mb-2 block" htmlFor={`${field}-${record.id}`}>
                                {record.label}
                                {record.department !== null && (
                                    <>
                                        {' '}
                                        <span className="text-xs font-normal text-muted-foreground">({record.department})</span>
                                    </>
                                )}
                            </label>
                            {picker(`${field}.${record.id}`)}
                        </div>
                    ))
                )}
            </div>
        </Card>
    );
}

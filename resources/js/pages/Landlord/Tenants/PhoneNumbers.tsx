import { Head, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { Checkbox } from '@/components/ui/Input';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/landlord/tenants/phone-numbers';
import type { PhoneNumberProblemData, TenantPhoneNumbersProps } from '@/generated/data';

export default function PhoneNumbers({ tenant, problems }: TenantPhoneNumbersProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.phone_numbers.title')} />
            <TenantAdminNav tenantId={tenant.id} current="phone_numbers" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.phone_numbers.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.phone_numbers.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="sgh-card">
                    {problems.length === 0 ? (
                        <div className="p-8 text-center text-sm text-muted-foreground">{t('landlord.phone_numbers.empty')}</div>
                    ) : (
                        <CorrectionsForm tenantId={tenant.id} problems={problems} />
                    )}
                </div>
            </div>
        </>
    );
}

/**
 * The staff to correct. Only ticked rows are sent, each with the number shown here, so the server can skip one that has
 * changed since.
 */
function CorrectionsForm({ tenantId, problems }: { tenantId: string; problems: PhoneNumberProblemData[] }) {
    const { t, tChoice } = useTranslation();
    const [selected, setSelected] = useState(() => new Set(problems.filter((row) => row.selected).map((row) => row.staffId)));
    const [numbers, setNumbers] = useState(() => Object.fromEntries(problems.map((row) => [row.staffId, row.suggestion ?? row.phone])));
    const [errors, setErrors] = useState<Record<number, string>>({});
    const [processing, setProcessing] = useState(false);

    const toggle = (staffId: number, checked: boolean) =>
        setSelected((current) => {
            const next = new Set(current);
            if (checked) {
                next.add(staffId);
            } else {
                next.delete(staffId);
            }
            return next;
        });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const rows = problems.filter((row) => selected.has(row.staffId));

        router.put(
            update.url(tenantId),
            { fixes: rows.map((row) => ({ staff_id: row.staffId, current: row.phone, phone: numbers[row.staffId] ?? '' })) },
            {
                preserveScroll: true,
                // After a success the list is a new one, so its ticks and numbers start afresh.
                preserveState: 'errors',
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (messages) =>
                    setErrors(
                        Object.fromEntries(
                            rows.flatMap((row, index) => {
                                const message = messages[`fixes.${index}.phone`];
                                return message ? [[row.staffId, message]] : [];
                            }),
                        ),
                    ),
            },
        );
    };

    return (
        <form onSubmit={submit}>
            <DataTable>
                <thead>
                    <tr>
                        <th className="w-12" />
                        <Th className="min-w-[150px]">{t('landlord.phone_numbers.staff')}</Th>
                        <Th className="min-w-[145px]">{t('landlord.phone_numbers.current')}</Th>
                        <Th className="min-w-[150px]">{t('landlord.phone_numbers.problem')}</Th>
                        <Th className="min-w-[200px]">{t('landlord.phone_numbers.new')}</Th>
                    </tr>
                </thead>
                <tbody>
                    {problems.map((row) => {
                        const error = errors[row.staffId];
                        const errorId = `phone-error-${row.staffId}`;

                        return (
                            <tr key={row.staffId}>
                                <td>
                                    <Checkbox
                                        checked={selected.has(row.staffId)}
                                        onChange={(event) => toggle(row.staffId, event.target.checked)}
                                        aria-label={t('landlord.phone_numbers.select', { name: row.name })}
                                    />
                                </td>
                                <td>
                                    <div className="flex flex-col gap-0.5">
                                        <span className="text-sm font-medium text-mono">{row.name}</span>
                                        {row.branch && <span className="text-2sm text-secondary-foreground">{row.branch}</span>}
                                    </div>
                                </td>
                                <td className="text-sm whitespace-nowrap">{row.phone}</td>
                                <td className="text-sm">{row.problemLabel}</td>
                                <td>
                                    <input
                                        type="tel"
                                        className="sgh-input w-full"
                                        value={numbers[row.staffId] ?? ''}
                                        onChange={(event) => setNumbers((current) => ({ ...current, [row.staffId]: event.target.value }))}
                                        aria-label={t('landlord.phone_numbers.new_for', { name: row.name })}
                                        aria-invalid={error ? true : undefined}
                                        aria-describedby={error ? errorId : undefined}
                                    />
                                    {error && (
                                        <p id={errorId} className="mt-1 text-sm text-destructive">
                                            {error}
                                        </p>
                                    )}
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </DataTable>
            <div className="flex flex-wrap items-center justify-between gap-4 p-5">
                <p className="max-w-2xl text-sm text-secondary-foreground">{t('landlord.phone_numbers.hint')}</p>
                <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing || selected.size === 0}>
                    {tChoice('landlord.phone_numbers.apply', selected.size)}
                </button>
            </div>
        </form>
    );
}

import { Head, Link } from '@inertiajs/react';
import { IconFileArrowLeft, IconPencilFilled, IconPlusFilled, IconUserSquareRounded } from '@tabler/icons-react';
import { EaziHrBadges } from '@/components/staff/EaziHrBadges';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, edit, importMethod, index, show } from '@/routes/staff';
import type { OptionData, StaffIndexProps } from '@/generated/data';

export default function Index({ staff, filters, departments, positions, branches, can, hiresInEaziHr }: StaffIndexProps) {
    const { t, tChoice } = useTranslation();
    // While the organisation hires in Eazi HR, staff arrive from there and are not added here.
    const canAddStaff = can.create && !hiresInEaziHr;
    const { date } = useFormatters();

    return (
        <>
            <Head title={t('staff.title')} />
            <PageHeader
                title={t('staff.title')}
                subtitle={t('staff.subtitle')}
                actions={
                    canAddStaff && (
                        <>
                            <Link className="sgh-btn sgh-btn-outline" href={importMethod()}>
                                <IconFileArrowLeft aria-hidden />
                                {t('staff.buttons.import')}
                            </Link>
                            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                                <IconPlusFilled aria-hidden />
                                {t('staff.add_new')}
                            </Link>
                        </>
                    )
                }
            />
            <PageBody
                top={
                    <>
                        {hiresInEaziHr && <Alert className="mb-5">{t('eazi_hr.hire_in_eazi_hr_notice')}</Alert>}
                        <IndexFilters action={index.url()} query={filters.query} searchPlaceholder={t('staff.search_placeholder')}>
                            <FilterSelect name="department_id" label={t('common.columns.department')} options={departments} selected={filters.departmentId} />
                            <FilterSelect name="position_id" label={t('common.columns.position')} options={positions} selected={filters.positionId} />
                            <FilterSelect name="branch_id" label={t('common.columns.branch')} options={branches} selected={filters.branchId} />
                        </IndexFilters>
                    </>
                }
            >
                <Card
                    title={t('staff.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('staff.count', staff.length)}
                        </Badge>
                    }
                >
                    {staff.length === 0 ? (
                        <EmptyState
                            icon={IconUserSquareRounded}
                            title={t('staff.empty.heading')}
                            subtitle={t('staff.empty.subtext')}
                            action={
                                canAddStaff && (
                                    <Link href={create()} className="sgh-btn sgh-btn-primary">
                                        <IconPlusFilled aria-hidden />
                                        {t('staff.buttons.add')}
                                    </Link>
                                )
                            }
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[80px]">{t('common.columns.id')}</Th>
                                    <Th className="min-w-[200px]">{t('common.columns.name')}</Th>
                                    <Th className="min-w-[180px]">{t('common.columns.department')}</Th>
                                    <Th className="min-w-[180px]">{t('common.columns.position')}</Th>
                                    <Th className="min-w-[200px]">{t('common.columns.email')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.phone')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.created')}</Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {staff.map((member) => (
                                    <tr key={member.id}>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {member.id}
                                            </Badge>
                                        </td>
                                        <td>
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <Link href={show(member)} className="text-sm font-medium text-primary hover:underline">
                                                    {member.fullName}
                                                </Link>
                                                <EaziHrBadges managedByEaziHr={member.managedByEaziHr} employmentStatus={member.employmentStatus} />
                                            </div>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{member.departmentName ?? ''}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{member.positionName ?? ''}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{member.email ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{member.phone ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{member.createdAt && date(member.createdAt)}</span>
                                        </td>
                                        <td className="text-center">
                                            {can.manage && (
                                                <Link href={edit(member)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                    <IconPencilFilled aria-hidden />
                                                    {t('common.edit')}
                                                </Link>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </Card>
            </PageBody>
        </>
    );
}

/** One of the list's filter selects, with "All" first. */
function FilterSelect({ name, label, options, selected }: { name: string; label: string; options: OptionData[]; selected: number | null }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col gap-1">
            <label htmlFor={name} className="sgh-form-label">
                {label}
            </label>
            <select id={name} name={name} className="sgh-select w-full" defaultValue={selected !== null ? String(selected) : ''}>
                <option value="">{t('common.all')}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}

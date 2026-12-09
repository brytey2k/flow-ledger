import { Head, Link } from '@inertiajs/react';
import { IconBookFilled, IconFileArrowLeft, IconPencilFilled, IconPlusFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { NativeSelect } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, edit, importMethod, index } from '@/routes/cost-codes';
import type { CostCodesIndexProps } from '@/generated/data';

export default function Index({ costCodes, departments, query, departmentId, can }: CostCodesIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    const addButtons = (addLabel: string) => (
        <>
            <Link className="sgh-btn sgh-btn-outline" href={importMethod()}>
                <IconFileArrowLeft aria-hidden />
                {t('cost_codes.import')}
            </Link>
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {addLabel}
            </Link>
        </>
    );

    return (
        <>
            <Head title={t('cost_codes.title')} />
            <PageHeader title={t('cost_codes.title')} subtitle={t('cost_codes.subtitle')} actions={can.create && addButtons(t('cost_codes.add_new'))} />
            <PageBody
                top={
                    <IndexFilters action={index.url()} query={query} searchPlaceholder={t('cost_codes.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="department_id" className="sgh-form-label">
                                {t('common.columns.department')}
                            </label>
                            <NativeSelect
                                id="department_id"
                                name="department_id"
                                defaultValue={departmentId === null ? '' : String(departmentId)}
                                options={[{ value: '', label: t('common.all') }, ...departments]}
                            />
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('cost_codes.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('cost_codes.count', costCodes.length)}
                        </Badge>
                    }
                >
                    {costCodes.length === 0 ? (
                        <EmptyState
                            icon={IconBookFilled}
                            title={t('cost_codes.empty.heading')}
                            subtitle={t('cost_codes.empty.subtext')}
                            action={can.create && <div className="flex flex-wrap items-center justify-center gap-2">{addButtons(t('cost_codes.buttons.add'))}</div>}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[80px]">{t('common.columns.id')}</Th>
                                    <Th className="min-w-[120px]">{t('common.columns.code')}</Th>
                                    <Th className="min-w-[200px]">{t('common.columns.name')}</Th>
                                    <Th className="min-w-[180px]">{t('common.columns.department')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.created')}</Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {costCodes.map((costCode) => (
                                    <tr key={costCode.id}>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {costCode.id}
                                            </Badge>
                                        </td>
                                        <td>
                                            <Badge size="sm" outline className="font-mono">
                                                {costCode.code}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium leading-none text-mono">{costCode.name}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{costCode.departmentName}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{costCode.createdAt && date(costCode.createdAt)}</span>
                                        </td>
                                        <td className="text-center">
                                            {can.manage && (
                                                <Link href={edit(costCode)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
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

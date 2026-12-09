import { Head, Link } from '@inertiajs/react';
import { IconFileTextFilled, IconPlusFilled, IconSettingsFilled } from '@tabler/icons-react';
import { TEMPLATE_TYPE_TONES, typeLabel } from '@/components/workflows/templateType';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, index, show } from '@/routes/workflow-templates';
import type { WorkflowTemplatesIndexProps } from '@/generated/data';

export default function Index({ templates, branches, filters, can }: WorkflowTemplatesIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    const addButton = (label: string) =>
        can.create && (
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {label}
            </Link>
        );

    return (
        <>
            <Head title={t('workflows.title')} />
            <PageHeader title={t('workflows.title')} subtitle={t('workflows.subtitle')} actions={addButton(t('workflows.add_new'))} />
            <PageBody
                top={
                    <IndexFilters action={index.url()} query={filters.query} searchPlaceholder={t('workflows.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="type" className="sgh-form-label">
                                {t('common.columns.type')}
                            </label>
                            <select id="type" name="type" className="sgh-select w-full" defaultValue={filters.type ?? ''}>
                                <option value="">{t('common.all_types')}</option>
                                <option value="advance">{t('workflows.fields.type_advance')}</option>
                                <option value="expense">{t('workflows.fields.type_expense')}</option>
                                <option value="retirement">{t('workflows.fields.type_retirement')}</option>
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="branch_id" className="sgh-form-label">
                                {t('common.columns.branch')}
                            </label>
                            <select id="branch_id" name="branch_id" className="sgh-select w-full" defaultValue={filters.branchId?.toString() ?? ''}>
                                <option value="">{t('common.all')}</option>
                                {branches.map((branch) => (
                                    <option key={branch.value} value={branch.value}>
                                        {branch.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('workflows.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('workflows.count', templates.length)}
                        </Badge>
                    }
                >
                    {templates.length === 0 ? (
                        <div className="sgh-card-content p-5 lg:p-7.5">
                            <div className="flex flex-col items-center justify-center py-12">
                                <IconFileTextFilled className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                <h3 className="mb-2 text-lg font-medium text-foreground">{t('workflows.empty.heading')}</h3>
                                <p className="mb-4 text-sm text-secondary-foreground">{t('workflows.empty.subtext')}</p>
                                {addButton(t('workflows.buttons.add'))}
                            </div>
                        </div>
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[200px]">{t('common.columns.name')}</Th>
                                    <Th className="min-w-[120px]">{t('common.columns.type')}</Th>
                                    <Th className="min-w-[150px]">{t('workflows.columns.branch')}</Th>
                                    <Th className="min-w-[100px]">{t('workflows.columns.stages')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.created')}</Th>
                                    <Th className="min-w-[120px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {templates.map((template) => (
                                    <tr key={template.id}>
                                        <td>
                                            <Link href={show(template.id)} className="text-sm font-medium text-primary hover:underline">
                                                {template.name}
                                            </Link>
                                        </td>
                                        <td>
                                            <Badge size="sm" tone={TEMPLATE_TYPE_TONES[template.type]}>
                                                {typeLabel(template.type, t)}
                                            </Badge>
                                        </td>
                                        <td>
                                            {template.branchName !== null ? (
                                                <span className="text-sm text-foreground">{template.branchName}</span>
                                            ) : (
                                                <Badge size="sm" outline>
                                                    {t('workflows.columns.master')}
                                                </Badge>
                                            )}
                                        </td>
                                        <td>
                                            <Badge size="sm" outline>
                                                {template.stagesCount ?? 0}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{template.createdAt && date(template.createdAt)}</span>
                                        </td>
                                        <td className="text-center">
                                            <Link href={show(template.id)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                <IconSettingsFilled aria-hidden />
                                                {t('workflows.buttons.configure')}
                                            </Link>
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

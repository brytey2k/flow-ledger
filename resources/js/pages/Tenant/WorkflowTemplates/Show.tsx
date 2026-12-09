import { Form, Head, Link } from '@inertiajs/react';
import {
    IconArrowLeft,
    IconArrowsExchange,
    IconCheckFilled,
    IconClockFilled,
    IconInfoSquareRoundedFilled,
    IconPencilFilled,
    IconPlusFilled,
    IconTrashFilled,
    IconXFilled,
} from '@tabler/icons-react';
import { HelpTooltip } from '@/components/workflows/HelpTooltip';
import { TEMPLATE_TYPE_TONES, typeLabel } from '@/components/workflows/templateType';
import { Badge } from '@/components/ui/Badge';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { edit, index, publish, versions } from '@/routes/workflow-templates';
import { discard } from '@/routes/workflow-templates/draft';
import { destroy as destroyGroup, store as storeGroup } from '@/routes/workflow-templates/parallel-groups';
import { create as createStage, edit as editStage } from '@/routes/workflow-templates/stages';
import type { WorkflowTemplateShowProps } from '@/generated/data';

export default function Show({ template, parallelGroups, stages, can }: WorkflowTemplateShowProps) {
    const { t, tChoice } = useTranslation();

    /** A stage table heading with its help tooltip. */
    const heading = (column: string) => (
        <>
            {t(`workflows.show.columns.${column}`)}
            <HelpTooltip text={t(`workflows.show.column_tips.${column}`)} />
        </>
    );

    return (
        <>
            <Head title={template.name} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{template.name}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                            <Badge size="sm" tone={TEMPLATE_TYPE_TONES[template.type]}>
                                {typeLabel(template.type, t)}
                            </Badge>
                            <Badge size="sm" outline>
                                {t('workflows.show.version_badge', {
                                    number: template.version,
                                })}
                            </Badge>
                            {template.isDraft ? (
                                <Badge size="sm" tone="warning">
                                    {t('workflows.show.draft_badge')}
                                </Badge>
                            ) : (
                                !template.isCurrent && (
                                    <Badge size="sm" tone="warning">
                                        {t('workflows.show.superseded_badge')}
                                    </Badge>
                                )
                            )}
                            • {tChoice('workflows.show.stages_count', stages.length)}
                        </div>
                    </div>
                    <div className="flex items-center gap-2.5">
                        {template.isDraft && can.edit && (
                            <>
                                <ConfirmButton
                                    action={discard(template.id)}
                                    message={t('workflows.show.confirm_discard')}
                                    confirmLabel={t('workflows.show.discard_draft')}
                                    buttonClassName="sgh-btn sgh-btn-outline sgh-btn-destructive"
                                >
                                    <IconTrashFilled aria-hidden />
                                    {t('workflows.show.discard_draft')}
                                </ConfirmButton>
                                <ConfirmButton
                                    action={publish(template.id)}
                                    message={t('workflows.show.confirm_publish')}
                                    confirmLabel={t('workflows.show.publish')}
                                    tone="primary"
                                    buttonClassName="sgh-btn sgh-btn-primary"
                                >
                                    <IconCheckFilled aria-hidden />
                                    {t('workflows.show.publish')}
                                </ConfirmButton>
                            </>
                        )}
                        <Link className="sgh-btn sgh-btn-outline" href={versions(template.id)}>
                            <IconClockFilled aria-hidden />
                            {t('workflows.show.version_history')}
                        </Link>
                        {can.edit && (
                            <Link className="sgh-btn sgh-btn-outline" href={edit(template.id)}>
                                <IconPencilFilled aria-hidden />
                                {t('workflows.edit_title')}
                            </Link>
                        )}
                        <Link className="sgh-btn sgh-btn-outline" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('workflows.back')}
                        </Link>
                    </div>
                </div>
                {template.isDraft && (
                    <div className="sgh-alert sgh-alert-light sgh-alert-warning mt-5 mb-5 lg:mb-7.5">
                        <span className="sgh-alert-icon">
                            <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                        </span>
                        <div className="sgh-alert-content">
                            <div className="sgh-alert-description">{t('workflows.show.draft_banner')}</div>
                        </div>
                    </div>
                )}
            </div>

            <PageBody>
                <div className="sgh-card">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('workflows.show.parallel_groups')}</h3>
                        <div className="text-xs text-muted-foreground">{t('workflows.show.parallel_groups_hint')}</div>
                    </div>
                    <div className="sgh-card-content p-5">
                        {parallelGroups.length > 0 && (
                            <div className="mb-5 flex flex-wrap gap-3">
                                {parallelGroups.map((group) => (
                                    <div key={group.id} className="flex items-center gap-2 rounded-lg border border-border px-3 py-2">
                                        <span className="text-sm font-medium text-mono">{group.name}</span>
                                        <Badge size="sm" tone={group.requireAll ? 'warning' : 'success'}>
                                            {group.requireAll
                                                ? t('workflows.stages.fields.all_must_approve')
                                                : t('workflows.stages.fields.any_approves')}
                                        </Badge>
                                        {can.edit && (
                                            <div className="inline">
                                                <ConfirmButton
                                                    action={destroyGroup({
                                                        workflowTemplate: template.id,
                                                        workflowParallelGroup: group.id,
                                                    })}
                                                    message={t('workflows.show.delete_group')}
                                                    confirmLabel={t('common.delete')}
                                                    buttonClassName="text-muted-foreground hover:text-destructive"
                                                    buttonLabel={`${t('common.delete')}: ${group.name}`}
                                                >
                                                    <IconXFilled className="text-xs" aria-hidden />
                                                </ConfirmButton>
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}

                        {can.edit && (
                            <Form
                                action={storeGroup(template.id)}
                                className="flex flex-wrap items-start gap-3"
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                disableWhileProcessing
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div>
                                            <label className="sgh-form-label mb-1 block text-xs" htmlFor="pg_name">
                                                {t('workflows.show.group_name')}
                                            </label>
                                            <input
                                                id="pg_name"
                                                name="name"
                                                type="text"
                                                className="sgh-input"
                                                placeholder={t('workflows.show.group_name_placeholder')}
                                                aria-invalid={errors.name ? true : undefined}
                                            />
                                            {errors.name && <p className="mt-1 text-xs text-destructive">{errors.name}</p>}
                                        </div>
                                        <div>
                                            <label className="sgh-form-label mb-1 block text-xs" htmlFor="pg_require_all">
                                                {t('workflows.show.group_logic')}
                                            </label>
                                            <select id="pg_require_all" name="require_all" className="sgh-select" defaultValue="1">
                                                <option value="1">{t('workflows.show.logic_all')}</option>
                                                <option value="0">{t('workflows.show.logic_any')}</option>
                                            </select>
                                        </div>
                                        <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-outline mt-5" disabled={processing}>
                                            <IconPlusFilled aria-hidden />
                                            {t('workflows.show.add_group')}
                                        </button>
                                    </>
                                )}
                            </Form>
                        )}
                    </div>
                </div>

                <div className="sgh-card sgh-card-grid">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('workflows.show.approval_stages')}</h3>
                        <div className="text-xs text-muted-foreground">{t('workflows.show.stages_hint')}</div>
                    </div>

                    {stages.length === 0 ? (
                        <div className="sgh-card-content p-5 lg:p-7.5">
                            <div className="flex flex-col items-center justify-center py-8">
                                <IconArrowsExchange className="mb-3 text-5xl text-muted-foreground" aria-hidden />
                                <p className="mb-4 text-sm text-secondary-foreground">{t('workflows.show.no_stages')}</p>
                            </div>
                        </div>
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{heading('order')}</Th>
                                    <Th className="min-w-[180px]">{heading('stage_name')}</Th>
                                    <Th className="min-w-[160px]">{heading('roles')}</Th>
                                    <Th className="min-w-[160px]">{heading('parallel_group')}</Th>
                                    <Th className="min-w-[130px]">{heading('skip_below')}</Th>
                                    <Th className="min-w-[160px]">{heading('approver_scope')}</Th>
                                    {can.edit && <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>}
                                </tr>
                            </thead>
                            <tbody>
                                {stages.map((stage) => (
                                    <tr key={stage.id}>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {stage.displayOrder}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{stage.name}</span>
                                        </td>
                                        <td>
                                            <div className="flex flex-wrap gap-1">
                                                {stage.roleNames.length > 0 ? (
                                                    stage.roleNames.map((role) => (
                                                        <Badge key={role} size="sm" outline>
                                                            {role}
                                                        </Badge>
                                                    ))
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">—</span>
                                                )}
                                            </div>
                                            {stage.fallbackRoleNames.length > 0 && (
                                                <div className="mt-2 text-xs text-muted-foreground">
                                                    {t('workflows.show.fallback_label')}: {stage.fallbackRoleNames.join(', ')}
                                                </div>
                                            )}
                                        </td>
                                        <td>
                                            {stage.parallelGroup ? (
                                                <div className="flex items-center gap-1">
                                                    <span className="text-sm text-foreground">{stage.parallelGroup.name}</span>
                                                    <Badge size="sm" tone={stage.parallelGroup.requireAll ? 'warning' : 'success'}>
                                                        {stage.parallelGroup.requireAll
                                                            ? t('workflows.show.and_label')
                                                            : t('workflows.show.or_label')}
                                                    </Badge>
                                                </div>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">{t('workflows.show.sequential')}</span>
                                            )}
                                        </td>
                                        <td>
                                            {stage.skipBelowAmount !== null ? (
                                                <span className="text-sm text-foreground">&lt; {stage.skipBelowAmount}</span>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">—</span>
                                            )}
                                        </td>
                                        <td>
                                            <div className="flex flex-wrap gap-1">
                                                {stage.scopeToBranch && (
                                                    <Badge size="sm" tone="info">
                                                        {t('workflows.show.scope_branch')}
                                                    </Badge>
                                                )}
                                                {stage.scopeToDepartment && (
                                                    <Badge size="sm" tone="warning">
                                                        {t('workflows.show.scope_department')}
                                                    </Badge>
                                                )}
                                                {!stage.scopeToBranch && !stage.scopeToDepartment && (
                                                    <span className="text-xs text-muted-foreground">—</span>
                                                )}
                                            </div>
                                        </td>
                                        {can.edit && (
                                            <td className="text-center">
                                                <Link
                                                    href={editStage({
                                                        workflowTemplate: template.id,
                                                        workflowStage: stage.id,
                                                    })}
                                                    className="sgh-btn sgh-btn-sm sgh-btn-outline"
                                                    title={t('workflows.stages.edit_title')}
                                                    aria-label={`${t('workflows.stages.edit_title')}: ${stage.name}`}
                                                >
                                                    <IconPencilFilled aria-hidden />
                                                </Link>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}

                    {can.edit && (
                        <div className="sgh-card-footer p-5">
                            <Link href={createStage(template.id)} className="sgh-btn sgh-btn-sm sgh-btn-primary">
                                <IconPlusFilled aria-hidden />
                                {t('workflows.show.add_stage')}
                            </Link>
                        </div>
                    )}
                </div>
            </PageBody>
        </>
    );
}

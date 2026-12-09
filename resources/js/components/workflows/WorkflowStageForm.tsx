import { Form, Link } from '@inertiajs/react';
import type { FormComponentRef } from '@inertiajs/core';
import { IconInfoSquareRoundedFilled } from '@tabler/icons-react';
import { type ReactNode, useRef, useState } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input, NativeSelect } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/workflow-templates';
import type { OptionData, WorkflowStageFormData, WorkflowStageGroupOptionData } from '@/generated/data';

/**
 * The stage form, for adding a stage to a workflow template or changing one. Before it saves a stage into a parallel
 * group whose other stages run at another display order, it warns that those stages will be moved to the new order too.
 */
export function WorkflowStageForm({
    action,
    templateId,
    stage,
    roles,
    parallelGroups,
    submitLabel,
    submitIcon,
    extraActions,
}: {
    action: { url: string; method: 'post' | 'put' };
    templateId: number;
    /** The stage being changed; null when adding one. */
    stage: WorkflowStageFormData | null;
    roles: OptionData[];
    parallelGroups: WorkflowStageGroupOptionData[];
    submitLabel: string;
    submitIcon: ReactNode;
    /** Shown at the far end of the button row: deleting. */
    extraActions?: ReactNode;
}) {
    const { t } = useTranslation();
    const isEditing = stage !== null;
    const form = useRef<FormComponentRef>(null);
    const confirmed = useRef(false);
    const [syncWarning, setSyncWarning] = useState<string | null>(null);

    /** The other stages of the chosen group that run at a different display order from the one entered. */
    const mismatchedSiblings = (): { name: string }[] => {
        const data = form.current?.getData() ?? {};
        const groupId = Number(data.parallel_group_id ?? '');
        const group = parallelGroups.find((candidate) => candidate.id === groupId);
        if (!groupId || !group) {
            return [];
        }

        const order = Number(data.display_order);

        return group.stages.filter((member) => member.id !== stage?.id && member.displayOrder !== order);
    };

    const checkGroupOrder = (): boolean => {
        if (confirmed.current) {
            confirmed.current = false;

            return true;
        }

        const siblings = mismatchedSiblings();
        if (siblings.length === 0) {
            return true;
        }

        setSyncWarning(
            t('workflows.stages.sync_warning.body')
                .replace('{names}', siblings.map((member) => member.name).join(', '))
                .replace('{order}', String(form.current?.getData().display_order ?? '')),
        );

        return false;
    };

    const proceed = () => {
        setSyncWarning(null);
        confirmed.current = true;
        form.current?.submit();
    };

    return (
        <Card title={t('workflows.stages.details_card')}>
            <Form ref={form} id="stage-form" action={action} className="grid gap-7" onBefore={checkGroupOrder} disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <Field label={t('workflows.stages.fields.name')} error={errors.name} required>
                                <Input
                                    id="name"
                                    name="name"
                                    type="text"
                                    defaultValue={stage?.name ?? ''}
                                    placeholder={isEditing ? undefined : t('workflows.stages.fields.name_placeholder')}
                                />
                            </Field>
                            <Field
                                label={t('workflows.stages.fields.display_order')}
                                hint={t('workflows.stages.fields.order_hint')}
                                error={errors.display_order}
                                required
                            >
                                <Input
                                    id="display_order"
                                    name="display_order"
                                    type="number"
                                    min={1}
                                    defaultValue={stage?.displayOrder ?? 1}
                                    onInput={() => setSyncWarning(null)}
                                />
                            </Field>
                            <Field
                                label={t('workflows.stages.fields.skip_below')}
                                hint={isEditing ? undefined : t('workflows.stages.fields.skip_below_hint')}
                                error={errors.skip_below_amount}
                            >
                                <Input
                                    id="skip_below_amount"
                                    name="skip_below_amount"
                                    type="number"
                                    step="0.01"
                                    min={0}
                                    defaultValue={stage?.skipBelowAmount ?? ''}
                                    placeholder={
                                        isEditing
                                            ? t('workflows.stages.fields.skip_below_hint_short')
                                            : t('workflows.stages.fields.skip_below_placeholder')
                                    }
                                />
                            </Field>
                            {(isEditing || parallelGroups.length > 0) && (
                                <Field label={t('workflows.stages.fields.parallel_group')} error={errors.parallel_group_id}>
                                    <NativeSelect
                                        id="parallel_group_id"
                                        name="parallel_group_id"
                                        defaultValue={stage?.parallelGroupId?.toString() ?? ''}
                                        onChange={() => setSyncWarning(null)}
                                        options={[
                                            {
                                                value: '',
                                                label: t('workflows.stages.fields.none_sequential'),
                                            },
                                            ...parallelGroups.map((group) => ({
                                                value: String(group.id),
                                                label: `${group.name} (${group.requireAll ? t('workflows.stages.fields.all_must_approve') : t('workflows.stages.fields.any_approves')})`,
                                            })),
                                        ]}
                                    />
                                </Field>
                            )}
                        </div>

                        {syncWarning !== null && (
                            <div className="sgh-alert sgh-alert-light sgh-alert-warning" role="alert">
                                <span className="sgh-alert-icon">
                                    <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                                </span>
                                <div className="sgh-alert-content">
                                    <div className="font-medium text-mono">{t('workflows.stages.sync_warning.heading')}</div>
                                    <div className="sgh-alert-description">{syncWarning}</div>
                                    <div className="mt-3 flex items-center gap-2.5">
                                        <button type="button" className="sgh-btn sgh-btn-sm sgh-btn-warning" onClick={proceed}>
                                            {t('workflows.stages.sync_warning.proceed')}
                                        </button>
                                        <button type="button" className="sgh-btn sgh-btn-sm sgh-btn-light" onClick={() => setSyncWarning(null)}>
                                            {t('workflows.stages.sync_warning.cancel')}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <ScopeCheckbox
                                name="scope_to_department"
                                label={t('workflows.stages.fields.scope_to_department')}
                                checked={stage?.scopeToDepartment ?? false}
                            />
                            <ScopeCheckbox
                                name="scope_to_branch"
                                label={t('workflows.stages.fields.scope_to_branch')}
                                checked={stage?.scopeToBranch ?? true}
                            />
                            <ScopeCheckbox
                                name="allow_send_back"
                                label={t('workflows.stages.fields.allow_send_back')}
                                checked={stage?.allowSendBack ?? true}
                            />
                            <ScopeCheckbox
                                name="allow_document_requests"
                                label={t('workflows.stages.fields.allow_document_requests')}
                                checked={stage?.allowDocumentRequests ?? true}
                            />
                        </div>

                        <div role="group" aria-labelledby="role_ids-label">
                            <label id="role_ids-label" className="sgh-form-label mb-2 block">
                                {t('workflows.stages.fields.roles_label')} <span className="text-destructive">*</span>
                            </label>
                            {!isEditing && <div className="mt-1 mb-3 text-xs text-muted-foreground">{t('workflows.stages.fields.roles_hint')}</div>}
                            {errors.role_ids && <p className="mb-2 text-sm text-destructive">{errors.role_ids}</p>}
                            <RoleCheckboxes name="role_ids[]" roles={roles} checked={stage?.roleIds ?? []} />
                        </div>

                        <div className="rounded-lg border border-border p-4" role="group" aria-labelledby="fallback_role_ids-label">
                            <label id="fallback_role_ids-label" className="sgh-form-label mb-2 block">
                                {t('workflows.stages.fields.fallback_roles_label')}
                            </label>
                            <div className="mb-3 text-xs text-muted-foreground">{t('workflows.stages.fields.fallback_roles_hint')}</div>
                            {errors.fallback_role_ids && <p className="mb-2 text-sm text-destructive">{errors.fallback_role_ids}</p>}
                            <RoleCheckboxes name="fallback_role_ids[]" roles={roles} checked={stage?.fallbackRoleIds ?? []} />
                        </div>

                        <div
                            className={
                                isEditing ? 'mt-2 flex items-center justify-between pt-5' : 'mt-2 flex items-center justify-start gap-2.5 pt-5'
                            }
                        >
                            {isEditing ? (
                                <>
                                    <div className="flex items-center gap-2.5">
                                        <SubmitAndCancel templateId={templateId} label={submitLabel} icon={submitIcon} processing={processing} />
                                    </div>
                                    {extraActions}
                                </>
                            ) : (
                                <SubmitAndCancel templateId={templateId} label={submitLabel} icon={submitIcon} processing={processing} />
                            )}
                        </div>
                    </>
                )}
            </Form>
        </Card>
    );
}

function SubmitAndCancel({ templateId, label, icon, processing }: { templateId: number; label: string; icon: ReactNode; processing: boolean }) {
    const { t } = useTranslation();

    return (
        <>
            <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                {icon}
                {label}
            </button>
            <Link className="sgh-btn sgh-btn-light" href={show(templateId)}>
                {t('common.cancel')}
            </Link>
        </>
    );
}

/** A yes-or-no setting of the stage; unticked, it still sends 0. */
function ScopeCheckbox({ name, label, checked }: { name: string; label: string; checked: boolean }) {
    return (
        <label className="flex cursor-pointer items-center gap-3">
            <input type="hidden" name={name} value="0" />
            <input type="checkbox" id={name} name={name} value="1" className="sgh-checkbox" defaultChecked={checked} />
            <span className="sgh-form-label mb-0">{label}</span>
        </label>
    );
}

function RoleCheckboxes({ name, roles, checked }: { name: string; roles: OptionData[]; checked: number[] }) {
    return (
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-4">
            {roles.map((role) => (
                <label key={role.value} className="flex cursor-pointer items-center gap-2">
                    <input
                        type="checkbox"
                        name={name}
                        value={role.value}
                        defaultChecked={checked.includes(Number(role.value))}
                        className="sgh-checkbox"
                    />
                    <span className="text-sm text-foreground">{role.label}</span>
                </label>
            ))}
        </div>
    );
}

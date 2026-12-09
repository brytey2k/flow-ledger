import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { WorkflowStageForm } from '@/components/workflows/WorkflowStageForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/workflow-templates';
import { destroy, update } from '@/routes/workflow-templates/stages';
import type { WorkflowStageEditProps } from '@/generated/data';

export default function Edit({ template, stage, roles, parallelGroups }: WorkflowStageEditProps) {
    const { t } = useTranslation();
    const route = { workflowTemplate: template.id, workflowStage: stage.id };

    return (
        <>
            <Head title={t('workflows.stages.edit_title')} />
            <PageHeader
                title={t('workflows.stages.edit_title')}
                subtitle={`${template.name} › ${stage.name}`}
                actions={<BackLink href={show(template.id)} label={t('workflows.stages.back')} />}
            />
            <PageBody>
                <WorkflowStageForm
                    action={update(route)}
                    templateId={template.id}
                    stage={stage}
                    roles={roles}
                    parallelGroups={parallelGroups}
                    submitLabel={t('workflows.stages.buttons.save')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                    extraActions={
                        <ConfirmButton
                            action={destroy(route)}
                            message={t('workflows.stages.confirm_delete')}
                            confirmLabel={t('workflows.stages.buttons.delete')}
                            buttonClassName="sgh-btn sgh-btn-danger"
                        >
                            <IconTrashFilled aria-hidden />
                            {t('workflows.stages.buttons.delete')}
                        </ConfirmButton>
                    }
                />
            </PageBody>
        </>
    );
}

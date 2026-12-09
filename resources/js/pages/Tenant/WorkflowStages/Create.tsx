import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { WorkflowStageForm } from '@/components/workflows/WorkflowStageForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/workflow-templates';
import { store } from '@/routes/workflow-templates/stages';
import type { WorkflowStageCreateProps } from '@/generated/data';

export default function Create({ template, roles, parallelGroups }: WorkflowStageCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('workflows.stages.add_title')} />
            <PageHeader
                title={t('workflows.stages.add_title')}
                subtitle={template.name}
                actions={<BackLink href={show(template.id)} label={t('workflows.stages.back')} />}
            />
            <PageBody>
                <WorkflowStageForm
                    action={store(template.id)}
                    templateId={template.id}
                    stage={null}
                    roles={roles}
                    parallelGroups={parallelGroups}
                    submitLabel={t('workflows.stages.buttons.add')}
                    submitIcon={<IconPlusFilled aria-hidden />}
                />
            </PageBody>
        </>
    );
}

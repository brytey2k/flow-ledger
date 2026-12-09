import { Form, Head, Link } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import { Pagination } from '@/components/ui/Pagination';
import { useTranslation } from '@/lib/i18n';
import { eligibleApprovers } from '@/routes/approvals';
import type { EligibleApproversProps } from '@/generated/data';

export default function EligibleApprovers({
    instanceStageId,
    requestUrl,
    workflowName,
    stageName,
    eligibleApproverCount,
    approverRoleNames,
    approvers,
    pagination,
    search,
}: EligibleApproversProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <Head title={t('workflows.separation.eligible_approvers_title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('workflows.separation.eligible_approvers_title')}</h1>
                        <p className="text-sm text-secondary-foreground">
                            {t('workflows.separation.eligible_approvers_subtitle', { workflow: workflowName, stage: stageName })}
                        </p>
                    </div>
                    <Link className="sgh-btn sgh-btn-outline" href={requestUrl}>
                        <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                        {t('workflows.separation.back_to_request')}
                    </Link>
                </div>

                <div className="sgh-card">
                    <div className="sgh-card-header flex-wrap gap-3">
                        <div className="flex flex-col gap-1">
                            <h2 className="sgh-card-title">{tChoice('workflows.separation.eligible_approver_count', eligibleApproverCount)}</h2>
                            {approverRoleNames.length > 0 && <p className="text-xs text-secondary-foreground">{approverRoleNames.join(', ')}</p>}
                        </div>
                        <Form
                            action={eligibleApprovers.url(instanceStageId)}
                            method="get"
                            className="flex w-full flex-col gap-2 sm:w-auto sm:flex-row"
                        >
                            <label className="sr-only" htmlFor="approver-search">
                                {t('workflows.separation.search_eligible_approvers')}
                            </label>
                            <input
                                id="approver-search"
                                name="q"
                                type="search"
                                maxLength={100}
                                className="sgh-input w-full sm:w-72"
                                placeholder={t('workflows.separation.search_eligible_approvers')}
                                defaultValue={search ?? ''}
                            />
                            <button type="submit" className="sgh-btn sgh-btn-primary">
                                {t('workflows.separation.search')}
                            </button>
                            {search !== null && (
                                <Link href={eligibleApprovers(instanceStageId)} className="sgh-btn sgh-btn-light">
                                    {t('workflows.separation.clear_search')}
                                </Link>
                            )}
                        </Form>
                    </div>

                    {approvers.length === 0 ? (
                        <div className="p-6 text-sm text-muted-foreground">{t('workflows.separation.no_eligible_approvers')}</div>
                    ) : (
                        <div className="sgh-card-table">
                            <div className="sgh-scrollable-x-auto border-b border-border">
                                <table className="sgh-table sgh-table-border">
                                    <thead>
                                        <tr>
                                            <th>
                                                <span className="sgh-table-col">
                                                    <span className="sgh-table-col-label">{t('workflows.separation.approver_name')}</span>
                                                </span>
                                            </th>
                                            <th>
                                                <span className="sgh-table-col">
                                                    <span className="sgh-table-col-label">{t('workflows.separation.approver_email')}</span>
                                                </span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {approvers.map((approver) => (
                                            <tr key={approver.id}>
                                                <td className="font-medium text-mono">{approver.name}</td>
                                                <td className="text-secondary-foreground">{approver.email}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {pagination.lastPage > 1 && (
                                <div className="p-4">
                                    <Pagination pagination={pagination} />
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

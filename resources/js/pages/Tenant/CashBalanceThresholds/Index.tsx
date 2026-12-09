import { Form, Head } from '@inertiajs/react';
import {
    type Icon,
    IconBellRingingFilled,
    IconCheckFilled,
    IconInfoSquareFilled,
    IconInfoSquareRoundedFilled,
    IconShieldCheckFilled,
    IconTrashFilled,
    IconWallet,
} from '@tabler/icons-react';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { MultiSelect } from '@/components/ui/Select';
import { useTranslation } from '@/lib/i18n';
import { destroy, store, update } from '@/routes/cash-balance-thresholds';
import type { CashBalanceBranchData, CashBalanceThresholdsIndexProps, OptionData } from '@/generated/data';

export default function Index({ summary, branches, users }: CashBalanceThresholdsIndexProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('cash_balance.title')} />
            <PageHeader title={t('cash_balance.title')} subtitle={t('cash_balance.subtitle')} />
            <PageBody>
                <WarningAlert title={t('cash_balance.configure_thresholds')} description={t('cash_balance.alert_description')} />

                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <SummaryTile
                        label={t('cash_balance.summary_configured_branches')}
                        icon={IconShieldCheckFilled}
                        iconClassName="text-primary"
                        value={summary.configured}
                        caption={`${summary.totalBranches} ${t('cash_balance.summary_total_branches')}`}
                    />
                    <SummaryTile
                        label={t('cash_balance.summary_active_alerts')}
                        icon={IconBellRingingFilled}
                        iconClassName="text-success"
                        value={summary.active}
                        caption={t('cash_balance.summary_notification_rules_enabled')}
                    />
                    <SummaryTile
                        label={t('cash_balance.summary_cashbooks_covered')}
                        icon={IconWallet}
                        iconClassName="text-warning"
                        value={summary.withCashbook}
                        caption={t('cash_balance.summary_branches_ready')}
                    />
                    <SummaryTile
                        label={t('cash_balance.summary_pending_setup')}
                        icon={IconInfoSquareFilled}
                        iconClassName="text-info"
                        value={summary.pending}
                        caption={t('cash_balance.summary_branches_missing_threshold')}
                    />
                </div>

                {branches.length === 0 ? (
                    <div className="sgh-card">
                        <div className="sgh-card-content flex flex-col items-center justify-center gap-4 py-16">
                            <div className="flex size-16 items-center justify-center rounded-full bg-primary/10">
                                <IconWallet className="text-3xl text-primary" aria-hidden />
                            </div>
                            <div className="flex flex-col items-center gap-2 text-center">
                                <h3 className="text-lg font-semibold text-mono">{t('cash_balance.empty.heading')}</h3>
                                <p className="max-w-md text-sm text-muted-foreground">{t('cash_balance.empty.subtext')}</p>
                            </div>
                        </div>
                    </div>
                ) : (
                    <div className="grid gap-5 xl:grid-cols-2 xl:gap-7.5">
                        {branches.map((branch) => (
                            <BranchCard key={branch.id} branch={branch} users={users} />
                        ))}
                    </div>
                )}
            </PageBody>
        </>
    );
}

function WarningAlert({ title, description }: { title: string; description: string }) {
    return (
        <div className="sgh-alert sgh-alert-light sgh-alert-warning">
            <span className="sgh-alert-icon">
                <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
            </span>
            <div className="sgh-alert-content">
                <h4 className="sgh-alert-title">{title}</h4>
                <div className="sgh-alert-description">{description}</div>
            </div>
        </div>
    );
}

function SummaryTile({ label, icon: TileIcon, iconClassName, value, caption }: { label: string; icon: Icon; iconClassName: string; value: number; caption: string }) {
    return (
        <div className="sgh-card">
            <div className="sgh-card-content flex flex-col gap-2 p-5">
                <div className="flex items-center justify-between">
                    <span className="text-sm font-medium text-muted-foreground">{label}</span>
                    <TileIcon className={`text-lg ${iconClassName}`} aria-hidden />
                </div>
                <div className="flex flex-col gap-1">
                    <span className="text-3xl font-semibold text-mono">{value}</span>
                    <span className="text-sm text-muted-foreground">{caption}</span>
                </div>
            </div>
        </div>
    );
}

/**
 * A branch's alert rule: adding one where it has none, changing or removing the one it has. Each card's form keeps its
 * validation errors to itself (each <Form> holds the errors of its own submission), as the Blade page showed errors
 * only on the branch submitted.
 */
function BranchCard({ branch, users }: { branch: CashBalanceBranchData; users: OptionData[] }) {
    const { t } = useTranslation();
    const { threshold } = branch;
    const formId = `threshold-form-${branch.id}`;
    const balance = `${branch.currencySymbol} ${branch.balance}`;

    return (
        <div className="sgh-card sgh-card-grid h-full">
            <div className="sgh-card-header items-start gap-4">
                <div className="flex flex-col gap-2">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <h3 className="sgh-card-title">{branch.name}</h3>
                        <span className={`sgh-badge sgh-badge-sm ${threshold === null ? 'sgh-badge-outline' : 'sgh-badge-primary sgh-badge-outline'}`}>
                            {threshold === null ? t('cash_balance.not_configured') : t('cash_balance.configured')}
                        </span>
                        {threshold !== null && (
                            <span className={`sgh-badge sgh-badge-sm ${threshold.isActive ? 'sgh-badge-success sgh-badge-outline' : 'sgh-badge-warning sgh-badge-outline'}`}>
                                {threshold.isActive ? t('cash_balance.notifications_active') : t('cash_balance.notifications_disabled')}
                            </span>
                        )}
                    </div>
                    <div className="text-sm text-secondary-foreground">
                        {branch.balance !== null ? (
                            <>
                                {t('cash_balance.current_balance')}: <span className="font-medium text-mono">{balance}</span>
                            </>
                        ) : (
                            t('cash_balance.no_cashbook')
                        )}
                    </div>
                </div>

                {branch.balance !== null && (
                    <div className="flex items-center gap-2">
                        <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{balance}</span>
                    </div>
                )}
            </div>

            <div className="sgh-card-content flex flex-col gap-6 p-5 lg:p-7.5">
                {branch.balance === null && <WarningAlert title={t('cash_balance.cashbook_missing_title')} description={t('cash_balance.cashbook_missing_description')} />}

                <Form
                    id={formId}
                    action={threshold === null ? store() : update(threshold.id)}
                    className="grid gap-6"
                    options={{ preserveScroll: true }}
                >
                    {({ errors }) => (
                        <>
                            <input type="hidden" name="branch_id" value={branch.id} />

                            <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                                <div>
                                    <label htmlFor={`threshold-${branch.id}`} className="sgh-form-label mb-2 block">
                                        {t('cash_balance.threshold_amount')} <span className="text-destructive">*</span>
                                    </label>
                                    <div className="flex items-center gap-2">
                                        <span className="sgh-badge sgh-badge-sm sgh-badge-outline shrink-0">{branch.currencySymbol}</span>
                                        <input
                                            type="number"
                                            id={`threshold-${branch.id}`}
                                            name="threshold_amount"
                                            step="0.01"
                                            min="0"
                                            max="999999.99"
                                            defaultValue={threshold?.thresholdAmount ?? ''}
                                            className="sgh-input w-full"
                                            placeholder="0.00"
                                            required
                                            aria-invalid={errors.threshold_amount ? true : false}
                                        />
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">{t('cash_balance.threshold_help')}</p>
                                    {errors.threshold_amount && <p className="mt-1 text-sm text-destructive">{errors.threshold_amount}</p>}
                                </div>

                                <div>
                                    <label htmlFor={`cooldown-${branch.id}`} className="sgh-form-label mb-2 block">
                                        {t('cash_balance.cooldown_minutes')} <span className="text-destructive">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        id={`cooldown-${branch.id}`}
                                        name="cooldown_minutes"
                                        min="0"
                                        max="10080"
                                        defaultValue={threshold?.cooldownMinutes ?? 1440}
                                        className="sgh-input w-full"
                                        placeholder="1440"
                                        required
                                        aria-invalid={errors.cooldown_minutes ? true : false}
                                    />
                                    <p className="mt-1 text-xs text-muted-foreground">{t('cash_balance.cooldown_help')}</p>
                                    {errors.cooldown_minutes && <p className="mt-1 text-sm text-destructive">{errors.cooldown_minutes}</p>}
                                </div>
                            </div>

                            <div>
                                <label htmlFor={`recipients-${branch.id}`} className="sgh-form-label mb-2 block">
                                    {t('cash_balance.notification_recipients')}
                                </label>
                                <MultiSelect<string>
                                    id={`recipients-${branch.id}`}
                                    name="notification_user_ids"
                                    options={users}
                                    defaultValue={(threshold?.notificationUserIds ?? []).map(String)}
                                    placeholder={t('cash_balance.recipients_placeholder')}
                                    invalid={Boolean(errors.notification_user_ids)}
                                />
                                <p className="mt-1 text-xs text-muted-foreground">{t('cash_balance.recipients_help')}</p>
                                {errors.notification_user_ids && <p className="mt-1 text-sm text-destructive">{errors.notification_user_ids}</p>}
                            </div>

                            <div className="flex items-center gap-3">
                                {/* Sent when the box is unticked, so switching alerts off sticks: without it the server reads a missing field as on. */}
                                <input type="hidden" name="is_active" value="0" />
                                <input
                                    type="checkbox"
                                    id={`active-${branch.id}`}
                                    name="is_active"
                                    value="1"
                                    className="form-checkbox"
                                    defaultChecked={threshold?.isActive ?? true}
                                />
                                <label htmlFor={`active-${branch.id}`} className="sgh-form-label mb-0">
                                    {t('cash_balance.enable_notifications')}
                                </label>
                            </div>
                        </>
                    )}
                </Form>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-5">
                    <p className="text-2sm text-muted-foreground">{threshold !== null ? t('cash_balance.rule_hint_update') : t('cash_balance.rule_hint_create')}</p>

                    <div className="flex items-center gap-2.5">
                        {threshold !== null && (
                            <ConfirmButton
                                action={destroy(threshold.id)}
                                message={t('cash_balance.confirm_delete')}
                                confirmLabel={t('common.delete')}
                                buttonClassName="sgh-btn sgh-btn-light text-danger"
                            >
                                <IconTrashFilled aria-hidden />
                                {t('common.delete')}
                            </ConfirmButton>
                        )}

                        <button type="submit" form={formId} className="sgh-btn sgh-btn-primary">
                            <IconCheckFilled aria-hidden />
                            {threshold === null ? t('cash_balance.configure') : t('cash_balance.update')}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}

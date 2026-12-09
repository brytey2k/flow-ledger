import { Form, Head, Link, router } from '@inertiajs/react';
import {
    IconArrowsDiagonal,
    IconCircleCheckFilled,
    IconDatabaseCog,
    IconDotsVerticalFilled,
    IconFlagFilled,
    IconHeartbeat,
    IconInfoSquareFilled,
    IconLockFilled,
    IconPlusFilled,
    IconSettingsFilled,
    IconShieldCheckFilled,
    IconTrashFilled,
    IconUserCheck,
    IconUsersGroup,
} from '@tabler/icons-react';
import { useState } from 'react';
import { TenantModal } from '@/components/landlord/TenantModal';
import { BoldMarkup, BOLD_SLOT, BoldSlot } from '@/components/ui/BoldSlot';
import { Dropdown, DropdownAnchor, DropdownButton, DropdownLink } from '@/components/ui/Dropdown';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, edit, index, reset, selectUser, suspend, unsuspend } from '@/routes/landlord/tenants';
import { index as dataTools } from '@/routes/landlord/tenants/data-tools';
import { index as featureFlags } from '@/routes/landlord/tenants/feature-flags';
import { index as health } from '@/routes/landlord/tenants/health';
import { index as roles } from '@/routes/landlord/tenants/roles';
import { index as usersPermissions } from '@/routes/landlord/tenants/users-permissions';
import type { TenantRowData, TenantsIndexProps } from '@/generated/data';

type Dialog = { kind: 'reset' | 'delete'; tenant: TenantRowData } | null;

export default function Index({ tenants, query, status }: TenantsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();
    const [dialog, setDialog] = useState<Dialog>(null);
    const close = () => setDialog(null);

    const addButton = (label: string) => (
        <Link className="sgh-btn sgh-btn-primary" href={create()}>
            <IconPlusFilled aria-hidden />
            {label}
        </Link>
    );

    return (
        <>
            <Head title={t('landlord.tenants.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.tenants.title')}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">{t('landlord.tenants.subtitle')}</div>
                    </div>
                    <div className="flex items-center gap-2.5">{addButton(t('landlord.tenants.add_new'))}</div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <IndexFilters action={index.url()} query={query} searchPlaceholder={t('landlord.tenants.search_placeholder')}>
                    <div className="flex flex-col gap-1">
                        <label htmlFor="status" className="sgh-form-label">
                            {t('landlord.tenants.status')}
                        </label>
                        <select id="status" name="status" className="sgh-select w-full" defaultValue={status ?? ''}>
                            <option value="">{t('common.all_statuses')}</option>
                            <option value="active">{t('landlord.status_active')}</option>
                            <option value="suspended">{t('landlord.status_suspended')}</option>
                        </select>
                    </div>
                </IndexFilters>

                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card sgh-card-grid">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.tenants.all')}</h3>
                            <div className="flex items-center gap-2">
                                <span className="sgh-badge sgh-badge-outline">{tChoice('landlord.tenants.count', tenants.length)}</span>
                            </div>
                        </div>
                        {tenants.length === 0 ? (
                            <div className="sgh-card-content flex flex-col gap-4 p-5 lg:p-7.5 lg:pt-4">
                                <div className="flex flex-col items-center justify-center py-12">
                                    <IconInfoSquareFilled className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                    <h3 className="mb-2 text-lg font-medium text-foreground">{t('landlord.tenants.empty_heading')}</h3>
                                    <p className="mb-4 text-sm text-secondary-foreground">{t('landlord.tenants.empty_subtext')}</p>
                                    {addButton(t('landlord.tenants.add'))}
                                </div>
                            </div>
                        ) : (
                            <div className="sgh-card-table">
                                <div className="sgh-scrollable-x-auto border-b border-border">
                                    <table className="sgh-table sgh-table-border table-fixed">
                                        <thead>
                                            <tr>
                                                <Th className="min-w-[150px]" sortSlot>
                                                    {t('landlord.tenants.columns.tenant')}
                                                </Th>
                                                <Th className="min-w-[200px]" sortSlot>
                                                    {t('landlord.tenants.columns.domains')}
                                                </Th>
                                                <Th className="min-w-[150px]" sortSlot>
                                                    {t('landlord.tenants.columns.created')}
                                                </Th>
                                                <Th className="min-w-[120px]">{t('landlord.tenants.columns.status')}</Th>
                                                <Th className="min-w-[110px]">{t('landlord.tenants.columns.idp_linked')}</Th>
                                                <Th className="min-w-[100px] text-center">{t('landlord.tenants.columns.actions')}</Th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {tenants.map((tenant) => (
                                                <tr key={tenant.id}>
                                                    <td>
                                                        <div className="flex flex-col gap-1">
                                                            <span className="text-sm font-medium leading-none text-mono">{tenant.id}</span>
                                                            {tenant.name !== '' && <span className="text-2sm font-normal leading-3 text-secondary-foreground">{tenant.name}</span>}
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            {tenant.domains.length > 0 ? (
                                                                tenant.domains.map((domain) => (
                                                                    <span key={domain} className="sgh-badge sgh-badge-outline">
                                                                        {domain}
                                                                    </span>
                                                                ))
                                                            ) : (
                                                                <span className="text-2sm text-muted-foreground">{t('landlord.tenants.no_domains')}</span>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td>
                                                        {tenant.createdAt && (
                                                            <div className="flex flex-col gap-0.5">
                                                                <span className="text-sm text-foreground">{date(tenant.createdAt)}</span>
                                                                <span className="text-2sm text-secondary-foreground">{time(tenant.createdAt)}</span>
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td>
                                                        {tenant.suspended ? (
                                                            <span className="sgh-badge sgh-badge-warning">{t('landlord.status_suspended')}</span>
                                                        ) : (
                                                            <span className="sgh-badge sgh-badge-success">{t('landlord.status_active')}</span>
                                                        )}
                                                    </td>
                                                    <td>
                                                        {tenant.idpLinked ? (
                                                            <div className="flex flex-col gap-1">
                                                                <span className="sgh-badge sgh-badge-success w-fit">{t('landlord.tenants.yes')}</span>
                                                                {tenant.idpTenantName && (
                                                                    <span className="text-2sm font-normal leading-3 text-secondary-foreground">{tenant.idpTenantName}</span>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="sgh-badge sgh-badge-outline">{t('landlord.tenants.no')}</span>
                                                        )}
                                                    </td>
                                                    <td className="text-center">
                                                        <div className="relative inline-block">
                                                            <TenantActions tenant={tenant} onReset={() => setDialog({ kind: 'reset', tenant })} onDelete={() => setDialog({ kind: 'delete', tenant })} />
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            <TenantModal
                open={dialog?.kind === 'reset'}
                onClose={close}
                title={t('landlord.tenants.reset.title', { tenant: dialog?.tenant.id ?? '' })}
                titleClassName="text-warning"
                maxWidth={400}
            >
                {dialog?.kind === 'reset' && (
                    <Form action={reset(dialog.tenant.id)} className="sgh-modal-body grid gap-4" onSuccess={close} disableWhileProcessing>
                        <div className="rounded-lg border border-warning/30 bg-warning/10 p-4 text-sm text-warning">{t('landlord.tenants.reset.warning')}</div>

                        <div className="text-sm text-secondary-foreground">
                            <BoldSlot text={t('landlord.tenants.reset.prompt', { name: BOLD_SLOT })} value={dialog.tenant.name} />
                        </div>

                        <ConfirmNameField id={`confirm_tenant_name_${dialog.tenant.id}`} />

                        <div className="sgh-modal-footer gap-2">
                            <button className="sgh-btn sgh-btn-light" onClick={close} type="button">
                                {t('common.cancel')}
                            </button>
                            <button className="sgh-btn sgh-btn-warning" type="submit">
                                {t('landlord.tenants.reset.submit')}
                            </button>
                        </div>
                    </Form>
                )}
            </TenantModal>

            <TenantModal
                open={dialog?.kind === 'delete'}
                onClose={close}
                title={t('landlord.tenants.delete.title', { tenant: dialog?.tenant.id ?? '' })}
                titleClassName="text-danger"
                maxWidth={420}
            >
                {dialog?.kind === 'delete' && (
                    <Form action={destroy(dialog.tenant.id)} className="sgh-modal-body grid gap-4" onSuccess={close} disableWhileProcessing>
                        <div className="rounded-lg border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
                            <BoldMarkup text={t('landlord.tenants.delete.warning')} />
                        </div>

                        <div className="text-sm text-secondary-foreground">
                            <BoldSlot text={t('landlord.tenants.delete.prompt', { name: BOLD_SLOT })} value={dialog.tenant.name !== '' ? dialog.tenant.name : dialog.tenant.id} />
                        </div>

                        <ConfirmNameField id={`del_confirm_tenant_name_${dialog.tenant.id}`} />

                        <div className="flex items-start gap-3 rounded-lg border border-border p-3">
                            <input id={`delete_database_${dialog.tenant.id}`} name="delete_database" type="checkbox" value="1" className="sgh-checkbox mt-0.5" />
                            <div className="grid gap-1">
                                <label className="cursor-pointer text-sm font-medium text-foreground" htmlFor={`delete_database_${dialog.tenant.id}`}>
                                    {t('landlord.tenants.delete.delete_database')}
                                </label>
                                <span className="text-2sm text-secondary-foreground">{t('landlord.tenants.delete.delete_database_hint')}</span>
                            </div>
                        </div>

                        <div className="sgh-modal-footer gap-2">
                            <button className="sgh-btn sgh-btn-light" onClick={close} type="button">
                                {t('common.cancel')}
                            </button>
                            <button className="sgh-btn sgh-btn-danger" type="submit">
                                {t('landlord.tenants.delete.submit')}
                            </button>
                        </div>
                    </Form>
                )}
            </TenantModal>
        </>
    );
}

/**
 * The text box where the tenant's name is typed to confirm a reset or a deletion.
 */
function ConfirmNameField({ id }: { id: string }) {
    const { t } = useTranslation();

    return (
        <div className="grid gap-2">
            <label className="sgh-form-label" htmlFor={id}>
                {t('landlord.tenants.confirm_name_label')}
            </label>
            <input id={id} name="confirm_tenant_name" type="text" className="sgh-input" placeholder={t('landlord.tenants.confirm_name_placeholder')} required />
        </div>
    );
}

/**
 * A tenant row's actions menu.
 */
function TenantActions({ tenant, onReset, onDelete }: { tenant: TenantRowData; onReset: () => void; onDelete: () => void }) {
    const { t } = useTranslation();

    return (
        <Dropdown
            button={<IconDotsVerticalFilled className="text-lg" aria-hidden />}
            buttonLabel={t('landlord.tenants.actions_menu', { tenant: tenant.id })}
            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost"
            panelClassName="w-full max-w-[200px] text-start"
        >
            <DropdownLink href={featureFlags(tenant.id)}>
                <IconFlagFilled aria-hidden />
                <span>{t('landlord.tenants.menu.feature_flags')}</span>
            </DropdownLink>
            <DropdownLink href={roles(tenant.id)}>
                <IconShieldCheckFilled aria-hidden />
                <span>{t('landlord.tenants.menu.roles')}</span>
            </DropdownLink>
            <DropdownLink href={usersPermissions(tenant.id)}>
                <IconUsersGroup aria-hidden />
                <span>{t('landlord.tenants.menu.users')}</span>
            </DropdownLink>
            {/* A full page load: its response lets that page's forms lead to the tenant's address (form-action). */}
            <DropdownAnchor href={selectUser.url(tenant.id)}>
                <IconUserCheck aria-hidden />
                <span>{t('landlord.tenants.menu.impersonate')}</span>
            </DropdownAnchor>
            <DropdownLink href={dataTools(tenant.id)}>
                <IconDatabaseCog aria-hidden />
                <span>{t('landlord.tenants.menu.data_tools')}</span>
            </DropdownLink>
            <DropdownLink href={health(tenant.id)}>
                <IconHeartbeat aria-hidden />
                <span>{t('landlord.tenants.menu.health')}</span>
            </DropdownLink>
            <DropdownLink href={edit(tenant.id)}>
                <IconSettingsFilled aria-hidden />
                <span>{t('landlord.tenants.menu.edit')}</span>
            </DropdownLink>
            {tenant.suspended ? (
                <DropdownButton onClick={() => router.post(unsuspend.url(tenant.id), {}, { preserveScroll: true })}>
                    <IconCircleCheckFilled aria-hidden />
                    <span>{t('landlord.tenants.menu.reactivate')}</span>
                </DropdownButton>
            ) : (
                <DropdownButton className="text-warning" onClick={() => router.post(suspend.url(tenant.id), {}, { preserveScroll: true })}>
                    <IconLockFilled aria-hidden />
                    <span>{t('landlord.tenants.menu.suspend')}</span>
                </DropdownButton>
            )}
            {tenant.name !== '' && (
                <>
                    <div className="sgh-dropdown-separator" />
                    <DropdownButton className="text-warning" onClick={onReset}>
                        <IconArrowsDiagonal aria-hidden />
                        <span>{t('landlord.tenants.menu.reset')}</span>
                    </DropdownButton>
                </>
            )}
            <div className="sgh-dropdown-separator" />
            <DropdownButton className="text-danger" onClick={onDelete}>
                <IconTrashFilled aria-hidden />
                <span>{t('landlord.tenants.menu.delete')}</span>
            </DropdownButton>
        </Dropdown>
    );
}

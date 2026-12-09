import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    IconEditFilled,
    IconMessageCircleFilled,
    IconPlusFilled,
    IconShieldLockFilled,
    IconShieldX,
    IconTrashFilled,
    IconUserSquareRounded,
} from '@tabler/icons-react';
import { Badge, type BadgeTone } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, edit, index, show } from '@/routes/users';
import { resend as resendInvite } from '@/routes/users/invite';
import { requirement, reset as resetTwoStep } from '@/routes/users/mfa';
import { resend as resendWelcome } from '@/routes/users/welcome';
import type { SharedProps } from '@/types/inertia';
import type { UserStatus, UsersIndexProps } from '@/generated/data';

const STATUS_TONES: Record<UserStatus, BadgeTone> = {
    invited: 'warning',
    active: 'success',
    suspended: 'danger',
};

export default function Index({
    users,
    statuses,
    roles,
    query,
    status,
    roleId,
    identityDelegated,
    requiresTwoStep,
    passwordSignInAllowed,
    can,
}: UsersIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();
    const currentUserId = usePage<SharedProps>().props.auth.user?.id;
    const statusLabels = new Map(statuses.map((option) => [option.value, option.label]));

    const addButton = (label: string) =>
        can.create && (
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {label}
            </Link>
        );

    return (
        <>
            <Head title={t('users.title')} />
            <PageHeader title={t('users.title')} subtitle={t('users.subtitle')} actions={addButton(t('users.add_new'))} />

            <div className="sgh-container-fixed mb-5">
                <div className="sgh-card">
                    <div className="sgh-card-body flex flex-wrap items-center justify-between gap-4">
                        <div className="flex max-w-3xl flex-col gap-1">
                            <div className="flex items-center gap-2">
                                <IconShieldLockFilled className="size-5 text-primary" aria-hidden />
                                <h3 className="text-base font-semibold text-foreground">{t('two_step.users.card_title')}</h3>
                                {requiresTwoStep && <Badge tone="success">{t('two_step.users.required')}</Badge>}
                            </div>
                            <p className="text-sm text-secondary-foreground">
                                {passwordSignInAllowed ? t('two_step.users.card_body_password') : t('two_step.users.card_body_sso')}
                            </p>
                        </div>
                        {can.managePermissions && (
                            <Form action={requirement()} options={{ preserveScroll: true }}>
                                <input type="hidden" name="require_two_step" value={requiresTwoStep ? 0 : 1} />
                                <button type="submit" className={`sgh-btn ${requiresTwoStep ? 'sgh-btn-outline' : 'sgh-btn-primary'}`}>
                                    {requiresTwoStep ? t('two_step.users.stop_requiring') : t('two_step.users.require')}
                                </button>
                            </Form>
                        )}
                    </div>
                </div>
            </div>

            <PageBody
                top={
                    <IndexFilters action={index.url()} query={query} searchPlaceholder={t('users.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="status" className="sgh-form-label">
                                {t('common.columns.status')}
                            </label>
                            <select id="status" name="status" className="sgh-select w-full" defaultValue={status ?? ''}>
                                <option value="">{t('common.all_statuses')}</option>
                                {statuses.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="role_id" className="sgh-form-label">
                                {t('users.columns.roles')}
                            </label>
                            <select id="role_id" name="role_id" className="sgh-select w-full" defaultValue={roleId === null ? '' : String(roleId)}>
                                <option value="">{t('common.all')}</option>
                                {roles.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('users.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('users.count', users.length)}
                        </Badge>
                    }
                >
                    {users.length === 0 ? (
                        <EmptyState icon={IconUserSquareRounded} title={t('users.empty.heading')} subtitle={t('users.empty.subtext')} action={addButton(t('users.buttons.add'))} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[200px]" sortSlot>
                                        {t('common.columns.name')}
                                    </Th>
                                    <Th className="min-w-[200px]" sortSlot>
                                        {t('common.columns.email')}
                                    </Th>
                                    <Th className="min-w-[200px]" sortSlot>
                                        {t('users.columns.roles')}
                                    </Th>
                                    <Th className="min-w-[110px]" sortSlot>
                                        {t('users.columns.status')}
                                    </Th>
                                    <Th className="min-w-[150px]" sortSlot>
                                        {t('common.columns.created')}
                                    </Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.map((user) => {
                                    const name = `${user.firstName} ${user.lastName}`;

                                    return (
                                        <tr key={user.id}>
                                            <td>
                                                <Link href={show(user)} className="text-sm font-medium text-primary hover:underline">
                                                    {name}
                                                </Link>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{user.email}</span>
                                            </td>
                                            <td>
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    {user.roles.length === 0 ? (
                                                        <span className="text-2sm text-muted-foreground">{t('users.columns.no_roles')}</span>
                                                    ) : (
                                                        user.roles.map((role) => (
                                                            <Badge key={role} size="sm" tone="primary">
                                                                {role}
                                                            </Badge>
                                                        ))
                                                    )}
                                                </div>
                                            </td>
                                            <td>
                                                <Badge size="sm" tone={STATUS_TONES[user.status]}>
                                                    {statusLabels.get(user.status) ?? user.status}
                                                </Badge>{' '}
                                                {user.hasTwoStep && (
                                                    <span
                                                        className="sgh-badge sgh-badge-sm sgh-badge-neutral mt-1 inline-flex items-center gap-1 whitespace-nowrap"
                                                        title={t('two_step.users.badge_hint')}
                                                    >
                                                        <IconShieldLockFilled className="size-3.5" aria-hidden />
                                                        {t('two_step.users.badge')}
                                                    </span>
                                                )}
                                            </td>
                                            <td>
                                                {user.createdAt && (
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm text-foreground">{date(user.createdAt)}</span>
                                                        <span className="text-2sm text-secondary-foreground">{time(user.createdAt)}</span>
                                                    </div>
                                                )}
                                            </td>
                                            <td className="text-center">
                                                <div className="flex items-center justify-center gap-2">
                                                    {user.status === 'invited' && can.create && (
                                                        <ConfirmButton
                                                            action={identityDelegated ? resendInvite(user) : resendWelcome(user)}
                                                            message={t('users.confirm_resend_invite')}
                                                            confirmLabel={t('users.resend_invite')}
                                                            tone="primary"
                                                            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                            buttonLabel={`${t('users.resend_invite')}: ${name}`}
                                                        >
                                                            <IconMessageCircleFilled className="text-lg" aria-hidden />
                                                        </ConfirmButton>
                                                    )}
                                                    {can.edit && (
                                                        <Link
                                                            href={edit(user)}
                                                            className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                            title={t('common.edit')}
                                                            aria-label={`${t('common.edit')}: ${name}`}
                                                        >
                                                            <IconEditFilled className="text-lg" aria-hidden />
                                                        </Link>
                                                    )}
                                                    {user.hasTwoStep && String(user.id) !== String(currentUserId) && can.managePermissions && (
                                                        <ConfirmButton
                                                            action={resetTwoStep(user)}
                                                            message={t('two_step.users.confirm_reset')}
                                                            confirmLabel={t('two_step.users.reset')}
                                                            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-warning"
                                                            buttonLabel={`${t('two_step.users.reset')}: ${name}`}
                                                        >
                                                            <IconShieldX className="text-lg" aria-hidden />
                                                        </ConfirmButton>
                                                    )}
                                                    {can.delete && (
                                                        <ConfirmButton
                                                            action={destroy(user)}
                                                            message={t('users.confirm_delete_short')}
                                                            confirmLabel={t('common.delete')}
                                                            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                            buttonLabel={`${t('common.delete')}: ${name}`}
                                                        >
                                                            <IconTrashFilled className="text-lg" aria-hidden />
                                                        </ConfirmButton>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </DataTable>
                    )}
                </Card>
            </PageBody>
        </>
    );
}

import { useForm } from '@inertiajs/react';
import { IconInfoCircleFilled, IconPencil, IconPlus } from '@tabler/icons-react';
import { type FormEvent, useId, useState } from 'react';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { CheckboxField, Field } from '@/components/ui/Field';
import { Input, Textarea } from '@/components/ui/Input';
import { Modal } from '@/components/ui/Modal';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import type { UssdCallbackData, UssdChannelData } from '@/generated/data';

type Action = { url: string; method: 'post' | 'put' };

/** Where this owner's codes are added and changed: the tenant's own routes, or the sys-admin ones for shared codes. */
export interface UssdCodeActions {
    store: () => Action;
    update: (code: { id: number }) => Action;
    replaceUrl: (code: { id: number }) => Action;
}

/**
 * The codes a tenant, or Flow Ledger itself for the shared ones, has with its provider: add, change and turn on or off,
 * and replace a callback URL. A new URL is shown once, above the list.
 */
export function UssdCodes({
    codes,
    callback,
    defaultIps,
    isShared = false,
    actions,
}: {
    codes: UssdChannelData[];
    callback: UssdCallbackData | null;
    defaultIps: string;
    isShared?: boolean;
    actions: UssdCodeActions;
}) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState<UssdChannelData | 'new' | null>(null);

    return (
        <>
            {callback && <CallbackUrl key={callback.url} callback={callback} />}
            <Card
                title={t('ussd.codes.title')}
                subtitle={t(isShared ? 'ussd.codes.shared_subtitle' : 'ussd.codes.own_subtitle')}
                actions={
                    <Button variant="primary" onClick={() => setEditing('new')}>
                        <IconPlus className="size-4" aria-hidden />
                        {t('ussd.codes.add')}
                    </Button>
                }
                flush
            >
                {codes.length === 0 ? (
                    <p className="p-8 text-center text-sm text-muted-foreground">{t('ussd.codes.empty')}</p>
                ) : (
                    <ul className="divide-y divide-border">
                        {codes.map((code) => (
                            <Code key={code.id} code={code} actions={actions} onEdit={() => setEditing(code)} />
                        ))}
                    </ul>
                )}
            </Card>
            <Modal open={editing !== null} onClose={() => setEditing(null)} title={t(editing === 'new' ? 'ussd.codes.add' : 'ussd.codes.edit')} size="lg">
                {editing !== null && (
                    <CodeForm code={editing === 'new' ? null : editing} defaultIps={defaultIps} isShared={isShared} actions={actions} onClose={() => setEditing(null)} />
                )}
            </Modal>
        </>
    );
}

function Code({ code, actions, onEdit }: { code: UssdChannelData; actions: UssdCodeActions; onEdit: () => void }) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();

    return (
        <li className="flex flex-wrap items-start justify-between gap-4 p-5">
            <div className="flex min-w-0 flex-col gap-1.5">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="font-medium text-mono">{code.name}</span>
                    <Badge size="sm" tone={code.isActive ? 'success' : 'neutral'}>
                        {t(code.isActive ? 'ussd.codes.on' : 'ussd.codes.off')}
                    </Badge>
                </div>
                <span className={code.serviceCode ? 'font-mono text-foreground' : 'text-sm text-muted-foreground'}>{code.serviceCode ?? t('ussd.codes.no_code')}</span>
                <span className="text-sm break-words text-secondary-foreground">
                    {t('ussd.codes.allowed_ips')}: {code.allowedIps.length > 0 ? code.allowedIps.join(', ') : t('ussd.codes.any_address')}
                </span>
                {code.lastRefusedIp && code.lastRefusedAt && (
                    <span className="flex items-start gap-1.5 text-sm text-secondary-foreground">
                        <IconInfoCircleFilled className="mt-0.5 size-4 shrink-0 text-warning" aria-hidden />
                        {t('ussd.codes.last_refused', { address: code.lastRefusedIp, date: date(code.lastRefusedAt), time: time(code.lastRefusedAt) })}
                    </span>
                )}
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <ConfirmButton
                    action={actions.replaceUrl(code)}
                    message={t('ussd.codes.replace_url_confirm')}
                    confirmLabel={t('ussd.codes.replace_url')}
                    buttonClassName="sgh-btn sgh-btn-outline"
                >
                    {t('ussd.codes.replace_url')}
                </ConfirmButton>
                <Button variant="outline" onClick={onEdit}>
                    <IconPencil className="size-4" aria-hidden />
                    {t('common.edit')}
                </Button>
            </div>
        </li>
    );
}

function CallbackUrl({ callback }: { callback: UssdCallbackData }) {
    const { t } = useTranslation();
    const id = useId();
    const [isCopied, setIsCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(callback.url);
        setIsCopied(true);
    };

    return (
        <Card title={t('ussd.codes.callback_title', { name: callback.name })} contentClassName="flex flex-col gap-3">
            <label htmlFor={id} className="text-sm text-foreground">
                {t('ussd.codes.callback_body')}
            </label>
            <div className="flex flex-wrap gap-2">
                <Input id={id} className="min-w-0 flex-1 font-mono" value={callback.url} readOnly onFocus={(event) => event.target.select()} />
                {/* Browsers offer the clipboard only on secure pages; elsewhere the field is selected to copy by hand. */}
                {typeof navigator !== 'undefined' && navigator.clipboard && (
                    <Button variant="outline" onClick={copy}>
                        {t(isCopied ? 'ussd.codes.copied' : 'ussd.codes.copy')}
                    </Button>
                )}
            </div>
            <p className="text-sm text-muted-foreground">{t('ussd.codes.callback_secret')}</p>
        </Card>
    );
}

function CodeForm({
    code,
    defaultIps,
    isShared,
    actions,
    onClose,
}: {
    code: UssdChannelData | null;
    defaultIps: string;
    isShared: boolean;
    actions: UssdCodeActions;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const { data, setData, submit, errors, processing } = useForm({
        name: code?.name ?? '',
        service_code: code?.serviceCode ?? '',
        provider_user_id: code?.providerUserId ?? '',
        allowed_ips: code ? code.allowedIps.join('\n') : defaultIps,
        is_active: code?.isActive ?? false,
    });

    const save = (event: FormEvent) => {
        event.preventDefault();
        submit(code ? actions.update(code) : actions.store(), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <form onSubmit={save} className="flex flex-col gap-4">
            <Field label={t('ussd.codes.name')} hint={t('ussd.codes.name_hint')} error={errors.name} required>
                <Input value={data.name} onChange={(event) => setData('name', event.target.value)} maxLength={100} required />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label={t('ussd.codes.service_code')} hint={t('ussd.codes.service_code_hint')} error={errors.service_code}>
                    <Input className="font-mono" value={data.service_code} onChange={(event) => setData('service_code', event.target.value)} maxLength={30} autoComplete="off" />
                </Field>
                <Field label={t('ussd.codes.provider_user_id')} hint={t('ussd.codes.provider_user_id_hint')} error={errors.provider_user_id}>
                    <Input value={data.provider_user_id} onChange={(event) => setData('provider_user_id', event.target.value)} maxLength={100} autoComplete="off" />
                </Field>
            </div>
            <Field label={t('ussd.codes.allowed_ips')} hint={t('ussd.codes.allowed_ips_hint')} error={errors.allowed_ips}>
                <Textarea className="font-mono" rows={3} value={data.allowed_ips} onChange={(event) => setData('allowed_ips', event.target.value)} maxLength={2000} />
            </Field>
            {data.allowed_ips.trim() === '' && (
                <div className={`sgh-alert ${isShared ? 'sgh-alert-danger' : 'sgh-alert-warning'}`} role="status">
                    <IconInfoCircleFilled className="size-4 shrink-0" aria-hidden />
                    <span>{t(isShared ? 'ussd.codes.any_ip_shared' : 'ussd.codes.any_ip_own')}</span>
                </div>
            )}
            {code && (
                <CheckboxField
                    label={t('ussd.codes.is_active')}
                    hint={t('ussd.codes.is_active_hint')}
                    error={errors.is_active}
                    checked={data.is_active}
                    onChange={(event) => setData('is_active', event.target.checked)}
                />
            )}
            <div className="flex justify-end gap-2">
                <Button variant="outline" onClick={onClose} disabled={processing}>
                    {t('common.cancel')}
                </Button>
                <Button type="submit" variant="primary" disabled={processing}>
                    {t(code ? 'common.save' : 'ussd.codes.add')}
                </Button>
            </div>
        </form>
    );
}

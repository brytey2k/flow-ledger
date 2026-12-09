import { Form, Link } from '@inertiajs/react';
import { IconCheckFilled, IconInfoSquareFilled } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';

/**
 * The card of the landlord's forms that change a tenant role's permissions or a tenant user's roles or permissions:
 * the warning that these changes bypass the tenant's own safeguard, the field's error, the checkboxes, and the buttons.
 */
export function TenantAccessForm({
    title,
    action,
    warning,
    errorField,
    submitLabel,
    cancelHref,
    children,
}: {
    title: string;
    action: { url: string; method: 'put' };
    warning: string;
    /** The field whose validation error shows above the checkboxes: `permissions` or `roles`. */
    errorField: string;
    submitLabel: string;
    cancelHref: { url: string; method: 'get' };
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <div className="sgh-container-fixed">
            <div className="grid gap-5 lg:gap-7.5">
                <div className="sgh-card">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{title}</h3>
                    </div>
                    <div className="sgh-card-content">
                        <Form action={action} className="grid gap-7" disableWhileProcessing>
                            {({ errors, processing }) => {
                                const error =
                                    errors[errorField] ?? Object.entries(errors).find(([field]) => field.startsWith(`${errorField}.`))?.[1];

                                return (
                                    <>
                                        <div className="mb-4 rounded-lg border border-warning/30 bg-warning/10 p-4">
                                            <p className="text-sm text-warning">
                                                <IconInfoSquareFilled aria-hidden /> {warning}
                                            </p>
                                        </div>

                                        {error && <div className="text-sm text-destructive">{error}</div>}

                                        {children}

                                        <div className="mt-2 flex items-center justify-start gap-2.5 border-t pt-5">
                                            <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                                <IconCheckFilled aria-hidden />
                                                {submitLabel}
                                            </button>
                                            <Link className="sgh-btn sgh-btn-light" href={cancelHref}>
                                                {t('common.cancel')}
                                            </Link>
                                        </div>
                                    </>
                                );
                            }}
                        </Form>
                    </div>
                </div>
            </div>
        </div>
    );
}

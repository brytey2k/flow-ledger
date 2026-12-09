import { usePage } from '@inertiajs/react';
import { type Icon, IconCircleCheckFilled, IconInfoCircleFilled, IconInfoSquareRoundedFilled } from '@tabler/icons-react';
import type { FlashMessage } from '@/types/inertia';

const VARIANTS: Record<FlashMessage['type'], { className: string; icon: Icon }> = {
    success: { className: 'sgh-alert-success', icon: IconCircleCheckFilled },
    error: { className: 'sgh-alert-danger', icon: IconInfoCircleFilled },
    warning: { className: 'sgh-alert-warning', icon: IconInfoSquareRoundedFilled },
    info: { className: 'sgh-alert-info', icon: IconInfoCircleFilled },
};

/**
 * Every validation message once, in order. A form posted with an error bag gets its errors nested under the bag's
 * name, so those are flattened too.
 */
export function errorMessages(errors: Record<string, unknown> | undefined): string[] {
    const messages: string[] = [];
    const collect = (value: unknown): void => {
        if (typeof value === 'string') {
            messages.push(value);
        } else if (Array.isArray(value)) {
            value.forEach(collect);
        } else if (value !== null && typeof value === 'object') {
            Object.values(value).forEach(collect);
        }
    };
    collect(errors ?? {});

    return [...new Set(messages)];
}

/**
 * The validation summary and the flashed messages above the page.
 */
export function FlashMessages() {
    const { flash, errors } = usePage().props;
    const errorList = errorMessages(errors);

    if (errorList.length === 0 && flash.length === 0) {
        return null;
    }

    return (
        <div className="sgh-container-fixed">
            <div className="grid gap-3 pb-5">
                {errorList.length > 0 && (
                    <div className="sgh-alert sgh-alert-danger" role="alert">
                        <IconInfoCircleFilled aria-hidden />
                        <ul className="list-disc ps-5">
                            {errorList.map((error) => (
                                <li key={error}>{error}</li>
                            ))}
                        </ul>
                    </div>
                )}
                {flash.map((message, index) => {
                    const { className, icon: Icon } = VARIANTS[message.type];

                    return (
                        <div key={`${message.type}-${index}`} className={`sgh-alert ${className}`} role={message.type === 'error' ? 'alert' : 'status'}>
                            <Icon aria-hidden />
                            <div>
                                {message.title && <div className="font-medium">{message.title}</div>}
                                {message.messages.length === 1 ? (
                                    message.messages[0]
                                ) : (
                                    <ul className="list-disc ps-5">
                                        {message.messages.map((line) => (
                                            <li key={line}>{line}</li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

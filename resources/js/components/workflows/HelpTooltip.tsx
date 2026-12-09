import { IconInfoSquareFilled } from '@tabler/icons-react';
import { useId, useState } from 'react';
import { useTranslation } from '@/lib/i18n';

/**
 * A small "i" that shows a line of help while it is hovered or focused, as <x-help-tooltip> drew it beside a table's
 * column headings.
 */
export function HelpTooltip({ text }: { text: string }) {
    const { t } = useTranslation();
    const [shown, setShown] = useState(false);
    const panelId = useId();

    return (
        <span
            className="relative inline-flex align-middle"
            style={{ cursor: 'help' }}
            onMouseEnter={() => setShown(true)}
            onMouseLeave={() => setShown(false)}
            onFocus={() => setShown(true)}
            onBlur={() => setShown(false)}
        >
            <IconInfoSquareFilled
                className="text-sm leading-none text-muted-foreground"
                tabIndex={0}
                role="img"
                aria-label={t('workflows.show.more_info')}
                aria-describedby={panelId}
            />
            <span id={panelId} role="tooltip" className="sgh-tooltip-panel max-w-64 text-left" style={{ whiteSpace: 'normal' }} hidden={!shown}>
                {text}
            </span>
        </span>
    );
}

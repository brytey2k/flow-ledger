import { Fragment } from 'react';

/** Stands in for a value that is drawn in bold, as a translation replacement: `t(key, { name: BOLD_SLOT })`. */
export const BOLD_SLOT = '\u0000';

/**
 * A translated line with one value set in bold, as the Blade pages did with a `<span class="font-semibold">` replacement.
 * The value is text, never HTML.
 *
 *     <BoldSlot text={t('landlord.tenants.reset.type_to_confirm', { name: BOLD_SLOT })} value={tenant.name} />
 */
export function BoldSlot({ text, value }: { text: string; value: string }) {
    const parts = text.split(BOLD_SLOT);

    return (
        <>
            {parts.map((part, index) => (
                <Fragment key={index}>
                    {part}
                    {index < parts.length - 1 && <span className="font-semibold text-foreground">{value}</span>}
                </Fragment>
            ))}
        </>
    );
}

/**
 * A translation line whose bold part is marked up as `<span class="font-semibold">…</span>` in the lang files, drawn
 * without treating the line as HTML: the marked part is set in bold and nothing else is read as markup.
 */
export function BoldMarkup({ text }: { text: string }) {
    const parts = text.split(/<span class="font-semibold">(.*?)<\/span>/);

    return (
        <>
            {parts.map((part, index) =>
                index % 2 === 1 ? (
                    <span key={index} className="font-semibold">
                        {part}
                    </span>
                ) : (
                    <Fragment key={index}>{part}</Fragment>
                ),
            )}
        </>
    );
}

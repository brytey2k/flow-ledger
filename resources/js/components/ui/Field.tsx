import { cloneElement, type InputHTMLAttributes, isValidElement, type ReactElement, type ReactNode, useId } from 'react';
import { cn } from '@/lib/cn';

interface ControlProps {
    id?: string;
    invalid?: boolean;
    'aria-describedby'?: string;
    'aria-invalid'?: boolean;
}

/**
 * A labelled form field with its hint and validation error, as the Blade forms drew them. It gives the control an id
 * the label points to, marks it invalid while there is an error, and ties the hint and error to it for screen readers.
 *
 *     <Field label={t('levels.fields.name')} error={errors.name} required>
 *         <Input name="name" defaultValue={level.name} />
 *     </Field>
 */
export function Field({
    label,
    error,
    hint,
    required = false,
    className,
    children,
}: {
    label: ReactNode;
    /** The validation message for this field: `errors.name` from useForm() or <Form>. */
    error?: string;
    hint?: ReactNode;
    required?: boolean;
    className?: string;
    children: ReactElement<ControlProps>;
}) {
    const generatedId = useId();
    const id = (isValidElement(children) && children.props.id) || generatedId;
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;
    const describedBy = [hintId, errorId].filter(Boolean).join(' ') || undefined;

    return (
        <div className={className}>
            <label htmlFor={id} className="sgh-form-label mb-2 block">
                {label}
                {required && (
                    <>
                        {' '}
                        <span className="text-destructive">*</span>
                    </>
                )}
            </label>
            {cloneElement(children, { id, invalid: Boolean(error), 'aria-describedby': describedBy })}
            {hint && (
                <div id={hintId} className="mt-1 text-xs text-muted-foreground">
                    {hint}
                </div>
            )}
            {error && (
                <p id={errorId} className="mt-1 text-sm text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}

/**
 * A checkbox with its label beside it, and its hint and validation error below the label.
 */
export function CheckboxField({
    label,
    hint,
    error,
    className,
    ...props
}: {
    label: ReactNode;
    hint?: ReactNode;
    error?: string;
    className?: string;
} & Omit<InputHTMLAttributes<HTMLInputElement>, 'type' | 'className'>) {
    const generatedId = useId();
    const id = props.id ?? generatedId;
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = error ? `${id}-error` : undefined;

    return (
        <div className={cn('flex items-start gap-3', className)}>
            <input
                type="checkbox"
                value="1"
                {...props}
                id={id}
                className="sgh-checkbox mt-0.5"
                aria-invalid={error ? true : undefined}
                aria-describedby={[hintId, errorId].filter(Boolean).join(' ') || undefined}
            />
            <div className="flex flex-col gap-0.5">
                <label htmlFor={id} className="sgh-form-label cursor-pointer">
                    {label}
                </label>
                {hint && (
                    <p id={hintId} className="text-xs text-muted-foreground">
                        {hint}
                    </p>
                )}
                {error && (
                    <p id={errorId} className="text-sm text-destructive">
                        {error}
                    </p>
                )}
            </div>
        </div>
    );
}

import type { InputHTMLAttributes, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';
import { cn } from '@/lib/cn';

interface Invalidatable {
    /** Marks the field as failing validation (aria-invalid), as Field does when it has an error. */
    invalid?: boolean;
}

export function Input({ className, invalid, ...props }: Invalidatable & InputHTMLAttributes<HTMLInputElement>) {
    return <input className={cn('sgh-input w-full', className)} aria-invalid={invalid || undefined} {...props} />;
}

export function Textarea({ className, invalid, ...props }: Invalidatable & TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return <textarea className={cn('sgh-textarea w-full', className)} aria-invalid={invalid || undefined} {...props} />;
}

export function Checkbox({ className, ...props }: Omit<InputHTMLAttributes<HTMLInputElement>, 'type'>) {
    return <input type="checkbox" className={cn('sgh-checkbox', className)} {...props} />;
}

/**
 * The browser's own select, for a short fixed list such as an enum's cases. Use Select for long or searchable lists.
 */
export function NativeSelect({
    className,
    invalid,
    options,
    ...props
}: Invalidatable & { options: { value: string; label: string }[] } & Omit<SelectHTMLAttributes<HTMLSelectElement>, 'children'>) {
    return (
        <select className={cn('sgh-select w-full', className)} aria-invalid={invalid || undefined} {...props}>
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}

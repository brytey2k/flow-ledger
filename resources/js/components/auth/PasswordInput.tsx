import { IconEyeClosed, IconEyeFilled } from '@tabler/icons-react';
import { type ChangeEvent, useState } from 'react';

/**
 * A password field with the eye button that shows what was typed, as the Blade sign-in pages drew it. The label sits
 * outside it, pointing at `id`.
 */
export function PasswordInput({
    id,
    name,
    placeholder,
    toggleLabel,
    invalid,
    autoFocus,
    autoComplete,
    onChange,
}: {
    id: string;
    name: string;
    placeholder: string;
    /** Names the eye button for screen readers: the field's label. */
    toggleLabel: string;
    /** Marks the field as failing validation. Undefined leaves aria-invalid off, as the Blade confirmation field did. */
    invalid?: boolean;
    autoFocus?: boolean;
    autoComplete?: string;
    onChange?: (event: ChangeEvent<HTMLInputElement>) => void;
}) {
    const [show, setShow] = useState(false);

    return (
        <div className="sgh-input flex items-center gap-1 py-0" aria-invalid={invalid === undefined ? undefined : invalid}>
            <input
                className="grow border-0 bg-transparent px-0 py-2 focus:outline-none focus:ring-0"
                id={id}
                name={name}
                placeholder={placeholder}
                type={show ? 'text' : 'password'}
                required
                autoFocus={autoFocus}
                autoComplete={autoComplete}
                onChange={onChange}
            />
            <button className="sgh-btn sgh-btn-ghost sgh-btn-icon sgh-btn-sm -me-1.5" onClick={() => setShow(!show)} type="button" aria-label={toggleLabel}>
                {show ? <IconEyeClosed className="text-muted-foreground" /> : <IconEyeFilled className="text-muted-foreground" />}
            </button>
        </div>
    );
}

import { Link } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import { buttonClasses } from '@/components/ui/Button';

/**
 * The "Back to …" button in a page header. The arrow points the other way in right-to-left languages.
 */
export function BackLink({ href, label }: { href: string | { url: string; method: 'get' }; label: string }) {
    return (
        <Link href={href} className={buttonClasses({ variant: 'outline' })}>
            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
            {label}
        </Link>
    );
}

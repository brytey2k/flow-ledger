import type { Shell } from '@/types/inertia';

/** The landlord's announcement to the tenant. */
export function Announcement({ announcement }: { announcement: Shell['announcement'] }) {
    if (announcement === null) {
        return null;
    }

    return (
        <div className="sgh-container-fixed">
            <div className={`sgh-alert ${announcement.level === 'warning' ? 'sgh-alert-warning' : 'sgh-alert-info'} mb-4`} role="status">
                {announcement.message}
            </div>
        </div>
    );
}

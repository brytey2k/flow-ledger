import type { ReactNode } from 'react';

/**
 * The red-titled card at the foot of an edit page that holds the risky actions, such as deleting. Each row is one
 * action: what it does on the start side, its button on the end.
 */
export function DangerZone({ title, children }: { title: string; children: ReactNode }) {
    return (
        <div className="sgh-card">
            <div className="sgh-card-header">
                <h3 className="sgh-card-title text-destructive">{title}</h3>
            </div>
            <div className="sgh-card-body flex flex-col gap-5">{children}</div>
        </div>
    );
}

export function DangerZoneAction({ title, description, action }: { title: string; description: string; action: ReactNode }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-4">
            <div className="min-w-0">
                <h4 className="mb-1 text-sm font-medium text-foreground">{title}</h4>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            <div className="shrink-0">{action}</div>
        </div>
    );
}

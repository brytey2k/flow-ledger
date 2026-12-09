import { ImportPage } from '@/components/imports/ImportPage';
import { index } from '@/routes/cost-codes';
import importRoutes from '@/routes/cost-codes/import';

export default function Import() {
    return (
        <ImportPage
            group="cost_codes"
            templateUrl={importRoutes.template.url()}
            backHref={index()}
            action={importRoutes.store()}
            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
        />
    );
}

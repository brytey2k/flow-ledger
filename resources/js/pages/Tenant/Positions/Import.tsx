import { ImportPage } from '@/components/imports/ImportPage';
import { index } from '@/routes/positions';
import importRoutes from '@/routes/positions/import';

export default function Import() {
    return <ImportPage group="positions" templateUrl={importRoutes.template.url()} backHref={index()} action={importRoutes.store()} accept=".csv,text/csv" />;
}

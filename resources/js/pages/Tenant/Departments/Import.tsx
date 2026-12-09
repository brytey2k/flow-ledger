import { ImportPage } from '@/components/imports/ImportPage';
import { index } from '@/routes/departments';
import importRoutes from '@/routes/departments/import';

export default function Import() {
    return <ImportPage group="departments" templateUrl={importRoutes.template.url()} backHref={index()} action={importRoutes.store()} accept=".csv,text/csv" />;
}

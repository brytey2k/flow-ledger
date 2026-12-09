import { Head, Link } from '@inertiajs/react';
import { IconBriefcaseFilled, IconCalculatorFilled, IconEditFilled, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { NativeSelect } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, edit, index } from '@/routes/branches';
import { index as cashbook } from '@/routes/cashbook';
import type { BranchesIndexProps } from '@/generated/data';

export default function Index({ branches, levels, query, levelId, can }: BranchesIndexProps) {
    const { t, tChoice } = useTranslation();

    const addButton = (label: string) =>
        can.create && (
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {label}
            </Link>
        );

    return (
        <>
            <Head title={t('branches.title')} />
            <PageHeader title={t('branches.title')} subtitle={t('branches.subtitle')} actions={addButton(t('branches.add_new'))} />
            <PageBody
                top={
                    <IndexFilters action={index.url()} query={query} searchPlaceholder={t('branches.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="level_id" className="sgh-form-label">
                                {t('common.columns.level')}
                            </label>
                            <NativeSelect id="level_id" name="level_id" defaultValue={levelId === null ? '' : String(levelId)} options={[{ value: '', label: t('common.all') }, ...levels]} />
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('branches.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('branches.count', branches.length)}
                        </Badge>
                    }
                >
                    {branches.length === 0 ? (
                        <EmptyState icon={IconBriefcaseFilled} title={t('branches.empty.heading')} subtitle={t('branches.empty.subtext')} action={addButton(t('branches.buttons.add'))} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[250px]">{t('branches.columns.branch_name')}</Th>
                                    <Th className="min-w-[120px]">{t('common.columns.code')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.level')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.parent')}</Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {branches.map((branch) => (
                                    <tr key={branch.id}>
                                        <td>
                                            <div className="flex items-center gap-2">
                                                <div className="flex flex-col gap-1">
                                                    <span className="text-sm font-medium leading-none text-mono">{branch.name}</span>
                                                    {(branch.childrenCount ?? 0) > 0 && (
                                                        <span className="text-2sm text-muted-foreground">{tChoice('branches.children_count', branch.childrenCount ?? 0)}</span>
                                                    )}
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            {branch.code ? (
                                                <Badge size="sm" outline>
                                                    {branch.code}
                                                </Badge>
                                            ) : (
                                                <span className="text-2sm text-muted-foreground">—</span>
                                            )}
                                        </td>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {branch.levelName}
                                            </Badge>
                                        </td>
                                        <td>
                                            {branch.parentName !== null ? (
                                                <span className="text-sm text-foreground">{branch.parentName}</span>
                                            ) : (
                                                <span className="text-2sm text-muted-foreground">{t('common.root')}</span>
                                            )}
                                        </td>
                                        <td className="text-center">
                                            <div className="flex items-center justify-center gap-2">
                                                {can.accessCashbook && (
                                                    <Link
                                                        href={cashbook(branch)}
                                                        className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                        title={t('navigation.cashbook')}
                                                        aria-label={`${t('navigation.cashbook')}: ${branch.name}`}
                                                    >
                                                        <IconCalculatorFilled className="text-lg" aria-hidden />
                                                    </Link>
                                                )}
                                                {can.manage && (
                                                    <>
                                                        <Link
                                                            href={edit(branch)}
                                                            className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                            title={t('common.edit')}
                                                            aria-label={`${t('common.edit')}: ${branch.name}`}
                                                        >
                                                            <IconEditFilled className="text-lg" aria-hidden />
                                                        </Link>
                                                        <ConfirmButton
                                                            action={destroy(branch)}
                                                            message={t('branches.confirm_delete_short')}
                                                            confirmLabel={t('common.delete')}
                                                            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                            buttonLabel={`${t('common.delete')}: ${branch.name}`}
                                                        >
                                                            <IconTrashFilled className="text-lg" aria-hidden />
                                                        </ConfirmButton>
                                                    </>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </Card>
            </PageBody>
        </>
    );
}

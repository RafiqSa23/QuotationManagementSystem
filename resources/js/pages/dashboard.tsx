import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ClipboardList,
    FileText,
    Inbox,
    Plus,
    Users,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import { quotationStatusClass } from '@/lib/status';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import {
    create as quotationsCreate,
    index as quotationsIndex,
    show as quotationsShow,
} from '@/routes/quotations';
import type { Auth } from '@/types';

type DashboardQuotation = {
    uuid: string;
    quotation_number: string;
    customer_name: string | null;
    quotation_date: string;
    status: string;
    status_label: string;
    grand_total: string;
    revision_number: number;
};

type DashboardProps = {
    role: string;
    roleLabel: string;
    canCreateQuotations: boolean;
    summary: {
        total_quotations: number;
        draft: number;
        submitted: number;
        approved: number;
        sent: number;
        accepted: number;
        rejected: number;
        declined: number;
        expired: number;
        pipeline_value: string;
        customers: number | null;
        products_active: number | null;
        users_active: number | null;
        users_inactive: number | null;
    };
    workspace: {
        title: string;
        description: string;
        total: number;
        items: DashboardQuotation[];
    };
    recent: DashboardQuotation[];
};

function QuotationRow({
    quotation,
    compact = false,
}: {
    quotation: DashboardQuotation;
    compact?: boolean;
}) {
    return (
        <Link
            href={quotationsShow(quotation.uuid).url}
            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 transition-colors hover:bg-muted/50 md:px-5"
        >
            <div className="min-w-0 flex-1 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="font-mono text-sm font-medium text-primary">
                        {quotation.quotation_number}
                    </span>
                    {quotation.revision_number > 0 && (
                        <Badge variant="secondary" className="text-[11px]">
                            Rev {quotation.revision_number}
                        </Badge>
                    )}
                </div>
                <p className="truncate text-sm text-muted-foreground">
                    {quotation.customer_name ?? '-'}
                    {!compact && ` · ${formatDate(quotation.quotation_date)}`}
                </p>
            </div>
            <div
                className={cn(
                    'flex items-center gap-3',
                    compact && 'flex-col items-end gap-1',
                )}
            >
                <Badge
                    variant="outline"
                    className={quotationStatusClass(quotation.status)}
                >
                    {quotation.status_label}
                </Badge>
                <span className="text-sm font-medium tabular-nums">
                    {formatMoney(quotation.grand_total)}
                </span>
            </div>
        </Link>
    );
}

export default function Dashboard({
    roleLabel,
    canCreateQuotations,
    summary,
    workspace,
    recent,
}: DashboardProps) {
    const { auth } = usePage<{ auth: Auth }>().props;

    const metrics = [
        {
            label: 'Total Quotation',
            value: summary.total_quotations.toLocaleString('id-ID'),
        },
        {
            label: 'Draft',
            value: summary.draft.toLocaleString('id-ID'),
        },
        {
            label: 'Submitted',
            value: summary.submitted.toLocaleString('id-ID'),
        },
        {
            label: 'Approved / Sent',
            value: (summary.approved + summary.sent).toLocaleString('id-ID'),
        },
        {
            label: 'Nilai pipeline',
            value: formatMoney(summary.pipeline_value),
            highlight: true,
        },
    ];

    const hasUsers = summary.users_active !== null;

    return (
        <>
            <Head title="Dashboard" />

            <div className="mx-auto w-full max-w-6xl space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Halo, {auth.user.name}
                            </h1>
                            <Badge
                                variant="secondary"
                                className="bg-accent text-accent-foreground"
                            >
                                {roleLabel}
                            </Badge>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Ringkasan quotation dan pekerjaan yang perlu
                            ditangani.
                        </p>
                    </div>
                    {canCreateQuotations && (
                        <Button asChild>
                            <Link href={quotationsCreate()}>
                                <Plus />
                                Buat Quotation
                            </Link>
                        </Button>
                    )}
                </div>

                <section
                    aria-label="Ringkasan quotation"
                    className={cn(
                        'grid grid-cols-2 gap-3 md:grid-cols-3',
                        hasUsers ? 'xl:grid-cols-6' : 'xl:grid-cols-5',
                    )}
                >
                    {metrics.map((metric) => (
                        <div
                            key={metric.label}
                            className={cn(
                                'min-w-0 rounded-xl border bg-card p-4 shadow-sm',
                                metric.highlight &&
                                    'border-primary/20 bg-primary/5',
                            )}
                        >
                            <p className="text-xs font-medium text-muted-foreground">
                                {metric.label}
                            </p>
                            <p
                                className={cn(
                                    'mt-1.5 text-xl font-semibold tracking-tight tabular-nums md:text-2xl',
                                    metric.highlight && 'text-primary',
                                )}
                            >
                                {metric.value}
                            </p>
                        </div>
                    ))}
                    {hasUsers && (
                        <div className="min-w-0 rounded-xl border bg-card p-4 shadow-sm">
                            <div className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                <Users className="size-3.5" />
                                Akun tim
                            </div>
                            <p className="mt-1.5 text-xl font-semibold tracking-tight tabular-nums md:text-2xl">
                                {summary.users_active}
                                <span className="text-sm font-normal text-muted-foreground">
                                    {' '}
                                    aktif
                                </span>
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {summary.users_inactive ?? 0} nonaktif
                            </p>
                        </div>
                    )}
                </section>

                <div className="grid items-start gap-4 lg:grid-cols-3">
                    <section className="overflow-hidden rounded-xl border bg-card shadow-sm lg:col-span-2">
                        <div className="flex items-start justify-between gap-3 border-b p-4 md:p-5">
                            <div className="flex gap-3">
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <ClipboardList className="size-5" />
                                </span>
                                <div className="space-y-0.5">
                                    <h2 className="font-semibold tracking-tight">
                                        {workspace.title}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {workspace.description}
                                    </p>
                                </div>
                            </div>
                            <Badge
                                variant="secondary"
                                className="shrink-0 tabular-nums"
                            >
                                {workspace.total}
                            </Badge>
                        </div>

                        {workspace.items.length === 0 ? (
                            <div className="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center">
                                <Inbox className="size-7 text-muted-foreground/60" />
                                <p className="text-sm font-medium">
                                    Tidak ada yang perlu ditindaklanjuti
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Semua quotation pada tahap ini sudah beres.
                                </p>
                            </div>
                        ) : (
                            <div className="divide-y">
                                {workspace.items.map((quotation) => (
                                    <QuotationRow
                                        key={quotation.uuid}
                                        quotation={quotation}
                                    />
                                ))}
                            </div>
                        )}

                        {auth.canViewQuotations && (
                            <div className="border-t bg-muted/20 px-4 py-2.5 md:px-5">
                                <Link
                                    href={quotationsIndex()}
                                    className="inline-flex items-center gap-1 text-sm font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    Lihat semua quotation
                                    <ArrowRight className="size-3.5" />
                                </Link>
                            </div>
                        )}
                    </section>

                    <section className="overflow-hidden rounded-xl border bg-card shadow-sm">
                        <div className="flex items-center gap-2 border-b p-4 md:p-5">
                            <FileText className="size-4 text-primary" />
                            <h2 className="font-semibold tracking-tight">
                                Quotation terbaru
                            </h2>
                        </div>
                        {recent.length === 0 ? (
                            <div className="px-5 py-10 text-center text-sm text-muted-foreground">
                                Belum ada quotation.
                            </div>
                        ) : (
                            <div className="divide-y">
                                {recent.map((quotation) => (
                                    <QuotationRow
                                        key={quotation.uuid}
                                        quotation={quotation}
                                        compact
                                    />
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};

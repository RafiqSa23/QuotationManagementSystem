import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import { quotationStatusClass } from '@/lib/status';
import {
    clone as quotationsClone,
    create as quotationsCreate,
    edit as quotationsEdit,
    index as quotationsIndex,
    revise as quotationsRevise,
    show as quotationsShow,
} from '@/routes/quotations';

type QuotationRow = {
    uuid: string;
    quotation_number: string;
    customer: {
        company_name: string | null;
    };
    quotation_date: string;
    status: string;
    status_label: string;
    grand_total: string;
    revision_number: number;
    is_latest: boolean;
    canUpdate: boolean;
    canRevise: boolean;
    canClone: boolean;
};

export default function QuotationsIndex({
    quotations,
    canCreateQuotations,
}: {
    quotations: QuotationRow[];
    canCreateQuotations: boolean;
}) {
    return (
        <>
            <Head title="Quotation" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Quotation"
                        description="Daftar penawaran harga yang boleh Anda lihat."
                    />
                    {canCreateQuotations && (
                        <Button asChild>
                            <Link href={quotationsCreate()}>
                                Buat Quotation
                            </Link>
                        </Button>
                    )}
                </div>

                {quotations.length === 0 ? (
                    <div className="rounded-xl border border-dashed bg-card p-10 text-center text-sm text-muted-foreground">
                        Belum ada Quotation untuk ditampilkan.
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border bg-card shadow-sm">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="p-3 font-medium">Nomor</th>
                                    <th className="p-3 font-medium">
                                        Pelanggan
                                    </th>
                                    <th className="p-3 font-medium">Tanggal</th>
                                    <th className="p-3 font-medium">Status</th>
                                    <th className="p-3 text-right font-medium">
                                        Grand Total
                                    </th>
                                    <th className="p-3 text-right font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {quotations.map((quotation) => (
                                    <tr
                                        key={quotation.uuid}
                                        className="transition-colors hover:bg-muted/40"
                                    >
                                        <td className="p-3">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Link
                                                    href={
                                                        quotationsShow(
                                                            quotation.uuid,
                                                        ).url
                                                    }
                                                    className="font-mono font-medium text-primary underline-offset-4 hover:underline"
                                                >
                                                    {quotation.quotation_number}
                                                </Link>
                                                {quotation.revision_number >
                                                    0 && (
                                                    <Badge variant="secondary">
                                                        Rev{' '}
                                                        {
                                                            quotation.revision_number
                                                        }
                                                    </Badge>
                                                )}
                                                {!quotation.is_latest && (
                                                    <Badge variant="outline">
                                                        Arsip
                                                    </Badge>
                                                )}
                                            </div>
                                        </td>
                                        <td className="p-3">
                                            {quotation.customer.company_name ??
                                                '—'}
                                        </td>
                                        <td className="p-3">
                                            {formatDate(
                                                quotation.quotation_date,
                                            )}
                                        </td>
                                        <td className="p-3">
                                            <Badge
                                                variant="outline"
                                                className={quotationStatusClass(
                                                    quotation.status,
                                                )}
                                            >
                                                {quotation.status_label}
                                            </Badge>
                                        </td>
                                        <td className="p-3 text-right font-medium tabular-nums">
                                            {formatMoney(quotation.grand_total)}
                                        </td>
                                        <td className="p-3 text-right">
                                            <div className="flex flex-wrap justify-end gap-2">
                                                {quotation.canUpdate && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={
                                                                quotationsEdit(
                                                                    quotation.uuid,
                                                                ).url
                                                            }
                                                        >
                                                            Ubah
                                                        </Link>
                                                    </Button>
                                                )}
                                                {quotation.canRevise && (
                                                    <Form
                                                        {...quotationsRevise.form(
                                                            quotation.uuid,
                                                        )}
                                                    >
                                                        {({ processing }) => (
                                                            <Button
                                                                type="submit"
                                                                variant="outline"
                                                                size="sm"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Revision
                                                            </Button>
                                                        )}
                                                    </Form>
                                                )}
                                                {quotation.canClone && (
                                                    <Form
                                                        {...quotationsClone.form(
                                                            quotation.uuid,
                                                        )}
                                                    >
                                                        {({ processing }) => (
                                                            <Button
                                                                type="submit"
                                                                variant="outline"
                                                                size="sm"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Clone
                                                            </Button>
                                                        )}
                                                    </Form>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

QuotationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Quotation',
            href: quotationsIndex(),
        },
    ],
};

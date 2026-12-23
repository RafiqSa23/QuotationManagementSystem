import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/format';
import {
    edit as quotationsEdit,
    index as quotationsIndex,
    show as quotationsShow,
} from '@/routes/quotations';

type QuotationCustomer = {
    company_name: string | null;
    pic_name: string | null;
    pic_title: string | null;
    email: string | null;
    phone: string | null;
    npwp: string | null;
    billing_address: string | null;
};

type QuotationItemRow = {
    id: number;
    product_id: number | null;
    sort_order: number;
    item_name: string;
    description: string | null;
    unit: string;
    quantity: string;
    unit_price: string;
    discount_type: string;
    discount_value: string;
    discount_amount: string;
    is_taxable: boolean;
    line_total: string;
};

type QuotationDetail = {
    uuid: string;
    quotation_number: string;
    status: string;
    status_label: string;
    quotation_date: string;
    valid_until: string;
    payment_terms: string;
    terms_and_conditions: string | null;
    customer: QuotationCustomer;
    subtotal: string;
    discount_type: string;
    discount_value: string;
    discount_amount: string;
    dpp_amount: string;
    tax_rate: string;
    tax_amount: string;
    grand_total: string;
    items: QuotationItemRow[];
};

function hasAmount(value: string): boolean {
    return Number(value) > 0;
}

export default function QuotationsShow({
    quotation,
    canUpdate,
}: {
    quotation: QuotationDetail;
    canUpdate: boolean;
}) {
    return (
        <>
            <Head title={`Quotation ${quotation.quotation_number}`} />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={quotation.quotation_number}
                        description="Detail Quotation dan snapshot item yang tersimpan."
                    />
                    <div className="flex flex-wrap gap-2">
                        {canUpdate && (
                            <Button asChild>
                                <Link href={quotationsEdit(quotation.uuid).url}>
                                    Ubah
                                </Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href={quotationsIndex()}>Kembali</Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <section className="space-y-3 rounded-lg border p-4 text-sm">
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="font-medium">Informasi dokumen</h3>
                            <Badge variant="outline">
                                {quotation.status_label}
                            </Badge>
                        </div>
                        <dl className="grid gap-2">
                            <div className="flex justify-between gap-4">
                                <dt className="text-muted-foreground">
                                    Tanggal Quotation
                                </dt>
                                <dd>{formatDate(quotation.quotation_date)}</dd>
                            </div>
                            <div className="flex justify-between gap-4">
                                <dt className="text-muted-foreground">
                                    Berlaku sampai
                                </dt>
                                <dd>{formatDate(quotation.valid_until)}</dd>
                            </div>
                            <div className="flex justify-between gap-4">
                                <dt className="text-muted-foreground">
                                    Termin pembayaran
                                </dt>
                                <dd>{quotation.payment_terms}</dd>
                            </div>
                        </dl>
                    </section>

                    <section className="space-y-3 rounded-lg border p-4 text-sm">
                        <h3 className="font-medium">Pelanggan</h3>
                        <div className="space-y-1">
                            <p className="font-medium">
                                {quotation.customer.company_name ?? '—'}
                            </p>
                            <p className="text-muted-foreground">
                                {quotation.customer.pic_name ?? '—'}
                                {quotation.customer.pic_title
                                    ? ` · ${quotation.customer.pic_title}`
                                    : ''}
                            </p>
                            {quotation.customer.billing_address && (
                                <p className="whitespace-pre-line text-muted-foreground">
                                    {quotation.customer.billing_address}
                                </p>
                            )}
                            <p className="text-muted-foreground">
                                {[
                                    quotation.customer.phone,
                                    quotation.customer.email,
                                    quotation.customer.npwp
                                        ? `NPWP ${quotation.customer.npwp}`
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(' · ') || '—'}
                            </p>
                        </div>
                    </section>
                </div>

                <section className="space-y-3">
                    <h3 className="font-medium">Item</h3>
                    {quotation.items.length === 0 ? (
                        <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                            Belum ada item pada Quotation ini.
                        </p>
                    ) : (
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead className="border-b text-left text-muted-foreground">
                                    <tr>
                                        <th className="p-3 font-medium">
                                            Item
                                        </th>
                                        <th className="p-3 font-medium">
                                            Satuan
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Qty
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Harga Satuan
                                        </th>
                                        <th className="p-3 text-right font-medium">
                                            Discount
                                        </th>
                                        <th className="p-3 font-medium">PPN</th>
                                        <th className="p-3 text-right font-medium">
                                            Line Total
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {quotation.items.map((item) => (
                                        <tr key={item.id}>
                                            <td className="p-3">
                                                <p className="font-medium">
                                                    {item.item_name}
                                                </p>
                                                {item.description && (
                                                    <p className="text-muted-foreground">
                                                        {item.description}
                                                    </p>
                                                )}
                                                {item.product_id === null && (
                                                    <p className="text-xs text-muted-foreground">
                                                        Item ad-hoc
                                                    </p>
                                                )}
                                            </td>
                                            <td className="p-3">{item.unit}</td>
                                            <td className="p-3 text-right">
                                                {item.quantity}
                                            </td>
                                            <td className="p-3 text-right">
                                                {formatMoney(item.unit_price)}
                                            </td>
                                            <td className="p-3 text-right">
                                                {hasAmount(item.discount_amount)
                                                    ? `− ${formatMoney(item.discount_amount)}`
                                                    : '—'}
                                            </td>
                                            <td className="p-3">
                                                <Badge
                                                    variant={
                                                        item.is_taxable
                                                            ? 'outline'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {item.is_taxable
                                                        ? 'PPN'
                                                        : 'Non-PPN'}
                                                </Badge>
                                            </td>
                                            <td className="p-3 text-right">
                                                {formatMoney(item.line_total)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <div className="grid gap-4 md:grid-cols-2">
                    <section className="space-y-3 rounded-lg border p-4 text-sm">
                        <h3 className="font-medium">Syarat & ketentuan</h3>
                        <p className="whitespace-pre-line text-muted-foreground">
                            {quotation.terms_and_conditions ||
                                'Tidak ada syarat & ketentuan.'}
                        </p>
                    </section>

                    <section className="space-y-2 rounded-lg border p-4 text-sm">
                        <div className="flex justify-between gap-4">
                            <span className="text-muted-foreground">
                                Subtotal
                            </span>
                            <span>{formatMoney(quotation.subtotal)}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span className="text-muted-foreground">
                                Discount
                            </span>
                            <span>
                                − {formatMoney(quotation.discount_amount)}
                            </span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span className="text-muted-foreground">DPP</span>
                            <span>{formatMoney(quotation.dpp_amount)}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span className="text-muted-foreground">
                                PPN ({quotation.tax_rate}%)
                            </span>
                            <span>{formatMoney(quotation.tax_amount)}</span>
                        </div>
                        <div className="flex justify-between gap-4 border-t pt-2 font-medium">
                            <span>Grand Total</span>
                            <span>{formatMoney(quotation.grand_total)}</span>
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}

QuotationsShow.layout = (props: { quotation: QuotationDetail }) => ({
    breadcrumbs: [
        {
            title: 'Quotation',
            href: quotationsIndex(),
        },
        {
            title: props.quotation.quotation_number,
            href: quotationsShow(props.quotation.uuid),
        },
    ],
});

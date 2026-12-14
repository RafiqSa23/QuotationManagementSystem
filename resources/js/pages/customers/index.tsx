import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as customersIndex } from '@/routes/customers';

type CustomerRow = {
    id: number;
    company_name: string;
    pic_name: string;
    phone: string | null;
    default_payment_terms: string | null;
    sales_owner: string | null;
};

export default function CustomersIndex({
    customers,
    filters,
}: {
    customers: CustomerRow[];
    filters: { q: string };
}) {
    return (
        <>
            <Head title="Pelanggan" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Pelanggan"
                    description="Daftar klien yang boleh Anda lihat."
                />

                <Form
                    action={customersIndex().url}
                    method="get"
                    options={{ preserveState: true }}
                    className="flex items-center gap-2"
                >
                    <Input
                        name="q"
                        defaultValue={filters.q}
                        placeholder="Cari nama perusahaan"
                        aria-label="Cari nama perusahaan"
                    />
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </Form>

                {customers.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Belum ada pelanggan untuk ditampilkan.
                    </p>
                ) : (
                    <div className="divide-y rounded-lg border">
                        {customers.map((customer) => (
                            <div
                                key={customer.id}
                                className="flex flex-wrap items-start justify-between gap-3 p-4"
                            >
                                <div className="min-w-0">
                                    <p className="truncate font-medium">
                                        {customer.company_name}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {customer.pic_name}
                                        {customer.phone
                                            ? ` · ${customer.phone}`
                                            : ''}
                                    </p>
                                </div>

                                <div className="text-right text-sm">
                                    <p>
                                        {customer.default_payment_terms ??
                                            'Tanpa termin'}
                                    </p>
                                    <p className="text-muted-foreground">
                                        Sales Owner:{' '}
                                        {customer.sales_owner ?? '—'}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Pelanggan',
            href: customersIndex(),
        },
    ],
};

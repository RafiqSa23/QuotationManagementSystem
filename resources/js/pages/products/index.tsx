import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as productsIndex } from '@/routes/products';

type ProductRow = {
    id: number;
    sku: string;
    name: string;
    type: string;
    unit: string;
    base_price: string;
    is_taxable: boolean;
    is_active: boolean;
    cost_price?: string;
};

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatMoney(value: string): string {
    return rupiah.format(Number(value));
}

export default function ProductsIndex({
    products,
    filters,
}: {
    products: ProductRow[];
    filters: { q: string; active: string };
}) {
    const showCostPrice = products.some(
        (product) => product.cost_price !== undefined,
    );

    return (
        <>
            <Head title="Produk & Jasa" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Produk & Jasa"
                    description="Katalog item yang bisa dipakai pada penawaran."
                />

                <Form
                    action={productsIndex().url}
                    method="get"
                    options={{ preserveState: true }}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        name="q"
                        defaultValue={filters.q}
                        placeholder="Cari SKU atau nama"
                        aria-label="Cari SKU atau nama"
                        className="max-w-sm"
                    />
                    <Select
                        name="active"
                        defaultValue={filters.active || 'all'}
                    >
                        <SelectTrigger
                            className="w-40"
                            aria-label="Status aktif"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua status</SelectItem>
                            <SelectItem value="1">Aktif</SelectItem>
                            <SelectItem value="0">Nonaktif</SelectItem>
                        </SelectContent>
                    </Select>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </Form>

                {products.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Belum ada produk untuk ditampilkan.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead className="border-b text-left text-muted-foreground">
                                <tr>
                                    <th className="p-3 font-medium">SKU</th>
                                    <th className="p-3 font-medium">Nama</th>
                                    <th className="p-3 font-medium">Tipe</th>
                                    <th className="p-3 font-medium">Satuan</th>
                                    <th className="p-3 text-right font-medium">
                                        Harga Jual
                                    </th>
                                    {showCostPrice && (
                                        <th className="p-3 text-right font-medium">
                                            HPP
                                        </th>
                                    )}
                                    <th className="p-3 font-medium">PPN</th>
                                    <th className="p-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {products.map((product) => (
                                    <tr key={product.id}>
                                        <td className="p-3 font-mono">
                                            {product.sku}
                                        </td>
                                        <td className="p-3 font-medium">
                                            {product.name}
                                        </td>
                                        <td className="p-3">
                                            {product.type === 'goods'
                                                ? 'Barang'
                                                : 'Jasa'}
                                        </td>
                                        <td className="p-3">{product.unit}</td>
                                        <td className="p-3 text-right">
                                            {formatMoney(product.base_price)}
                                        </td>
                                        {showCostPrice && (
                                            <td className="p-3 text-right text-muted-foreground">
                                                {product.cost_price !==
                                                undefined
                                                    ? formatMoney(
                                                          product.cost_price,
                                                      )
                                                    : '—'}
                                            </td>
                                        )}
                                        <td className="p-3">
                                            <Badge
                                                variant={
                                                    product.is_taxable
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {product.is_taxable
                                                    ? 'PPN'
                                                    : 'Non-PPN'}
                                            </Badge>
                                        </td>
                                        <td className="p-3">
                                            <Badge
                                                variant={
                                                    product.is_active
                                                        ? 'outline'
                                                        : 'destructive'
                                                }
                                            >
                                                {product.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </Badge>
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

ProductsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Produk',
            href: productsIndex(),
        },
    ],
};

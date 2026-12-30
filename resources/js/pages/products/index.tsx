import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
    description: string | null;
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

function ProductFields({
    product,
    errors,
    prefix,
    canViewCostPrice,
}: {
    product?: ProductRow;
    errors: Record<string, string>;
    prefix: string;
    canViewCostPrice: boolean;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-sku`}>SKU</Label>
                <Input
                    id={`${prefix}-sku`}
                    name="sku"
                    defaultValue={product?.sku}
                    required
                />
                <InputError message={errors.sku} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-name`}>Nama</Label>
                <Input
                    id={`${prefix}-name`}
                    name="name"
                    defaultValue={product?.name}
                    required
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-description`}>Deskripsi</Label>
                <textarea
                    id={`${prefix}-description`}
                    name="description"
                    defaultValue={product?.description ?? ''}
                    rows={2}
                    className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError message={errors.description} />
            </div>

            <div className="grid grid-cols-2 gap-2">
                <div className="grid gap-2">
                    <Label htmlFor={`${prefix}-type`}>Tipe</Label>
                    <Select name="type" defaultValue={product?.type ?? 'goods'}>
                        <SelectTrigger id={`${prefix}-type`}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="goods">Barang</SelectItem>
                            <SelectItem value="service">Jasa</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError message={errors.type} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor={`${prefix}-unit`}>Satuan</Label>
                    <Select name="unit" defaultValue={product?.unit}>
                        <SelectTrigger id={`${prefix}-unit`}>
                            <SelectValue placeholder="Pilih satuan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="pcs">pcs</SelectItem>
                            <SelectItem value="unit">unit</SelectItem>
                            <SelectItem value="paket">paket</SelectItem>
                            <SelectItem value="mandays">mandays</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError message={errors.unit} />
                </div>
            </div>

            <div
                className={`grid gap-2 ${canViewCostPrice ? 'grid-cols-2' : ''}`}
            >
                <div className="grid gap-2">
                    <Label htmlFor={`${prefix}-base-price`}>Harga jual</Label>
                    <Input
                        id={`${prefix}-base-price`}
                        name="base_price"
                        type="number"
                        min={0}
                        step="0.0001"
                        defaultValue={product?.base_price}
                        required
                    />
                    <InputError message={errors.base_price} />
                </div>

                {canViewCostPrice && (
                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}-cost-price`}>HPP</Label>
                        <Input
                            id={`${prefix}-cost-price`}
                            name="cost_price"
                            type="number"
                            min={0}
                            step="0.0001"
                            defaultValue={product?.cost_price}
                            required
                        />
                        <InputError message={errors.cost_price} />
                    </div>
                )}
            </div>

            <div className="flex items-center gap-6">
                <div className="flex items-center gap-2">
                    <input type="hidden" name="is_taxable" value="0" />
                    <Checkbox
                        id={`${prefix}-taxable`}
                        name="is_taxable"
                        value="1"
                        defaultChecked={product?.is_taxable ?? true}
                    />
                    <Label htmlFor={`${prefix}-taxable`}>Objek PPN</Label>
                </div>

                <div className="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0" />
                    <Checkbox
                        id={`${prefix}-active`}
                        name="is_active"
                        value="1"
                        defaultChecked={product?.is_active ?? true}
                    />
                    <Label htmlFor={`${prefix}-active`}>Aktif</Label>
                </div>
            </div>
        </>
    );
}

function CreateProductDialog({
    canViewCostPrice,
}: {
    canViewCostPrice: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>Tambah produk</Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogTitle>Tambah produk</DialogTitle>
                <DialogDescription>
                    Lengkapi data produk atau jasa baru untuk katalog.
                </DialogDescription>
                <Form
                    {...ProductController.store.form()}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <ProductFields
                                errors={errors}
                                prefix="new"
                                canViewCostPrice={canViewCostPrice}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>Simpan</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function EditProductDialog({
    product,
    canViewCostPrice,
}: {
    product: ProductRow;
    canViewCostPrice: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Ubah
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogTitle>Ubah {product.name}</DialogTitle>
                <Form
                    {...ProductController.update.form({
                        product: product.id,
                    })}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <ProductFields
                                product={product}
                                errors={errors}
                                prefix={`edit-${product.id}`}
                                canViewCostPrice={canViewCostPrice}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>Simpan</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function DeleteProductForm({ product }: { product: ProductRow }) {
    return (
        <Form {...ProductController.destroy.form({ product: product.id })}>
            {({ processing }) => (
                <Button
                    type="submit"
                    size="sm"
                    variant="destructive"
                    disabled={processing}
                    onClick={(event) => {
                        if (!window.confirm(`Hapus produk ${product.name}?`)) {
                            event.preventDefault();
                        }
                    }}
                >
                    Hapus
                </Button>
            )}
        </Form>
    );
}

export default function ProductsIndex({
    products,
    filters,
    canManageProducts,
    canViewCostPrice,
}: {
    products: ProductRow[];
    filters: { q: string; active: string };
    canManageProducts: boolean;
    canViewCostPrice: boolean;
}) {
    return (
        <>
            <Head title="Produk & Jasa" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Produk & Jasa"
                        description="Katalog item yang bisa dipakai pada penawaran."
                    />
                    {canManageProducts && (
                        <CreateProductDialog
                            canViewCostPrice={canViewCostPrice}
                        />
                    )}
                </div>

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
                    <div className="rounded-xl border border-dashed bg-card p-10 text-center text-sm text-muted-foreground">
                        Belum ada produk untuk ditampilkan.
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border bg-card shadow-sm">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="p-3 font-medium">SKU</th>
                                    <th className="p-3 font-medium">Nama</th>
                                    <th className="p-3 font-medium">Tipe</th>
                                    <th className="p-3 font-medium">Satuan</th>
                                    <th className="p-3 text-right font-medium">
                                        Harga Jual
                                    </th>
                                    {canViewCostPrice && (
                                        <th className="p-3 text-right font-medium">
                                            HPP
                                        </th>
                                    )}
                                    <th className="p-3 font-medium">PPN</th>
                                    <th className="p-3 font-medium">Status</th>
                                    {canManageProducts && (
                                        <th className="p-3 font-medium">
                                            Aksi
                                        </th>
                                    )}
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
                                        {canViewCostPrice && (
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
                                                variant="outline"
                                                className={
                                                    product.is_taxable
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                        : 'text-muted-foreground'
                                                }
                                            >
                                                {product.is_taxable
                                                    ? 'PPN'
                                                    : 'Non-PPN'}
                                            </Badge>
                                        </td>
                                        <td className="p-3">
                                            <Badge
                                                variant="outline"
                                                className={
                                                    product.is_active
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                        : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
                                                }
                                            >
                                                {product.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </Badge>
                                        </td>
                                        {canManageProducts && (
                                            <td className="p-3">
                                                <div className="flex items-center gap-2">
                                                    <EditProductDialog
                                                        product={product}
                                                        canViewCostPrice={
                                                            canViewCostPrice
                                                        }
                                                    />
                                                    <DeleteProductForm
                                                        product={product}
                                                    />
                                                </div>
                                            </td>
                                        )}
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

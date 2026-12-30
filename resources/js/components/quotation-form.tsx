import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatMoney } from '@/lib/format';

export type DiscountType = 'percentage' | 'fixed';

export type CustomerOption = {
    id: number;
    company_name: string;
    default_payment_terms: string | null;
};

export type ProductOption = {
    id: number;
    sku: string;
    name: string;
    description: string | null;
    unit: string;
    base_price: string;
    is_taxable: boolean;
};

export type QuotationItemForm = {
    product_id: string | null;
    item_name: string;
    description: string;
    unit: string;
    quantity: string;
    unit_price: string;
    discount_type: DiscountType;
    discount_value: string;
    is_taxable: boolean;
};

export type QuotationFormData = {
    customer_id: string;
    quotation_date: string;
    valid_until: string;
    payment_terms: string;
    terms_and_conditions: string;
    discount_type: DiscountType;
    discount_value: string;
    items: QuotationItemForm[];
};

const ADHOC_VALUE = 'adhoc';
const SCALE = 10000n;

function parseDecimal(value: string): bigint {
    const trimmed = value.trim();

    if (!/^\d+(\.\d*)?$/.test(trimmed)) {
        return 0n;
    }

    const [whole, fraction = ''] = trimmed.split('.');

    return (
        BigInt(whole || '0') * SCALE + BigInt((fraction + '0000').slice(0, 4))
    );
}

function bcMultiply(left: bigint, right: bigint): bigint {
    return (left * right) / SCALE;
}

function bcDivide(left: bigint, right: bigint): bigint {
    return right === 0n ? 0n : (left * SCALE) / right;
}

function discountScaled(
    base: bigint,
    type: DiscountType,
    value: bigint,
): bigint {
    return type === 'percentage'
        ? bcDivide(bcMultiply(base, value), 100n * SCALE)
        : value;
}

function roundMoney(value: bigint): bigint {
    return ((value + 5000n) / 10000n) * SCALE;
}

function formatScaled(value: bigint): string {
    return formatMoney((value / SCALE).toString());
}

function calculatePreview(data: QuotationFormData, taxRate: string) {
    const lines = data.items.map((item) => {
        const gross = bcMultiply(
            parseDecimal(item.unit_price),
            parseDecimal(item.quantity),
        );
        const discount = discountScaled(
            gross,
            item.discount_type,
            parseDecimal(item.discount_value),
        );

        return {
            lineTotal: gross - discount,
            isTaxable: item.is_taxable,
        };
    });
    const subtotal = lines.reduce((total, line) => total + line.lineTotal, 0n);
    const globalDiscount = discountScaled(
        subtotal,
        data.discount_type,
        parseDecimal(data.discount_value),
    );
    let dpp = 0n;
    let netTotal = 0n;

    for (const line of lines) {
        const share =
            subtotal === 0n
                ? 0n
                : bcDivide(
                      bcMultiply(globalDiscount, line.lineTotal),
                      subtotal,
                  );
        const net = line.lineTotal - share;

        netTotal += net;

        if (line.isTaxable) {
            dpp += net;
        }
    }

    const tax = bcDivide(bcMultiply(dpp, parseDecimal(taxRate)), 100n * SCALE);
    const grandTotal = netTotal + tax;

    return {
        subtotal: formatScaled(roundMoney(subtotal)),
        discount: formatScaled(roundMoney(globalDiscount)),
        dpp: formatScaled(roundMoney(dpp)),
        tax: formatScaled(roundMoney(tax)),
        grandTotal: formatScaled(roundMoney(grandTotal)),
    };
}

export function emptyItem(): QuotationItemForm {
    return {
        product_id: null,
        item_name: '',
        description: '',
        unit: '',
        quantity: '1',
        unit_price: '0',
        discount_type: 'fixed',
        discount_value: '0',
        is_taxable: true,
    };
}

export default function QuotationForm({
    initialData,
    customers,
    products,
    taxRate,
    actionUrl,
    method,
    title,
    description,
    submitLabel,
    cancelHref,
}: {
    initialData: QuotationFormData;
    customers: CustomerOption[];
    products: ProductOption[];
    taxRate: string;
    actionUrl: string;
    method: 'post' | 'put';
    title: string;
    description: string;
    submitLabel: string;
    cancelHref: string;
}) {
    const { data, setData, post, put, processing, errors } =
        useForm<QuotationFormData>(initialData);

    const fieldError = (key: string): string | undefined =>
        (errors as Record<string, string | undefined>)[key];

    const updateItem = (index: number, patch: Partial<QuotationItemForm>) => {
        setData((current) => ({
            ...current,
            items: current.items.map((item, itemIndex) =>
                itemIndex === index ? { ...item, ...patch } : item,
            ),
        }));
    };

    const selectProduct = (index: number, value: string) => {
        if (value === ADHOC_VALUE) {
            updateItem(index, {
                product_id: null,
                item_name: '',
                description: '',
                unit: '',
                unit_price: '0',
                is_taxable: true,
            });

            return;
        }

        const product = products.find((option) => String(option.id) === value);

        if (!product) {
            return;
        }

        updateItem(index, {
            product_id: value,
            item_name: product.name,
            description: product.description ?? '',
            unit: product.unit,
            unit_price: product.base_price,
            is_taxable: product.is_taxable,
        });
    };

    const addItem = () => {
        setData((current) => ({
            ...current,
            items: [...current.items, emptyItem()],
        }));
    };

    const removeItem = (index: number) => {
        setData((current) =>
            current.items.length <= 1
                ? current
                : {
                      ...current,
                      items: current.items.filter(
                          (_, itemIndex) => itemIndex !== index,
                      ),
                  },
        );
    };

    const moveItem = (index: number, offset: number) => {
        setData((current) => {
            const target = index + offset;

            if (target < 0 || target >= current.items.length) {
                return current;
            }

            const items = [...current.items];
            [items[index], items[target]] = [items[target], items[index]];

            return { ...current, items };
        });
    };

    const selectCustomer = (value: string) => {
        const customer = customers.find(
            (option) => String(option.id) === value,
        );

        setData((current) => ({
            ...current,
            customer_id: value,
            payment_terms: customer?.default_payment_terms ?? '',
        }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (method === 'put') {
            put(actionUrl);
        } else {
            post(actionUrl);
        }
    };

    const preview = calculatePreview(data, taxRate);

    return (
        <>
            <Head title={title} />

            <form
                onSubmit={submit}
                className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6"
            >
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={title} description={description} />
                    <Button variant="outline" asChild>
                        <Link href={cancelHref}>Kembali</Link>
                    </Button>
                </div>

                <section className="space-y-4 rounded-xl border bg-card p-4 shadow-sm md:p-5">
                    <h3 className="font-medium">Header</h3>

                    <div className="grid gap-2">
                        <Label htmlFor="customer_id">Customer</Label>
                        <Select
                            value={data.customer_id}
                            onValueChange={selectCustomer}
                        >
                            <SelectTrigger id="customer_id">
                                <SelectValue placeholder="Pilih Customer" />
                            </SelectTrigger>
                            <SelectContent>
                                {customers.map((customer) => (
                                    <SelectItem
                                        key={customer.id}
                                        value={String(customer.id)}
                                    >
                                        {customer.company_name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.customer_id} />
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="quotation_date">
                                Tanggal Quotation
                            </Label>
                            <Input
                                id="quotation_date"
                                type="date"
                                value={data.quotation_date}
                                onChange={(event) =>
                                    setData(
                                        'quotation_date',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={errors.quotation_date} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="valid_until">Berlaku sampai</Label>
                            <Input
                                id="valid_until"
                                type="date"
                                value={data.valid_until}
                                onChange={(event) =>
                                    setData('valid_until', event.target.value)
                                }
                                required
                            />
                            <InputError message={errors.valid_until} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="payment_terms">Termin pembayaran</Label>
                        <Input
                            id="payment_terms"
                            value={data.payment_terms}
                            onChange={(event) =>
                                setData('payment_terms', event.target.value)
                            }
                            placeholder="Net 30"
                            required
                        />
                        <InputError message={errors.payment_terms} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="terms_and_conditions">
                            Syarat & ketentuan
                        </Label>
                        <textarea
                            id="terms_and_conditions"
                            value={data.terms_and_conditions}
                            onChange={(event) =>
                                setData(
                                    'terms_and_conditions',
                                    event.target.value,
                                )
                            }
                            rows={3}
                            className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError message={errors.terms_and_conditions} />
                    </div>
                </section>

                <section className="space-y-4 rounded-xl border bg-card p-4 shadow-sm md:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h3 className="font-medium">Item</h3>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={addItem}
                        >
                            Tambah Item
                        </Button>
                    </div>

                    <InputError message={errors.items} />

                    {data.items.map((item, index) => {
                        const isCatalogItem = item.product_id !== null;
                        const isUnavailableProduct =
                            isCatalogItem &&
                            !products.some(
                                (product) =>
                                    String(product.id) === item.product_id,
                            );

                        return (
                            <div
                                key={index}
                                className="space-y-4 rounded-xl border bg-card p-4 shadow-sm md:p-5"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h4 className="font-medium">
                                        Item {index + 1}
                                    </h4>
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => moveItem(index, -1)}
                                            disabled={index === 0}
                                        >
                                            Naik
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => moveItem(index, 1)}
                                            disabled={
                                                index === data.items.length - 1
                                            }
                                        >
                                            Turun
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => removeItem(index)}
                                            disabled={data.items.length === 1}
                                        >
                                            Hapus
                                        </Button>
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label
                                        htmlFor={`items.${index}.product_id`}
                                    >
                                        Sumber item
                                    </Label>
                                    <Select
                                        value={item.product_id ?? ADHOC_VALUE}
                                        onValueChange={(value) =>
                                            selectProduct(index, value)
                                        }
                                    >
                                        <SelectTrigger
                                            id={`items.${index}.product_id`}
                                        >
                                            <SelectValue placeholder="Pilih produk atau item ad-hoc" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value={ADHOC_VALUE}>
                                                Item ad-hoc
                                            </SelectItem>
                                            {products.map((product) => (
                                                <SelectItem
                                                    key={product.id}
                                                    value={String(product.id)}
                                                >
                                                    {product.sku} —{' '}
                                                    {product.name}
                                                </SelectItem>
                                            ))}
                                            {isUnavailableProduct && (
                                                <SelectItem
                                                    value={item.product_id!}
                                                    disabled
                                                >
                                                    {item.item_name} — snapshot
                                                    tidak tersedia
                                                </SelectItem>
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={fieldError(
                                            `items.${index}.product_id`,
                                        )}
                                    />
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`items.${index}.item_name`}
                                        >
                                            Nama item
                                        </Label>
                                        <Input
                                            id={`items.${index}.item_name`}
                                            value={item.item_name}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    item_name:
                                                        event.target.value,
                                                })
                                            }
                                            disabled={isCatalogItem}
                                            required
                                        />
                                        <InputError
                                            message={fieldError(
                                                `items.${index}.item_name`,
                                            )}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor={`items.${index}.unit`}>
                                            Satuan
                                        </Label>
                                        <Input
                                            id={`items.${index}.unit`}
                                            value={item.unit}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    unit: event.target.value,
                                                })
                                            }
                                            placeholder="pcs, paket, mandays"
                                            disabled={isCatalogItem}
                                            required
                                        />
                                        <InputError
                                            message={fieldError(
                                                `items.${index}.unit`,
                                            )}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label
                                        htmlFor={`items.${index}.description`}
                                    >
                                        Deskripsi
                                    </Label>
                                    <textarea
                                        id={`items.${index}.description`}
                                        value={item.description}
                                        onChange={(event) =>
                                            updateItem(index, {
                                                description: event.target.value,
                                            })
                                        }
                                        rows={2}
                                        disabled={isCatalogItem}
                                        className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                                    />
                                    <InputError
                                        message={fieldError(
                                            `items.${index}.description`,
                                        )}
                                    />
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`items.${index}.quantity`}
                                        >
                                            Quantity
                                        </Label>
                                        <Input
                                            id={`items.${index}.quantity`}
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            value={item.quantity}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    quantity:
                                                        event.target.value,
                                                })
                                            }
                                            required
                                        />
                                        <InputError
                                            message={fieldError(
                                                `items.${index}.quantity`,
                                            )}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`items.${index}.unit_price`}
                                        >
                                            Harga satuan
                                        </Label>
                                        <Input
                                            id={`items.${index}.unit_price`}
                                            type="number"
                                            min="0"
                                            step="0.0001"
                                            value={item.unit_price}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    unit_price:
                                                        event.target.value,
                                                })
                                            }
                                            disabled={isCatalogItem}
                                            required
                                        />
                                        <InputError
                                            message={fieldError(
                                                `items.${index}.unit_price`,
                                            )}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`items.${index}.discount_type`}
                                        >
                                            Tipe Discount
                                        </Label>
                                        <Select
                                            value={item.discount_type}
                                            onValueChange={(value) =>
                                                updateItem(index, {
                                                    discount_type:
                                                        value as DiscountType,
                                                })
                                            }
                                        >
                                            <SelectTrigger
                                                id={`items.${index}.discount_type`}
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="percentage">
                                                    Persentase
                                                </SelectItem>
                                                <SelectItem value="fixed">
                                                    Nominal
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={fieldError(
                                                `items.${index}.discount_type`,
                                            )}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`items.${index}.discount_value`}
                                        >
                                            Nilai Discount
                                        </Label>
                                        <Input
                                            id={`items.${index}.discount_value`}
                                            type="number"
                                            min="0"
                                            step="0.0001"
                                            max={
                                                item.discount_type ===
                                                'percentage'
                                                    ? 100
                                                    : undefined
                                            }
                                            value={item.discount_value}
                                            onChange={(event) =>
                                                updateItem(index, {
                                                    discount_value:
                                                        event.target.value,
                                                })
                                            }
                                            required
                                        />
                                        <InputError
                                            message={fieldError(
                                                `items.${index}.discount_value`,
                                            )}
                                        />
                                    </div>
                                </div>

                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id={`items.${index}.is_taxable`}
                                        checked={item.is_taxable}
                                        onCheckedChange={(checked) =>
                                            updateItem(index, {
                                                is_taxable: checked === true,
                                            })
                                        }
                                        disabled={isCatalogItem}
                                    />
                                    <Label
                                        htmlFor={`items.${index}.is_taxable`}
                                    >
                                        Objek PPN
                                    </Label>
                                    <InputError
                                        message={fieldError(
                                            `items.${index}.is_taxable`,
                                        )}
                                    />
                                </div>
                            </div>
                        );
                    })}
                </section>

                <section className="space-y-4 rounded-xl border bg-card p-4 shadow-sm md:p-5">
                    <h3 className="font-medium">Discount Global</h3>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="discount_type">Tipe Discount</Label>
                            <Select
                                value={data.discount_type}
                                onValueChange={(value) =>
                                    setData(
                                        'discount_type',
                                        value as DiscountType,
                                    )
                                }
                            >
                                <SelectTrigger id="discount_type">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="percentage">
                                        Persentase
                                    </SelectItem>
                                    <SelectItem value="fixed">
                                        Nominal
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.discount_type} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="discount_value">
                                Nilai Discount
                            </Label>
                            <Input
                                id="discount_value"
                                type="number"
                                min="0"
                                step="0.0001"
                                max={
                                    data.discount_type === 'percentage'
                                        ? 100
                                        : undefined
                                }
                                value={data.discount_value}
                                onChange={(event) =>
                                    setData(
                                        'discount_value',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={errors.discount_value} />
                        </div>
                    </div>
                </section>

                <section className="space-y-2 rounded-xl border bg-card p-4 text-sm shadow-sm md:p-5">
                    <h3 className="font-medium">Ringkasan</h3>
                    <div className="flex justify-between gap-4">
                        <span className="text-muted-foreground">Subtotal</span>
                        <span>{preview.subtotal}</span>
                    </div>
                    <div className="flex justify-between gap-4">
                        <span className="text-muted-foreground">Discount</span>
                        <span>- {preview.discount}</span>
                    </div>
                    <div className="flex justify-between gap-4">
                        <span className="text-muted-foreground">DPP</span>
                        <span>{preview.dpp}</span>
                    </div>
                    <div className="flex justify-between gap-4">
                        <span className="text-muted-foreground">
                            PPN ({taxRate}%)
                        </span>
                        <span>{preview.tax}</span>
                    </div>
                    <div className="flex justify-between gap-4 border-t pt-2 font-medium">
                        <span>Grand Total</span>
                        <span>{preview.grandTotal}</span>
                    </div>
                </section>

                <div className="flex justify-end">
                    <Button disabled={processing}>{submitLabel}</Button>
                </div>
            </form>
        </>
    );
}

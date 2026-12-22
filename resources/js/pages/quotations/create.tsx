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
import {
    create as quotationsCreate,
    index as quotationsIndex,
    store as quotationsStore,
} from '@/routes/quotations';

type CustomerOption = {
    id: number;
    company_name: string;
    default_payment_terms: string | null;
};

type QuotationFormData = {
    customer_id: string;
    quotation_date: string;
    valid_until: string;
    payment_terms: string;
    terms_and_conditions: string;
    items: {
        item_name: string;
        description: string;
        unit: string;
        quantity: string;
        unit_price: string;
        is_taxable: boolean;
    }[];
};

export default function QuotationsCreate({
    customers,
    defaultTerms,
}: {
    customers: CustomerOption[];
    defaultTerms: string | null;
}) {
    const { data, setData, post, processing, errors } =
        useForm<QuotationFormData>({
            customer_id: '',
            quotation_date: '',
            valid_until: '',
            payment_terms: '',
            terms_and_conditions: defaultTerms ?? '',
            items: [
                {
                    item_name: '',
                    description: '',
                    unit: '',
                    quantity: '1',
                    unit_price: '0',
                    is_taxable: true,
                },
            ],
        });

    const item = data.items[0];
    const fieldError = (key: string): string | undefined =>
        (errors as Record<string, string | undefined>)[key];

    const updateItem = (
        field: keyof QuotationFormData['items'][number],
        value: string | boolean,
    ) => {
        setData('items', [{ ...item, [field]: value }]);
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
        post(quotationsStore.url());
    };

    return (
        <>
            <Head title="Buat Quotation" />

            <form onSubmit={submit} className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Buat Quotation"
                        description="Isi header dan satu item ad-hoc untuk menyiapkan Draft."
                    />
                    <Button variant="outline" asChild>
                        <Link href={quotationsIndex()}>Kembali</Link>
                    </Button>
                </div>

                <section className="space-y-4 rounded-lg border p-4">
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

                <section className="space-y-4 rounded-lg border p-4">
                    <h3 className="font-medium">Item ad-hoc</h3>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="item_name">Nama item</Label>
                            <Input
                                id="item_name"
                                value={item.item_name}
                                onChange={(event) =>
                                    updateItem('item_name', event.target.value)
                                }
                                required
                            />
                            <InputError
                                message={fieldError('items.0.item_name')}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="unit">Satuan</Label>
                            <Input
                                id="unit"
                                value={item.unit}
                                onChange={(event) =>
                                    updateItem('unit', event.target.value)
                                }
                                placeholder="pcs, paket, mandays"
                                required
                            />
                            <InputError message={fieldError('items.0.unit')} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">Deskripsi</Label>
                        <textarea
                            id="description"
                            value={item.description}
                            onChange={(event) =>
                                updateItem('description', event.target.value)
                            }
                            rows={2}
                            className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError
                            message={fieldError('items.0.description')}
                        />
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="quantity">Quantity</Label>
                            <Input
                                id="quantity"
                                type="number"
                                min="0.01"
                                step="0.01"
                                value={item.quantity}
                                onChange={(event) =>
                                    updateItem('quantity', event.target.value)
                                }
                                required
                            />
                            <InputError
                                message={fieldError('items.0.quantity')}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="unit_price">Harga satuan</Label>
                            <Input
                                id="unit_price"
                                type="number"
                                min="0"
                                step="0.0001"
                                value={item.unit_price}
                                onChange={(event) =>
                                    updateItem('unit_price', event.target.value)
                                }
                                required
                            />
                            <InputError
                                message={fieldError('items.0.unit_price')}
                            />
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="is_taxable"
                            checked={item.is_taxable}
                            onCheckedChange={(checked) =>
                                updateItem('is_taxable', checked === true)
                            }
                        />
                        <Label htmlFor="is_taxable">Objek PPN</Label>
                        <InputError
                            message={fieldError('items.0.is_taxable')}
                        />
                    </div>
                </section>

                <div className="flex justify-end">
                    <Button disabled={processing}>Simpan Draft</Button>
                </div>
            </form>
        </>
    );
}

QuotationsCreate.layout = {
    breadcrumbs: [
        {
            title: 'Quotation',
            href: quotationsIndex(),
        },
        {
            title: 'Buat',
            href: quotationsCreate(),
        },
    ],
};

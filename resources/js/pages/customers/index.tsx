import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import CustomerController from '@/actions/App/Http/Controllers/CustomerController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import { index as customersIndex } from '@/routes/customers';

type CustomerRow = {
    id: number;
    company_name: string;
    pic_name: string;
    pic_title: string | null;
    email: string | null;
    phone: string | null;
    npwp: string | null;
    billing_address: string;
    default_payment_terms: string | null;
    sales_owner_id: number;
    sales_owner: string | null;
};

type Owner = { id: number; name: string };

function CustomerFields({
    customer,
    owners,
    errors,
    prefix,
}: {
    customer?: CustomerRow;
    owners: Owner[] | null;
    errors: Record<string, string>;
    prefix: string;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-company`}>Nama perusahaan</Label>
                <Input
                    id={`${prefix}-company`}
                    name="company_name"
                    defaultValue={customer?.company_name}
                    required
                />
                <InputError message={errors.company_name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-pic`}>PIC</Label>
                <Input
                    id={`${prefix}-pic`}
                    name="pic_name"
                    defaultValue={customer?.pic_name}
                    required
                />
                <InputError message={errors.pic_name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-pic-title`}>Jabatan PIC</Label>
                <Input
                    id={`${prefix}-pic-title`}
                    name="pic_title"
                    defaultValue={customer?.pic_title ?? ''}
                />
                <InputError message={errors.pic_title} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-email`}>Email</Label>
                <Input
                    id={`${prefix}-email`}
                    type="email"
                    name="email"
                    defaultValue={customer?.email ?? ''}
                />
                <InputError message={errors.email} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-phone`}>Telepon / WhatsApp</Label>
                <Input
                    id={`${prefix}-phone`}
                    name="phone"
                    defaultValue={customer?.phone ?? ''}
                />
                <InputError message={errors.phone} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-npwp`}>NPWP</Label>
                <Input
                    id={`${prefix}-npwp`}
                    name="npwp"
                    defaultValue={customer?.npwp ?? ''}
                />
                <InputError message={errors.npwp} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-address`}>Alamat penagihan</Label>
                <textarea
                    id={`${prefix}-address`}
                    name="billing_address"
                    defaultValue={customer?.billing_address}
                    rows={2}
                    required
                    className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError message={errors.billing_address} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor={`${prefix}-terms`}>Termin pembayaran</Label>
                <Input
                    id={`${prefix}-terms`}
                    name="default_payment_terms"
                    placeholder="Net 30"
                    defaultValue={customer?.default_payment_terms ?? ''}
                />
                <InputError message={errors.default_payment_terms} />
            </div>

            {owners !== null &&
                (owners.length > 0 ? (
                    <div className="grid gap-2">
                        <Label htmlFor={`${prefix}-owner`}>Sales Owner</Label>
                        <Select name="sales_owner_id">
                            <SelectTrigger id={`${prefix}-owner`}>
                                <SelectValue placeholder="Pilih Sales Owner" />
                            </SelectTrigger>
                            <SelectContent>
                                {owners.map((owner) => (
                                    <SelectItem
                                        key={owner.id}
                                        value={String(owner.id)}
                                    >
                                        {owner.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.sales_owner_id} />
                    </div>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Belum ada user sales aktif untuk menjadi Sales Owner.
                    </p>
                ))}
        </>
    );
}

function CreateCustomerDialog({
    owners,
    canChooseOwner,
}: {
    owners: Owner[];
    canChooseOwner: boolean;
}) {
    const [open, setOpen] = useState(false);
    const hasNoOwner = canChooseOwner && owners.length === 0;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>Tambah pelanggan</Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogTitle>Tambah pelanggan</DialogTitle>
                <DialogDescription>
                    {canChooseOwner
                        ? 'Lengkapi data klien dan tentukan Sales Owner-nya.'
                        : 'Klien baru otomatis menjadi milik Anda.'}
                </DialogDescription>
                <Form
                    {...CustomerController.store.form()}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <CustomerFields
                                owners={canChooseOwner ? owners : null}
                                errors={errors}
                                prefix="new"
                            />
                            <DialogFooter>
                                <Button disabled={processing || hasNoOwner}>
                                    Simpan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function EditCustomerDialog({ customer }: { customer: CustomerRow }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Ubah
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogTitle>Ubah {customer.company_name}</DialogTitle>
                <Form
                    {...CustomerController.update.form({
                        customer: customer.id,
                    })}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <CustomerFields
                                customer={customer}
                                owners={null}
                                errors={errors}
                                prefix={`edit-${customer.id}`}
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

function TransferCustomerDialog({
    customer,
    owners,
}: {
    customer: CustomerRow;
    owners: Owner[];
}) {
    const [open, setOpen] = useState(false);
    const hasNoOwner = owners.length === 0;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Pindah
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>
                    Pindah kepemilikan {customer.company_name}
                </DialogTitle>
                <DialogDescription>
                    Pilih Sales Owner baru dari daftar user sales aktif.
                </DialogDescription>
                <Form
                    {...CustomerController.transfer.form({
                        customer: customer.id,
                    })}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {hasNoOwner ? (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada user sales aktif untuk menjadi
                                    Sales Owner.
                                </p>
                            ) : (
                                <div className="grid gap-2">
                                    <Label htmlFor={`transfer-${customer.id}`}>
                                        Sales Owner
                                    </Label>
                                    <Select name="sales_owner_id">
                                        <SelectTrigger
                                            id={`transfer-${customer.id}`}
                                        >
                                            <SelectValue placeholder="Pilih Sales Owner" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {owners.map((owner) => (
                                                <SelectItem
                                                    key={owner.id}
                                                    value={String(owner.id)}
                                                >
                                                    {owner.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors.sales_owner_id}
                                    />
                                </div>
                            )}
                            <DialogFooter>
                                <Button disabled={processing || hasNoOwner}>
                                    Pindahkan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function DeleteCustomerForm({ customer }: { customer: CustomerRow }) {
    return (
        <Form {...CustomerController.destroy.form({ customer: customer.id })}>
            {({ processing }) => (
                <Button
                    type="submit"
                    size="sm"
                    variant="destructive"
                    disabled={processing}
                    onClick={(event) => {
                        if (
                            !window.confirm(
                                `Hapus pelanggan ${customer.company_name}?`,
                            )
                        ) {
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

export default function CustomersIndex({
    customers,
    filters,
    canManageCustomers,
    canChooseOwner,
    canTransferCustomers,
    owners,
}: {
    customers: CustomerRow[];
    filters: { q: string };
    canManageCustomers: boolean;
    canChooseOwner: boolean;
    canTransferCustomers: boolean;
    owners: Owner[];
}) {
    return (
        <>
            <Head title="Pelanggan" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Pelanggan"
                        description="Daftar klien yang boleh Anda lihat."
                    />
                    {canManageCustomers && (
                        <CreateCustomerDialog
                            owners={owners}
                            canChooseOwner={canChooseOwner}
                        />
                    )}
                </div>

                <Form
                    action={customersIndex().url}
                    method="get"
                    options={{ preserveState: true }}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        name="q"
                        defaultValue={filters.q}
                        placeholder="Cari nama perusahaan"
                        aria-label="Cari nama perusahaan"
                        className="max-w-sm bg-card"
                    />
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </Form>

                {customers.length === 0 ? (
                    <div className="rounded-xl border border-dashed bg-card p-10 text-center text-sm text-muted-foreground">
                        Belum ada pelanggan untuk ditampilkan.
                    </div>
                ) : (
                    <div className="grid gap-3 md:grid-cols-2">
                        {customers.map((customer) => (
                            <div
                                key={customer.id}
                                className="flex flex-wrap items-start justify-between gap-3 rounded-xl border bg-card p-4 shadow-sm transition hover:border-primary/30 hover:shadow-md"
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

                                <div className="flex flex-wrap items-center gap-2 text-right text-sm">
                                    <div className="rounded-lg bg-muted/60 px-3 py-2">
                                        <p>
                                            {customer.default_payment_terms ??
                                                'Tanpa termin'}
                                        </p>
                                        <p className="text-muted-foreground">
                                            Sales Owner:{' '}
                                            {customer.sales_owner ?? '—'}
                                        </p>
                                    </div>
                                    {canManageCustomers && (
                                        <>
                                            <EditCustomerDialog
                                                customer={customer}
                                            />
                                            <DeleteCustomerForm
                                                customer={customer}
                                            />
                                        </>
                                    )}
                                    {canTransferCustomers && (
                                        <TransferCustomerDialog
                                            customer={customer}
                                            owners={owners}
                                        />
                                    )}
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

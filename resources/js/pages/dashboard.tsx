import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    FileText,
    Package,
    Send,
    Users,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index as customersIndex } from '@/routes/customers';
import { index as productsIndex } from '@/routes/products';
import {
    create as quotationsCreate,
    index as quotationsIndex,
} from '@/routes/quotations';
import { index as usersIndex } from '@/routes/users';
import type { Auth } from '@/types';

const steps = [
    { status: 'Draft', desc: 'Susun item & harga', color: 'bg-slate-400' },
    { status: 'Submitted', desc: 'Menunggu approval', color: 'bg-amber-500' },
    { status: 'Approved', desc: 'Siap dikirim', color: 'bg-emerald-500' },
    { status: 'Sent', desc: 'Terkirim ke pelanggan', color: 'bg-emerald-600' },
    { status: 'Accepted', desc: 'Disetujui pelanggan', color: 'bg-teal-600' },
];

export default function Dashboard() {
    const { auth } = usePage<{ auth: Auth }>().props;

    const cards = [
        auth.canViewQuotations && {
            title: 'Quotation',
            desc: 'Lihat, buat, dan kelola penawaran harga.',
            href: quotationsIndex(),
            icon: FileText,
            action: 'Buka Quotation',
        },
        auth.canViewCustomers && {
            title: 'Pelanggan',
            desc: 'Kelola data perusahaan dan kontak PIC.',
            href: customersIndex(),
            icon: Building2,
            action: 'Buka Pelanggan',
        },
        auth.canViewProducts && {
            title: 'Produk',
            desc: 'Atur katalog barang dan jasa beserta harga.',
            href: productsIndex(),
            icon: Package,
            action: 'Buka Produk',
        },
        auth.canManageUsers && {
            title: 'Users',
            desc: 'Kelola akun tim, role, dan akses.',
            href: usersIndex(),
            icon: Users,
            action: 'Buka Users',
        },
    ].filter(Boolean) as {
        title: string;
        desc: string;
        href: ReturnType<typeof quotationsIndex>;
        icon: typeof FileText;
        action: string;
    }[];

    return (
        <>
            <Head title="Dashboard" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <section className="relative overflow-hidden rounded-2xl border border-primary/15 bg-primary p-6 text-primary-foreground shadow-sm md:p-8">
                    <div
                        className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_85%_20%,oklch(0.72_0.14_155/0.45),transparent_50%),radial-gradient(circle_at_10%_110%,oklch(0.55_0.12_175/0.45),transparent_55%)]"
                        aria-hidden
                    />
                    <div className="relative flex flex-wrap items-end justify-between gap-6">
                        <div className="max-w-xl space-y-2">
                            <p className="text-xs font-medium tracking-widest text-primary-foreground/70 uppercase">
                                Quotation Management System
                            </p>
                            <h1 className="text-2xl font-semibold tracking-tight md:text-3xl">
                                Selamat datang, {auth.user.name}
                            </h1>
                            <p className="text-sm text-primary-foreground/80">
                                Pantau alur penawaran harga dan mulai pekerjaan
                                dari sini.
                            </p>
                        </div>
                        {auth.canViewQuotations && (
                            <Button
                                asChild
                                variant="secondary"
                                className="bg-primary-foreground text-primary hover:bg-primary-foreground/90"
                            >
                                <Link href={quotationsCreate()}>
                                    Buat Quotation
                                    <ArrowRight />
                                </Link>
                            </Button>
                        )}
                    </div>
                </section>

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => (
                        <Link
                            key={card.title}
                            href={card.href}
                            className="group rounded-xl border bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <div className="mb-4 flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <card.icon className="size-5" />
                            </div>
                            <h2 className="font-semibold tracking-tight">
                                {card.title}
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {card.desc}
                            </p>
                            <span className="mt-4 inline-flex items-center gap-1 text-sm font-medium text-primary">
                                {card.action}
                                <ArrowRight className="size-4 transition group-hover:translate-x-0.5" />
                            </span>
                        </Link>
                    ))}
                </section>

                <section className="rounded-xl border bg-card p-5 shadow-sm md:p-6">
                    <div className="mb-4 flex items-center gap-2">
                        <CheckCircle2 className="size-5 text-primary" />
                        <h2 className="font-semibold tracking-tight">
                            Alur status quotation
                        </h2>
                    </div>
                    <ol className="grid gap-3 md:grid-cols-5">
                        {steps.map((step, index) => (
                            <li
                                key={step.status}
                                className="rounded-lg border bg-muted/40 p-3"
                            >
                                <div className="mb-2 flex items-center gap-2">
                                    <span
                                        className={`size-2 rounded-full ${step.color}`}
                                    />
                                    <span className="text-xs font-medium text-muted-foreground">
                                        Tahap {index + 1}
                                    </span>
                                </div>
                                <p className="text-sm font-semibold">
                                    {step.status}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {step.desc}
                                </p>
                            </li>
                        ))}
                    </ol>
                    <p className="mt-4 flex items-center gap-2 text-xs text-muted-foreground">
                        <Send className="size-3.5" />
                        Rejected, declined, dan expired tercatat otomatis pada
                        riwayat quotation.
                    </p>
                </section>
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

import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, FileText } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

export default function Welcome() {
    const { auth, name } = usePage().props;

    const highlights = [
        'Susun quotation dari katalog produk & jasa',
        'Alur approval dan revisi yang tercatat',
        'Export PDF rapi siap dikirim ke pelanggan',
    ];

    return (
        <>
            <Head title={name} />
            <div className="relative flex min-h-svh flex-col overflow-hidden bg-background">
                <div
                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_75%_0%,oklch(0.72_0.13_155/0.16),transparent_45%),radial-gradient(circle_at_10%_100%,oklch(0.6_0.11_175/0.12),transparent_45%)]"
                    aria-hidden
                />
                <header className="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between p-6">
                    <div className="flex items-center gap-2.5 font-semibold tracking-tight">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-5" />
                        </span>
                        {name}
                    </div>
                    <Button asChild variant="outline">
                        <Link href={auth.user ? dashboard() : login()}>
                            {auth.user ? 'Dashboard' : 'Masuk'}
                            <ArrowRight />
                        </Link>
                    </Button>
                </header>

                <main className="relative z-10 mx-auto flex w-full max-w-6xl flex-1 items-center px-6 py-16">
                    <div className="grid w-full items-center gap-12 lg:grid-cols-2">
                        <div className="space-y-6">
                            <span className="inline-flex items-center gap-2 rounded-full border border-primary/20 bg-primary/5 px-3 py-1 text-xs font-medium text-primary">
                                <FileText className="size-3.5" />
                                Quotation Management System
                            </span>
                            <h1 className="text-4xl leading-tight font-semibold tracking-tight md:text-5xl">
                                Penawaran harga B2B yang rapi dan terkendali.
                            </h1>
                            <p className="max-w-lg text-base text-muted-foreground">
                                Satu tempat untuk pelanggan, katalog produk,
                                quotation, revisi, approval, dan dokumen PDF.
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Button asChild size="lg">
                                    <Link
                                        href={auth.user ? dashboard() : login()}
                                    >
                                        {auth.user
                                            ? 'Buka Dashboard'
                                            : 'Masuk ke Aplikasi'}
                                        <ArrowRight />
                                    </Link>
                                </Button>
                            </div>
                            <ul className="space-y-2 pt-2 text-sm text-muted-foreground">
                                {highlights.map((item) => (
                                    <li
                                        key={item}
                                        className="flex items-center gap-2"
                                    >
                                        <CheckCircle2 className="size-4 text-primary" />
                                        {item}
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div className="relative">
                            <div className="rounded-2xl border bg-card p-6 shadow-xl shadow-primary/5">
                                <div className="mb-4 flex items-center justify-between">
                                    <p className="font-mono text-sm font-semibold text-primary">
                                        QT/2026/12/0001
                                    </p>
                                    <span className="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        Approved
                                    </span>
                                </div>
                                <div className="space-y-3 text-sm">
                                    {[
                                        ['Implementasi ERP', 'Rp 45.000.000'],
                                        ['Pelatihan pengguna', 'Rp 7.500.000'],
                                        ['Support 12 bulan', 'Rp 18.000.000'],
                                    ].map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="flex items-center justify-between border-b pb-3 last:border-0"
                                        >
                                            <span>{label}</span>
                                            <span className="font-medium tabular-nums">
                                                {value}
                                            </span>
                                        </div>
                                    ))}
                                    <div className="flex items-center justify-between rounded-lg bg-primary/10 px-3 py-2.5 font-semibold text-primary">
                                        <span>Grand Total</span>
                                        <span className="tabular-nums">
                                            Rp 70.500.000
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>

                <footer className="relative z-10 mx-auto w-full max-w-6xl px-6 py-6 text-xs text-muted-foreground">
                    Quotation Management System
                </footer>
            </div>
        </>
    );
}

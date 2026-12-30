import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="relative grid min-h-svh flex-col items-center justify-center bg-background px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div className="relative hidden h-full flex-col justify-between overflow-hidden bg-primary p-10 text-primary-foreground lg:flex">
                <div
                    className="absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,oklch(0.68_0.14_155/0.55),transparent_55%),radial-gradient(circle_at_85%_90%,oklch(0.55_0.12_175/0.45),transparent_50%)]"
                    aria-hidden
                />
                <Link
                    href={home()}
                    className="relative z-20 flex items-center gap-3 text-lg font-semibold"
                >
                    <span className="flex size-10 items-center justify-center rounded-xl bg-primary-foreground/15 backdrop-blur">
                        <AppLogoIcon className="size-6" />
                    </span>
                    {name}
                </Link>
                <div className="relative z-20 max-w-md space-y-3">
                    <p className="text-3xl leading-tight font-semibold tracking-tight">
                        Penawaran harga yang rapi, cepat, dan terukur.
                    </p>
                    <p className="text-sm text-primary-foreground/75">
                        Kelola pelanggan, produk, quotation, revisi, dan
                        persetujuan dalam satu alur kerja.
                    </p>
                </div>
                <p className="relative z-20 text-xs text-primary-foreground/60">
                    Quotation Management System
                </p>
            </div>
            <div className="w-full lg:p-8">
                <div className="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[360px]">
                    <Link
                        href={home()}
                        className="relative z-20 flex items-center justify-center gap-2 lg:hidden"
                    >
                        <span className="flex size-10 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-6" />
                        </span>
                        <span className="font-semibold">{name}</span>
                    </Link>
                    <div className="flex flex-col items-start gap-2 text-left sm:items-center sm:text-center">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm text-balance text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}

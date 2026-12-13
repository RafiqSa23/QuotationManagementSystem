import { Form, Head, router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Auth } from '@/types';
import InputError from '@/components/input-error';
import { edit as editCompanyProfile } from '@/routes/company-profile';
import companyLogo from '@/routes/company-profile/logo';

type PageProps = {
    auth: Auth;
    profile: any;
};

export default function CompanyProfile({ _auth }: { _auth: Auth }) {
    const { profile = {} } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Company profile" />

            <h1 className="sr-only">Company profile settings</h1>

            <div className="space-y-6">
                <h2 className="mb-6 text-xl font-semibold">
                    Identitas Perusahaan
                </h2>

                <Form
                    action={editCompanyProfile()}
                    method="patch"
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nama perusahaan</Label>
                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Nama perusahaan"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="code">Kode perusahaan</Label>
                                <Input
                                    id="code"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.code}
                                    name="code"
                                    required
                                    autoComplete="code"
                                    placeholder="KREV"
                                />
                                <InputError message={errors.code} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="npwp">NPWP</Label>
                                <Input
                                    id="npwp"
                                    type="text"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.npwp || ''}
                                    name="npwp"
                                    placeholder="xx.xxx.xxx.x-xxx.xxx"
                                />
                                <InputError message={errors.npwp} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="address">Alamat</Label>
                                <Input
                                    id="address"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.address}
                                    name="address"
                                    required
                                    autoComplete="address"
                                    placeholder="Alamat lengkap"
                                />
                                <InputError message={errors.address} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">Telepon</Label>
                                <Input
                                    id="phone"
                                    type="text"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.phone}
                                    name="phone"
                                    required
                                    autoComplete="phone"
                                    placeholder="+62 812 3456 7890"
                                />
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.email}
                                    name="email"
                                    required
                                    autoComplete="email"
                                    placeholder="info@contoh.test"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="logo">Logo</Label>
                                <div className="flex items-center gap-2">
                                    {profile.logo_url ? (
                                        <>
                                            <img
                                                src={profile.logo_url}
                                                alt="Logo perusahaan"
                                                className="h-12 w-auto rounded-md"
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                className="px-2 py-1 text-sm text-red-600"
                                                onClick={() => {
                                                    if (
                                                        window.confirm(
                                                            'Hapus logo?',
                                                        )
                                                    ) {
                                                        router.delete(
                                                            companyLogo.destroy.url(),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                            >
                                                Hapus
                                            </Button>
                                        </>
                                    ) : (
                                        <span className="text-sm text-muted-foreground">
                                            Belum ada logo
                                        </span>
                                    )}
                                </div>
                                <Input
                                    id="logo"
                                    type="file"
                                    name="logo"
                                    accept="image/*"
                                    className="mt-1 block w-full"
                                />
                                <InputError message={errors.logo} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="bank_account_info">
                                    Rekening bank
                                </Label>
                                <Input
                                    id="bank_account_info"
                                    className="mt-1 block w-full"
                                    defaultValue={
                                        profile.bank_account_info || ''
                                    }
                                    name="bank_account_info"
                                    placeholder="Nama bank - No rekening - Atas nama"
                                />
                                <InputError
                                    message={errors.bank_account_info}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="default_terms">
                                    Termakhir default
                                </Label>
                                <Input
                                    id="default_terms"
                                    className="mt-1 block w-full"
                                    defaultValue={profile.default_terms || ''}
                                    name="default_terms"
                                    placeholder="Contoh: Harga berlaku sesuai tanggal penawaran."
                                />
                                <InputError message={errors.default_terms} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="default_tax_rate">
                                    Tarif PPN default (%)
                                </Label>
                                <select
                                    id="default_tax_rate"
                                    name="default_tax_rate"
                                    defaultValue={Number(
                                        profile.default_tax_rate ?? 11,
                                    )}
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                                >
                                    {[0, 1, 3, 5, 10, 11, 12, 20, 25, 50].map(
                                        (rate) => (
                                            <option key={rate} value={rate}>
                                                {rate}%
                                            </option>
                                        ),
                                    )}
                                </select>
                                <InputError message={errors.default_tax_rate} />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-company-profile-button"
                                >
                                    Simpan perubahan
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CompanyProfile.layout = {
    breadcrumbs: [
        {
            title: 'Profil perusahaan',
            href: editCompanyProfile(),
        },
    ],
};

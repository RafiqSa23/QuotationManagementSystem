import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    FileText,
    LayoutDashboard,
    Package,
    Settings,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as customersIndex } from '@/routes/customers';
import { index as productsIndex } from '@/routes/products';
import { index as quotationsIndex } from '@/routes/quotations';
import { index as usersIndex } from '@/routes/users';
import companyProfile from '@/routes/company-profile';
import type { Auth, NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutDashboard,
    },
];

const customerNavItems: NavItem[] = [
    {
        title: 'Pelanggan',
        href: customersIndex(),
        icon: Building2,
    },
];

const productNavItems: NavItem[] = [
    {
        title: 'Produk',
        href: productsIndex(),
        icon: Package,
    },
];

const quotationNavItems: NavItem[] = [
    {
        title: 'Quotation',
        href: quotationsIndex(),
        icon: FileText,
    },
];

const adminNavItems: NavItem[] = [
    {
        title: 'Users',
        href: usersIndex(),
        icon: Users,
    },
    {
        title: 'Profil Perusahaan',
        href: companyProfile.edit(),
        icon: Settings,
    },
];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;

    const navItems: NavItem[] = [
        ...mainNavItems,
        ...(auth.canViewCustomers ? customerNavItems : []),
        ...(auth.canViewProducts ? productNavItems : []),
        ...(auth.canViewQuotations ? quotationNavItems : []),
        ...(auth.canManageUsers ? adminNavItems : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}

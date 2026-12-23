import QuotationForm, {
    emptyItem,
    type CustomerOption,
    type ProductOption,
} from '@/components/quotation-form';
import {
    create as quotationsCreate,
    index as quotationsIndex,
    store as quotationsStore,
} from '@/routes/quotations';

export default function QuotationsCreate({
    customers,
    products,
    defaultTerms,
    taxRate,
}: {
    customers: CustomerOption[];
    products: ProductOption[];
    defaultTerms: string | null;
    taxRate: string;
}) {
    return (
        <QuotationForm
            initialData={{
                customer_id: '',
                quotation_date: '',
                valid_until: '',
                payment_terms: '',
                terms_and_conditions: defaultTerms ?? '',
                discount_type: 'fixed',
                discount_value: '0',
                items: [emptyItem()],
            }}
            customers={customers}
            products={products}
            taxRate={taxRate}
            actionUrl={quotationsStore.url()}
            method="post"
            title="Buat Quotation"
            description="Isi header dan rincian item untuk menyiapkan Draft."
            submitLabel="Simpan Draft"
            cancelHref={quotationsIndex().url}
        />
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

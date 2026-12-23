import QuotationForm, {
    type CustomerOption,
    type DiscountType,
    type ProductOption,
    type QuotationFormData,
} from '@/components/quotation-form';
import {
    edit as quotationsEdit,
    index as quotationsIndex,
    show as quotationsShow,
    update as quotationsUpdate,
} from '@/routes/quotations';

type QuotationEditItem = {
    product_id: number | null;
    item_name: string;
    description: string;
    unit: string;
    quantity: string;
    unit_price: string;
    discount_type: string;
    discount_value: string;
    is_taxable: boolean;
};

type QuotationEditDetail = {
    uuid: string;
    quotation_number: string;
    customer_id: number;
    quotation_date: string;
    valid_until: string;
    payment_terms: string;
    terms_and_conditions: string;
    discount_type: string;
    discount_value: string;
    items: QuotationEditItem[];
};

function toDiscountType(value: string): DiscountType {
    return value === 'percentage' ? 'percentage' : 'fixed';
}

export default function QuotationsEdit({
    quotation,
    customers,
    products,
    taxRate,
}: {
    quotation: QuotationEditDetail;
    customers: CustomerOption[];
    products: ProductOption[];
    taxRate: string;
}) {
    const initialData: QuotationFormData = {
        customer_id: String(quotation.customer_id),
        quotation_date: quotation.quotation_date,
        valid_until: quotation.valid_until,
        payment_terms: quotation.payment_terms,
        terms_and_conditions: quotation.terms_and_conditions,
        discount_type: toDiscountType(quotation.discount_type),
        discount_value: quotation.discount_value,
        items: quotation.items.map((item) => ({
            product_id:
                item.product_id === null ? null : String(item.product_id),
            item_name: item.item_name,
            description: item.description,
            unit: item.unit,
            quantity: item.quantity,
            unit_price: item.unit_price,
            discount_type: toDiscountType(item.discount_type),
            discount_value: item.discount_value,
            is_taxable: item.is_taxable,
        })),
    };

    return (
        <QuotationForm
            initialData={initialData}
            customers={customers}
            products={products}
            taxRate={taxRate}
            actionUrl={quotationsUpdate.url(quotation.uuid)}
            method="put"
            title={`Ubah ${quotation.quotation_number}`}
            description="Perbarui header dan rincian item Draft."
            submitLabel="Simpan Perubahan"
            cancelHref={quotationsShow(quotation.uuid).url}
        />
    );
}

QuotationsEdit.layout = (props: { quotation: QuotationEditDetail }) => ({
    breadcrumbs: [
        {
            title: 'Quotation',
            href: quotationsIndex(),
        },
        {
            title: props.quotation.quotation_number,
            href: quotationsShow(props.quotation.uuid),
        },
        {
            title: 'Ubah',
            href: quotationsEdit(props.quotation.uuid),
        },
    ],
});

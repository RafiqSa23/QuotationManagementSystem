const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeZone: 'Asia/Jakarta',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});

export function formatMoney(value: string): string {
    return rupiah.format(Number(value));
}

export function formatDate(value: string): string {
    return dateFormatter.format(new Date(`${value}T00:00:00+07:00`));
}

export function formatDateTime(value: string): string {
    return dateTimeFormatter.format(new Date(value));
}

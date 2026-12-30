export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    return (
        <header className={variant === 'small' ? '' : 'space-y-1'}>
            <h1
                className={
                    variant === 'small'
                        ? 'text-base font-semibold tracking-tight'
                        : 'text-2xl font-semibold tracking-tight'
                }
            >
                {title}
            </h1>
            {description && (
                <p className="text-sm text-muted-foreground">{description}</p>
            )}
        </header>
    );
}

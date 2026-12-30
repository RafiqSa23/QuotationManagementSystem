import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 32 32"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path
                d="M16 3C9.4 3 4 7.9 4 14c0 5.4 4.3 9.9 10.2 10.8V28l4.6-3.6C23.9 23.2 28 19 28 14c0-6.1-5.4-11-12-11Z"
                fill="currentColor"
            />
            <path
                d="M11 14.2l3.3 3.3 6.7-7"
                stroke="var(--primary-foreground)"
                strokeWidth="2.4"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

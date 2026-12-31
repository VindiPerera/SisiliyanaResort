import { Link } from '@inertiajs/react';
import type { AnchorHTMLAttributes, ButtonHTMLAttributes, ReactNode } from 'react';
import { cn } from '@/lib/cn';

const variants = {
    gold: 'gold',
    outline: 'border border-gold text-inherit hover:bg-gold/10',
    dark: 'bg-ink text-gold-light',
    portal: 'rounded-control! bg-ink text-gold-light',
};

const sizes = {
    md: 'min-h-12 px-7 text-sm',
    lg: 'min-h-16 px-11 text-lg',
};

type Props = {
    variant?: keyof typeof variants;
    size?: keyof typeof sizes;
    pulse?: boolean;
    children: ReactNode;
    className?: string;
};

const classes = ({ variant = 'gold', size = 'md', pulse, className }: Omit<Props, 'children'>) =>
    cn(
        'inline-flex cursor-pointer items-center justify-center gap-2 rounded-pill text-center font-extrabold disabled:cursor-not-allowed disabled:opacity-50',
        variants[variant],
        sizes[size],
        pulse && 'pulse',
        className,
    );

export function Button({ variant, size, pulse, className, children, ...rest }: Props & ButtonHTMLAttributes<HTMLButtonElement>) {
    return (
        <button type="button" {...rest} className={classes({ variant, size, pulse, className })}>
            {children}
        </button>
    );
}

/** Internal paths use Inertia; tel:, https: and # links stay plain anchors. */
export function ButtonLink({ variant, size, pulse, className, children, href, ...rest }: Props & AnchorHTMLAttributes<HTMLAnchorElement> & { href: string }) {
    const cls = classes({ variant, size, pulse, className });

    return href.startsWith('/') ? (
        <Link href={href} className={cls}>{children}</Link>
    ) : (
        <a {...rest} href={href} className={cls}>{children}</a>
    );
}

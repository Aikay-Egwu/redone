import { cn } from '@/lib/utils';

type BrandLogoProps = {
    className?: string;
    /** `inverse` flips the tile colours for dark or brand-coloured grounds. */
    tone?: 'default' | 'inverse';
    /** Accessible name; omit when the mark sits next to its own wordmark. */
    title?: string;
};

/**
 * The Modular Nodes mark: an ink squircle holding one indigo task node beside
 * the structure it joins, with a check sweeping beneath as the tail. Geometry
 * is drawn on a 32 grid (24-unit container, 6px-equivalent corners) so it
 * stays crisp from a 16px favicon to a 1024px app icon.
 */
export function BrandLogo({
    className,
    tone = 'default',
    title,
}: BrandLogoProps) {
    const inverse = tone === 'inverse';

    return (
        <svg
            viewBox="0 0 32 32"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            className={cn('size-7 shrink-0', className)}
            role={title ? 'img' : undefined}
            aria-label={title}
            aria-hidden={title ? undefined : true}
        >
            {title && <title>{title}</title>}

            {/* Organisational container */}
            <rect
                x="4"
                y="4"
                width="24"
                height="24"
                rx="6.5"
                className={
                    inverse
                        ? 'fill-white'
                        : 'fill-neutral-900 dark:fill-neutral-100'
                }
            />

            {/* Quick personal task: the single accented node */}
            <rect
                x="8.8"
                y="8.4"
                width="6.2"
                height="6.2"
                rx="1.9"
                fill="#6366F1"
            />

            {/* Project / team structure it snaps into */}
            <rect
                x="16.9"
                y="8.4"
                width="7"
                height="6.2"
                rx="1.9"
                className={
                    inverse
                        ? 'fill-[#18181B]'
                        : 'fill-white dark:fill-neutral-900'
                }
            />

            {/* Execution: the check that carries the mark outward */}
            <path
                d="M9.6 19.9L12.2 22.4L17 17.2"
                strokeWidth="2.6"
                strokeLinecap="round"
                strokeLinejoin="round"
                className={
                    inverse
                        ? 'stroke-[#18181B]'
                        : 'stroke-white dark:stroke-neutral-900'
                }
            />
        </svg>
    );
}

export default BrandLogo;

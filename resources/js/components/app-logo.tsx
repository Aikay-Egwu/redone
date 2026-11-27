import { usePage } from '@inertiajs/react';
import { BrandLogo } from '@/components/brand-logo';

export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <BrandLogo className="size-8" />
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate text-[15px] leading-tight font-semibold tracking-tight">
                    {name}
                </span>
            </div>
        </>
    );
}

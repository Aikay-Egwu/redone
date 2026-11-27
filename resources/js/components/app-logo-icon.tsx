import { BrandLogo } from '@/components/brand-logo';

/**
 * Backwards-compatible alias for the brand mark. Prefer `BrandLogo` — this
 * exists so the auth layouts and header keep their existing imports.
 */
export default function AppLogoIcon({ className }: { className?: string }) {
    return <BrandLogo className={className} />;
}

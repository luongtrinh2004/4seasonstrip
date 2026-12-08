import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/** Biểu tượng chữ "F" của 4SEASONS TRIPS (ảnh PNG nền trong suốt). */
export default function AppLogoIcon({
    className,
    alt = '',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/logo-mark.png"
            alt={alt}
            aria-hidden={alt === '' ? true : undefined}
            {...props}
            className={cn('object-contain', className)}
        />
    );
}

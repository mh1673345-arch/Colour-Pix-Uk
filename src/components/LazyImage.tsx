import { useState } from "react";
import { cn } from "../utils/cn";

type LazyImageProps = {
  src: string;
  alt: string;
  className?: string;
  priority?: boolean;
  aspect?: string;
  sizes?: string;
};

export default function LazyImage({ src, alt, className, priority = false, aspect = "aspect-[4/3]", sizes = "100vw" }: LazyImageProps) {
  const [hasError, setHasError] = useState(false);

  return (
    <div className={cn("relative overflow-hidden bg-paper-dim", aspect, className)}>
      {hasError ? (
        <div className="flex h-full w-full flex-col items-center justify-center bg-paper-dim p-4 text-center text-muted">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} className="mb-2 text-muted/60">
            <rect x="3" y="3" width="18" height="18" rx="3" />
            <circle cx="8.5" cy="8.5" r="1.5" />
            <path d="m21 15-5-5L5 21" />
          </svg>
          <span className="text-xs font-medium text-ink-soft/70 line-clamp-1">{alt}</span>
        </div>
      ) : (
        <img
          src={src}
          alt={alt}
          loading={priority ? "eager" : "lazy"}
          decoding="async"
          fetchPriority={priority ? "high" : "auto"}
          sizes={sizes}
          onError={() => setHasError(true)}
          className="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105"
        />
      )}
    </div>
  );
}

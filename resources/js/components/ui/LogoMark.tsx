import { useEffect, useState } from 'react';

/**
 * Theme-aware ApnaExim logo.
 * - full: horizontal wordmark (expanded sidebar / headers / auth)
 * - icon: transparent AE mark without background (collapsed sidebar / compact positions)
 * tone="on-dark" forces the light variant for dark/navy surfaces (sidebar).
 * tone="default" follows the current document theme (data-theme).
 */
type LogoMarkProps = {
  variant?: 'full' | 'icon';
  tone?: 'default' | 'on-dark';
  className?: string;
  alt?: string;
};

function useIsDarkTheme(): boolean {
  const [isDark, setIsDark] = useState<boolean>(() => {
    if (typeof document === 'undefined') return false;
    return document.documentElement.dataset.theme === 'dark';
  });

  useEffect(() => {
    if (typeof document === 'undefined') return;
    const el = document.documentElement;
    const sync = () => setIsDark(el.dataset.theme === 'dark');
    sync();
    const obs = new MutationObserver(sync);
    obs.observe(el, { attributes: true, attributeFilter: ['data-theme'] });
    return () => obs.disconnect();
  }, []);

  return isDark;
}

export function LogoMark({
  variant = 'full',
  tone = 'default',
  className = '',
  alt = 'ApnaExim',
}: LogoMarkProps) {
  const isDarkTheme = useIsDarkTheme();
  const useLight = tone === 'on-dark' || (tone === 'default' && isDarkTheme);

  const src = useLight
    ? variant === 'icon'
      ? '/brand/apnaexim-icon-light.png'
      : '/brand/apnaexim-wordmark-light.png'
    : variant === 'icon'
      ? '/brand/apnaexim-icon.png'
      : '/brand/apnaexim-wordmark.png';

  return (
    <img
      src={src}
      alt={alt}
      className={className}
      draggable={false}
      loading="eager"
      decoding="async"
    />
  );
}

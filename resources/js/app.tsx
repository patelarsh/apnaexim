import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { observeWebVitals } from '@/lib/webVitals';

const appName = 'ApnaExim';

if (import.meta.env.DEV) {
  observeWebVitals((metric) => {
    console.debug(`[WebVitals] ${metric.name}: ${metric.value} (${metric.rating})`);
  });
}

createInertiaApp({
  title: (title) => (title ? `${title} | ${appName}` : appName),
  resolve: (name) =>
    resolvePageComponent(
      `./pages/${name}.tsx`,
      import.meta.glob('./pages/**/*.tsx'),
    ),
  setup({ el, App, props }) {
    const root = createRoot(el);
    root.render(<App {...props} />);
  },
  // Disabled Inertia's nprogress bar because it injects an invalid ARIA role="bar" element;
  // interactive submit buttons expose explicit loading labels instead.
  progress: false,
});

export type WebVitalMetricName = 'FCP' | 'LCP' | 'CLS' | 'INP';

export interface WebVitalMetric {
  name: WebVitalMetricName;
  value: number;
  rating: 'good' | 'needs-improvement' | 'poor';
}

type WebVitalHandler = (metric: WebVitalMetric) => void;

const THRESHOLDS: Record<WebVitalMetricName, [number, number]> = {
  FCP: [1800, 3000],
  LCP: [2500, 4000],
  CLS: [0.1, 0.25],
  INP: [200, 500],
};

function rate(name: WebVitalMetricName, value: number): WebVitalMetric['rating'] {
  const [good, poor] = THRESHOLDS[name];
  if (value <= good) return 'good';
  if (value <= poor) return 'needs-improvement';
  return 'poor';
}

function emit(handler: WebVitalHandler, name: WebVitalMetricName, value: number): void {
  const rounded = name === 'CLS' ? Number(value.toFixed(4)) : Math.round(value);
  handler({ name, value: rounded, rating: rate(name, rounded) });
}

export function observeWebVitals(handler: WebVitalHandler): () => void {
  if (typeof window === 'undefined' || typeof PerformanceObserver === 'undefined') {
    return () => {};
  }

  const observers: PerformanceObserver[] = [];

  const register = (type: string, callback: PerformanceObserverCallback) => {
    try {
      const observer = new PerformanceObserver(callback);
      observer.observe({ type, buffered: true });
      observers.push(observer);
    } catch {
      // Entry type unsupported in this browser; skip silently.
    }
  };

  register('paint', (list) => {
    for (const entry of list.getEntries()) {
      if (entry.name === 'first-contentful-paint') {
        emit(handler, 'FCP', entry.startTime);
      }
    }
  });

  register('largest-contentful-paint', (list) => {
    const entries = list.getEntries();
    const last = entries[entries.length - 1];
    if (last) {
      emit(handler, 'LCP', last.startTime);
    }
  });

  let clsValue = 0;
  register('layout-shift', (list) => {
    for (const entry of list.getEntries()) {
      const shift = entry as PerformanceEntry & { value?: number; hadRecentInput?: boolean };
      if (!shift.hadRecentInput && typeof shift.value === 'number') {
        clsValue += shift.value;
      }
    }
    emit(handler, 'CLS', clsValue);
  });

  register('event', (list) => {
    let maxDuration = 0;
    for (const entry of list.getEntries()) {
      if (entry.duration > maxDuration) {
        maxDuration = entry.duration;
      }
    }
    if (maxDuration > 0) {
      emit(handler, 'INP', maxDuration);
    }
  });

  return () => {
    for (const observer of observers) {
      observer.disconnect();
    }
  };
}

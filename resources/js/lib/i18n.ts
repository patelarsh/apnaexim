import { useEffect, useState } from 'react';
import ar from '@/locales/ar/common.json';
import en from '@/locales/en/common.json';
import hi from '@/locales/hi/common.json';

export type LocaleCode = 'en' | 'hi' | 'ar';

export interface LanguageOption {
  code: LocaleCode;
  label: string;
  nativeLabel: string;
  dir: 'ltr' | 'rtl';
}

export const LANGUAGES: readonly LanguageOption[] = [
  { code: 'en', label: 'EN', nativeLabel: 'English', dir: 'ltr' },
  { code: 'hi', label: 'HI', nativeLabel: 'हिन्दी', dir: 'ltr' },
  { code: 'ar', label: 'AR', nativeLabel: 'العربية', dir: 'rtl' },
];

const STORAGE_KEY = 'apnaexim-locale';
const LOCALE_EVENT = 'apnaexim:locale-change';

type Dictionary = typeof en;

const DICTIONARIES: Record<LocaleCode, Dictionary> = { en, hi, ar };

let currentLocale: LocaleCode = 'en';

function isLocaleCode(value: string | null | undefined): value is LocaleCode {
  return value === 'en' || value === 'hi' || value === 'ar';
}

function getDirection(lang: LocaleCode): 'ltr' | 'rtl' {
  return lang === 'ar' ? 'rtl' : 'ltr';
}

function applyDocumentLocale(lang: LocaleCode): void {
  if (typeof document === 'undefined') return;
  document.documentElement.lang = lang;
  document.documentElement.dir = getDirection(lang);
}

function readStoredLocale(): LocaleCode {
  if (typeof window === 'undefined') return 'en';
  try {
    const saved = window.localStorage.getItem(STORAGE_KEY);
    if (isLocaleCode(saved)) return saved;
  } catch {
    // Storage unavailable in restricted browser context; fall back to default.
  }
  return 'en';
}

export function getLanguage(): LocaleCode {
  if (typeof window === 'undefined') return currentLocale;
  const attr = document.documentElement.lang;
  if (isLocaleCode(attr)) return attr;
  return currentLocale;
}

export function setLanguage(lang: LocaleCode): void {
  currentLocale = lang;
  if (typeof window === 'undefined') return;
  applyDocumentLocale(lang);
  try {
    window.localStorage.setItem(STORAGE_KEY, lang);
  } catch {
    // Ignore storage quota / privacy mode errors.
  }
  window.dispatchEvent(new CustomEvent<LocaleCode>(LOCALE_EVENT, { detail: lang }));
}

export function t(key: string, lang: LocaleCode = getLanguage()): string {
  const parts = key.split('.');
  let node: unknown = DICTIONARIES[lang];
  for (const part of parts) {
    if (node && typeof node === 'object' && part in node) {
      node = (node as Record<string, unknown>)[part];
    } else {
      node = undefined;
      break;
    }
  }
  if (typeof node === 'string') return node;

  // Fallback to English if missing in selected locale
  if (lang !== 'en') return t(key, 'en');
  return key;
}

export function useLanguage() {
  const [language, setLocaleState] = useState<LocaleCode>('en');

  useEffect(() => {
    const initial = readStoredLocale();
    currentLocale = initial;
    applyDocumentLocale(initial);
    setLocaleState(initial);

    const onChange = (event: Event) => {
      const next = (event as CustomEvent<LocaleCode>).detail;
      if (isLocaleCode(next)) {
        setLocaleState(next);
      }
    };

    window.addEventListener(LOCALE_EVENT, onChange);
    return () => window.removeEventListener(LOCALE_EVENT, onChange);
  }, []);

  return {
    language,
    dir: getDirection(language),
    setLanguage,
    t: (key: string) => t(key, language),
    languages: LANGUAGES,
  };
}

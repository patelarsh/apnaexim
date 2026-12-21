import type { KeyboardEvent } from 'react';

export interface ShortcutItem {
  keys: string;
  label: string;
  category: 'Navigation' | 'Quick Create' | 'Transaction Entry';
}

export const APP_SHORTCUTS: ShortcutItem[] = [
  { keys: 'Ctrl + K', label: 'Universal Search & Command Palette', category: 'Navigation' },
  { keys: '?', label: 'Show / Hide Keyboard Shortcuts', category: 'Navigation' },
  { keys: 'G then H', label: 'Go to Home Dashboard', category: 'Navigation' },
  { keys: 'G then S', label: 'Go to Sales & Commercial', category: 'Navigation' },
  { keys: 'G then D', label: 'Go to Documents', category: 'Navigation' },
  { keys: 'G then L', label: 'Go to Shipments & Logistics', category: 'Navigation' },
  { keys: 'G then P', label: 'Go to Payments & Finance', category: 'Navigation' },
  { keys: 'G then C', label: 'Go to Contacts (CRM)', category: 'Navigation' },
  { keys: 'Alt + N', label: 'Open Create New Menu', category: 'Quick Create' },
  { keys: 'Alt + I', label: 'New Direct Commercial Invoice', category: 'Quick Create' },
  { keys: 'Alt + M', label: 'Prepare Shipping Documents Pack', category: 'Quick Create' },
  { keys: 'Enter', label: 'Move to Next Field (inside editors)', category: 'Transaction Entry' },
  { keys: 'Esc', label: 'Close Modal / Cancel Overlay', category: 'Transaction Entry' },
];

export function isTypingTarget(target: EventTarget | null): boolean {
  if (!(target instanceof HTMLElement)) return false;
  const tag = target.tagName.toLowerCase();
  return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
}

/**
 * Tally-inspired Enter-to-next-field navigation inside transaction forms.
 * Preserves Shift+Enter / Enter on buttons and textareas.
 */
export function handleEnterNextField(e: KeyboardEvent<HTMLElement>): void {
  if (e.key !== 'Enter' || e.shiftKey || e.ctrlKey || e.metaKey || e.altKey) return;
  const target = e.target;
  if (!(target instanceof HTMLElement)) return;
  const tag = target.tagName.toLowerCase();
  if (tag === 'textarea' || tag === 'button' || tag === 'a') return;

  const form = target.closest('form');
  if (!form) return;

  const focusables = Array.from(
    form.querySelectorAll<HTMLElement>(
      'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button[type="submit"]:not([disabled])',
    ),
  ).filter((el) => el.offsetParent !== null);

  const idx = focusables.indexOf(target);
  if (idx >= 0 && idx < focusables.length - 1) {
    e.preventDefault();
    focusables[idx + 1]?.focus();
  }
}

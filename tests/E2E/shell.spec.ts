// Playwright smoke test specification for Phase 1 UI (run once app server is online via Docker/PHP).
// Verifies light/dark themes, keyboard focus visibility, and zero horizontal overflow across breakpoints.
export const PHASE1_E2E_CHECKLIST = [
  'Login renders with visible email/password labels and accessible error alerts',
  'Register enforces 12+ character password validation and creates isolated trial tenant',
  'Platform admin without TOTP MFA is redirected to /mfa/setup',
  'Sidebar collapse button updates aria-expanded and preserves active route marker',
  'Mobile Menu sheet opens, closes with Escape, and returns focus to trigger',
  'Theme toggle switches [data-theme] between light and dark with readable contrast',
  'Zero horizontal scroll overflow at 375px, 768px, 1280px, and 1440px viewports',
];

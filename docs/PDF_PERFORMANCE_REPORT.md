# PDF Generation Performance Report

- **Worker:** Zero-egress Headless Chromium (`pdf-worker:3000/render`), A4 paper format.
- **Font Embedding:** Local `IBM Plex Sans` (400–700), `IBM Plex Mono` (400–600), and `IBM Plex Serif` (400/600/700) `.woff2` files inlined via base64 from `public/fonts/pdf/` (zero external network fetches).
- **Measured 41-Template Suite (`scripts/verify-all-41-pdfs-and-multipage.php`):**
  - Cold first template (`quotation.pdf`): `4,645 ms` (`105,455 bytes`)
  - Warm templates (`commercial_invoice.pdf`, `packing_list.pdf`, `shipping_instructions.pdf`, etc.): `1,093 ms – 2,785 ms` (`97,964 – 111,976 bytes`)
  - 200-item multi-page stress test (`_stress-200-items.pdf`): `2,242 ms` (`627,899 bytes`)

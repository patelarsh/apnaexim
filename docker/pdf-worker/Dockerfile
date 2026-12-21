# Isolated Headless Chromium PDF worker container (zero-dependency Node 22 + CDP)
# Multi-arch note: Debian Bookworm provides chromium for both linux/amd64 and linux/arm64 (Ampere).
FROM node:22-bookworm-slim

RUN apt-get update && apt-get install -y --no-install-recommends \
    chromium \
    fonts-inter \
    fonts-noto-core \
    ca-certificates \
    && rm -rf /var/lib/apt/lists/*

ENV CHROME_BIN=/usr/bin/chromium \
    NODE_ENV=production \
    HOME=/tmp \
    TMPDIR=/tmp \
    PDF_MAX_CONCURRENT=2

RUN groupadd -r pdfworker && useradd -r -g pdfworker -m pdfworker
WORKDIR /app

COPY docker/pdf-worker/server.js /app/server.js
RUN chown pdfworker:pdfworker /app/server.js

# Worker listens on internal docker network only (no outbound egress allowed by compose network).
USER pdfworker
EXPOSE 3000
CMD ["node", "/app/server.js"]

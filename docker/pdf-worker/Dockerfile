# Isolated Headless Chromium PDF worker container (Phase 2 runtime wired; Phase 1 scaffold)
# Multi-arch note: Debian Bookworm provides chromium for both linux/amd64 and linux/arm64 (Ampere).
FROM node:22-bookworm-slim

RUN apt-get update && apt-get install -y --no-install-recommends \
    chromium \
    fonts-inter \
    fonts-noto-core \
    ca-certificates \
    && rm -rf /var/lib/apt/lists/*

ENV CHROME_BIN=/usr/bin/chromium \
    NODE_ENV=production

RUN groupadd -r pdfworker && useradd -r -g pdfworker -m pdfworker
WORKDIR /app

# Worker listens on internal docker network only (no outbound egress allowed by compose network).
# Actual HTML->PDF rendering endpoint ships in Phase 2 (Documents module).
USER pdfworker
EXPOSE 3000
CMD ["node", "-e", "const http=require('http');http.createServer((req,res)=>{res.writeHead(req.url==='/health'?200:501,{'Content-Type':'application/json'});res.end(JSON.stringify({status:req.url==='/health'?'ok':'phase2_pending'}));}).listen(3000,'0.0.0.0');"]

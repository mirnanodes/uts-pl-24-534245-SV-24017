# =============================================================================
# Stage 1: build the Vue app with Node.js
# =============================================================================
FROM node:22.24.0-alpine3.24 AS build

WORKDIR /app

# Install dependencies first so this layer is cached until package*.json change.
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .

# API base URL is configuration, injected at build time (not hard-coded).
ARG VITE_API_URL=/api
ENV VITE_API_URL=${VITE_API_URL}

RUN npm run build

# =============================================================================
# Stage 2: serve the static build with Nginx (no Node.js, no node_modules)
# =============================================================================
# Official Nginx, exact version with the latest security fixes. The slim variant
# leaves out curl, libxml2 and other packages this app never uses.
FROM nginx:1.30.7-alpine3.24-slim AS runtime

# Prepare Nginx to run without root: update OS packages, keep the pid file in /tmp,
# and give user "nginx" the only two folders it writes to. It listens on 8080.
RUN apk upgrade --no-cache \
    && sed -i -e '/^user /d' -e 's,^pid .*,pid /tmp/nginx.pid;,' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx /etc/nginx/conf.d

# Where Nginx forwards /api requests (Compose service name of the backend).
ENV API_UPSTREAM=http://backend:8000

# At startup the image renders templates with envsubst into conf.d/, so this
# template replaces the stock default.conf (no root step needed).
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template

COPY nginx/snippets /etc/nginx/snippets

COPY --from=build /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

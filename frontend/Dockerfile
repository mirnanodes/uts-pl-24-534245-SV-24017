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
# nginx-unprivileged: same Nginx, but the worker runs as user "nginx" (uid 101)
# and listens on 8080, so no root is needed at runtime.
FROM nginxinc/nginx-unprivileged:1.30.6-alpine3.24 AS runtime

# Where Nginx forwards /api requests (Compose service name of the backend).
ENV API_UPSTREAM=http://backend:8000

# At startup the image renders templates with envsubst into conf.d/, so this
# template replaces the stock default.conf (no root step needed).
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template

COPY --from=build /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

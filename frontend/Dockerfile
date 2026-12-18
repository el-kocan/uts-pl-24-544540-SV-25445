# Stage 1: Build Vue 3 production assets
FROM node:22.14.0-alpine AS builder

WORKDIR /app

COPY package.json ./
RUN npm install --no-audit --no-fund

COPY . .
RUN npm run build

# Stage 2: Serve static assets with non-root unprivileged Nginx
FROM nginxinc/nginx-unprivileged:1.27.3-alpine

# Apply Alpine OS security patches before dropping back to non-root user
USER root
RUN apk update && apk upgrade --no-cache

# Copy custom Nginx configuration and built assets owned by non-root user
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf
COPY --chown=nginx:nginx security-headers.conf /etc/nginx/security-headers.conf
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html

EXPOSE 8080

USER nginx

CMD ["nginx", "-g", "daemon off;"]

# ---- Build Stage ----
# Node 22.23.5, matching the dependency-resolution and verification runtime.
FROM node@sha256:be979e5523c76fa4d5ca4ebd3099078f220aa47ec39c48ad5b5df9314debd6eb AS builder

# Set the working directory in the container to /console
WORKDIR /console

# Create the pnpm directory and set the PNPM_HOME environment variable
RUN mkdir -p ~/.pnpm
ENV PNPM_HOME=/root/.pnpm

# Set environment
ARG ENVIRONMENT=production

# Attribution
ARG DISABLE_FLEETBASE_ATTRIBUTION=false
ENV DISABLE_FLEETBASE_ATTRIBUTION=$DISABLE_FLEETBASE_ATTRIBUTION

# Add the pnpm global bin to the PATH
ENV PATH=/root/.pnpm/bin:$PATH
# Write dist/host-modules.json in every build, development included: the API's extension installer checks
# prebuilt engines against it (REGISTRY_HOST_MODULES_PATH=http://console:4200/host-modules.json).
ENV FLEETBASE_HOST_MODULES=1

# Copy package metadata first for better dependency caching
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./

# Copy over .npmrc if applicable
COPY .npmr[c] ./

# Install global dependencies
RUN corepack enable && corepack prepare pnpm@11.0.9 --activate

# Install git
RUN apt-get update && apt-get install -y --no-install-recommends git openssh-client ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# Trust GitHub's RSA host key
RUN mkdir -p -m 0600 ~/.ssh && ssh-keyscan github.com >> ~/.ssh/known_hosts

# Install app dependencies
RUN pnpm install --frozen-lockfile

# Copy the console directory contents into the container at /console
COPY . .

# Production embeds connection settings in standalone extension frontends too.
ARG API_HOST=http://localhost:8000
ARG API_SECURE=false
ARG SOCKETCLUSTER_HOST=localhost
ARG SOCKETCLUSTER_PORT=38000
ARG SOCKETCLUSTER_SECURE=false
ENV API_HOST=${API_HOST} \
    API_SECURE=${API_SECURE} \
    SOCKETCLUSTER_HOST=${SOCKETCLUSTER_HOST} \
    SOCKETCLUSTER_PORT=${SOCKETCLUSTER_PORT} \
    SOCKETCLUSTER_SECURE=${SOCKETCLUSTER_SECURE}

# Build the application
RUN pnpm build --environment $ENVIRONMENT

# ---- Serve Stage ----
FROM nginx:alpine

# Copy the built app to our served directory
COPY --from=builder /console/dist /usr/share/nginx/html

# Expose the port nginx is bound to
EXPOSE 4200

# Use custom nginx.conf
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Start Nginx server
CMD ["nginx", "-g", "daemon off;"]

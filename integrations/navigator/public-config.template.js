window.__NAVIGATOR_CONFIG__ = {
    APP_NAME: 'Fleetbase Navigator',
    APP_IDENTIFIER: 'io.fleetbase.navigator',
    APP_LINK_PREFIX: 'flbnavigator',
    NAVIGATOR_V3: 'true',
    FLEETBASE_HOST: window.location.origin + '/api',
    FLEETBASE_KEY: '${NAVIGATOR_PLATFORM_TOKEN}',
    FLEETBASE_PLATFORM_TOKEN: '${NAVIGATOR_PLATFORM_TOKEN}',
    SOCKETCLUSTER_HOST: window.location.hostname,
    SOCKETCLUSTER_PORT: window.location.port || (window.location.protocol === 'https:' ? '443' : '80'),
    SOCKETCLUSTER_SECURE: window.location.protocol === 'https:' ? 'true' : 'false',
    SOCKETCLUSTER_PATH: '/socketcluster/'
};

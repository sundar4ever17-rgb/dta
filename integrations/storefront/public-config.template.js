window.__STOREFRONT_CONFIG__ = {
    APP_NAME: 'Asterline Essentials',
    APP_IDENTIFIER: 'io.fleetbase.storefront',
    APP_LINK_PREFIX: 'flbstorefront',
    FLEETBASE_HOST: window.location.origin + '/api',
    // The customer bridge accepts this same public store key; no organization API key.
    FLEETBASE_KEY: '${STOREFRONT_APP_KEY}',
    STOREFRONT_KEY: '${STOREFRONT_APP_KEY}',
    PAYMENT_GATEWAY: '${STOREFRONT_APP_CHECKOUT}',
    PRIORITIZE_PICKUP: '${STOREFRONT_APP_PICKUP}',
    DEFAULT_LOCALE: 'en',
    AVAILABLE_LOCALES: 'en',
    DEFAULT_COUNTRY: 'IN',
    APPLE_LOGIN_ENABLED: 'false',
    GOOGLE_LOGIN_ENABLED: 'false',
    SOCKETCLUSTER_HOST: window.location.hostname,
    SOCKETCLUSTER_PORT: window.location.port || (window.location.protocol === 'https:' ? '443' : '80'),
    SOCKETCLUSTER_SECURE: window.location.protocol === 'https:' ? 'true' : 'false',
    SOCKETCLUSTER_PATH: '/socketcluster/'
};

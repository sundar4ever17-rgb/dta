// Upgrade verification must never send traffic to the original running stack.
exports.guardOriginalServices = async context => {
    if (process.env.FLEETBASE_UPGRADE_ISOLATED !== '1') return;
    const allowedPorts = new Set(['14200', '18000', '18080', '18085', '18025', '13800']);
    await context.route(/^https?:\/\/(localhost|127\.0\.0\.1|host\.docker\.internal)(:|\/|$)/,
        route => allowedPorts.has(new URL(route.request().url()).port) ? route.continue() : route.abort('blockedbyclient'));
};

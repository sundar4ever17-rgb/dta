const upstream = require('./webpack.config.js');
const HtmlWebpackPlugin = require('html-webpack-plugin');

module.exports = (env, argv) => {
    const config = upstream(env, argv);
    for (const plugin of config.plugins) {
        if (plugin.definitions?.CONFIG) plugin.definitions.CONFIG = 'window.__STOREFRONT_CONFIG__';
    }
    config.plugins.push({
        apply(compiler) {
            compiler.hooks.compilation.tap('StorefrontRuntimeConfig', compilation => {
                HtmlWebpackPlugin.getHooks(compilation).beforeEmit.tap('StorefrontRuntimeConfig', data => {
                    data.html = data.html.replace('<head>', '<head><script src="/storefront-config.js"></script>');
                    return data;
                });
            });
        },
    });
    return config;
};

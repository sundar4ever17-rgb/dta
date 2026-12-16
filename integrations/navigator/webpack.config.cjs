// Keep the official app unchanged. Supply public connection settings at runtime
// so the same image works on localhost, a phone, or a production HTTPS origin.
const upstream = require('./webpack.config.js');
const HtmlWebpackPlugin = require('html-webpack-plugin');

module.exports = (env, argv) => {
    const config = upstream(env, argv);
    for (const plugin of config.plugins) {
        if (plugin.definitions?.__WEB_CONFIG__) {
            plugin.definitions.__WEB_CONFIG__ = 'window.__NAVIGATOR_CONFIG__';
        }
    }
    config.plugins.push({
        apply(compiler) {
            compiler.hooks.compilation.tap('NavigatorRuntimeConfig', compilation => {
                HtmlWebpackPlugin.getHooks(compilation).beforeEmit.tap('NavigatorRuntimeConfig', data => {
                    data.html = data.html.replace('<head>', '<head><script src="/navigator-config.js"></script>');
                    return data;
                });
            });
        },
    });
    return config;
};

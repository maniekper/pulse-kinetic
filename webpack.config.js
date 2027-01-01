import Encore from "@symfony/webpack-encore";

// Manually configure the runtime environment if not already configured yet by the "encore" command.
// It's useful when you use tools that rely on webpack.config.js file.
if (!Encore.isRuntimeEnvironmentConfigured()) {
    Encore.configureRuntimeEnvironment(process.env.NODE_ENV || "dev");
}

Encore
    // directory where compiled assets will be stored
    .setOutputPath("public/build/")
    // public path used by the web server to access the output path
    .setPublicPath("/build")
    // only needed for CDN's or subdirectory deploy
    //.setManifestKeyPrefix('build/')

    /*
     * ENTRY CONFIG
     *
     * Each entry will result in one JavaScript file (e.g. app.js)
     * and one CSS file (e.g. app.css) if your JavaScript imports CSS.
     */
    .addEntry("app", "./assets/app.js")
    .addEntry("workout_session_guard", "./assets/js/workout_session_guard.js")
    .addEntry("app_layout", "./assets/js/app_layout.js")
    .addEntry("generator", "./assets/js/generator.js")
    .addEntry("swap_modal", "./assets/js/_swap_modal.js")
    .addEntry("profile", "./assets/js/profile.js")
    .addEntry("admin_machine", "./assets/js/admin_machine.js")
    .addEntry("tracker", "./assets/js/tracker.js")
    .addEntry("pwa_install", "./assets/js/pwa_install.js")
    .addEntry("achievements_chart", "./assets/js/achievements_chart.js")
    .addEntry("exercises_catalog", "./assets/js/exercises_catalog.js")
    .addEntry("assisted_preview", "./assets/js/assistedPreview.js")

    // When enabled, Webpack "splits" your files into smaller pieces for greater optimization.
    .splitEntryChunks()

    // will require an extra script tag for runtime.js
    // but, you probably want this, unless you're building a single-page app
    .enableSingleRuntimeChunk()

    /*
     * FEATURE CONFIG
     *
     * Enable & configure other features below. For a full
     * list of features, see:
     * https://symfony.com/doc/current/frontend.html#adding-more-features
     */
    .cleanupOutputBeforeBuild()

    // Displays build status system notifications to the user
    // .enableBuildNotifications()

    .enableSourceMaps(!Encore.isProduction())
    // enables hashed filenames (e.g. app.abc123.css)
    .enableVersioning(Encore.isProduction())

    // Configure JS and CSS minimizers
    // .configureJsMinimizerPlugin((options, MinimizerPlugin) => {
    //     options.minify = MinimizerPlugin.esbuildMinify
    // })
    // .configureCssMinimizerPlugin((options, MinimizerPlugin) => {
    //     options.minify = MinimizerPlugin.lightningCssMinify;
    // })

    // configure Babel
    .configureBabel((config) => {
        config.presets = [
            [
                "@babel/preset-env",
                {
                    modules: false,
                },
            ],
        ];
    })

    // AKTYWACJA TAILWINDA (PostCSS)
    .enablePostCssLoader();

// enables Sass/SCSS support
// .enableSassLoader();

// uncomment if you use TypeScript
//.enableTypeScriptLoader()

// uncomment if you use React
//.enableReactPreset()

// uncomment to get integrity="..." attributes on your script & link tags
// requires WebpackEncoreBundle 1.4 or higher
//.enableIntegrityHashes(Encore.isProduction())

// uncomment if you're having problems with a jQuery plugin
//.autoProvidejQuery()

export default await Encore.getWebpackConfig();

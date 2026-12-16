/**
 * Central build configuration — paths, names, placeholder patterns.
 * Everything is derived from package.json so the bundler survives renaming
 * by assets/bin/wp-plugin-create.sh.
 */

import { readFileSync } from "node:fs";

export const pkg = JSON.parse(readFileSync("package.json", "utf8"));

export const config = {
    // Plugin identity (single source of truth: package.json).
    name: pkg.name,
    title: pkg.title,
    version: pkg.version,
    license: pkg.license,
    homepage: pkg.homepage || pkg.uri || "",
    author: pkg.contributors?.[0] || {
        name: "iworks",
        uri: "http://iworks.pl/",
    },

    // Sources (this plugin ships SASS + JS, unlike sierotki).
    sassDir: "assets/sass",
    jsSrcDir: "assets/scripts",

    // i18n.
    languagesDir: "languages",
    textdomain: pkg.name,

    /**
     * Release date for changelog entries of not-yet-dated releases: the
     * source files carry `PLUGIN_RELEASE_DATE`, which is baked to the
     * build day only when the ZIPs are generated.
     */
    releaseDate: new Date().toISOString().slice(0, 10),

    // Release.
    releaseDir: "release",
    buildTimestamp: Date.now(),
    buildTime: new Date().toISOString(),
    buildYear: new Date().getFullYear(),

    // wp-cli.phar (downloaded by `postinstall`).
    wpCli: "wp-cli.phar",
};

/**
 * Grunt-parity replacement patterns, applied to the release copies only.
 *
 * @param {string} flavor "wporg" or "github" (unused today, kept for symmetry).
 * @return {Array<{match: RegExp, replace: string}>}
 */
export function replacePatterns() {
    const {
        name,
        title,
        tagline,
        description,
        requires = {},
        tested = {},
    } = pkg;
    return [
        { match: /AUTHOR_NAME/g, replace: config.author.name || "" },
        { match: /AUTHOR_URI/g, replace: config.author.uri || "" },
        { match: /BUILDTIMESTAMP/g, replace: String(config.buildTimestamp) },
        { match: /BUILDTIME/g, replace: config.buildTime },
        { match: /IWORKS_RATE_TEXTDOMAIN/g, replace: name },
        { match: /IWORKS_OPTIONS_TEXTDOMAIN/g, replace: name },
        { match: /PLUGIN_DESCRIPTION/g, replace: description || "" },
        { match: /PLUGIN_NAME/g, replace: name },
        { match: /PLUGIN_REQUIRES_PHP/g, replace: requires.PHP || "" },
        {
            match: /PLUGIN_REQUIRES_WORDPRESS/g,
            replace: requires.WordPress || "",
        },
        { match: /PLUGIN_TESTED_WORDPRESS/g, replace: tested.WordPress || "" },
        { match: /PLUGIN_TAGLINE/g, replace: tagline || "" },
        { match: /PLUGIN_TILL_YEAR/g, replace: String(config.buildYear) },
        {
            match: /PLUGIN_RELEASE_DATE/g,
            replace: config.releaseDate,
        },
        { match: /PLUGIN_TITLE/g, replace: title || "" },
        // `\b` anchors keep e.g. `IWORKS_ORPHANS_PLUGIN_URL` intact —
        // `_` is a word character, so `\bPLUGIN_URI\b` cannot match inside it.
        { match: /\bPLUGIN_URI\b/g, replace: config.homepage },
        { match: /\bPLUGIN_VERSION\b/g, replace: config.version },
        { match: /^Version: .*$/m, replace: `Version: ${config.version}` },
    ];
}

/**
 * Extensions never text-processed during the release replacement.
 */
export const BINARY_EXTENSIONS = new Set([
    "png",
    "jpg",
    "jpeg",
    "gif",
    "svg",
    "webp",
    "avif",
    "ico",
    "woff",
    "woff2",
    "ttf",
    "eot",
    "otf",
    "mo",
    "map",
    "zip",
    "phar",
]);

/**
 * Ordered copy rules for the release ZIPs (grunt-parity, first match wins).
 *
 * @param {string} flavor "wporg" or "github".
 * @return {Array<{glob: string, include: boolean}>}
 */
export function copyRules(flavor) {
    const base = [
        // Build tooling and repo meta never ship.
        { glob: "**/.git/**", include: false },
        { glob: "**/.git", include: false },
        { glob: ".gitignore", include: false },
        { glob: "**/.gitignore", include: false },
        { glob: ".gitmodules", include: false },
        { glob: ".github/**", include: false },
        { glob: ".editorconfig", include: false },
        { glob: "**/.editorconfig", include: false },
        { glob: ".env*", include: false },
        { glob: ".opencode/**", include: false },
        { glob: ".playwright-mcp/**", include: false },
        { glob: ".agents/**", include: false },
        { glob: "skills-lock.json", include: false },
        { glob: "AGENTS.md", include: false },
        { glob: "**/AGENTS.md", include: false },
        { glob: "CHANGELOG.md", include: false },
        { glob: "**/CHANGELOG.md", include: false },
        { glob: "bundler/**", include: false },
        { glob: "build.ts", include: false },
        { glob: "**/Gruntfile.js", include: false },
        { glob: "bun.lock", include: false },
        { glob: "bun.lockb", include: false },
        { glob: "wp-cli.phar", include: false },
        { glob: "vendor/**", include: false },
        { glob: "composer.json", include: false },
        { glob: "composer.lock", include: false },
        { glob: "**/node_modules/**", include: false },
        { glob: "**/package.json", include: false },
        { glob: "package-lock.json", include: false },
        { glob: "postcss.config.js", include: false },
        { glob: "webpack.config.js", include: false },
        { glob: "release/**", include: false },
        { glob: ".sass-cache/**", include: false },
        { glob: "plugin-check.log", include: false },
        { glob: "**/*.log", include: false },
        { glob: "**/*.scss", include: false },
        { glob: "snippets/**", include: false },
        // etc/options.php is required at runtime by the main plugin file;
        // only the dev SQL fixture must stay out of the release.
        { glob: "etc/*.sql", include: false },
        { glob: "**/tests/**", include: false },
        { glob: "LICENSE", include: false },
        { glob: "**/LICENSE", include: false },
        { glob: "**/*.map", include: false },
        { glob: "**/README.md", include: false },
        { glob: "README.md", include: false },
        { glob: "contributing.md", include: false },
        { glob: "**/bitbucket-pipelines.yml", include: false },
        { glob: "**/css/less/**", include: false },
        { glob: "**/css/sass/**", include: false },
        { glob: "**/css/src/**", include: false },
        { glob: "**/img/src/**", include: false },
        { glob: "**/js/src/**", include: false },
        { glob: "stylelint.config.js", include: false },
        { glob: "phpcs.xml.dist", include: false },
    ];
    const flavorRules =
        flavor === "github"
            ? [
                  // github (self-updater) flavor: no readme.txt (the
                  // WordPress.org readme would be misleading there)
                  // and no *.mo files.
                  { glob: "readme.txt", include: false },
                  { glob: "**/*.mo", include: false },
                  { glob: "**/index.php", include: true },
              ]
            : // wporg: no asset sources, no github self-updater, and no
              // local .po/.mo files (translations come from
              // translate.wordpress.org; only the .pot template ships).
              [
                  { glob: "assets/sass/**", include: false },
                  { glob: "assets/scripts/admin/src/**", include: false },
                  { glob: "assets/blocks/**/*.scss", include: false },
                  {
                      glob: "**/class-interactive-polish-map-github.php",
                      include: false,
                  },
                  { glob: "**/*.po", include: false },
                  { glob: "**/*.mo", include: false },
              ];
    // The catch-all include must come LAST (first match wins, like grunt).
    return [...base, ...flavorRules, { glob: "**/*", include: true }];
}

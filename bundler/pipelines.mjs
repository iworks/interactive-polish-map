/**
 * Asset pipelines — SASS compilation, CSS concat/minify, JS minify.
 * (dev-sierotki ships no CSS/JS of its own; this plugin does.)
 */

import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";
import { log } from "./consoleHelpers.mjs";
import { config } from "./config.mjs";
import {
    cleanGlob,
    compileSass,
    concatFiles,
    minifyCss,
    minifyJs,
} from "./tools.mjs";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");

/**
 * Banner for built JS assets (grunt uglify/concat parity).
 */
export function assetBanner() {
    return (
        `/*! ${config.title} - v${config.version}\n` +
        ` * ${config.homepage}\n` +
        ` * Copyright (c) ${config.buildYear}; Licensed ${config.license}\n` +
        ` */\n`
    );
}

/**
 * Remove built files (grunt clean parity — built assets only, sources stay).
 */
export async function cleanCompiled() {
    await cleanGlob("assets/styles/frontend.min.css");
    await cleanGlob("assets/styles/admin.min.css");
    await cleanGlob("assets/blocks/map/editor.min.css");
    await cleanGlob("assets/scripts/*.min.js");
    log("clean — built assets removed", "i");
}

/**
 * Compile SASS sources to CSS (grunt sass task parity).
 */
export async function compileSassSources() {
    compileSass(
        join(root, "assets/blocks/map/editor.scss"),
        join(root, "assets/blocks/map/editor.css"),
    );
    compileSass(
        join(root, "assets/sass/frontend/map.scss"),
        join(root, "assets/styles/frontend/map.css"),
    );
    log("sass — sources compiled", "s");
}

/**
 * Concat per-area CSS into the aggregated stylesheets
 * (grunt concat_css task parity).
 */
export async function concatCss() {
    const areas = [
        { dir: "assets/styles/admin", out: "assets/styles/admin.css" },
        { dir: "assets/styles/frontend", out: "assets/styles/frontend.css" },
    ];
    for (const { dir, out } of areas) {
        const glob = new Bun.Glob("*.css");
        const files = [];
        for await (const file of glob.scan({
            cwd: join(root, dir),
            onlyFiles: true,
        })) {
            files.push(join(root, dir, file));
        }
        files.sort();
        await concatFiles(files, join(root, out));
    }
}

/**
 * Minify all built CSS (grunt cssmin task parity).
 */
export async function minifyCssFiles() {
    for (const file of [
        "assets/styles/frontend.css",
        "assets/styles/admin.css",
        "assets/blocks/map/editor.css",
    ]) {
        await minifyCss(
            join(root, file),
            join(root, file.replace(/\.css$/, ".min.css")),
        );
    }
}

/**
 * Minify JS assets, skipping already-minified files
 * (grunt uglify task parity, banner included).
 */
export async function minifyJsFiles() {
    const glob = new Bun.Glob("*.js");
    const banner = assetBanner();
    const files = [];
    for await (const file of glob.scan({
        cwd: join(root, "assets/scripts"),
        onlyFiles: true,
    })) {
        if (file.endsWith(".min.js")) {
            continue;
        }
        files.push(file);
    }
    for (const file of files) {
        await minifyJs(
            join(root, "assets/scripts", file),
            join(root, "assets/scripts", file.replace(/\.js$/, ".min.js")),
            banner,
        );
    }
}

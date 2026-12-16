/**
 * Release packaging — staging copy, placeholder replacement, index.php
 * guards, ZIP. Two flavors: wporg (plugin directory) and github
 * (self-updater ZIP).
 */

import { basename, dirname, extname, join, relative, resolve } from "node:path";
import { fileURLToPath } from "node:url";
import {
    createWriteStream,
    existsSync,
    mkdirSync,
    cpSync,
    readdirSync,
    readFileSync,
    rmSync,
    writeFileSync,
} from "node:fs";
import archiver from "archiver";
import { log } from "./consoleHelpers.mjs";
import {
    config,
    replacePatterns,
    copyRules,
    BINARY_EXTENSIONS,
} from "./config.mjs";
import { writeFileAtomic } from "./tools.mjs";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");

const GUARD = "<?php\n// Silence is golden.\n";

/**
 * Walk a directory, pruning heavyweight excluded dirs (.git, node_modules,
 * .sass-cache) for speed; returns relative paths.
 *
 * @param {string} dir Absolute directory.
 * @param {string} base Base for relative paths.
 * @return {string[]} Relative file paths.
 */
const PRUNE = new Set([".git", "node_modules", ".sass-cache", "release"]);
function walk(dir, base = dir) {
    const out = [];
    if (!existsSync(dir)) {
        return out;
    }
    for (const entry of readdirSync(dir, { withFileTypes: true })) {
        if (entry.isDirectory() && PRUNE.has(entry.name)) {
            continue;
        }
        const full = join(dir, entry.name);
        if (entry.isDirectory()) {
            out.push(...walk(full, base));
        } else {
            out.push(relative(base, full));
        }
    }
    return out;
}

/**
 * Apply the ordered copy rules to a relative path (first match wins, like grunt).
 *
 * @param {string} rel Relative file path (no leading ./).
 * @param {Array}  rules Ordered rules from copyRules().
 * @return {boolean} True when the file should be copied.
 */
function included(rel, rules) {
    for (const rule of rules) {
        const glob = new Bun.Glob(rule.glob);
        if (glob.match(rel)) {
            return rule.include;
        }
    }
    return false;
}

/**
 * Apply the placeholder replacement patterns to a text file.
 *
 * @param {string} file Destination file path.
 */
function replacePlaceholders(file) {
    const ext = extname(file).slice(1).toLowerCase();
    if (BINARY_EXTENSIONS.has(ext)) {
        return;
    }
    const patterns = replacePatterns();
    let content = readFileSync(file, "utf8");
    for (const { match, replace } of patterns) {
        content = content.replace(match, replace);
    }
    writeFileAtomic(file, content);
}

/**
 * Ensure every directory in the staged release has an index.php guard.
 *
 * @param {string} dir Staging directory.
 */
function indexGuard(dir) {
    let n = 0;
    const listDirs = (current) => {
        const out = [current];
        for (const entry of readdirSync(current, { withFileTypes: true })) {
            if (entry.isDirectory()) {
                out.push(...listDirs(join(current, entry.name)));
            }
        }
        return out;
    };
    for (const d of listDirs(dir)) {
        const guardFile = join(d, "index.php");
        if (!existsSync(guardFile)) {
            writeFileSync(guardFile, GUARD);
            n++;
        }
    }
    log(`indexGuard — ${n} files`, "i");
}

/**
 * Build one release flavor.
 *
 * @param {string} flavor "wporg" or "github".
 */
export async function makeZip(flavor) {
    const versionDir = join(root, config.releaseDir, flavor, config.version);
    const stagingDir = join(versionDir, config.name);
    // wp.org downloads convention: <slug>.<version>.zip — dot separator is
    // deliberate (slugs are [a-z0-9-], so the split is unambiguous).
    const zipPath = join(
        root,
        config.releaseDir,
        flavor,
        `${config.name}.${config.version}.zip`,
    );

    // Clean previous build (grunt clean parity).
    rmSync(versionDir, { recursive: true, force: true });
    rmSync(zipPath, { force: true });

    // Copy files passing the ordered rules.
    const rules = copyRules(flavor);
    const files = walk(root).filter((rel) => included(rel, rules));
    if (!existsSync(join(root, `${config.name}.php`))) {
        log("makeZip — main plugin file not found, ZIP may be incomplete", "w");
    }
    mkdirSync(stagingDir, { recursive: true });
    for (const rel of files) {
        const dest = join(stagingDir, rel);
        mkdirSync(dirname(dest), { recursive: true });
        cpSync(join(root, rel), dest);
        replacePlaceholders(dest);
    }
    log(`makeZip — ${files.length} files staged for ${flavor}`, "i");

    // index.php guards in every staged directory (WP standard hardening).
    indexGuard(stagingDir);

    // Zip (level 9), wrapper folder {name}/ inside.
    await new Promise((resolveZip, rejectZip) => {
        const output = createWriteStream(zipPath);
        const archive = archiver("zip", { zlib: { level: 9 } });
        output.on("close", resolveZip);
        output.on("error", rejectZip);
        // Tolerate ENOENT warnings, reject anything else (skill: unhandled
        // warnings crash the process).
        archive.on("warning", (error) => {
            if (error?.code !== "ENOENT") {
                rejectZip(error);
            }
        });
        archive.on("error", rejectZip);
        archive.pipe(output);
        archive.directory(`${versionDir}/`, false);
        archive.finalize();
    });
    log(`makeZip — ${flavor} ZIP ready: ${relative(root, zipPath)}`, "s");
}

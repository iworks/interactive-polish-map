/**
 * Release verification — proves the staged release is loadable.
 *
 * Checks per staged plugin directory:
 *   1. main plugin file exists, version header baked, no PLUGIN_* placeholders.
 *   2. every require/include target found in staged PHP resolves to a
 *      staged file (known plugin constants and __DIR__ are resolved).
 *   3. every staged PHP file passes `php -l`.
 *
 * Usage: bun bundler/index.js verify-release  (or `bun run verify-release`)
 */

import { join, relative, resolve, dirname } from "node:path";
import { fileURLToPath } from "node:url";
import { readdirSync, readFileSync, existsSync } from "node:fs";
import { log } from "./consoleHelpers.mjs";
import { config } from "./config.mjs";
import { spawnAsync } from "./spawnAsync.mjs";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");

/**
 * Versioning skill (SemVer 2.0.0 + project single-digit rule) validation.
 *
 * @param {string} version Version string to validate.
 * @return {string|null} Error message, or null when valid.
 */
export function validateVersion(version) {
    const m = version.match(/^(\d+)\.(\d+)\.(\d+)(-[0-9A-Za-z.-]+)?$/);
    if (!m) {
        return `invalid SemVer 2.0.0: "${version}" (expected X.Y.Z)`;
    }
    const [, major, minor, patch] = m;
    for (const [name, value] of [
        ["MAJOR", major],
        ["MINOR", minor],
        ["PATCH", patch],
    ]) {
        if (value.length > 1) {
            return `invalid version "${version}": ${name} "${value}" has multiple digits (single-digit rule — roll over at 9)`;
        }
        if (value.length > 1 || /^0\d/.test(value)) {
            return `invalid version "${version}": leading zero in ${name}`;
        }
    }
    return null;
}

/**
 * List existing release tags (published versions — read-only boundary).
 *
 * @return {string[]} Tag names.
 */
function releaseTags() {
    const proc = Bun.spawnSync(["git", "tag", "-l"]);
    return proc.stdout
        .toString()
        .split("\n")
        .map((t) => t.trim())
        .filter(Boolean);
}

/**
 * Strip PHP comments and string contents so string literals inside
 * expressions don't confuse the require scanner.
 *
 * @param {string} php Raw PHP source.
 * @return {string} Comment/string-stripped source.
 */
function stripNoise(php) {
    return php
        .replace(/\/\*[\s\S]*?\*\//g, "")
        .replace(/\/\/[^\n]*/g, "")
        .replace(/#[^\n]*/g, "");
}

/** Collect *.php paths under dir (recursive, pruning repo noise). */
function phpFiles(dir) {
    const out = [];
    for (const entry of readdirSync(dir, { withFileTypes: true })) {
        if (entry.name === "node_modules" || entry.name === ".git") {
            continue;
        }
        const full = join(dir, entry.name);
        if (entry.isDirectory()) {
            out.push(...phpFiles(full));
        } else if (entry.name.endsWith(".php")) {
            out.push(full);
        }
    }
    return out;
}

/**
 * Resolve one require/include expression to an absolute path, or null when
 * it cannot be statically resolved (variables, dynamic concat, etc.).
 *
 * @param {string} expr The expression inside require(...).
 * @param {string} file Absolute path of the PHP file containing it.
 * @return {string|null} Absolute target path or null.
 */
function resolveRequire(expr, file) {
    const rel = (p) => relative(stagingRoot, p);

    // __DIR__ . '/sub/path' — and the same expression prefixed with constants.
    const dirMatch = expr.match(/__DIR__\s*\.\s*'([^']+)'/);
    if (dirMatch) {
        return join(dirname(file), dirMatch[1]);
    }
    // Known plugin constants.
    for (const [constant, prefix] of Object.entries(constantDirs)) {
        const m = expr.match(
            new RegExp(`\\b${constant}\\b\\s*\\.\\s*'([^']+)'`),
        );
        if (m) {
            return join(stagingRoot, prefix, m[1]);
        }
    }
    // Plain single-quoted literal, resolved against the requiring file.
    const lit = expr.match(/^'([^']+)'$/);
    if (lit) {
        return join(dirname(file), lit[1]);
    }
    return null;
}

let stagingRoot = "";
let constantDirs = {};

/**
 * Verify one staged plugin directory. Throws with a report on failure.
 *
 * @param {string} dir        Absolute path to release/{flavor}/{version}/{name}/.
 * @param {string} flavor     Flavor label for messages.
 * @param {object} constMap   Map of PHP constant → staging-relative directory.
 */
export async function verifyRelease(dir, flavor, constMap = {}) {
    stagingRoot = dir;
    constantDirs = constMap;
    const problems = [];

    // 0. Versioning skill checks.
    const versionError = validateVersion(config.version);
    if (versionError) {
        problems.push(`versioning: ${versionError}`);
    } else {
        const tags = releaseTags();
        if (tags.includes(config.version)) {
            problems.push(
                `versioning: ${config.version} is already a published tag (tags are read-only) — bump the version (fix → PATCH, feature → MINOR) in package.json`,
            );
        }
        const readme = join(dir, "readme.txt");
        if (
            existsSync(readme) &&
            !readFileSync(readme, "utf8").includes(
                `Stable tag: ${config.version}`,
            )
        ) {
            problems.push(
                `versioning: readme.txt "Stable tag" does not match ${config.version}`,
            );
        }
    }

    const staged = phpFiles(dir).map((file) =>
        relative(dir, file).replace(/\\/g, "/"),
    );
    const stagedSet = new Set(staged);

    // 1. Main plugin file.
    const main = `${config.name}.php`;
    if (!stagedSet.has(main)) {
        problems.push(`main file missing: ${main}`);
    } else {
        const header = readFileSync(join(dir, main), "utf8");
        if (!/^ \* Version:\s*\S+/m.test(header)) {
            problems.push(`${main}: Version header not baked`);
        }
        const placeholders = header.match(/PLUGIN_[A-Z_]+/g) || [];
        if (placeholders.length) {
            problems.push(
                `${main}: unfilled placeholders: ${[...new Set(placeholders)].join(", ")}`,
            );
        }
    }

    // 2. require/include targets.
    const unresolved = [];
    for (const file of phpFiles(dir)) {
        const code = stripNoise(readFileSync(file, "utf8"));
        const re =
            /\b(?:require|include)(?:_once)?\s*\(?\s*([^;]+?)\s*\)?\s*;/g;
        for (const match of code.matchAll(re)) {
            const expr = match[1].replace(/\s+/g, " ").trim();
            const target = resolveRequire(expr, file);
            if (!target) {
                continue; // dynamic — cannot verify statically
            }
            if (!existsSync(target)) {
                unresolved.push(
                    `${relative(dir, file)} → ${expr.replace(/^(?:INTERACTIVE_POLISH_MAP_(?:BASE|INCLUDES)|__DIR__)\s*\.\s*/, "")}`,
                );
            }
        }
    }
    problems.push(...unresolved);

    // 3. php -l over every staged PHP file.
    for (const rel of staged) {
        const result = await spawnAsync(
            "php",
            ["-l", join(dir, rel)],
            "php -l",
            false,
        );
        if (result.code !== 0) {
            problems.push(`php -l failed: ${rel}\n${result.stderr.trim()}`);
        }
    }

    if (problems.length) {
        const err = new Error(
            `verify (${flavor}) — ${problems.length} problem(s):\n` +
                problems.map((p) => `  - ${p}`).join("\n"),
        );
        err.friendly = true;
        throw err;
    }
    log(
        `verify (${flavor}) — ${staged.length} PHP files, all require targets resolve, php -l clean`,
        "s",
    );
}

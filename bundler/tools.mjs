/**
 * In-process tool calls — prettier, sass and esbuild APIs.
 * All dist/source writes are atomic (temp + rename); tool failures are
 * rethrown as friendly one-line errors.
 */

import { dirname, join, relative, resolve } from "node:path";
import {
	mkdirSync,
	renameSync,
	writeFileSync,
	existsSync,
	rmSync,
} from "node:fs";
import { fileURLToPath } from "node:url";
import * as prettier from "prettier";
import * as sass from "sass";
import * as esbuild from "esbuild";
import { log } from "./consoleHelpers.mjs";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");

/**
 * Atomic write: temp file + rename.
 *
 * @param {string} file    Destination path.
 * @param {string} content Text content.
 */
export function writeFileAtomic(file, content) {
	mkdirSync(dirname(file), { recursive: true });
	const tmp = `${file}.tmp`;
	writeFileSync(tmp, content);
	renameSync(tmp, file);
}

/**
 * Friendly error: tool — file\nmessage (no stack trace noise).
 *
 * @param {string} tool Tool name.
 * @param {string} file File being processed.
 * @param {*}      error Thrown error.
 */
function friendly(tool, file, error) {
	const message =
		error && error.formatted
			? error.formatted
			: error?.message || String(error);
	const err = new Error(
		`${tool} — ${relative(root, file) || file}\n${message}`,
	);
	err.friendly = true;
	throw err;
}

/**
 * Prettier — format a single file in place.
 *
 * @param {string} file File path.
 */
export async function prettierFile(file) {
	try {
		const source = await Bun.file(file).text();
		const formatted = await prettier.format(source, { filepath: file });
		if (formatted !== source) {
			writeFileAtomic(file, formatted);
			log(`prettier — ${relative(root, file)}`, "i");
		}
	} catch (error) {
		friendly("prettier", file, error);
	}
}

/**
 * Prettier — format every JS source file (glob pattern, relative to root).
 *
 * @param {string[]} patterns Glob patterns.
 */
export async function prettierSources(patterns) {
	for (const pattern of patterns) {
		const glob = new Bun.Glob(pattern);
		for await (const file of glob.scan({ cwd: root, onlyFiles: true })) {
			await prettierFile(join(root, file));
		}
	}
}

export async function cleanGlob(pattern) {
	const glob = new Bun.Glob(pattern);
	for await (const file of glob.scan({ cwd: root, onlyFiles: true })) {
		rmSync(join(root, file));
	}
}

/**
 * Sass — compile a .scss file to CSS (expanded, grunt-parity output).
 *
 * @param {string} file    Source .scss path (absolute).
 * @param {string} outFile Destination .css path (absolute).
 */
export function compileSass(file, outFile) {
	try {
		const result = sass.compile(file, { style: "expanded" });
		writeFileAtomic(outFile, result.css);
		log(`sass — ${relative(root, outFile)}`, "i");
	} catch (error) {
		friendly("sass", file, error);
	}
}

/**
 * esbuild — minify a CSS file in place (writes a .min.css sibling).
 *
 * @param {string} file    Source .css path (absolute).
 * @param {string} outFile Destination .min.css path (absolute).
 * @param {string} banner  Optional banner prepended to the output.
 */
export async function minifyCss(file, outFile, banner = "") {
	try {
		const result = await esbuild.build({
			entryPoints: [file],
			minify: true,
			write: false,
			logLevel: "silent",
			banner: banner ? { js: banner } : undefined,
		});
		writeFileAtomic(outFile, result.outputFiles[0].text);
		log(`cssmin — ${relative(root, outFile)}`, "i");
	} catch (error) {
		friendly("cssmin", file, error);
	}
}

/**
 * esbuild — minify a JS file (writes a .min.js sibling).
 *
 * @param {string} file    Source .js path (absolute).
 * @param {string} outFile Destination .min.js path (absolute).
 * @param {string} banner  Optional banner prepended to the output.
 */
export async function minifyJs(file, outFile, banner = "") {
	try {
		const result = await esbuild.build({
			entryPoints: [file],
			minify: true,
			write: false,
			logLevel: "silent",
			banner: banner ? { js: banner } : undefined,
		});
		writeFileAtomic(outFile, result.outputFiles[0].text);
		log(`uglify — ${relative(root, outFile)}`, "i");
	} catch (error) {
		friendly("uglify", file, error);
	}
}

/**
 * Concatenate files with an optional banner (grunt-contrib-concat parity).
 *
 * @param {string[]} files   Source paths (absolute).
 * @param {string}   outFile Destination path (absolute).
 * @param {string}   banner  Optional banner prepended to the output.
 */
export async function concatFiles(files, outFile, banner = "") {
	const parts = [];
	if (banner) {
		parts.push(banner);
	}
	for (const file of files) {
		parts.push(await Bun.file(file).text());
	}
	writeFileAtomic(outFile, parts.join("\n"));
	log(`concat — ${relative(root, outFile)}`, "i");
}

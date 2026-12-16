/**
 * Bundler entry point — replaces the old Grunt pipeline.
 *
 * Modes:
 *   dev (default) — watcher, prettier on JS/SASS source change (no ZIP, no i18n)
 *   build         — both flavors: build:github + build:wporg
 *   build:wporg   — production build → release/wporg/{name}.zip
 *   build:github  — production build + .mo → release/github/{name}.zip
 *   verify-release — re-verify existing staged releases (versioning, requires, php -l)
 *   make-pot      — translations only (.pot + .po update)
 *   update-libs   — update the vendored iWorks libraries (git submodules)
 *
 * Unlike dev-sierotki, this plugin ships SASS + JS, so the asset pipelines
 * (sass → concat → minify) run inside each production build.
 */

import { dirname, join, resolve } from "node:path";
import { existsSync, watch } from "node:fs";
import { fileURLToPath } from "node:url";
import { executionTime, log } from "./consoleHelpers.mjs";
import { ProgressBar } from "./progressBar.mjs";
import { spawnAsync } from "./spawnAsync.mjs";
import { config } from "./config.mjs";
import {
	cleanCompiled,
	compileSassSources,
	concatCss,
	minifyCssFiles,
	minifyJsFiles,
} from "./pipelines.mjs";
import { prettierFile } from "./tools.mjs";
import { makeZip } from "./makeZip.mjs";
import { makePot } from "./makePot.mjs";
import { pluginCheck } from "./pluginCheck.mjs";
import { verifyRelease } from "./verifyRelease.mjs";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");

/**
 * Friendly error printer — one-liners, no stack traces.
 *
 * @param {*} error Thrown error.
 */
function printError(error) {
	const message = error?.friendly
		? error.message
		: error?.stack || String(error);
	log(message, "e");
}

/**
 * Production build for one flavor.
 *
 * @param {string} flavor "wporg" or "github".
 */
async function build(flavor) {
	const start = Date.now();
	try {
		const steps = 7;
		const bar = new ProgressBar(steps);
		bar.tick("clean");
		await cleanCompiled();
		bar.tick("assets");
		await compileSassSources();
		await concatCss();
		await minifyCssFiles();
		await minifyJsFiles();
		bar.tick("i18n");
		await makePot(flavor === "github");
		bar.tick("zip");
		await makeZip(flavor);
		bar.tick("verify");
		await verifyRelease(
			join(config.releaseDir, flavor, config.version, config.name),
			flavor,
			{
				INTERACTIVE_POLISH_MAP_BASE: ".",
				INTERACTIVE_POLISH_MAP_INCLUDES: "includes",
			},
		);
		bar.tick("done");
		log(
			`BUILD OK (${flavor}) in ${((Date.now() - start) / 1000).toFixed(2)}s`,
			"s",
		);
	} catch (error) {
		log("BUILD FAILED", "e");
		printError(error);
		process.exit(1);
	}
}

/**
 * Dev watcher — prettier on JS/SASS source change, recompile SASS on
 * .scss change, no ZIP, no i18n.
 */
function dev() {
	const exitAfterMs = Bun.env.DEV_EXIT_AFTER_MS || "";
	if (exitAfterMs) {
		setTimeout(() => {
			log(
				`dev — exiting after ${exitAfterMs} ms (DEV_EXIT_AFTER_MS)`,
				"i",
			);
			process.exit(0);
		}, Number(exitAfterMs));
	}
	log(
		"dev — watching for changes (no auto browser reload, refresh manually)",
		"i",
	);

	let timer = null;
	const queue = new Set();

	const processQueue = async () => {
		timer = null;
		const changed = [...queue];
		queue.clear();
		const js = changed.filter(
			(f) => f.startsWith("assets/scripts/") && f.endsWith(".js"),
		);
		const scss = changed.filter((f) => f.endsWith(".scss"));
		try {
			for (const file of js) {
				await prettierFile(join(root, file));
			}
			if (scss.length) {
				await compileSassSources();
			}
			if (js.length || scss.length) {
				log(`dev — processed (${changed.length} changed)`, "s");
			}
		} catch (error) {
			printError(error);
		}
	};

	watch(root, { recursive: true }, (event, filename) => {
		if (!filename) {
			return;
		}
		const rel = filename.replace(/\\/g, "/");
		if (rel.startsWith("release/")) {
			return;
		}
		const relevant =
			(rel.startsWith("assets/scripts/") && rel.endsWith(".js")) ||
			rel.endsWith(".scss");
		if (!relevant) {
			return;
		}
		queue.add(rel);
		if (!timer) {
			timer = setTimeout(processQueue, 200);
		}
	});
}

/**
 * Update the vendored iWorks libraries (git submodules) — parity with the
 * ~/bin/update-iworks-libriares.sh script: git pull inside each submodule.
 */
async function updateLibraries() {
	const submodules = [
		{ path: "includes/iworks/options", label: "iWorks Options" },
		{ path: "includes/iworks/rate", label: "iWorks Rate" },
	];
	let failed = false;
	for (const { path, label } of submodules) {
		if (!existsSync(join(root, path))) {
			log(`update-libs — ${path} not found, skipped`, "w");
			continue;
		}
		log(`update-libs — updating ${label} (${path})`, "i");
		const result = await spawnAsync(
			"git",
			["-C", path, "pull"],
			label,
			false,
		);
		if (result.stdout.trim()) {
			console.log(result.stdout.trim());
		}
		if (result.stderr.trim()) {
			console.log(result.stderr.trim());
		}
		if (result.code !== 0) {
			failed = true;
		}
	}
	if (failed) {
		log("update-libs — one or more submodules failed to update", "e");
		process.exit(1);
	}
	log("update-libs — all iWorks libraries updated", "s");
}

// ─── Mode dispatch ────────────────────────────────────────────────────────────

const mode = process.argv[2] || "dev";

const modes = {
	dev: () => dev(),
	build: async () => {
		await build("github");
		await build("wporg");
	},
	"build:wporg": () => build("wporg"),
	"build:github": () => build("github"),
	"make-pot": () => executionTime("make-pot", () => makePot(false)),
	"update-libs": () => updateLibraries(),
	"verify-release": async () => {
		for (const flavor of ["github", "wporg"]) {
			await verifyRelease(
				join(config.releaseDir, flavor, config.version, config.name),
				flavor,
				{
					INTERACTIVE_POLISH_MAP_BASE: ".",
					INTERACTIVE_POLISH_MAP_INCLUDES: "includes",
				},
			);
		}
	},
	"plugin-check": async () => {
		await pluginCheck(config.name, config.version);
	},
};

if (!modes[mode]) {
	log(
		`Unknown mode "${mode}". Available: ${Object.keys(modes).join(", ")}`,
		"e",
	);
	process.exit(1);
}

try {
	await modes[mode]();
} catch (error) {
	printError(error);
	process.exit(1);
}

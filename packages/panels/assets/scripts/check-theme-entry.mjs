/**
 * Compiles the promised source entry, support's src/styles/index.css, the way an application's own
 * Tailwind does from a Composer install of panels, and checks the result:
 *   - a theme importing the entry carries exactly the `sy-` classes of support's precompiled
 *     dist/styles/index.css;
 *   - an application Tailwind entry importing support's tailwind-bridge.css compiles its colour
 *     utilities onto the `--sy-` palettes and its `dark:` variant onto the `.dark` class.
 *
 * usage: node scripts/check-theme-entry.mjs <path to a Tailwind CLI>
 *
 * The install is simulated in a temporary directory: vendor/sylament/<pkg> for panels and every
 * Sylament package it requires, holding what a dist archive of the package would hold (the files git
 * tracks or would commit, minus every path the package's .gitattributes export-ignores) and no
 * node_modules, so a file the entry needs but the archive leaves out fails the compile.
 */

import { execFileSync, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const cli = process.argv[2];

if (cli === undefined) {
    console.error('usage: node scripts/check-theme-entry.mjs <path to a Tailwind CLI>');
    process.exit(2);
}

const here = path.dirname(fileURLToPath(import.meta.url));
const packagesDir = path.resolve(here, '../../..');
const repoRoot = path.dirname(packagesDir);

/** panels and the Sylament packages it requires, transitively, read from their composer.json. */
function requiredPackages(name, found = new Set()) {
    found.add(name);
    const manifest = JSON.parse(fs.readFileSync(path.join(packagesDir, name, 'composer.json'), 'utf8'));

    for (const dependency of Object.keys(manifest.require ?? {})) {
        const sibling = dependency.match(/^sylament\/(.+)$/)?.[1];

        if (sibling !== undefined && !found.has(sibling)) {
            requiredPackages(sibling, found);
        }
    }

    return found;
}

function git(args, input) {
    return execFileSync('git', args, { cwd: repoRoot, input, maxBuffer: 64 * 1024 * 1024 }).toString();
}

/** The repository-relative files a dist archive of the package would carry. */
function archivedFiles(name) {
    const files = git(['ls-files', '-z', '--cached', '--others', '--exclude-standard', '--', `packages/${name}`])
        .split('\0')
        .filter((file) => file !== '' && fs.existsSync(path.join(repoRoot, file)));

    const candidates = new Set();

    for (const file of files) {
        for (let prefix = file; prefix !== `packages/${name}`; prefix = path.posix.dirname(prefix)) {
            candidates.add(prefix);
        }
    }

    const ignored = new Set();
    const answers = git(['check-attr', '-z', '--stdin', 'export-ignore'], [...candidates].join('\0') + '\0').split('\0');

    for (let i = 0; i + 2 < answers.length; i += 3) {
        if (answers[i + 2] === 'set') {
            ignored.add(answers[i]);
        }
    }

    return files.filter((file) => {
        for (let prefix = file; prefix !== `packages/${name}`; prefix = path.posix.dirname(prefix)) {
            if (ignored.has(prefix)) {
                return false;
            }
        }

        return true;
    });
}

// A bare command is looked up on PATH; only an argument with a separator names a file.
const command = cli.includes(path.sep) ? path.resolve(cli) : cli;

function compile(appDir, input, output) {
    const result = spawnSync(command, ['-i', input, '-o', output, '--minify'], {
        cwd: appDir,
        encoding: 'utf8',
        env: { ...process.env, NO_COLOR: '1' },
    });

    if (result.error) {
        throw new Error(`${cli} could not run on ${input}: ${result.error.message}`);
    }

    if (result.status !== 0) {
        throw new Error(`${cli} failed on ${input} (exit ${result.status ?? result.signal}):\n${result.stderr}`);
    }

    return fs.readFileSync(path.join(appDir, output), 'utf8');
}

/** Every class a selector names whose own part, after any variant prefixes, is `sy` or starts `sy-`. */
function syClasses(css) {
    const classes = new Set();

    for (const match of css.matchAll(/\.((?:\\.|[A-Za-z0-9_-])+)/g)) {
        const name = match[1].replace(/\\(.)/g, '$1');

        if (/(?:^|:)sy(?:-|$)/.test(name)) {
            classes.add(name);
        }
    }

    return classes;
}

const appDir = fs.mkdtempSync(path.join(os.tmpdir(), 'sylament-theme-'));
const failures = [];

try {
    const packages = [...requiredPackages('panels')].sort();

    for (const name of packages) {
        for (const file of archivedFiles(name)) {
            const target = path.join(appDir, 'vendor/sylament', path.posix.relative('packages', file));
            fs.mkdirSync(path.dirname(target), { recursive: true });
            fs.copyFileSync(path.join(repoRoot, file), target);
        }
    }

    fs.mkdirSync(path.join(appDir, 'assets/styles'), { recursive: true });
    fs.writeFileSync(
        path.join(appDir, 'assets/styles/admin-theme.css'),
        "@import '../../vendor/sylament/support/assets/src/styles/index.css';\n",
    );
    fs.writeFileSync(
        path.join(appDir, 'assets/styles/app.css'),
        [
            "@import 'tailwindcss' source(none);",
            "@import '../../vendor/sylament/support/assets/src/styles/tailwind-bridge.css';",
            '@source inline("bg-primary-600 dark:bg-gray-900");',
            '',
        ].join('\n'),
    );

    const theme = syClasses(compile(appDir, 'assets/styles/admin-theme.css', 'out/admin-theme.css'));
    const dist = syClasses(fs.readFileSync(path.join(packagesDir, 'support/assets/dist/styles/index.css'), 'utf8'));
    const onlyTheme = [...theme].filter((name) => !dist.has(name));
    const onlyDist = [...dist].filter((name) => !theme.has(name));

    console.log(`packages: ${packages.join(', ')}`);
    console.log(`sy- classes: theme ${theme.size}, dist ${dist.size}`);

    if (onlyTheme.length + onlyDist.length > 0) {
        failures.push(`the sy- class sets differ: only in the theme [${onlyTheme.join(' ')}], only in the dist [${onlyDist.join(' ')}]`);
    }

    const host = compile(appDir, 'assets/styles/app.css', 'out/app.css');
    const primary = host.match(/\.bg-primary-600\{[^}]*\}/)?.[0];
    const dark = host.match(/\.dark\\:bg-gray-900[^{]*\{[^}]*\}/)?.[0];

    console.log(`host bg-primary-600: ${primary ?? '(missing)'}`);
    console.log(`host dark:bg-gray-900: ${dark ?? '(missing)'}`);

    if (primary === undefined || !primary.includes('var(--sy-primary-600)')) {
        failures.push('the host entry does not compile bg-primary-600 onto var(--sy-primary-600)');
    }

    if (dark === undefined || !dark.includes(':where(.dark,.dark *)') || !dark.includes('var(--sy-gray-900)') || host.includes('prefers-color-scheme')) {
        failures.push("the host entry's dark: variant does not follow the .dark class");
    }
} catch (error) {
    failures.push(error.message);
} finally {
    fs.rmSync(appDir, { recursive: true, force: true });
}

if (failures.length > 0) {
    failures.forEach((failure) => console.error(`FAIL: ${failure}`));
    process.exit(1);
}

console.log('OK');

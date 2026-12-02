import { cpSync, existsSync, mkdirSync, rmSync } from "node:fs";
import { basename, dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const site = join(dirname(fileURLToPath(import.meta.url)), "..");
const build = join(site, "..", "..", "..", "var", "docs", "build");

if (!existsSync(join(build, "head.json"))) {
  console.error(`${build} is missing or incomplete: run \`composer docs:compile\` first.`);
  process.exit(1);
}

const content = join(site, "src", "content", "docs", "docs");
rmSync(content, { recursive: true, force: true });
mkdirSync(content, { recursive: true });
cpSync(join(build, "content", "docs"), content, { recursive: true });
for (const stale of ["assets", "sylament", "docs-frames", "docs", "llms.txt"]) {
  rmSync(join(site, "public", stale), { recursive: true, force: true });
}

cpSync(join(build, "public"), join(site, "public"), { recursive: true });

const assetMapper = join(site, "..", "public", "assets");
if (!existsSync(join(assetMapper, "manifest.json"))) {
  console.error(`${assetMapper} is missing or incomplete: run \`composer docs:compile\` first.`);
  process.exit(1);
}
cpSync(assetMapper, join(site, "public", "assets"), { recursive: true });

const brand = join(site, "..", "..", "..", "brand");
cpSync(join(brand, "favicon", "favicon.svg"), join(site, "public", "favicon.svg"));

const brandAssets = join(site, "src", "assets", "brand");
rmSync(brandAssets, { recursive: true, force: true });
mkdirSync(brandAssets, { recursive: true });
for (const file of [
  "mascot/sylli-coming-soon.png",
  "svg/sylament-wordmark-black.svg",
  "svg/sylament-wordmark-white.svg",
  "svg/sylament-wordmark-currentcolor.svg",
]) {
  cpSync(join(brand, file), join(brandAssets, basename(file)));
}

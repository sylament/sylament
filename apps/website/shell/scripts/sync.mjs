import { cpSync, existsSync, mkdirSync, rmSync } from "node:fs";
import { dirname, join } from "node:path";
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
cpSync(join(site, "..", "..", "..", "brand", "favicon", "favicon.svg"), join(site, "public", "favicon.svg"));

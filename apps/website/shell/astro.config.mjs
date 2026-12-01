import { readdirSync, readFileSync } from "node:fs";
import starlight from "@astrojs/starlight";
import { defineConfig } from "astro/config";

const head = JSON.parse(readFileSync(new URL("../../../var/docs/build/head.json", import.meta.url), "utf8"));

const folders = readdirSync(new URL("./src/content/docs/docs/", import.meta.url), {
  withFileTypes: true,
})
  .filter((entry) => entry.isDirectory())
  .map((entry) => entry.name)
  .sort();

export default defineConfig({
  site: "https://sylament.com",
  integrations: [
    starlight({
      title: "Sylament",
      head,
      customCss: ["./src/styles/docs.css"],
      sidebar: folders.map((folder) => ({
        label: folder,
        items: [{ autogenerate: { directory: `docs/${folder}` } }],
      })),
    }),
  ],
});

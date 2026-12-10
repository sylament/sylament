import { readFileSync } from "node:fs";
import starlight from "@astrojs/starlight";
import { defineConfig } from "astro/config";

const head = JSON.parse(readFileSync(new URL("../../../var/docs/build/head.json", import.meta.url), "utf8"));

const sidebar = JSON.parse(readFileSync(new URL("../../../var/docs/build/sidebar.json", import.meta.url), "utf8"));

// Expressive Code reads a block's file name from a first-line `//`, `#`, `<!-- -->` or `/* */` comment,
// never from Twig's `{# … #}`, so this gives a Twig block the same tab.
const twigFileName = {
  name: "Twig file name",
  hooks: {
    preprocessCode: ({ codeBlock }) => {
      if (codeBlock.language !== "twig" || codeBlock.props.title !== undefined) {
        return;
      }

      const fileName = codeBlock.getLine(0)?.text.match(/^\s*\{#\s*([\w./-]+\.twig)\s*#\}\s*$/)?.[1];

      if (fileName === undefined) {
        return;
      }

      codeBlock.props.title = fileName;
      codeBlock.deleteLine(0);

      if (codeBlock.getLine(0)?.text.trim() === "") {
        codeBlock.deleteLine(0);
      }
    },
  },
};

export default defineConfig({
  site: "https://sylament.com",
  integrations: [
    starlight({
      title: "Sylament",
      logo: {
        light: "./src/assets/brand/sylament-wordmark-black.svg",
        dark: "./src/assets/brand/sylament-wordmark-white.svg",
        replacesTitle: true,
      },
      social: [{ icon: "github", label: "GitHub", href: "https://github.com/sylament/sylament" }],
      head,
      customCss: ["./src/styles/tokens.css", "./src/styles/docs.css"],
      components: { PageTitle: "./src/components/PageTitle.astro" },
      expressiveCode: {
        plugins: [twigFileName],
        styleOverrides: {
          borderColor: "var(--site-outline)",
          borderRadius: "calc(var(--site-radius-2xl) - var(--site-outline-width))",
          borderWidth: "var(--site-outline-width)",
          codeLineHeight: "1.5rem",
          codePaddingBlock: "1rem",
        },
        // Starlight sets the frame's shadow per theme, which a style override above cannot reach, and
        // marks a titled block's tab with a top line that would stack under the frame's outline.
        customizeTheme: (theme) => {
          theme.styleOverrides.frames = {
            ...theme.styleOverrides.frames,
            frameBoxShadowCssValue: "var(--site-pop-6)",
            editorActiveTabIndicatorTopColor: "transparent",
          };
          return theme;
        },
      },
      sidebar,
    }),
  ],
});

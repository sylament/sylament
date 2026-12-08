import { readFileSync } from "node:fs";
import starlight from "@astrojs/starlight";
import { defineConfig } from "astro/config";

const head = JSON.parse(readFileSync(new URL("../../../var/docs/build/head.json", import.meta.url), "utf8"));

const sidebar = JSON.parse(readFileSync(new URL("../../../var/docs/build/sidebar.json", import.meta.url), "utf8"));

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
        styleOverrides: {
          borderColor: "var(--site-outline)",
          borderRadius: "calc(var(--site-radius-2xl) - var(--site-outline-width))",
          borderWidth: "var(--site-outline-width)",
          codeLineHeight: "1.5rem",
          codePaddingBlock: "1rem",
        },
        // Starlight sets the frame's shadow per theme, which a style override above cannot reach.
        customizeTheme: (theme) => {
          theme.styleOverrides.frames = {
            ...theme.styleOverrides.frames,
            frameBoxShadowCssValue: "var(--site-pop-6)",
          };
          return theme;
        },
      },
      sidebar,
    }),
  ],
});

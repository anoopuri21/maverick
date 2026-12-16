# Vendored libraries

| File | Source | Version | License |
|---|---|---|---|
| `three.module.js`, `three.core.js` | npm package `three` (`node_modules/three/build/`) | 0.187.0 (pinned in `package.json` devDependencies) | MIT — SPDX headers preserved in each file |

**Used by:** the Bachelor landing page only (`/bachelor-degrees-uae-gcc`), loaded via
dynamic `import()` from `public/assets/js/bachelor-landing-scene.js` after capability
gates pass. Nothing else on the site references these files.

**To update:** bump the pinned `three` version in `package.json`, run `npm install`,
then re-copy `three.module.js` and `three.core.js` from `node_modules/three/build/`
(both files are required — the module re-exports from the core file).

Three.js is not bundled by Vite for this page; the page keeps its standalone
`cached_asset()` delivery (see `docs/bachelor-redesign/source-audit.md` §4.1).

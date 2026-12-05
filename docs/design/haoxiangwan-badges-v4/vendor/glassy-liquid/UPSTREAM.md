# glassy-liquid

Vendored from https://github.com/9und30/glassy-liquid

- Version: 0.1.0
- Commit: 2361eb1f03979703db988180028ccc6d5fc23fe5
- License: MIT, see LICENSE and NOTICE.
- Vue bindings and their runtime source are included.
- React and Svelte bindings are omitted.

The application imports src/vue/index.ts directly. Vite compiles the TypeScript source; no runtime CDN or shared node_modules changes are needed. Update the source and this revision together. Preserve the upstream license and notices.

Browser behavior: Chromium uses live SVG backdrop refraction. Safari and Firefox fall back to frost unless a GlassScene is configured. This integration does not yet provide a scene for those browsers.

Local patches in src/components/selector.ts:
- Tab bar lens: reduce lift, label magnification, refraction and dispersion to avoid exaggerated lens distortion.
- Select from the pointer's release position, including grab offset, instead of the spring's delayed visual position. Pointer cancellation still restores the current selection.

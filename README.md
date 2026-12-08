# WPGH Blocks

Gutenberg blocks for showing GitHub activity on a WordPress site: a customizable contribution graph, streak stats, repo and profile cards, a repositories grid, language breakdown, latest release and an activity feed.

All blocks render on the server (`render.php`) with cached GitHub API responses. The editor preview uses the same render, so it always matches the front end. Color, typography and shadow controls come from WordPress block supports. Border, radius, margin and padding come from the plugin's own Box panel (`src/shared/box.js`, rendered by `wpgh_box_style()`), because classic themes hide the core spacing and border controls. Layouts respond to their container's width (CSS container queries), so blocks work in sidebars.

## Development

Requires Node 20+ and Docker.

```sh
npm install
npm start            # watch and rebuild into build/
npx wp-env start     # WordPress at http://localhost:8888 (admin / password)
```

Add a GitHub token under **Settings → WPGH Blocks** on the local site (a fine-grained token with no extra permissions is enough).

Checks:

```sh
npm run lint:js
npm run lint:css
npm run build
npx wp-env run cli wp eval-file wp-content/plugins/$(basename "$PWD")/tests/smoke-render.php
```

The smoke test renders every block against canned GitHub responses (no token or network needed) and writes `tests/output/smoke.html`.

## Layout

```
wpgh-blocks.php              plugin bootstrap, block registration
includes/
  class-wpgh-github-client.php   GraphQL/REST client, caching, stale fallback
  class-wpgh-settings.php        Settings → WPGH Blocks
  helpers.php                    shared render helpers (timeframes, repo card, icons)
  palettes.json                  contribution graph color schemes (PHP + JS)
src/<block>/                 block.json, edit.js, render.php, style.scss
src/shared/                  editor preview, shared controls and styles
tests/smoke-render.php       offline render test
```

## Releasing

1. Bump the version in `wpgh-blocks.php` (header and `WPGH_BLOCKS_VERSION`), `package.json`, and `Stable tag` in `readme.txt`, and add a changelog entry.
2. Publish a GitHub release tagged with the version (e.g. `1.0.1`).
3. `.github/workflows/deploy.yml` builds the plugin and pushes it to WordPress.org SVN. It needs the `SVN_USERNAME` and `SVN_PASSWORD` repository secrets.

Directory assets (banner, icon, screenshots) go in `.wordpress-org/`.

## License

GPL-2.0-or-later

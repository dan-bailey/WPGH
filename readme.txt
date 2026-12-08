=== WPGH Blocks ===
Contributors: fontosaurus
Tags: github, blocks, contributions, portfolio, developer
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your GitHub activity with blocks: a customizable contribution graph, streak stats, repo and profile cards, languages, releases and an activity feed.

== Description ==

WPGH Blocks adds eight blocks for showing GitHub activity on your site. Everything is rendered on the server and cached, so pages stay fast and your GitHub token is never sent to visitors.

Every block has its own Box panel with border width, style and color (per side), corner radius, and margin and padding (per side). It works in any theme, including classic themes that hide WordPress's own spacing and border tools. Background and text color, font size and shadow come from the standard WordPress design tools.

The blocks are built for sidebars as well as full-width content. They adapt to the space they're in: the contribution graph shrinks to fit or switches to a vertical layout, stats tiles go from one row to a 2×2 grid, and the profile card stacks.

**Blocks**

* **Contribution Graph** – the familiar calendar of colored squares. Choose the timeframe (this month, last 3, 6 or 12 months, this year, a specific year, or a custom range), a color scheme (GitHub green, dark, light/dark automatic, Ocean, Sunset, Grape, Halloween, Monochrome, your theme’s text color, or five custom colors), square size, gap and corner radius, week start, and which labels to show. Squares can also stretch to fill the width.
* **Streak & Stats** – total contributions, current streak, longest streak, best day, daily average and active days for the last 12 months.
* **Repo Card** – one repository with its description, topics, language, stars, forks, license and last update.
* **Repositories** – a responsive grid of your pinned, most-starred or most recently updated repositories.
* **Profile Card** – avatar, name, bio, company, location, website, follower counts and a “Follow on GitHub” button.
* **Languages** – the languages across your public repositories as a stacked bar or donut, with a legend.
* **Latest Release** – the newest release of a repository with its version, date, release notes and downloadable files.
* **Activity** – recent public activity: pushes, pull requests, reviews, issues, releases, new repositories, forks and stars.

**Setup**

1. Create a fine-grained personal access token at https://github.com/settings/personal-access-tokens/new. Reading public data needs no extra permissions.
2. Paste it in Settings → WPGH Blocks, and optionally set a default username so you don't have to enter it in each block.
3. Add any block from the “WPGH (GitHub)” category in the block inserter.

You can instead define the token in wp-config.php: `define( 'WPGH_GITHUB_TOKEN', 'github_pat_…' );`

**Source code**

Development happens on GitHub: https://github.com/dan-bailey/WPGH. The uncompiled JavaScript and styles are included in the plugin's `src` folder.

== External services ==

This plugin connects to the GitHub API (https://api.github.com) to fetch the public GitHub data displayed by its blocks: contribution calendars, profile information, repositories, languages, releases and public activity events.

Requests are made from your server only when a page containing a WPGH block is rendered and the cached copy has expired, and when an administrator opens the plugin's settings page (to check the token). Each request sends the GitHub username or repository configured in the block, your GitHub access token, and a User-Agent header containing the plugin version and your site's URL. No data about your site's visitors is sent.

The service is provided by GitHub, Inc.: [Terms of Service](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service), [Privacy Statement](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement).

Avatar images in the Profile Card block are loaded by visitors' browsers from avatars.githubusercontent.com.

== Frequently Asked Questions ==

= Why do I need a GitHub token? =

GitHub only provides contribution data through its GraphQL API, which requires authentication even for public information. A token with no extra permissions is enough.

= How fresh is the data? =

Responses are cached for 60 minutes by default (adjustable from 5 minutes to 24 hours in the settings). If GitHub can't be reached, the last good copy is shown for up to a week.

= Can the contribution graph show more than a year? =

GitHub returns at most one year per request, so longer custom ranges show the final 12 months.

= Do private contributions show up? =

They do if the GitHub user has turned on “Include private contributions on my profile”. Only counts are shown, never repository names.

== Screenshots ==

1. Contribution graph with the GitHub green color scheme.
2. Contribution graph settings: timeframe, colors and square size.
3. Border and spacing controls on every block.
4. Repo grid and profile card.
5. Streak & stats and language breakdown.

== Changelog ==

= 1.0.0 =
* First release: Contribution Graph, Streak & Stats, Repo Card, Repositories, Profile Card, Languages, Latest Release and Activity blocks.

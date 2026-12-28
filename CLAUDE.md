# CLAUDE_.md

Project to create a joomla 6.x module to display markdown files by given remote links

## Folder and files

./src: The module itself (mod_remotemarkdown, namespace Finnern\Module\RemoteMarkdown\Site)
   - mod_remotemarkdown.xml: manifest with all module parameters
   - services/provider.php: DI registration, loads vendor/autoload.php
   - src/Dispatcher/Dispatcher.php: layout data (url, html), passes params, site host, debug flag
   - src/Helper/RemoteMarkdownHelper.php: flow (cache, load, convert), error messages
   - src/Helper/RemoteFile.php: load (Joomla\Http\HttpFactory), URL, GitHub raw URL, file type checks
   - src/Helper/HtmlCache.php: cache of HTML + ETag; increase HTML_VERSION when the generated HTML changes
   - src/Helper/UrlResolver.php: relative link + URL of the file -> absolute URL (pure PHP), used by ConverterFactory
   - src/Helper/GitHubSlugNormalizer.php: heading IDs like GitHub, used by ConverterFactory
   - src/Helper/ConverterFactory.php: builds league/commonmark converter from module params
   - tmpl/default.php, language/en-GB/*.ini
   - vendor/: league/commonmark and dependencies, committed to git (do not ignore)
./composer.json, ./composer.lock: bundled libraries, vendor-dir is src/vendor, platform php 8.3
./.buildPHP: build a installable zip file, use build__step.bat 
   - composer_install.bat: composer install --no-dev -o (run before build when libraries changed)
./.packages: Keeps created build zips

./doc: Keeps documentation
   - relativeLinks_followingMdFiles.md: why browsing linked .md files fits a component better
./doc/dev: Developer documentation 

./tests: PHPUnit tests of the helpers without Joomla, own composer.json and vendor (vendor not in git)
   - run: tests/vendor/bin/phpunit -c tests/phpunit.xml

./testData/relLinksFolders: md files in 3 parallel trees (folderA, folderB, "folder C" with spaces),
   3 levels deep, each links to all others; section 2 links must be kept, section 3 edge cases


## Sister project ..\plg_remoteMarkdown

Both projects convert a markdown file from a remote URL to HTML in Joomla:
- this repo: Joomla **module** mod_remotemarkdown (Joomla 6), shows one file in a module position
- sister: Joomla **content plugin** plg_content_remotemarkdown (Joomla 5 and 6), replaces
  `{remotemarkdown:https://.../file.md}` in articles; GitHub ThomasFinnern/plg_remote_markdown (branch master)

- Read only from here, never change it (it has its own CLAUDE.md).
- Shared: league/commonmark in `src/vendor`; keep `composer.lock` versions in step (if both are installed,
  the first loaded autoloader wins). The plugin's `src/src/Helper/ConverterFactory.php`, `UrlResolver.php` and
  `GitHubSlugNormalizer.php` are copies of the ones here: mention changes here that the plugin should take over.
- Same tooling: `.buildPHP` with `..\buildExtension`, JED checker, update server file in `.update/`.

## Conventions

- Type hints on all functions, short docstrings.
- Keep functions small and pure where possible; no global state.
- code should be standard joomla 6 code
- 

## How to work with me
- I build this in small steps. Do ONE step at a time, then stop.
- Before changing multiple files or the structure, explain the plan briefly and wait.
- Don't add features I didn't ask for; list ideas at the end instead.
- Commit only when I ask, always directly on main (no feature branches). Do not push.

## Decisions
- Markdown converter: league/commonmark (not Parsedown), safe defaults (raw HTML escaped, unsafe links blocked)
- Errors: short message for everyone, technical details only in Joomla debug mode
- Relative links (step 7): .md files, names without extension -> GitHub page (parameter md_link_target: page/raw),
  folders always GitHub page, images and other files always the raw file; '/...' = top of the repository on GitHub;
  links in raw HTML tags are not changed
- Module shows one file; browsing linked .md files would be a component (see doc)



## Roadmap

1. [x] general scaffolding module
2. [x] markdown to HTML with league/commonmark (bundled via composer, safe mode), first with a fixed sample text
3. [x] fetch the remote file (Joomla HttpFactory, timeout, error handling) and convert it
4. [x] bringing league/commonmark properties to the user
       (flavour, raw HTML, soft break, heading ids, footnotes, external links, Bootstrap classes, timeout)
5. [x] caching (Joomla cache, lifetime parameter)
       (own group mod_remotemarkdown, independent of global caching, HTML + ETag stored,
       If-None-Match after cache time, errors never cached)
6. [ ] polish and release, one sub-step at a time:
   a. [x] github.com blob URL -> raw.githubusercontent.com URL before fetch (cache key uses raw URL),
          standard field "Module Class Suffix" (moduleclass_sfx)
   b. [x] heading offset parameter 0-5 (h1 -> h1+n, max h6, default 1), commonmark listener in ConverterFactory
   c. [x] documentation: README.md (usage, settings, caching/ETag), third-party licenses of vendor,
          changelog.xml entries
   d. [ ] update server file .update/mod_remotemarkdown_update.xml, build release, tag, GitHub release
   Decided: first release is 0.1.0, Joomla 6 only. changelog.xml has one entry 0.1.0,
   add items to it for every change until the release.
   Open question: who publishes (tag/push/GitHub release)
7. [x] relative links: rewritten to absolute in the commonmark document tree (UrlResolver, ConverterFactory),
       PHPUnit tests with testData/relLinksFolders, parameter md_link_target

## Current step
Step 6d. owner  of code actually reads code to learn it 

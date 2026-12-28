![Remote Markdown icon](.iconJed/togther.03.svg)

# Remote Markdown (mod_remotemarkdown)

Joomla 6 site module that displays a remote markdown (`*.md`) file as HTML.
Enter the URL of the file, for example the `README.md` of a GitHub repository,
and the module fetches it, converts it and shows it in any module position.
Changes to the file appear on the site automatically after the cache time.

## Features

- Markdown conversion with [league/commonmark](https://commonmark.thephpleague.com/):
  GitHub flavoured (tables, task lists, strikethrough, autolinks) or strict CommonMark
- GitHub file page links (`github.com/.../blob/...`) are accepted and converted to the raw file
- Relative links and images in the file work: images are shown, links to other markdown files
  open the formatted page on GitHub
- Safe by default: raw HTML in the file is shown as text, `javascript:` links are removed
- Heading offset, so `# Title` fits below the page and module headings
- Heading IDs for `#section` links, footnotes, options for external links
- Bootstrap classes for tables, blockquotes and images (matches Cassiopeia)
- Own cache with ETag check: unchanged files are not downloaded again

## Requirements

- Joomla 6
- PHP 8.3 or newer
- The web server must be allowed to make outgoing HTTP(S) requests

## Installation

1. Download `mod_remotemarkdown.<version>.zip` from the
   [releases](https://github.com/ThomasFinnern/mod_remote_markdown/releases).
2. In the Joomla backend: *System → Install → Extensions*, upload the zip.

## Usage

1. *Content → Site Modules → New → Remote Markdown*
2. Enter the **Markdown URL**, choose a position and the menu assignment, save.

Supported URLs:

| URL | Example |
|---|---|
| Raw file | `https://raw.githubusercontent.com/user/repo/main/README.md` |
| GitHub file page | `https://github.com/user/repo/blob/main/README.md` (converted to the raw URL) |
| Any other server | `https://example.com/docs/guide.md` (must return the plain markdown text) |

Only `http://` and `https://` URLs are accepted.

## Settings

### Module

| Setting | Default | Description |
|---|---|---|
| Markdown URL | – | URL of the markdown file (required) |

### Markdown

| Setting | Values | Default | Description |
|---|---|---|---|
| Markdown Flavour | GitHub Flavoured Markdown / CommonMark (strict) | GitHub | GitHub adds tables, strikethrough, task lists and links for plain URLs |
| Raw HTML in Markdown | Show as text / Remove / Allow | Show as text | How HTML tags inside the file are handled, see [Security](#security) |
| Single Line Break | Ignore / Line break | Ignore | Ignore = like a GitHub README, Line break = like GitHub comments |
| Heading Offset | 0 – 5 | 1 | Moves all headings down (1: `h1` becomes `h2`), never deeper than `h6` |

### Extensions

| Setting | Default | Description |
|---|---|---|
| Heading IDs | Yes | Adds an ID to each heading, so `#installation` links jump to it (IDs like on GitHub) |
| Footnotes | No | Supports footnotes like `[^1]` |
| Links to Markdown Files | GitHub page | Target of relative links to other markdown files on GitHub: formatted page or raw file (plain text), see [Relative links and images](#relative-links-and-images) |
| External Links in New Tab | No | Links to other sites open in a new tab (`rel="noopener noreferrer"`) |
| External Links nofollow | No | Adds `rel="nofollow"` to links to other sites |
| Bootstrap Classes | Yes | `table table-striped` for tables, `blockquote` for blockquotes, `img-fluid` for images |

Links to the host of your own Joomla site are treated as internal.

### Advanced

| Setting | Default | Description |
|---|---|---|
| Layout | default | Alternative layout (template override) |
| Module Class Suffix | – | CSS class added to the module box by the module style (chrome) |
| Timeout (Seconds) | 10 | Maximum time to wait for the remote file, 1 – 60 |
| Cache | Yes | Stores the converted HTML |
| Cache Time (Minutes) | 60 | How long the stored HTML is used without asking the remote server |

## Relative links and images

Relative links such as `docs/install.md` or `../images/logo.png` are resolved from the location of
the markdown file and changed to full URLs.

| Relative link to | File on GitHub | File on another server |
|---|---|---|
| Image shown in the text, PDF and other files | the file itself | the file itself |
| Markdown file, name without extension (`LICENSE`) | GitHub page, or raw file (setting *Links to Markdown Files*) | the file itself |
| Folder (`docs/`) | GitHub page of the folder | the folder URL |

- Links starting with `/` begin at the top of the repository on GitHub, on other servers at the host.
- Full URLs, `#section` links, `mailto:` and links inside code are not changed.
- These links lead to another site, so the settings for external links apply to them.
- Privacy: the visitor's browser loads the images directly from the remote server (e.g. GitHub),
  which sees the visitor's IP address.

## Caching and ETag

The module has its own cache group `mod_remotemarkdown`. It works even when
caching is switched off in the Global Configuration.

1. **First view:** the file is downloaded and converted, the HTML is stored together
   with the ETag (version identifier) sent by the server.
2. **Within the cache time:** the stored HTML is shown, the remote server is not contacted.
3. **After the cache time:** the module asks the server whether the file has changed
   (`If-None-Match`).
   - Not changed (`304 Not Modified`): the stored HTML is used again, nothing is downloaded.
   - Changed: the file is downloaded and converted again.

Notes:

- Changing a module setting takes effect immediately (it creates a new cache entry).
- Error messages are never cached: the next page view tries again.
- To force an update: *System → Clear Cache*, group `mod_remotemarkdown`.
- Servers without ETag (GitHub raw sends one) are downloaded completely after each cache time.

## Error messages

If the file cannot be shown, the module displays a short message
(CSS class `mod-remotemarkdown__error`), for example *"The markdown file was not
found or is not accessible."* With **Debug System** switched on in the Global
Configuration, technical details are added, such as `HTTP 404` or
`Could not resolve host`.

### File type check

Only text files are converted. *"The remote file is not a markdown file."* is shown when

- the server sends another content type, such as an image, PDF or zip file. Accepted are
  `text/markdown`, `text/x-markdown`, `text/plain`, `text/html`, `application/octet-stream`
  or no content type, because servers label markdown files differently
- the file is a complete HTML page (starts with `<!DOCTYPE html>` or `<html>`), such as a
  login page. HTML tags inside the markdown are fine
- the file is binary or not saved as UTF-8

## Security

- Only embed files you trust: their content appears on your site.
- **Raw HTML: Allow** lets the remote file insert scripts, forms and iframes into your
  page. Use it only for files you fully control. The default *Show as text* is safe.
- Links with unsafe schemes (`javascript:`, `vbscript:`, `file:`, `data:` except images)
  are always removed.
- The URL is set by the administrator only; visitors cannot change which file is loaded.

## Known limitations

- Relative links in raw HTML tags (`<a href>`, `<img src>`) are not changed, so they point to your
  own site. Use the markdown form `![text](images/logo.png)`.
- If the name of a GitHub branch contains `/`, links starting with `/` get a wrong URL.
- One file per module; links to other markdown files are not displayed inside Joomla
  (see [doc/relativeLinks_followingMdFiles.md](doc/relativeLinks_followingMdFiles.md)).
- No private repositories (no login or token).
- Only GitHub file page links are converted, not GitLab or Bitbucket.

## Development

```
src/                         module source (zip content)
  mod_remotemarkdown.xml     manifest with all settings
  services/provider.php      service provider, loads vendor/autoload.php
  src/Dispatcher/            layout data
  src/Helper/                fetching, caching, conversion (ConverterFactory)
  tmpl/default.php           output
  vendor/                    bundled libraries (committed)
composer.json, composer.lock bundled libraries, installed into src/vendor
.buildPHP/                   build scripts
doc/                         documentation
testData/                    markdown files for tests (relative links)
tests/                       PHPUnit tests (not part of the zip)
```

- `.buildPHP\composer_install.bat`: installs the locked libraries into `src/vendor`
  (needed after changes to `composer.json` / `composer.lock`).
- `.buildPHP\build__step.bat`: builds the installable zip into `.packages/`
  (uses the separate buildExtension tool in a sibling folder `../buildExtension`).
- Tests: `cd tests`, once `composer install`, then `composer test`. No Joomla site or network needed.

## Third-party libraries

Bundled in `src/vendor`, each with its license file:

| Library | License |
|---|---|
| [league/commonmark](https://github.com/thephpleague/commonmark) | BSD-3-Clause |
| [league/config](https://github.com/thephpleague/config) | BSD-3-Clause |
| [nette/schema](https://github.com/nette/schema), [nette/utils](https://github.com/nette/utils) | BSD-3-Clause or GPL-2.0 or GPL-3.0 |
| [dflydev/dot-access-data](https://github.com/dflydev/dflydev-dot-access-data) | MIT |
| [psr/event-dispatcher](https://github.com/php-fig/event-dispatcher) | MIT |
| [symfony/deprecation-contracts](https://github.com/symfony/deprecation-contracts) | MIT |
| [symfony/polyfill-php80](https://github.com/symfony/polyfill-php80) | MIT |

All are compatible with the GPL-2.0-or-later license of this module.

## License

GNU General Public License version 2 or later, see [src/LICENSE](src/LICENSE).

## Changelog

See [src/changelog.xml](src/changelog.xml).

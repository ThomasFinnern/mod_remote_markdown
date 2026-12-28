---
name: install
description: Install the newest built mod_remotemarkdown zip from .packages onto the local Joomla 6 test site on E: (wamp64/www/joomla6x) with the Joomla CLI console, then check version and enabled state.
argument-hint: "[joomla6x|6x|6] [zip-name-filter]"
disable-model-invocation: true
---

# Install the module zip on the local E: test site (CLI)

Arguments: `$ARGUMENTS`.
- Argument 1 is the **target site**: `joomla6x`, `6x` or `6` mean `E:\wamp64\www\joomla6x`. Default `joomla6x`.
- Argument 2 is an optional **zip-name filter** (substring, case-insensitive), e.g. `0.1.0`. Without it, the
  **newest** `mod_remotemarkdown*.zip` in `.packages` is used.

This installs on a **local test site only**. The module supports Joomla 6 only (PHP 8.3+), so
`E:\wamp64\www\joomla6x` is the only target. Refuse any other site or path
(joomla3x/4x/5x are too old, joomla7x has no `cli\joomla.php`).

## Background

- The target site has its own `<site>\cli\phpPath.bat`, which prepends a WAMP PHP to `PATH` and prints `php.exe -v`.
  That PATH lasts only inside the `cmd` process, so `phpPath.bat` and the `php.exe` call must run in the **same** `cmd /c`.
  In `cmd /c` a batch in the current folder is **not** found without `.\` (NoDefaultCurrentDirectoryInExePath):
  use `call .\phpPath.bat` from the `cli` folder.
- The Joomla console is `<site>\cli\joomla.php`; install with `extension:install --path="<zip>"`. The manifest is
  `method="upgrade"`, so a version with the same or higher first three digits installs over an existing one, keeping the module
  instances and their settings. Otherwise ask for an uninstall first (step 3).
- `.packages` is a normal folder here: the path is `d:\Entwickl\2026\_gitHub\mod_remoteMarkdown\.packages\<zip>`.
- The files go to `<site>\modules\mod_remotemarkdown`.
- Installing a module only registers the extension; it creates **no module instance**. To see output, the user must
  create one in the browser: Content > Site Modules > New > "Remote Markdown", set the URL, a position, menu
  assignment and publish it. The CLI cannot do that and cannot show the module's output.
- An upgrade copies the new files but does **not** delete files that only an old version had inside the folders.
  They do no harm but stay on the site. For a clean test, `extension:remove <id>` first (this also deletes all
  module instances and their settings) — only when the user asks for it.

## 1. Resolve the target site

| Argument 1 | Site folder |
|---|---|
| (none), `6`, `6x`, `joomla6x` | `E:\wamp64\www\joomla6x` |

If the argument is anything else, **stop** and say so. Verify `<site>\cli\joomla.php` and `<site>\cli\phpPath.bat` exist.

## 2. Pick the zip

```bash
# newest
ls -t .packages/mod_remotemarkdown*.zip | head -1
# newest matching a filter, e.g. 0.1.0
ls -t .packages/mod_remotemarkdown*0.1.0*.zip | head -1
```

Report the chosen zip (name, version and build date from the file name) and the target site. If nothing matches, stop.

## 3. Note the installed state

```powershell
cmd /c 'cd /d E:\wamp64\www\joomla6x\cli && call .\phpPath.bat >nul && php.exe joomla.php extension:list --type=module' | Select-String 'remotemarkdown|Extension ID'
```

Note whether the module is installed, its extension ID, version and enabled state.

Compare the first three digits of the version (`major.minor.patch`) of the zip with the installed version:
- Not installed, or the zip is the **same or higher** (e.g. `0.1.1.3` → `0.1.1.4`, `0.1.0` → `0.2.0`): go on with step 4.
- **Lower** (e.g. `0.2.0` → `0.1.1.3`): **stop and ask the user** whether to uninstall
  first. Say that this deletes all module instances and their settings (markdown URLs). Only after a yes:
  `php.exe joomla.php extension:remove <id> --no-interaction` (same `cmd /c` pattern), then step 4.

## 4. Install

```powershell
cmd /c 'cd /d E:\wamp64\www\joomla6x\cli && call .\phpPath.bat >nul && php.exe joomla.php extension:install --path="d:\Entwickl\2026\_gitHub\mod_remoteMarkdown\.packages\<zip>"'
```

Replace `<zip>`. Timeout about 2 minutes.

## 5. Check the result

- Success: `Extension installed successfully.`, exit code 0. Failure: `Unable to install extension` or a PHP error,
  non-zero exit. Common causes:
  - `php.exe` not found → the site's `phpPath.bat` points at a PHP folder that no longer exists; report it.
  - `tmp_path` invalid or not writable → `$tmp_path` in the site's `configuration.php` must exist and be writable.
  - Manifest error from the build → report the relevant output lines; do not retry blindly.
- Run step 3 again: the version must be the one of the zip.
- After an upgrade, list `<site>\modules\mod_remotemarkdown` (and its `src`, `tmpl` subfolders) and report files
  that the zip does not contain (leftovers of older versions).
- If the extension is **disabled**, enable it with `php.exe joomla.php extension:enable <id>` (same `cmd /c`
  pattern) and list again.
- On a first install, remind the user to create and publish a module instance (see Background).

Report: the target site, the zip installed (name → version), the CLI's success/failure line, extension ID and enabled
state, and leftover old files found. Do not commit anything.

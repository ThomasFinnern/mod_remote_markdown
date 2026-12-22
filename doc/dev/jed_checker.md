# JED Checker – results and notes for the JED upload

Results of the JED Checker (`com_jedchecker`) for `plg_content_remotemarkdown.0.3.0_20261221.zip`
(release v0.3.0), checked on 2026-12-21 on the local sites `jed_checker5x` (Joomla 5) and `jed_checker6x` (Joomla 6).
Run with the Claude Code skill `/jed_checker [5|6]` (`.claude/skills/jed_checker/`); raw results (JSON, screenshot) in
`.packages/jed_checker/<site>/` (not in git).

## 1. Comment for the JED upload

Text to paste into the JED submission:

---

**Note on JED Checker findings in `/vendor`**

All JED Checker errors and warnings for this package come from the folder `/vendor`. It holds third-party
libraries, installed unchanged with Composer (`composer install --no-dev`). The plugin's own code (`services/`, `src/`)
passes all checks: every file has the GPL header and the `_JEXEC` check.

Bundled libraries (each package folder contains its original license file):

| Package | Version | License |
|---|---|---|
| league/commonmark | 2.10.11 | BSD-3-Clause |
| league/config | 1.2.0 | BSD-3-Clause |
| nette/schema | 1.4.0 | BSD-3-Clause / GPL-2.0 / GPL-3.0 |
| nette/utils | 4.1.6 | BSD-3-Clause / GPL-2.0 / GPL-3.0 |
| dflydev/dot-access-data | 3.0.3 | MIT |
| psr/event-dispatcher | 1.0.0 | MIT |
| symfony/deprecation-contracts | 3.8.1 | MIT |
| symfony/polyfill-php80 | 1.43.0 | MIT |
| Composer autoloader (`vendor/composer`) | – | MIT |

All of these licenses are GPL-compatible.

1. **"PHP Headers missing GPL License Notice" (400 errors):** the library files keep their original MIT/BSD headers,
   as their licenses require. Adding GPL headers would mean changing third-party files.
2. **"JAMSS" (31–32 warnings):** false positives. The patterns found are normal code: `assert(...)`, `strtr(...)`,
   `assertInstanceOf(...)`, hex escapes in string constants (e.g. the UTF-8 BOM `"\xEF\xBB\xBF"` or whitespace
   character lists), and `$GLOBALS` in Composer's standard `autoload_real.php`. None of it is encoded or obfuscated code.
3. **"PHP Compatibility" (4 errors, JED Checker for Joomla 6):** false positives. The check reports `split` as
   "removed in PHP 7.0". The places found are class methods with the same name (`TableParser::split()` in
   league/commonmark, `Strings::split()` in nette/utils), not the removed global PHP function `split()`. The plugin
   requires PHP 8.3 and runs on it.
4. **"Joomla Framework" (3 infos):** `print_r(..., true)` / `var_export(..., true)` in league/config, nette/schema and
   nette/utils return their text for error messages; nothing is printed.

## Notes

False positive:
- The PHP Compatibility rule matches names, not calls: any method named like a removed PHP function (`split`, `ereg`, ...)
  is reported.
- JAMSS pattern #17 ("multiple encoded, most probably obfuscated code") fires on `assert`, `strtr` and similar names;
  pattern #21 on two or more hex/octal escapes in a string.

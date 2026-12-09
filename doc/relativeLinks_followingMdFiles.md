# Following links to other markdown files: module or component?

The module shows one remote markdown file, e.g.

```
https://raw.githubusercontent.com/user/repo/main/docs/root.md
```

That file contains relative links such as `folderB/subB2/fileB2.md` or
`./images/pic.png`. This document explains what happens when a visitor
clicks a link to a **second markdown file**, and why keeping *its* relative
links working is the difficult part.

Test data: `testData/relLinksFolders` (each file links to all others).

---

## 1. Resolving relative links is the easy part

A relative link is always resolved against the URL of the file that
contains it (RFC 3986). The file name is dropped, the rest is the base:

| File shown (base)                    | Link in file               | Result                                 |
|--------------------------------------|----------------------------|----------------------------------------|
| `.../docs/root.md`                   | `folderB/subB2/fileB2.md`  | `.../docs/folderB/subB2/fileB2.md`     |
| `.../docs/folderB/subB2/fileB2.md`   | `../../folderA/fileA1.md`  | `.../docs/folderA/fileA1.md`           |
| `.../docs/folderB/subB2/fileB2.md`   | `../../images/pic.png`     | `.../docs/images/pic.png`              |

So as long as the code knows **the URL of the file currently shown**,
every relative link in it can be resolved correctly, on any level.

The real question is: **where does the second file get displayed, and how
does the code know its URL?**

---

## 2. Three possible targets for a link to another `.md` file

### A) Absolute raw URL (leave the site)

`folderB/fileB1.md` → `https://raw.githubusercontent.com/.../folderB/fileB1.md`

- Simple, no state, no security problem.
- The browser shows **plain markdown text**, not HTML.
- The relative links inside the second file are not clickable at all.
- The visitor has left the Joomla site.

### B) Absolute "pretty" URL of the host (leave the site)

For GitHub: `raw.githubusercontent.com/user/repo/main/...`
→ `github.com/user/repo/blob/main/...`

- GitHub renders the file and resolves its relative links itself.
- Works only for known hosts (GitHub, GitLab, ...), needs a URL mapping.
- The visitor has left the Joomla site.

### C) Display the second file inside Joomla

The link must point to a **Joomla URL** that carries the address of the
second file, e.g.

```
https://mysite.org/docs-page?md=folderB/fileB1.md
```

Joomla reads `md`, fetches the second file, and renders it with **its own
URL as base**. Then its relative links are rewritten the same way, pointing
back to Joomla again. Navigation through the whole markdown tree works.

This is the "nice" solution. Everything difficult is in here.

---

## 3. Why variant C is difficult in a module

### 3.1 A module has no URL of its own

A module is only a box on a page. The page belongs to a menu item of some
**component** (article, category, ...). To show another file, the module
must add a request parameter to *that page's* URL and read it back with
`$app->getInput()`.

- With two remote markdown modules on the same page, both read the same
  parameter. The parameter must contain the module id
  (`?md123=folderB/fileB1.md`).
- The module also appears on other pages (module assignment). A link
  created on page X must lead back to page X, otherwise the module may not
  be shown at all on the target page.

### 3.2 No SEF routing for modules

Only components have a router. A module can only append query parameters:

```
/docs-page?md123=folderB%2FsubB2%2FfileB2.md      (module)
/docs/folderB/subB2/fileB2                         (component with router)
```

### 3.3 The page around the module does not change

Title, breadcrumbs, meta description and canonical URL belong to the
component of the menu item. If the module switches to file B:

- the browser title still says "Docs page" (or the article title),
- breadcrumbs do not show `folderB > subB2 > fileB2`,
- the article in the main area stays the same, and only the module
  content changes, which can confuse visitors.

A module *can* touch the document title, but then it fights with the
component that also sets it.

### 3.4 Security: the request parameter is user input

If the parameter accepts a full URL (`?md=https://evil.org/x.md`), the site
becomes an open proxy:

- anyone can make the site show foreign content under the site's name
  (phishing, defacement),
- the server fetches arbitrary URLs (SSRF, e.g. internal addresses like
  `http://192.168.0.1/`).

Required protection:

- Accept only a **path relative to the configured root folder**, not a URL.
- Normalise the path (`./`, `../`, `%2e%2e`, backslashes) and reject
  anything that ends up outside the root folder.
- Accept only `.md` files.

The *root folder* must then be defined: the folder of the configured start
file? A separate parameter? Links in the tree going above the root (e.g.
`../../other-repo/readme.md`) must fall back to variant A or B.

### 3.5 Caching

Joomla's module cache is keyed by module id and parameters. With variant C
the content also depends on the request parameter, so the cache key must
include it. Otherwise every visitor sees the file that was cached first.
The page cache plugin must also treat each `?md=` value as its own page.

### 3.6 Anchors and non-markdown links

- `fileB2.md#install` → `?md=folderB/subB2/fileB2.md#install`: the heading
  ids generated by the converter must match the anchor style of the source
  (GitHub style: lowercase, spaces → `-`).
- Images, PDFs and other files must **not** go through `?md=`. They stay
  absolute URLs (variant A).
- Folder links (`folderB/`) have no file. Show `README.md` / `index.md`
  of that folder, or treat it as an external link?

### 3.7 Search engines

The module appears on many pages. Every page plus every `?md=` value is a
new URL with the same content, so there are duplicates without a canonical
URL (see 3.3).

---

## 4. Why a component fits better

| Topic                     | Module                                  | Component                                         |
|---------------------------|-----------------------------------------|---------------------------------------------------|
| Own URL / menu item       | no, sits on other pages                 | yes, one menu item = one markdown tree            |
| SEF URLs                  | no, query parameters only               | router: `/docs/folderB/subB2/fileB2`              |
| Title, breadcrumbs, meta  | belongs to another component            | set per file                                      |
| Root folder definition    | module parameter, per module            | menu item parameter, per tree                     |
| Several trees on one page | parameter clash, needs module id        | not an issue                                      |
| Caching per file          | needs a custom cache key                | standard view cache with path as key              |
| Main content area         | no, side or extra position              | yes                                               |
| Effort                    | small                                   | larger (router, view, menu item XML)              |

The relative path of the shown file maps naturally onto the component URL:
`/docs` + `folderB/subB2/fileB2.md` → `/docs/folderB/subB2/fileB2`. The
router turns it back into the path, and the base for relative links is
always *root URL + path*.

---

## 5. Possible split of responsibilities

1. **Module (this project):** shows *one* file.
   - Relative links to images and other non-`.md` files become absolute URLs.
   - Relative links to other `.md` files become absolute URLs, either raw
     (A) or host view (B). Make this a module parameter.
   - No request parameters, no state, no security risk from user input.
2. **Component (later / separate project):** browsing a markdown tree,
   variant C with router, root folder restriction, title and breadcrumbs.
3. **Optional link from module to component:** a module parameter "open
   markdown links in menu item ...". The module then rewrites `.md` links
   to the component route (`Route::_()`) instead of A/B. The module stays
   stateless; the component does the browsing.

A module-only variant C is possible (sections 3.1–3.5), but it
re-implements a large part of a component in a less suitable place.

---

## 6. Open decisions

- Default for `.md` links in the module: raw (A) or host view (B)?
- Is browsing a tree (C) needed at all, or is "one file per module" enough?
- If C: new component, or the module only, with the restrictions above?

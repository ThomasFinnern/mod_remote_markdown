# fileA3.md

Location in test tree: `folderA/subA2/subA3/fileA3.md`

## 1. Relative links to all other files

- [root.md](../../../root.md) — `root.md`
- [fileA1.md](../../fileA1.md) — `folderA/fileA1.md`
- [fileA2.md](../fileA2.md) — `folderA/subA2/fileA2.md`
- [fileB1.md](../../../folderB/fileB1.md) — `folderB/fileB1.md`
- [fileB2.md](../../../folderB/subB2/fileB2.md) — `folderB/subB2/fileB2.md`
- [fileB3.md](../../../folderB/subB2/subB3/fileB3.md) — `folderB/subB2/subB3/fileB3.md`
- [file C1.md](../../../folder%20C/file%20C1.md) — `folder C/file C1.md`
- [file C2.md](../../../folder%20C/sub%20C2/file%20C2.md) — `folder C/sub C2/file C2.md`
- [file C3.md](../../../folder%20C/sub%20C2/sub%20C3/file%20C3.md) — `folder C/sub C2/sub C3/file C3.md`

## 2. Typical links (must be kept)

### External links

- Plain https: [Joomla](https://www.joomla.org/)
- With title: [Joomla docs](https://docs.joomla.org/ "Joomla documentation")
- Query and fragment: [Search](https://docs.joomla.org/index.php?search=module&title=Special%3ASearch#results)
- Plain http: [Example (http)](http://example.com/page.html)
- Protocol relative: [CDN file](//cdn.example.com/lib/script.js)
- Angle brackets with space: [Space in URL](<https://example.com/a path/file.md>)
- FTP: [FTP server](ftp://ftp.example.com/pub/readme.txt)
- External markdown file: [Raw README](https://raw.githubusercontent.com/joomla/joomla-cms/6.0-dev/README.md)

### Autolinks

- Angle autolink: <https://github.com/joomla/joomla-cms>
- Bare URL (GFM): https://commonmark.org/help/
- Email autolink: <info@example.com>

### Other schemes

- Mail: [Write a mail](mailto:info@example.com?subject=Test%20remoteMarkdown)
- Phone: [Call us](tel:+49-123-456789)

### Anchors in the same document

- [Jump to section 1](#1-relative-links-to-all-other-files)
- [Jump to section 3](#3-edge-cases-relative-but-special)
- [Empty anchor](#)

### Reference style (external)

- [Joomla manual][jmanual] and again [the manual][jmanual]
- Collapsed reference: [CommonMark][]

[jmanual]: https://manual.joomla.org/ "Joomla developer manual"
[CommonMark]: https://commonmark.org/

### Images (external)

- ![Joomla logo](https://www.joomla.org/images/joomla_logo_black.png "Joomla logo")
- Linked image: [![Badge](https://img.shields.io/badge/joomla-6.x-blue)](https://www.joomla.org/)

### HTML inside markdown

- <a href="https://www.joomla.org/" target="_blank" rel="noopener">HTML link external</a>
- <img src="https://via.placeholder.com/60x20" alt="HTML image external">

### Not links at all (must stay text)

- Inline code: `[not a link](../folderB/fileB1.md)`
- Escaped: \[not a link\](fileA1.md)
- Only brackets: [just text in brackets]
- Fenced code:

```markdown
[link in code block](subA2/fileA2.md)
![image in code block](./images/pic.png)
```

## 3. Edge cases (relative but special)

- With anchor: [file C3.md section 2](../../../folder%20C/sub%20C2/sub%20C3/file%20C3.md#2-typical-links-must-be-kept)
- With `./` prefix: [root.md](./../../../root.md)
- With query: [root.md raw](../../../root.md?raw=true)
- With title: [file C3.md](../../../folder%20C/sub%20C2/sub%20C3/file%20C3.md "Title of relative link")
- Reference style: [relative reference][relref]
- Link to a folder: [folder of file C3.md](../../../folder%20C/sub%20C2/sub%20C3/)
- Non markdown file: [a pdf](./files/sample.pdf)
- Relative image: ![relative image](./images/pic.png)
- Relative image one up: ![image one up](../images/pic.png)
- HTML relative link: <a href="../../../folder%20C/sub%20C2/sub%20C3/file%20C3.md">HTML link to file C3.md</a>
- HTML relative image: <img src="images/pic.png" alt="HTML relative image">
- Root relative (relative to remote host root): [root relative](/doc/readme.md)
- Spaces in angle brackets: [file C3.md](<../../../folder C/sub C2/sub C3/file C3.md>)
- URL-encoded space: [space encoded](./my%20file.md)

[relref]: ../../../folder%20C/sub%20C2/sub%20C3/file%20C3.md "relative reference definition"

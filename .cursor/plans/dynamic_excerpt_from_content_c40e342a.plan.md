---
name: Dynamic excerpt from content
overview: Save a plan to auto-fill the article excerpt from the Content (markdown) field when the excerpt is empty, using Filament form live state and afterStateUpdated, with a small markdown-to-plain-text helper.
todos: []
isProject: false
---

# Dynamic excerpt from content (future implementation)

## Goal

Auto-fill the **excerpt** field from the **Content** (markdown) field when the user has not yet set an excerpt. Once the user edits the excerpt, do not overwrite it.

## Approach (Option 1)

- **On** the **Content** (`MarkdownEditor`) field in [ArticleForm.php](app/Filament/Resources/Articles/Schemas/ArticleForm.php):
  - Add `->live(onBlur: true)` so updates run after the user leaves the field (avoids updating on every keystroke).
  - Add `->afterStateUpdated(function (Set $set, ?string $state, Get $get) { ... })`.
- In the callback:
  - If `$get('excerpt')` is not empty, return early (do not overwrite user-edited excerpt).
  - Otherwise: convert markdown `$state` to plain text, truncate (e.g. 300 chars with `Str::limit()`), then `$set('excerpt', $truncated)`.

## Markdown to plain text

- **Option A (simple):** Inline regex/string replacement in the callback to strip common markdown (`#`, `**`, `[text](url)`, code fences, etc.) then `Str::limit($plain, 300)`.
- **Option B (robust):** Use `league/commonmark` (if present) to convert markdown to HTML, then `strip_tags($html)` and `Str::limit($text, 300)`. Consider a small helper (e.g. `markdown_to_plain_text(string $markdown, int $limit = 300): string`) in `app/Support` or inline in the form.

## Files to touch

- [app/Filament/Resources/Articles/Schemas/ArticleForm.php](app/Filament/Resources/Articles/Schemas/ArticleForm.php): add `->live(onBlur: true)` and `->afterStateUpdated(...)` on `MarkdownEditor::make('content')`; ensure `Get` and `Set` are used in the closure.
- Optionally: a helper for markdown-to-plain-text (new file or inline in the callback).

## Behaviour summary


| User action                           | Result                                                   |
| ------------------------------------- | -------------------------------------------------------- |
| Types in Content, excerpt empty       | Excerpt auto-fills from content (plain text, truncated). |
| Types in Content, excerpt already set | Excerpt left unchanged.                                  |
| Clears excerpt then edits Content     | Excerpt can auto-fill again on next content blur.        |


No backend/save-time logic required for this option; all behaviour is in the form.
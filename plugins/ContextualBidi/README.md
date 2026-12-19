# ContextualBidi 1.0.0

Content-aware bilingual rendering for the supplied Kanboard project. Compatible with the English UI and PersianBoard date handling; it does not set the HTML/body direction or change language settings. No DB changes or core overrides.

## Installation
Extract into plugins so plugins/ContextualBidi/Plugin.php exists, then hard-refresh (Ctrl+F5).
It is independent of TaskHold, RequestPlugin, AccessGuard and SubtaskCompletion.

## Behavior
- Detect the first strong letter of a user-content block, ignoring leading numbers, punctuation and emoji. Arabic/Persian/Hebrew-script letters select RTL; Latin and other letters select LTR.
- Use native Unicode Bidirectional Algorithm for text containing both scripts. Keep the text logically unchanged (no string reversal, injected invisible characters or database edits).
- Apply direction and logical start alignment to task headings/cards/list titles, subtask title text, Markdown paragraphs/list items/headings/table cells, Request title/description/comment/timeline, DoD, Hold reasons, chat messages and supported native/custom natural-language form fields.
- Input, change, focus and composition events update editing direction. MutationObserver processes newly rendered AJAX content without re-rendering its text or intercepting requests.
- Separate technical identifiers in request headers, code blocks and technical inputs from user-facing text. Do not alter navigation, labels, table structure, controls, datepickers, passwords, search query syntax, numeric inputs, email or URL fields.
- First strong letter sets the base direction of a text block; the browser handles mixed-script runs. Markdown paragraphs are handled separately. Inline content is isolated without moving neighboring icons. New/unusual custom template selectors can explicitly opt in.
- For custom templates add `data-bidi-content` (or class `bidi-content`) to the individual text element. Use `data-bidi-skip` on content that should keep its original direction. Do not place the opt-in on a whole form or page.

## Acceptance checks
1. Persian and English task titles, including leading numbers and English acronyms.
2. Markdown with Persian and English paragraphs, lists, and technical code.
3. Request create/edit modal, description, comment, title/ref display; type both languages and verify values remain unchanged.
4. Subtask titles and Hold reason during drag modal / task detail.
5. Native board reload and AJAX forms still use correct direction, no extra requests.
6. Confirm UI menus, email, dates, numeric and URL fields remain unmodified.
7. Test on the actual customized theme; unrelated third-party widgets may need the opt-in on their content element.

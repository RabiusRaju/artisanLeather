# Multilingual Review

## Important limitation

This is an editorial/technical review, not certification by fluent Arabic and Bangla editors. All eight posts require human linguistic review before publication.

## Cross-language findings

### High — Content parity

Arabic and Bangla versions are substantially shorter than English. Concision is acceptable, but omitted sections sometimes remove useful comparisons, FAQs, links, or caveats.

- Post 52: AR/BN omit parts of the checklist; BN omits collection links and one FAQ.
- Post 53: AR/BN omit the “less visible change” and product-selection sections and one product example.
- Post 54: AR/BN omit the travel-organizer section and corporate-gift FAQ.
- Post 74: AR/BN omit the business-travel link.
- Posts 75–78: factual structure is mostly preserved, but explanations are compressed.

### High — Bangla code-switching

Bangla text frequently uses English terms such as `size`, `trip`, `opening`, `trade-off`, `capacity`, `character`, and product-format names. Some terms are normal in commerce, but the current density feels draft-like rather than premium editorial Bangla.

**Action:** A fluent Bangla editor should standardize transliteration versus translation and keep English only where it improves product recognition.

### High — Arabic terminology

Arabic content mixes transliterated `Weekender`, `Duffel`, and English product names. Product names may remain English, but explanatory text should use a consistent Arabic term followed by the English format once where useful.

Potential wording to review:

- Post 52 uses wording equivalent to “moisturize leather”; ensure it means applying a suitable leather conditioner, not water or cosmetic moisturizer.
- Post 53 should consistently distinguish natural `عتق/تطوّر السطح` from damage; a fluent editor should choose the most natural Oman/Gulf-readable terminology.
- Post 75 should avoid implying universal species-based performance.

### Medium — RTL compatibility

The HTML uses standard headings, paragraphs, lists, and links and contains no obvious fixed-direction inline layout. Product names and dimensions embedded in Arabic may still need visual QA for bidi ordering on mobile.

### Medium — Metadata localization

Localized title and metadata fields exist and are returned by the API/prerender flow. However, the client SEO component currently emits `og:locale="en_OM"` globally. This is an existing application limitation, not a content correction and is outside this audit’s change scope.

## Per-post language status

| ID | English | Arabic | Bangla |
|---:|---|---|---|
| 52 | Strong; source note needed | Human review + parity | Human review + missing links/FAQ |
| 53 | Correct link anchor needed | Human review + missing sections | Human review + missing sections |
| 54 | Reduce links | Human review + missing section/FAQ | Human review + missing section/FAQ |
| 74 | Clarify hub role | Human review | Human review/code-switching |
| 75 | Qualify claims | Human review/technical terms | Human review/code-switching |
| 76 | Strong intent | Human review/format terms | Human review/code-switching |
| 77 | Sharpen use case | Human review | Human review/code-switching |
| 78 | Strong practical value | Human review | Human review/code-switching |


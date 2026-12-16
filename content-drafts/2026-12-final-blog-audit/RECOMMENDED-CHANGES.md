# Recommended Changes

No correction has been imported or applied to staging.

## Critical

None of the current text creates an immediate production/indexing incident because all eight posts are unpublished.

## High priority

1. **All posts:** complete fluent Arabic and Bangla review and restore meaningful factual parity.
2. **All posts:** approve and manually upload authorized featured photography before publication.
3. **Post 53:** correct the mismatched product anchor for `handmade-mustard-oil-pull-up-leather-pin-wallet`.
4. **Posts 74, 76, 77, 78:** enforce distinct keyword intent and remove repeated capacity, airline, gym, and short-trip explanations.
5. **Post 75:** qualify all buffalo/cowhide comparisons; processing and construction must remain central.
6. **All commercial posts:** reverify product CTA/availability immediately before publication; do not equate active/pre-order with stock.

## Medium priority

1. Add concise source attribution to posts 52, 74–76, and 75 where care, airline, or technical leather claims are made.
2. Reduce post 54’s English link density to a curated set of collections and representative products.
3. Restore omitted AR/BN sections and links documented in `MULTILINGUAL-REVIEW.md`.
4. Vary repeated introductory and concluding language across the cluster.
5. Add cross-links among new posts only after destinations are publicly published.

## Low priority

1. Review client `og:locale` localization in a future, separately approved technical SEO change.
2. Consider localized featured-image ALT storage in a future schema proposal; do not change schema for this publication batch.
3. Consider a restrained comparison table component only if current sanitized article HTML supports it accessibly; plain headings and lists are already adequate.

## Proposed JSON decision

Importer-ready revised JSON is intentionally **not produced yet** because the required corrections include fluent-human Arabic/Bangla decisions and final product/image approvals. Generating executable payloads before those decisions would falsely imply that the copy is approved. After owner and language review, create partial Post JSON from a fresh staging export, include the exact existing slug, and validate in dry-run mode. Any slug difference is a release blocker.

## Next action plan

1. Owner confirms article cluster boundaries and product candidates.
2. Fluent Arabic and Bangla editors return approved copy.
3. Owner/Claude image audit confirms authorized image files.
4. Prepare eight separate partial correction JSON files from fresh exports.
5. Run controlled importer dry-run against staging; expect updates only to IDs 52, 53, 54, 74, 75, 76, 77, and 78, with no creates and no slug changes.
6. Obtain explicit approval before any staging update.


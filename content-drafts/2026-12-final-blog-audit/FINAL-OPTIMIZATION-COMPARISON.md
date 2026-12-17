# Final Optimization Comparison

Prepared: 16 December 2026

## Execution status

- Local backup created from the eight current staging records before editing.
- Eight corrected partial-update JSON files prepared.
- Controlled staging importer dry-run completed for IDs `52`, `53`, `54`, `74`, `75`, `76`, `77`, and `78`.
- Result: **8 updates, 0 inserts, 0 deletions, 0 validation conflicts**.
- Every dry-run transaction rolled back.
- A post-dry-run read-only export matched the backup byte for byte.
- Staging remains at **93 products and 49 posts**.
- All eight posts remain unpublished with their original IDs, slugs, and `published_at = null`.

Scores are internal editorial assessments, not ranking predictions.

## Previous and revised assessment

| ID | Topic | Previous | Revised | Primary keyword | Search intent | Remaining status |
|---:|---|---:|---:|---|---|---|
| 52 | Leather Care in Oman | 88 | **92** | leather care Oman | Informational/problem solving | Human language + image review |
| 53 | Leather Patina | 83 | **89** | what is leather patina | Informational/material education | Human language + image review |
| 54 | Leather Gifts for Men | 80 | **86** | leather gifts for men Oman | Local commercial investigation | Product recheck + language + image |
| 74 | Duffel Bags for Men | 84 | **89** | leather duffel bags Oman | Catalogue comparison | Language + image review |
| 75 | Buffalo vs Cowhide | 82 | **89** | buffalo leather vs cowhide | Informational comparison | Technical-language + image review |
| 76 | Travel Bag Sizes | 87 | **91** | leather travel bag sizes | Trip-length/format selection | Language + image review |
| 77 | Weekender Bags | 81 | **87** | leather weekender bag for short trips | Road-trip/short-stay use case | Language + image review |
| 78 | Gym Bags | 85 | **89** | leather gym bag | Gym function and care | Language + image review |

The score increases are limited to concrete revisions: source attribution, claim qualification, clearer intent separation, corrected linking, improved metadata, and stronger multilingual parity. No score assumes rankings, image approval, or completed fluent-human review.

## 52 — Leather Care in Oman

- **Secondary keywords:** leather care in hot weather; leather humidity care; leather in a parked car; leather storage Oman.
- **Corrections:** Added Canadian Conservation Institute attribution; clarified that conservation guidance is context rather than a product guarantee; improved English excerpt and metadata; restored Bangla wallet/bag collection links.
- **Internal links:** General leather-care guide, Crazy Horse guide, wallets collection, bags collection.
- **Cannibalization control:** Keeps Oman climate, parked-car, humidity, and storage intent; the existing general care guide retains broad cleaning/conditioning intent.

## 53 — Leather Patina

- **Secondary keywords:** full-grain leather patina; vegetable-tanned leather patina; patina versus damage; Crazy Horse patina.
- **Corrections:** Corrected the mismatched product anchor to “Handmade Mustard Oil Pull-Up Leather Pin Wallet”; explicitly stated that patina is finish-dependent; added missing “less visible change” sections to Arabic and Bangla; refined meta description.
- **Internal links:** Crazy Horse guide, leather-grades guide, verified patina-relevant product pages.
- **Cannibalization control:** Owns broad patina formation and patina-versus-damage; does not replace the Crazy Horse-specific or leather-grade guides.

## 54 — Leather Gifts for Men in Oman

- **Secondary keywords:** leather gift ideas Oman; gifts for men Muscat; leather wallet gift; leather accessories gift.
- **Corrections:** Removed unsupported “best” ranking language from title and metadata while preserving the slug; reduced English product-link density; restored travel-organizer guidance in Arabic and Bangla; improved localized metadata.
- **Internal links:** Wallets, belts, accessories, slim-wallet guide, and a smaller set of representative verified products.
- **Cannibalization control:** Owns local gift discovery, not wallet selection or general Oman shopping trends.

## 74 — Leather Duffel Bags for Men in Oman

- **Secondary keywords:** men’s leather duffel Oman; leather holdall Oman; leather travel duffel comparison; pre-order leather bags Oman.
- **Corrections:** Reframed from an unsupported “best” claim to a catalogue comparison; made the article the commercial hub; reduced gym-topic depth; corrected the gym product name; linked the airline statement to Oman Air’s official guidance; improved localized titles and descriptions.
- **Internal links:** Bags collection, representative duffel products, published carry-on guide, published business-travel guide.
- **Cannibalization control:** Owns current-catalogue comparison. It no longer owns detailed size taxonomy, short-trip packing, or gym-care intent.

## 75 — Buffalo Leather vs Cowhide

- **Secondary keywords:** buffalo leather vs cow leather; buffalo leather bags; cowhide leather bags; leather grain comparison.
- **Corrections:** Added a Japan Customs technical reference; changed the decision heading to focus on the finished bag; strengthened Arabic and Bangla warnings that species alone does not determine thickness, softness, or durability; improved English metadata.
- **Internal links:** Leather-grades guide and representative verified buffalo/cowhide products.
- **Cannibalization control:** Owns species comparison; the existing grades guide continues to own full-grain/top-grain/genuine terminology.

## 76 — Leather Travel Bag Sizes

- **Secondary keywords:** day bag vs weekender; weekender vs duffel; bag for two nights; travel bag size guide.
- **Corrections:** Retitled around trip length without changing the slug; clarified the format-taxonomy intent in headings and localized metadata; retained the explicit boundary from airline-compliance content.
- **Internal links:** Bags collection, representative 20-inch/24-inch/45L records, published carry-on guide.
- **Cannibalization control:** Owns trip-length and format selection. Airline rules remain with the carry-on guide; product comparison remains with post 74.

## 77 — Leather Weekender Bags

- **Secondary keywords:** weekender bag short trips; leather overnight bag Oman; road-trip bag Oman; two-night travel bag.
- **Corrections:** Retitled around road trips and short hotel stays without changing the slug; sharpened the opening and packing heading around a two-night use case; improved localized metadata.
- **Internal links:** Three verified weekender examples and the published carry-on guide.
- **Cannibalization control:** Owns road-trip/short-stay packing and after-trip care, not broad size taxonomy or catalogue comparison.

## 78 — Leather Gym Bags

- **Secondary keywords:** men’s leather gym bag; cowhide gym duffel; leather sports bag care; gym bag moisture care.
- **Corrections:** Retitled around function, moisture care, and durability; made training routine explicit; qualified multi-purpose use; improved localized metadata.
- **Internal links:** Verified cowhide gym duffel, 45L weekender comparison, published general care guide.
- **Cannibalization control:** Owns gym function and moisture habits. Post 74 retains only a short gym comparison.

## Featured-image plan

Proposed filenames and English/Arabic/Bangla ALT text remain documented in `BLOG-IMAGE-REQUIREMENTS.md`. The JSON files deliberately set `featured_image_alt` to an empty string and contain no image path or URL. Images remain a separate manual approval/upload step.

## Remaining publishing blockers

1. Fluent Arabic review is not complete.
2. Fluent Bangla review is not complete; code-switching remains in some commercial terms.
3. Authorized featured photographs have not been approved or uploaded.
4. Product names, CTA, specifications, and pre-order status must be rechecked immediately before publication.
5. New-draft cross-links must not be added until each destination is publicly published.
6. Owner approval is required before staging update, image upload, publication, or production work.


# Jacket implementation — local main
The existing category and product editor, JSON preview, Product API, storefront and order flow are extended rather than duplicated. No category or supplier inventory is seeded. Use the existing active category navigation. Unsized products retain the parent path. Sized products use ordered SKU rows, an optional reusable chart and a product chart override.

Cart lines distinguish variants. Checkout resolves current prices and availability on the server inside the order transaction. Purchased options are snapshots, not lookups of later edits. Custom measurements use encrypted order-item storage; restrict order access and retain the encryption key. Do not send fit details to analytics. Enquiries are not orders.

Jacket offers use the parent URL. Enquiry prices are suppressed, including in the catalog feed; the feed keeps parent identifiers. No tracking configuration changes. Existing URLs and content were not migrated.

PelleSmith materials are planning inputs only. Require owner confirmation of chart type, actual figures, stock, bilingual policies, rights to images, fulfilment and prices. No supplier information in the fixture is authoritative. See the validation report for limitations.

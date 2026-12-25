# Additive migration
2026_12_25_000001_add_jacket_options creates size_guides and product_variants. Unique constraints protect guide names, variant SKUs and product/size/colour combinations. Product deletion cascades to variants; referenced shared guides restrict deletion.

products gains nullable jacket JSON and size_guide_id. order_items gains nullable variant_id, variant_sku, size, color_ar and encrypted application payload in measurements. No backfill, seed, historical update or reassignment. Older code can ignore new columns. Check MySQL DDL lock duration and available space before release. Down drops all new data; never use it on live orders. Only isolated local migration checks performed.

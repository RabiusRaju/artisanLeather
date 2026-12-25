# Rollback
Stop new checkouts and pause workers. Record the failure time and preserve intervening orders, stock movements and encryption keys. If jackets have been activated, isolate them from legacy checkout before reverting. Do not serve old checkout against active sized products.

Restore the verified prior frontend and backend artifacts together, preserving environment, public storage and database. Refresh caches and restart matching workers. Leave the additive schema in place. Verify legacy cart, inventory, orders, URLs and queue health before reopening. Reconcile any uncertain orders manually; do not replay submissions. Never run down or restore a stale dump over newer orders. Recover damaged data separately in isolation with owner approval.

# Rollback

Restore previous edge rules first, validate and reload only with approval.
Restore matching frontend and backend artifacts including old hashed chunks.
Leave nullable category columns in place. Do not run blanket rollback:
000002 cannot identify previous editorial values and 000003 can erase edits.
Compare the pre-release snapshot by ID/key and restore only affected fields
still matching generated values after review. Never replace orders or customers.
Refresh affected caches and repeat the sitemap, status and bilingual checks.

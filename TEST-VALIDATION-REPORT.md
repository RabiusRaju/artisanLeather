# Local validation
- Laravel test suite, testing environment, in-memory SQLite: 84 passed, 477 assertions. Includes Filament editing, import validation and rollback, legacy checkout, prices, stock, idempotency, enquiry rejection and measurement protection.
- Separate disposable MariaDB concurrent last-unit exercise: one 201, one 422, one order item, zero remaining stock. Not a production load test.
- Additive migration up/down exercised only on disposable schema.
- Frontend npm test: 35 passed. npm run build succeeded. npm run lint: zero errors, five warnings.
- Local browser with intercepted synthetic responses: options, chart and custom fit in English and Arabic at 390, 820 and 1440 px. See jacket-review/. These are not live orders or evidence of supplier accuracy. Some existing surrounding Arabic-page labels remain English.
- Not verified: real supplier data, live catalog ingestion, production database performance, live checkout or physical device behavior. No staging used.

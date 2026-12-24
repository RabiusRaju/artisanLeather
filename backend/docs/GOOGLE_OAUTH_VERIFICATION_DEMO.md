# Google OAuth Verification Demo

Prepared: 18 December 2026

## Verified Application Use

Artisan Leather uses Google OAuth only for its authenticated Laravel administration dashboard. The integration reads reporting data from Google Analytics property `543173496` and the Search Console URL-prefix property `https://artisanleatherom.com/`. It does not modify either property, send analytics events, or access unrelated Google account data.

The implementation requests only:

- `https://www.googleapis.com/auth/analytics.readonly`
- `https://www.googleapis.com/auth/webmasters.readonly`

The locally issued verification credential was confirmed to contain exactly these scopes. The credential is stored outside the public web root with mode `600`; screenshots and recordings must never show its file contents, OAuth client secret, authorization URL, authorization code, refresh token, access token, passwords, or environment files.

## Scope Justification

### Google Analytics Data API — `analytics.readonly`

Artisan Leather needs read-only access to its own Google Analytics 4 property so authorized administrators can view website performance in the private Web Analytics dashboard. The application retrieves aggregate sessions, users, new users, page views, bounce rate, average session duration, conversions, top page paths, device categories, and visitor countries for selected date ranges. This information is used only to understand storefront usage and improve the Artisan Leather website and customer journey. The application does not edit the Analytics property, create tracking configuration, access advertising profiles, or share Google Analytics data with third parties. A narrower Google Analytics scope cannot provide the reporting data required by this dashboard.

### Search Console API — `webmasters.readonly`

Artisan Leather needs read-only access to its verified Search Console property so authorized administrators can view aggregate organic-search performance in the same private dashboard. The application retrieves dates, search queries, clicks, impressions, click-through rate, and average position for `https://artisanleatherom.com/`. This information is used only to monitor and improve the website's search visibility and content. The application does not submit sitemaps, modify properties, change indexing, or share Search Console data with third parties. The read-only scope is the minimum Search Console permission that supports these reports.

## Demonstration Environment

- Use a local or access-protected staging environment only.
- Use a disposable demonstration database populated from read-only API calls.
- Keep `GA4_MEASUREMENT_ENABLED=false` and `GA4_ALLOW_NON_PRODUCTION_EVENTS=false`.
- Do not enable scheduled production synchronization during the recording.
- Do not use production passwords or display production environment configuration.
- The fresh verification credential is for local verification only. Generate and install a separate protected production credential only after explicit deployment approval.

## Recording Preparation

1. Set the Google consent-screen language to English.
2. Close email, password-manager, developer-tool, terminal, and notification windows.
3. Use a clean browser profile and hide bookmarks or personal account details where practical.
4. Confirm the OAuth app name, logo, homepage, privacy policy, and terms links match the submitted application.
5. Confirm only the two read-only scopes are configured.
6. Prepare the local dashboard with actual reporting data and no production event delivery.
7. Never open the OAuth client JSON, authorized-user JSON, `.env`, application logs, or browser storage during the recording.

## English Screen Recording Script

Target duration: approximately 4–6 minutes.

### 0:00–0:25 — Introduction

> This video demonstrates the Artisan Leather OAuth integration submitted from Google Cloud project artisan-leather-499016. Artisan Leather is a leather goods business based in Muscat, Oman. The integration is used only by authorized administrators to view read-only Google Analytics and Search Console reporting inside the private Laravel administration dashboard.

Show the public homepage and then the public Privacy Policy link. Do not sign in to the admin panel yet.

### 0:25–0:55 — Start the authorization flow

Show the application action that starts the secure local OAuth authorization flow. Explain:

> The application uses OAuth 2.0 authorization code flow with PKCE, a random state value, a localhost loopback redirect, and offline access. Credentials are stored outside the public web root. The application requests only Google Analytics read-only and Search Console read-only access.

Do not show the terminal output or authorization URL closely enough to expose parameters.

### 0:55–1:50 — Complete OAuth consent

On the English Google consent screen:

1. Show the Artisan Leather application name and verified branding.
2. Select the authorized Artisan Leather Google account.
3. Show the complete consent screen.
4. Expand and clearly show the requested permissions.
5. Confirm that the permissions are read-only Google Analytics and read-only Search Console access.
6. Approve the permissions.
7. Show the localhost `Authorization received` page.

Narration:

> The user explicitly grants the two read-only permissions. The integration cannot edit Analytics, alter Search Console, submit sitemaps, or modify website indexing.

### 1:50–2:20 — Open the private dashboard

Sign in to the local or access-protected demonstration admin panel using a temporary demonstration account. Open **Analytics → Web Analytics**.

> The reporting dashboard is available only to an authenticated administrator. It displays aggregate business reporting and does not expose OAuth credentials or individual customer information.

### 2:20–3:20 — Demonstrate Google Analytics usage

Show the date-range selector and the following sections:

- Sessions, users, and new users.
- Visitors trend.
- Top pages.
- Device split.
- Top countries.

Narration:

> These sections use the Google Analytics Data API and the analytics.readonly scope. The application reads aggregate reporting metrics from property 543173496. The data is used to understand storefront performance and improve the website. The application does not change the Analytics property or send events through this reporting authorization.

### 3:20–4:15 — Demonstrate Search Console usage

Show:

- Google clicks.
- Google impressions.
- Click-through rate.
- Average position.
- Search performance trend.
- Top search keywords.

Narration:

> These sections use the Search Console API and the webmasters.readonly scope for the verified property https://artisanleatherom.com/. The application reads aggregate search queries, clicks, impressions, click-through rate, and average position. It cannot submit sitemaps, modify the property, or change indexing.

### 4:15–4:50 — Privacy and storage explanation

Return to the public Privacy Policy and show the Google API data section after it has been approved and published.

> Google API data is used only to provide this administrator-facing reporting feature. Access credentials are encrypted in transit and stored in a protected server file outside the public web root. Reporting data is not sold, used for advertising, or transferred to third parties. Access can be revoked from the user's Google Account, after which the stored credential is removed or replaced.

### 4:50–5:10 — Closing

> This concludes the end-to-end OAuth grant and feature demonstration. The application requests the minimum read-only permissions required for its private Google Analytics and Search Console dashboard.

## Privacy Policy Gap

The current public Privacy Policy mentions cookies, analytics tools, IT providers, and general retention, but it does not specifically explain the OAuth-connected Google API reporting feature. Before submitting sensitive-scope verification, add an approved section that clearly states:

- which Google user data is accessed;
- that access is read-only and limited to the authorized GA4 and Search Console properties;
- the dashboard purpose and authorized-admin access;
- where credentials and synchronized aggregate reports are stored;
- retention and deletion/revocation procedures;
- that Google API data is not sold, used for advertising, or shared except as necessary to operate the feature;
- compliance with the Google API Services User Data Policy, including Limited Use requirements.

Suggested owner/legal-review draft:

> **Google API Reporting Data**  
> When an authorized administrator connects Artisan Leather to Google Analytics and Google Search Console, we request read-only access to reporting data for the Artisan Leather properties selected by that administrator. This may include aggregate sessions, users, page performance, device categories, countries, search queries, impressions, clicks, click-through rate, and average search position. We use this information only to provide and improve the private Artisan Leather reporting dashboard and website experience. OAuth credentials are stored securely outside the public website, and access to synchronized reports is restricted to authorized administrators. We do not sell Google user data, use it for advertising, or transfer it to third parties except where required to securely operate this feature. Access may be revoked through the administrator's Google Account; after revocation, the connected credential is removed or replaced according to our retention and security procedures. Artisan Leather's use and transfer of information received from Google APIs adheres to the Google API Services User Data Policy, including the Limited Use requirements.

This wording requires owner/legal approval before changing the production policy. Updating the privacy-policy URL or material OAuth consent-screen information may require Google re-verification.

## Evidence Checklist

- Fresh authorized-user credential generated successfully with mode `600`.
- Token metadata confirmed exactly the two approved read-only scopes.
- GA4 property `543173496` returned real sessions, users, page, device, and country data.
- Search Console property `https://artisanleatherom.com/` returned real clicks, impressions, CTR, position, and query data.
- Existing dashboard rendered actual synchronized data from an isolated disposable database.
- Measurement Protocol remained disabled in the demonstration environment.
- OAuth secrets and tokens were excluded from screenshots and output.

## Official References

- Google OAuth verification requirements: https://support.google.com/cloud/answer/13464321
- Submitting an app for verification: https://support.google.com/cloud/answer/13461325
- Google API Services User Data Policy: https://developers.google.com/terms/api-services-user-data-policy
- Google Analytics Data API: https://developers.google.com/analytics/devguides/reporting/data/v1
- Search Console OAuth authorization: https://developers.google.com/webmaster-tools/v1/how-tos/authorizing

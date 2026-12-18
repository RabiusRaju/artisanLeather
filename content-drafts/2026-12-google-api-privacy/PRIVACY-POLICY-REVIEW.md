# Artisan Leather Google API Privacy Disclosure Review

Prepared: 18 December 2026  
Status: wording review only; not applied to staging or production

## Proposed Change Summary

Keep the existing Privacy Policy title, slug, URL, seven sections, order, and unrelated wording unchanged. Add one bilingual section after **Cookies** and before **Sharing Your Information**. Update the `last_updated` label only when the owner approves and the section is actually published.

## Existing and Proposed Policy Side by Side

| Position | Existing production policy | Proposed reviewed policy |
|---|---|---|
| 1 | Introduction / مقدمة | Unchanged |
| 2 | Information We Collect / المعلومات التي نجمعها | Unchanged |
| 3 | How We Use Your Information / كيف نستخدم معلوماتك | Unchanged |
| 4 | Cookies / ملفات تعريف الارتباط | Unchanged |
| 5 | Sharing Your Information / مشاركة معلوماتك | Move to position 6 without changing its text |
| 6 | Data Retention / الاحتفاظ بالبيانات | Move to position 7 without changing its text |
| 7 | Your Rights / حقوقك | Move to position 8 without changing its text |
| New | No Google API-specific disclosure | Add **Google Analytics and Search Console Reporting / تقارير Google Analytics وGoogle Search Console** at position 5 |

No existing section should be deleted, rewritten, merged, or replaced as part of this proposal.

## Proposed English Section

**Heading**

Google Analytics and Search Console Reporting

**Body**

When an authorized Artisan Leather administrator connects our reporting dashboard to Google, we request read-only access to the Google Analytics and Google Search Console properties that the administrator is permitted to access. For our website, this reporting data may include aggregate sessions, users, new users, page views, page paths, bounce rate, session duration, conversions, device categories, countries, search queries, impressions, clicks, click-through rate, and average search position.

We use this Google API data only to provide and improve the private Artisan Leather analytics dashboard, understand website performance, measure our own organic and internal marketing performance, monitor organic search visibility, and improve our website and customer journey. This internal performance reporting is not targeted advertising or retargeting, and we do not share Google API data with advertising networks or advertising platforms for those purposes. The reporting connection cannot edit Google Analytics, modify Search Console, submit sitemaps, or change indexing. Access to the dashboard is restricted to authorized administrators.

OAuth credentials are transmitted using HTTPS and stored in a server file outside the public website with restricted operating-system permissions. Access tokens are refreshed when required and are not intentionally written to application logs. Synchronized reporting data is stored in our application database. We retain the credential and synchronized reporting data while they are needed for this reporting purpose or to meet applicable legal, security, and reporting requirements. The current system has no fixed automatic deletion schedule and does not provide automatic self-service deletion. Retention, revocation, and deletion requests are reviewed and handled manually by an authorized administrator.

An administrator may revoke Artisan Leather's access at any time through the security settings of the connected Google Account. Revocation prevents future API access after the existing authorization can no longer be refreshed, but it does not automatically delete the credential file or previously synchronized reporting records from our systems. Requests to access or delete Google API-related data may be sent to artisanleatherom@gmail.com. After verifying and approving a request, or where deletion is required by applicable law, an authorized administrator manually disables the reporting connection and removes the applicable stored credential and reporting records, subject to any lawful retention requirement.

We do not sell Google user data, use it for targeted advertising or retargeting, share it with advertising networks or advertising platforms, use it to determine creditworthiness, transfer it for unrelated purposes, or use it to train generalized artificial-intelligence or machine-learning models. We do not disclose Google API data to third parties except service providers acting on our behalf where necessary to host, maintain, or protect this reporting feature, subject to appropriate confidentiality and security obligations. Artisan Leather's use and transfer of information received from Google APIs adheres to the Google API Services User Data Policy, including the Limited Use requirements: https://developers.google.com/terms/api-services-user-data-policy.

## Proposed Arabic Section

**Heading**

تقارير Google Analytics وGoogle Search Console

**Body**

عندما يقوم مسؤول مخوّل لدى Artisan Leather بربط لوحة التقارير الخاصة بنا بخدمات Google، فإننا نطلب صلاحية قراءة فقط لبيانات Google Analytics وGoogle Search Console التي يملك ذلك المسؤول صلاحية الوصول إليها. وبالنسبة إلى موقعنا الإلكتروني، قد تشمل بيانات التقارير المجمعة: الجلسات، والمستخدمين، والمستخدمين الجدد، ومشاهدات الصفحات، ومسارات الصفحات، ومعدل الارتداد، ومدة الجلسة، والتحويلات، وفئات الأجهزة، والبلدان، وعبارات البحث، ومرات الظهور، والنقرات، ونسبة النقر إلى الظهور، ومتوسط موضع الظهور في نتائج البحث.

نستخدم بيانات Google API هذه فقط لتوفير لوحة تحليلات Artisan Leather الخاصة وتحسينها، وفهم أداء الموقع الإلكتروني، وقياس أداء التسويق العضوي والداخلي الخاص بنا، ومراقبة الظهور في نتائج البحث المجانية، وتحسين موقعنا وتجربة العملاء. ولا يُعد هذا التقرير الداخلي للأداء إعلانًا موجّهًا أو إعادة استهداف إعلاني، كما أننا لا نشارك بيانات Google API مع شبكات أو منصات الإعلانات لهذه الأغراض. لا يسمح اتصال التقارير بتعديل Google Analytics أو تغيير Google Search Console أو إرسال خرائط الموقع أو تغيير الفهرسة. ويقتصر الوصول إلى لوحة التقارير على المسؤولين المخوّلين.

تُنقل بيانات اعتماد OAuth عبر HTTPS، وتُخزَّن في ملف على الخادم خارج الموقع العام، مع تقييد صلاحيات الوصول على مستوى نظام التشغيل. ويتم تجديد رموز الوصول عند الحاجة، ولا نقوم عمدًا بكتابتها في سجلات التطبيق. وتُخزَّن بيانات التقارير المتزامنة في قاعدة بيانات التطبيق. نحتفظ ببيانات الاعتماد وبيانات التقارير المتزامنة ما دامت ضرورية لغرض إعداد هذه التقارير أو للوفاء بالمتطلبات القانونية أو الأمنية أو متطلبات إعداد التقارير المعمول بها. لا يطبق النظام حاليًا مدة حذف تلقائية ثابتة، ولا يوفر حذفًا تلقائيًا بالخدمة الذاتية. وتُراجع طلبات الاحتفاظ وإلغاء الصلاحية والحذف وتُعالج يدويًا بواسطة مسؤول مخوّل.

يمكن للمسؤول إلغاء وصول Artisan Leather في أي وقت من خلال إعدادات الأمان في حساب Google المرتبط. ويمنع إلغاء الصلاحية الوصول المستقبلي عبر واجهات Google API بعد تعذر تجديد التفويض القائم، لكنه لا يحذف تلقائيًا ملف بيانات الاعتماد أو سجلات التقارير التي تمت مزامنتها سابقًا من أنظمتنا. ويمكن إرسال طلبات الوصول إلى البيانات المرتبطة بواجهات Google API أو حذفها إلى artisanleatherom@gmail.com. وبعد التحقق من الطلب والموافقة عليه، أو عندما يقتضي القانون المعمول به الحذف، يقوم مسؤول مخوّل يدويًا بتعطيل اتصال التقارير وإزالة بيانات الاعتماد وسجلات التقارير المعنية، مع مراعاة أي متطلبات قانونية للاحتفاظ بالبيانات.

نحن لا نبيع بيانات مستخدمي Google، ولا نستخدمها للإعلانات الموجّهة أو إعادة الاستهداف الإعلاني، ولا نشاركها مع شبكات أو منصات الإعلانات، ولا نستخدمها لتحديد الجدارة الائتمانية، ولا ننقلها لأغراض غير مرتبطة بالخدمة، ولا نستخدمها لتدريب نماذج ذكاء اصطناعي أو تعلم آلي عامة. ولا نفصح عن بيانات Google API لأطراف ثالثة، باستثناء مقدمي الخدمات الذين يعملون نيابة عنا عند الضرورة لاستضافة ميزة التقارير هذه أو صيانتها أو حمايتها، وذلك وفق التزامات مناسبة بالسرية والأمان. يلتزم استخدام Artisan Leather للمعلومات الواردة من واجهات Google API ونقلها بسياسة بيانات المستخدم لخدمات Google API، بما في ذلك متطلبات الاستخدام المحدود: https://developers.google.com/terms/api-services-user-data-policy.

## Implementation Accuracy Review

### Data access

- GA4 property configured for verification: `543173496`.
- Search Console URL-prefix property: `https://artisanleatherom.com/`.
- OAuth scopes are exactly `analytics.readonly` and `webmasters.readonly`.
- GA4 reads aggregate daily performance, page paths, device categories, and countries.
- Search Console reads dates and search queries with clicks, impressions, CTR, and average position.
- The integration has no Analytics edit scope and no Search Console write scope.

### Purpose and dashboard access

- Data is displayed in the authenticated Filament **Web Analytics** dashboard.
- Data supports website-performance and organic-search reporting.
- The dashboard also combines Google reporting with local order/revenue totals; this does not send order data to Google through the reporting OAuth connection.

### Storage and security

- The authorized-user JSON contains the OAuth client ID, client secret, and refresh token.
- It is stored outside `public/` and validated for restrictive filesystem permissions.
- The verified local file mode is `600`; the documented VPS mode is root-owned with group-read access and no world access.
- Google API transport uses HTTPS through Google's official PHP clients.
- Access tokens are refreshed automatically and used in memory.
- Authentication errors are sanitized before application logging.
- Synchronized aggregate data is stored in Laravel analytics tables in the application database.
- The application does not currently implement field-level encryption for the authorized-user JSON; the policy must not claim that the credential is encrypted at rest.

### Retention and deletion limitation

- There is currently no automated pruning period for synchronized analytics tables.
- There is currently no self-service Google disconnect/delete button.
- Revoking the grant in the Google Account causes future refresh attempts to fail, but it does not automatically delete the credential file or previously synchronized database rows.
- The proposed wording therefore describes an administrative removal process, not automatic deletion.
- Before publication, the owner must accept responsibility for handling revocation/deletion requests and define when synchronized records are no longer required.

### Limited Use

The current implementation uses Google API data only for the prominent administrator-facing reporting dashboard. No code was found that sells the data, transfers it for advertising, uses it for credit decisions, or sends it to generalized AI-model training. The proposed disclosure follows the Google API Services User Data Policy Limited Use principles while avoiding claims not supported by the implementation.

## Staging Preview Plan After Wording Approval

1. Back up only the staging `privacy` legal-page record.
2. Verify the active database is exactly `artisan_leather_staging`.
3. Append the approved bilingual section after Cookies; preserve all existing section values and order otherwise.
4. Change `last_updated` only to the owner-approved label.
5. Save through the existing Filament Legal Page editor or an explicitly approved staging-only controlled update.
6. Verify the API response and record hash before and after the single-record update.
7. Verify `/privacy` in English and `?lang=ar` in Arabic.
8. Verify desktop and mobile rendering, Arabic RTL, headings, paragraph spacing, footer link, canonical, robots directives, and staging noindex protection.
9. Confirm Terms, Returns, all slugs, and unrelated legal records are unchanged.
10. Do not promote the record to production without a separate approval and production backup/rollback plan.

## Review Decision Required

Before staging preview, approve or revise:

1. The English wording.
2. The Arabic wording.
3. The administrative deletion commitment.
4. The retention statement, given that no fixed automated retention period currently exists.
5. Whether service-provider disclosure is sufficiently specific for Artisan Leather's hosting and maintenance arrangements.


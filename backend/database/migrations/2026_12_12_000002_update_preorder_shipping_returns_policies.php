<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $returnPolicy = 'Ready-to-ship items may be returned within 7 days of delivery if unused, unworn, unaltered, and in their original condition and packaging. Made-to-order items cannot be returned or exchanged once production has started. Damaged, defective, or incorrect items are eligible for replacement or a full refund.';
        $returnPolicyAr = 'يمكن إرجاع المنتجات الجاهزة للشحن خلال 7 أيام من تاريخ التوصيل إذا كانت غير مستخدمة وغير معدلة وفي حالتها وتغليفها الأصليين. لا يمكن إرجاع أو استبدال المنتجات المصنوعة حسب الطلب بعد بدء الإنتاج. المنتجات التالفة أو المعيبة أو غير الصحيحة مؤهلة للاستبدال أو استرداد كامل المبلغ.';

        DB::table('settings')->updateOrInsert(
            ['key' => 'orders.return_policy'],
            ['group' => 'general', 'value' => $returnPolicy, 'type' => 'textarea', 'label' => 'Return Policy', 'updated_at' => $now, 'created_at' => $now]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'orders.return_policy_ar'],
            ['group' => 'general', 'value' => $returnPolicyAr, 'type' => 'textarea', 'label' => 'Return Policy Ar', 'updated_at' => $now, 'created_at' => $now]
        );

        DB::table('legal_pages')->where('slug', 'returns')->update([
            'last_updated' => 'December 2026',
            'sections' => json_encode($this->returnSections(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => $now,
        ]);

        $terms = DB::table('legal_pages')->where('slug', 'terms')->first();
        if ($terms) {
            $sections = json_decode($terms->sections ?: '[]', true) ?: [];
            $headings = collect($sections)->pluck('heading')->all();

            foreach ($this->additionalTermsSections() as $section) {
                if (! in_array($section['heading'], $headings, true)) {
                    $sections[] = $section;
                }
            }

            DB::table('legal_pages')->where('slug', 'terms')->update([
                'last_updated' => 'December 2026',
                'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['orders.return_policy', 'orders.return_policy_ar'])->update([
            'value' => null,
            'updated_at' => now(),
        ]);

        $terms = DB::table('legal_pages')->where('slug', 'terms')->first();
        if ($terms) {
            $remove = collect($this->additionalTermsSections())->pluck('heading')->all();
            $sections = collect(json_decode($terms->sections ?: '[]', true) ?: [])
                ->reject(fn (array $section) => in_array($section['heading'] ?? '', $remove, true))
                ->values()
                ->all();

            DB::table('legal_pages')->where('slug', 'terms')->update([
                'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);
        }
    }

    private function returnSections(): array
    {
        return [
            [
                'heading' => 'Ready-to-Ship Returns',
                'heading_ar' => 'إرجاع المنتجات الجاهزة للشحن',
                'body' => "Ready-to-ship items may be returned within 7 days of delivery. To qualify, the item must be unused, unworn, unaltered, in its original condition and packaging, and accompanied by the order number or confirmation. Delivery charges are not refundable unless the return is caused by our error or a manufacturing defect.",
                'body_ar' => 'يمكن إرجاع المنتجات الجاهزة للشحن خلال 7 أيام من تاريخ التوصيل. يجب أن يكون المنتج غير مستخدم وغير ملبوس وغير معدل وفي حالته وتغليفه الأصليين، مع تقديم رقم الطلب أو تأكيده. رسوم التوصيل غير قابلة للاسترداد إلا إذا كان الإرجاع بسبب خطأ من جانبنا أو عيب في التصنيع.',
            ],
            [
                'heading' => 'Made-to-Order Requests and Payment',
                'heading_ar' => 'طلبات المنتجات المصنوعة حسب الطلب والدفع',
                'body' => "Submitting a made-to-order request does not require immediate payment. We will contact you to confirm availability, product details, total price, delivery charges, and the estimated preparation and delivery timeline. Production begins only after you approve these details and complete payment.",
                'body_ar' => 'لا يتطلب إرسال طلب منتج مصنوع حسب الطلب دفعاً فورياً. سنتواصل معك لتأكيد التوفر وتفاصيل المنتج والسعر الإجمالي ورسوم التوصيل والمدة المتوقعة للتجهيز والتوصيل. يبدأ الإنتاج فقط بعد موافقتك على هذه التفاصيل وإتمام الدفع.',
            ],
            [
                'heading' => 'Made-to-Order Cancellations and Returns',
                'heading_ar' => 'إلغاء وإرجاع المنتجات المصنوعة حسب الطلب',
                'body' => "A made-to-order request may be cancelled before production begins. Once production has started, the order cannot be cancelled, refunded, returned, or exchanged, including non-personalised made-to-order items, except where the item is damaged, defective, or different from the confirmed order. Your statutory rights under applicable Omani law remain unaffected.",
                'body_ar' => 'يمكن إلغاء طلب المنتج المصنوع حسب الطلب قبل بدء الإنتاج. بعد بدء الإنتاج، لا يمكن إلغاء الطلب أو استرداد قيمته أو إرجاعه أو استبداله، بما في ذلك المنتجات غير المخصصة المصنوعة حسب الطلب، إلا إذا كان المنتج تالفاً أو معيباً أو مختلفاً عن الطلب المؤكد. تظل حقوقك النظامية بموجب القوانين المعمول بها في سلطنة عُمان محفوظة.',
            ],
            [
                'heading' => 'How to Request a Return',
                'heading_ar' => 'كيفية طلب الإرجاع',
                'body' => "Contact us by WhatsApp or email within the applicable return period and provide your order number, the reason for the request, and clear photographs where relevant. We will confirm eligibility and provide collection or drop-off instructions. Do not return an item before receiving our instructions.",
                'body_ar' => 'تواصل معنا عبر واتساب أو البريد الإلكتروني خلال مدة الإرجاع المطبقة، وقدم رقم الطلب وسبب الطلب وصوراً واضحة عند الحاجة. سنؤكد أهلية الإرجاع ونقدم تعليمات الاستلام أو التسليم. يرجى عدم إعادة المنتج قبل استلام تعليماتنا.',
            ],
            [
                'heading' => 'Damaged, Defective, or Incorrect Items',
                'heading_ar' => 'المنتجات التالفة أو المعيبة أو غير الصحيحة',
                'body' => "If an item arrives damaged, has a manufacturing defect, or differs from the confirmed order, contact us within 24 hours of delivery with clear photographs. Once verified, we will offer a replacement or a full refund and cover the related return or collection cost. Natural grain, colour variation, pull-up marks, and patina in genuine leather are characteristics of the material and are not normally considered defects.",
                'body_ar' => 'إذا وصل المنتج تالفاً أو به عيب في التصنيع أو مختلفاً عن الطلب المؤكد، فتواصل معنا خلال 24 ساعة من التوصيل مع صور واضحة. بعد التحقق، سنوفر بديلاً أو استرداداً كاملاً للمبلغ ونتحمل تكلفة الإرجاع أو الاستلام المرتبطة بذلك. اختلافات الحبيبات واللون وعلامات السحب والعتق الطبيعي في الجلد الطبيعي هي من خصائص المادة ولا تعتبر عادةً عيوباً.',
            ],
            [
                'heading' => 'Refunds and Delivery Charges',
                'heading_ar' => 'المبالغ المستردة ورسوم التوصيل',
                'body' => "Approved refunds are processed within 5–7 business days to the original payment method where possible. Bank or payment-provider processing times may vary. Delivery charges apply to Oman and GCC orders and are confirmed based on the destination and courier service. Original and return delivery charges are the customer's responsibility unless the return is caused by our error, a manufacturing defect, or an incorrect item.",
                'body_ar' => 'تتم معالجة المبالغ المستردة المعتمدة خلال 5–7 أيام عمل إلى وسيلة الدفع الأصلية حيثما أمكن، وقد تختلف مدة المعالجة لدى البنك أو مزود الدفع. تطبق رسوم التوصيل على طلبات سلطنة عُمان ودول الخليج ويتم تأكيدها حسب الوجهة وخدمة الشحن. يتحمل العميل رسوم التوصيل الأصلية ورسوم الإرجاع إلا إذا كان الإرجاع بسبب خطأ من جانبنا أو عيب في التصنيع أو إرسال منتج غير صحيح.',
            ],
        ];
    }

    private function additionalTermsSections(): array
    {
        return [
            [
                'heading' => 'Ready-to-Ship and Made-to-Order Products',
                'heading_ar' => 'المنتجات الجاهزة للشحن والمصنوعة حسب الطلب',
                'body' => "Ready-to-ship products are prepared for delivery after the order is accepted. Made-to-order products are produced or sourced after your request is confirmed. Product availability, specifications, total price, delivery charges, and estimated timing must be agreed before payment and production begin.",
                'body_ar' => 'يتم تجهيز المنتجات الجاهزة للشحن للتوصيل بعد قبول الطلب. أما المنتجات المصنوعة حسب الطلب فيتم تصنيعها أو توفيرها بعد تأكيد طلبك. يجب الاتفاق على توفر المنتج ومواصفاته والسعر الإجمالي ورسوم التوصيل والمدة المتوقعة قبل الدفع وبدء الإنتاج.',
            ],
            [
                'heading' => 'Made-to-Order Cancellation',
                'heading_ar' => 'إلغاء المنتجات المصنوعة حسب الطلب',
                'body' => "You may cancel a made-to-order request before production begins. Once production has started, the order cannot be cancelled or refunded and the item cannot be returned or exchanged, except where it is damaged, defective, or different from the confirmed order. We will tell you when production is scheduled to begin.",
                'body_ar' => 'يمكنك إلغاء طلب المنتج المصنوع حسب الطلب قبل بدء الإنتاج. بعد بدء الإنتاج، لا يمكن إلغاء الطلب أو استرداد قيمته ولا يمكن إرجاع المنتج أو استبداله، إلا إذا كان تالفاً أو معيباً أو مختلفاً عن الطلب المؤكد. سنبلغك بموعد بدء الإنتاج.',
            ],
            [
                'heading' => 'Handmade Leather Characteristics',
                'heading_ar' => 'خصائص المنتجات الجلدية المصنوعة يدوياً',
                'body' => "Handmade genuine-leather products may show natural differences in grain, shade, pull-up effect, texture, stitching, and patina. Product photographs represent the overall design and colour, but small natural variations are expected and are not normally defects.",
                'body_ar' => 'قد تظهر في المنتجات المصنوعة يدوياً من الجلد الطبيعي اختلافات طبيعية في الحبيبات ودرجة اللون وتأثير السحب والملمس والخياطة والعتق. تمثل صور المنتج التصميم واللون العامين، ولكن الاختلافات الطبيعية البسيطة متوقعة ولا تعتبر عادةً عيوباً.',
            ],
            [
                'heading' => 'Delivery Charges and Timelines',
                'heading_ar' => 'رسوم ومدة التوصيل',
                'body' => "Delivery is not free. Charges are confirmed according to the destination and available courier service. Ready-to-ship orders are normally delivered within 2–3 business days across Oman, but this is an estimate. Made-to-order preparation and delivery times vary by product and are confirmed with you before payment and production. Courier, customs, and circumstances outside our control may cause delays.",
                'body_ar' => 'التوصيل ليس مجانياً. يتم تأكيد الرسوم حسب الوجهة وخدمة الشحن المتاحة. يتم عادةً توصيل الطلبات الجاهزة للشحن خلال 2–3 أيام عمل داخل سلطنة عُمان، ولكن هذه مدة تقديرية. تختلف مدة تجهيز وتوصيل المنتجات المصنوعة حسب الطلب حسب المنتج ويتم تأكيدها معك قبل الدفع وبدء الإنتاج. قد تتسبب شركات الشحن أو الإجراءات الجمركية أو الظروف الخارجة عن سيطرتنا في حدوث تأخير.',
            ],
        ];
    }
};

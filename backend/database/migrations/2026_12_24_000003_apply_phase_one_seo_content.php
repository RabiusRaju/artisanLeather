<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const HOMEPAGE = [
        'homepage.seo.meta_title' => 'Leather Wallets & Leather Goods in Oman | Artisan Leather',
        'homepage.seo.meta_description' => 'Explore genuine leather wallets, card holders, bags, belts and accessories from Artisan Leather, an online leather goods brand based in Muscat, Oman.',
        'homepage.seo.meta_title_ar' => 'منتجات ومحافظ جلدية في عُمان | أرتيزان ليذر',
        'homepage.seo.meta_description_ar' => 'استكشف محافظ وحاملات بطاقات وحقائب وأحزمة وإكسسوارات من الجلد الطبيعي من أرتيزان ليذر، علامة تجارية إلكترونية مقرها مسقط، عُمان.',
    ];

    private const PREVIOUS_HOMEPAGE = [
        'homepage.seo.meta_title' => 'Artisan Leather | Premium Leather Wallets, Bags & Accessories',
        'homepage.seo.meta_description' => 'Discover premium handcrafted leather wallets, bags, belts and accessories from Artisan Leather in Muscat, Oman, with GCC-wide delivery.',
        'homepage.seo.meta_title_ar' => 'أرتيزان ليذر | محافظ وحقائب وإكسسوارات جلدية فاخرة',
        'homepage.seo.meta_description_ar' => 'اكتشف محافظ وحقائب وأحزمة وإكسسوارات جلدية فاخرة من أرتيزان ليذر في مسقط، عُمان، مع التوصيل إلى دول الخليج.',
    ];

    private const CATEGORY_CONTENT = [
        'wallets' => [
            'selection_guide' => 'Compare bifold wallets, slim wallets, card holders and money-clip designs by capacity, dimensions and current availability. Each product page identifies whether the item is in stock or available by pre-order.',
            'selection_guide_ar' => 'قارن بين المحافظ ثنائية الطي والمحافظ النحيفة وحاملات البطاقات وتصاميم مشبك النقود حسب السعة والأبعاد وحالة التوفر. توضّح صفحة كل منتج ما إذا كان متوفراً أو بالطلب المسبق.',
            'related_links' => [
                ['label' => 'Frequently Asked Questions About Leather Wallets', 'label_ar' => 'الأسئلة الشائعة حول المحافظ الجلدية', 'url' => '/blog/frequently-asked-questions-about-leather-wallets'],
                ['label' => 'Slim Bifold Leather Wallet Guide', 'label_ar' => 'دليل اختيار المحفظة الجلدية النحيفة', 'url' => '/blog/slim-bifold-leather-wallet-guide'],
            ],
        ],
        'bags' => [
            'selection_guide' => 'Choose a bag by intended use, listed dimensions, carrying format and availability. Review each product page for verified material details and whether the design is in stock or available by pre-order.',
            'selection_guide_ar' => 'اختر الحقيبة حسب الاستخدام المقصود والأبعاد وطريقة الحمل وحالة التوفر. راجع صفحة كل منتج لمعرفة تفاصيل الخامة الموثقة وما إذا كان متوفراً أو بالطلب المسبق.',
            'related_links' => [
                ['label' => 'Leather Travel Bag Sizes', 'label_ar' => 'دليل مقاسات حقائب السفر الجلدية', 'url' => '/blog/leather-travel-bag-sizes-day-bag-weekender-duffel'],
                ['label' => 'Business Travel Luggage Tips', 'label_ar' => 'نصائح حقائب سفر العمل', 'url' => '/blog/business-travel-luggage-tips'],
            ],
        ],
        'belts' => [
            'selection_guide' => 'Review the listed width, length, colour and leather specification before choosing a belt. Availability is shown on each product page.',
            'selection_guide_ar' => 'راجع العرض والطول واللون ومواصفات الجلد المدرجة قبل اختيار الحزام. تظهر حالة التوفر في صفحة كل منتج.',
            'related_links' => [],
        ],
        'accessories' => [
            'selection_guide' => 'Compare accessories by purpose, dimensions, material and current availability. Product pages distinguish available stock from pre-order items.',
            'selection_guide_ar' => 'قارن الإكسسوارات حسب الاستخدام والأبعاد والخامة وحالة التوفر الحالية. تميّز صفحات المنتجات بين المخزون المتوفر والمنتجات بالطلب المسبق.',
            'related_links' => [],
        ],
    ];

    public function up(): void
    {
        foreach (self::HOMEPAGE as $key => $value) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', self::PREVIOUS_HOMEPAGE[$key])
                ->update(['value' => $value]);
        }

        foreach (self::CATEGORY_CONTENT as $slug => $content) {
            DB::table('categories')->where('slug', $slug)->update([
                'selection_guide' => $content['selection_guide'],
                'selection_guide_ar' => $content['selection_guide_ar'],
                'related_links' => json_encode($content['related_links'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
    }

    public function down(): void
    {
        foreach (self::HOMEPAGE as $key => $value) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', $value)
                ->update(['value' => self::PREVIOUS_HOMEPAGE[$key]]);
        }

        foreach (self::CATEGORY_CONTENT as $slug => $content) {
            DB::table('categories')
                ->where('slug', $slug)
                ->where('selection_guide', $content['selection_guide'])
                ->update([
                    'selection_guide' => null,
                    'selection_guide_ar' => null,
                    'related_links' => null,
                ]);
        }
    }
};

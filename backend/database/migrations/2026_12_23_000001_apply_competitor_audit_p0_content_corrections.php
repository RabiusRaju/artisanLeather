<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FOOTER_AR = 'منتجات فاخرة من الجلد الطبيعي، مختارة بعناية لجودتها وتصميمها الخالد. علامة تجارية مقرها عُمان.';

    private const CATEGORIES = [
        'wallets' => [
            'meta_title' => "Men's Leather Wallets, Delivered in Oman | Artisan Leather",
            'meta_title_ar' => 'محافظ جلد طبيعي رجالية بتوصيل في عُمان | أرتيزان ليذر',
            'meta_description' => 'Compare leather bifold wallets, coin pocket wallets and card holders. See leather type, card slots and price in OMR. Delivery across Oman.',
            'meta_description_ar' => 'قارن بين المحافظ الجلدية ثنائية الطي ومحافظ جيب العملات وحاملات البطاقات. نوع الجلد وعدد الجيوب والسعر بالريال العُماني، مع التوصيل داخل عُمان.',
        ],
        'bags' => [
            'meta_title' => 'Leather Bags by Pre-Order in Oman | Artisan Leather',
            'meta_title_ar' => 'حقائب جلدية بالطلب المسبق في عُمان | أرتيزان ليذر',
            'meta_description' => 'Leather totes, messenger bags, duffels and travel bags, available by pre-order. Check size, material and lead time before you order. Delivery across Oman.',
            'meta_description_ar' => 'حقائب توت وكتف وسفر ودفل من الجلد بالطلب المسبق. راجع المقاس والخامة ومدة التجهيز قبل الطلب، مع التوصيل داخل عُمان.',
        ],
        'belts' => [
            'meta_title' => 'Leather Belts by Pre-Order in Oman | Artisan Leather',
            'meta_title_ar' => 'أحزمة جلدية بالطلب المسبق في عُمان | أرتيزان ليذر',
            'meta_description' => 'Leather belts for men and women in dress and casual styles, by pre-order. Compare width, buckle and sizing before you order. Delivery across Oman.',
            'meta_description_ar' => 'أحزمة جلدية رجالية ونسائية رسمية وكاجوال بالطلب المسبق. قارن العرض والإبزيم وطريقة القياس قبل الطلب، مع التوصيل داخل عُمان.',
        ],
        'accessories' => [
            'meta_title' => 'Leather Accessories by Pre-Order in Oman | Artisan Leather',
            'meta_title_ar' => 'إكسسوارات جلدية بالطلب المسبق في عُمان | أرتيزان ليذر',
            'meta_description' => 'Leather passport holders, laptop sleeves, desk pads and pen cases, by pre-order for work and travel. Delivery across Oman.',
            'meta_description_ar' => 'حافظات جوازات ولابتوب ولوح مكتب ومقالم من الجلد بالطلب المسبق للعمل والسفر، مع التوصيل داخل عُمان.',
        ],
    ];

    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'footer.tagline_ar')
            ->update(['value' => self::FOOTER_AR, 'updated_at' => now()]);

        foreach (self::CATEGORIES as $slug => $values) {
            DB::table('categories')->where('slug', $slug)->update([
                ...$values,
                'updated_at' => now(),
            ]);
        }

        DB::table('products')
            ->where('id', 7)
            ->where('slug', 'premium-g4-oil-print-leather-bifold-wallet')
            ->update([
                'meta_title' => 'G4 Oil Print Leather Bifold Wallet | Artisan Leather',
                'meta_description' => 'Bifold wallet in textured G4 oil print genuine leather, in Black or Chocolate Brown. OMR 20, ready to ship with delivery across Oman.',
                'meta_title_ar' => 'محفظة جلد طبيعي G4 ثنائية الطي | أرتيزان ليذر',
                'meta_description_ar' => 'محفظة ثنائية الطي من جلد طبيعي G4 بملمس محبب وتشطيب زيتي، بالأسود أو البني الشوكولاتة. 20 ريالًا عُمانيًا والتوصيل داخل عُمان.',
                'updated_at' => now(),
            ]);

        Cache::forget('setting:footer.tagline_ar');
        Cache::forget('public_settings');
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'footer.tagline_ar')
            ->where('value', self::FOOTER_AR)
            ->update([
                'value' => 'صنع في سلطنة عمان',
                'updated_at' => now(),
            ]);

        $previousCategories = [
            'wallets' => [
                'meta_title' => 'Handcrafted Leather Wallets in Oman | Artisan Leather',
                'meta_title_ar' => 'محافظ جلدية مصنوعة يدوياً في عُمان | Artisan Leather',
                'meta_description' => 'Shop handcrafted leather wallets, bifolds, long wallets, and card holders in timeless designs from Artisan Leather, with delivery from Muscat, Oman.',
                'meta_description_ar' => 'تسوق محافظ جلدية مصنوعة يدوياً بتصاميم ثنائية الطي وطويلة وحاملات بطاقات من أرتيزان ليذر، مع التوصيل من مسقط، عُمان.',
            ],
            'bags' => [
                'meta_title' => 'Handcrafted Leather Bags in Oman | Artisan Leather',
                'meta_title_ar' => 'حقائب جلدية مصنوعة يدوياً في عُمان | Artisan Leather',
                'meta_description' => 'Shop handcrafted leather totes, crossbody bags, satchels, travel bags, and full-grain leather duffels from Artisan Leather in Muscat, Oman.',
                'meta_description_ar' => 'تسوق حقائب توت وكروس بودي وساتشل وسفر ودفل جلدية مصنوعة يدوياً من أرتيزان ليذر في مسقط، عُمان.',
            ],
            'belts' => [
                'meta_title' => 'Handcrafted Leather Belts in Oman | Artisan Leather',
                'meta_title_ar' => 'أحزمة جلدية مصنوعة يدوياً في عُمان | Artisan Leather',
                'meta_description' => 'Shop handcrafted leather belts for men and women, including dress, casual, braided, and heavy-duty styles from Artisan Leather in Muscat, Oman.',
                'meta_description_ar' => 'تسوق أحزمة جلدية مصنوعة يدوياً للرجال والنساء بتصاميم رسمية وكاجوال ومضفرة ومتينة من أرتيزان ليذر في مسقط، عُمان.',
            ],
            'accessories' => [
                'meta_title' => 'Handcrafted Leather Accessories in Oman | Artisan Leather',
                'meta_title_ar' => 'إكسسوارات جلدية مصنوعة يدوياً في عُمان | Artisan Leather',
                'meta_description' => 'Shop handcrafted leather accessories, passport holders, laptop sleeves, desk pieces, pen cases, and organizers from Artisan Leather in Muscat, Oman.',
                'meta_description_ar' => 'تسوق إكسسوارات جلدية وحافظات جوازات وأجهزة ومكتب وأقلام ومنظمات مصنوعة يدوياً من أرتيزان ليذر في مسقط، عُمان.',
            ],
        ];

        foreach ($previousCategories as $slug => $values) {
            DB::table('categories')->where('slug', $slug)->update([
                ...$values,
                'updated_at' => now(),
            ]);
        }

        DB::table('products')
            ->where('id', 7)
            ->where('slug', 'premium-g4-oil-print-leather-bifold-wallet')
            ->update([
                'meta_title' => 'Oil Pull-Up Leather Semi Long Wallet | Artisan Leather',
                'meta_description' => 'Handcrafted Classic Semi Long Wallet made from premium Oil Pull-Up G4 leather. Elegant, durable, and designed for everyday carry and timeless style.',
                'meta_title_ar' => 'محفظة جلد G4 فاخرة ثنائية الطي | Artisan Leather',
                'meta_description_ar' => 'اكتشف محفظة جلد G4 الفاخرة ثنائية الطي المصنوعة من الجلد الطبيعي بتشطيب زيتي وملمس محبب. تصميم أنيق، جودة عالية، ومتوفرة باللونين الأسود والشوكولاتة.',
                'updated_at' => now(),
            ]);

        Cache::forget('setting:footer.tagline_ar');
        Cache::forget('public_settings');
    }
};

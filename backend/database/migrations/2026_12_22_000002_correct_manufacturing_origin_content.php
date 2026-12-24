<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CORRECTIONS = [
        'business.tagline' => [
            'Luxury Handcrafted Leather Goods',
            'Premium Genuine Leather Goods',
        ],
        'seo.meta_title' => [
            'Artisan Leather — Luxury Handcrafted Leather Goods, Muscat Oman',
            'Artisan Leather — Premium Genuine Leather Goods, Muscat Oman',
        ],
        'seo.meta_description' => [
            'Premium handcrafted leather wallets, bags, belts and accessories. Made by artisans in Muscat, Oman. Free delivery across Oman and GCC.',
            'Premium genuine leather wallets, bags, belts and accessories, carefully selected by Artisan Leather, an Oman-based leather goods brand.',
        ],
        'footer.tagline' => [
            'Premium handcrafted leather goods. Made in Oman. Delivered across the GCC.',
            'Premium genuine leather goods. Carefully selected for quality and timeless design. Based in Oman.',
        ],
        'footer.tagline_ar' => [
            'منتجات جلدية فاخرة مصنوعة يدوياً. صُنعت في عُمان. تُوصَّل إلى دول الخليج.',
            'منتجات فاخرة من الجلد الطبيعي، مختارة بعناية لجودتها وتصميمها الخالد. علامة تجارية مقرها عُمان.',
        ],
        'about.story.p2' => [
            'The first workshop was a single room in Muscat. Three craftsmen. One set of tools. No shortcuts. That ethos has never changed, even as the brand has grown across the GCC.',
            'We work with manufacturing and craftsmanship partners, while treating country of origin as a product-specific fact that must be verified.',
        ],
        'about.story.p2_ar' => [
            'كانت الورشة الأولى عبارة عن غرفة واحدة في مسقط. ثلاثة حرفيين. مجموعة أدوات واحدة. بلا اختصارات. لم تتغير هذه الروح أبداً، حتى مع نمو العلامة التجارية في جميع أنحاء الخليج.',
            'نتعاون مع شركاء في التصنيع والحرفية، ونتعامل مع بلد المنشأ بوصفه معلومة خاصة بكل منتج يجب التحقق منها.',
        ],
        'about.story.p3' => [
            'Today, every piece that leaves our workshop is still inspected by hand, still stitched by hand, and still conditioned by hand — because the day we stop caring is the day we stop being Artisan Leather.',
            'Our role is to select genuine leather goods carefully and present verified product details clearly to customers.',
        ],
        'about.story.p3_ar' => [
            'اليوم، كل قطعة تغادر ورشتنا لا تزال تُفحص يدوياً، وتُخاط يدوياً، وتُعالج يدوياً — لأن اليوم الذي نتوقف فيه عن الاهتمام هو اليوم الذي نتوقف فيه عن كوننا آرتيزان ليذر.',
            'يتمثل دورنا في اختيار منتجات الجلد الطبيعي بعناية وتقديم معلومات المنتجات الموثقة بوضوح للعملاء.',
        ],
        'about.story.image_alt' => [
            'Artisan Leather craftsmanship and workshop detail',
            'Artisan Leather genuine leather goods and material detail',
        ],
        'about.timeline.1.title' => ['First Workshop', 'Brand Established'],
        'about.timeline.1.title_ar' => ['الورشة الأولى', 'تأسيس العلامة التجارية'],
        'about.timeline.1.desc' => [
            'A small atelier opened in the heart of Muscat. Three craftsmen. One mission.',
            'Artisan Leather began its journey as an Oman-based leather goods brand.',
        ],
        'about.timeline.1.desc_ar' => [
            'افتُتح مرسم صغير في قلب مسقط. ثلاثة حرفيين. مهمة واحدة.',
            'بدأت آرتيزان ليذر رحلتها كعلامة تجارية للمنتجات الجلدية مقرها عُمان.',
        ],
        'about.timeline.5.desc' => [
            'Bringing our full collection online — crafted in Oman, delivered to the world.',
            'Bringing our carefully selected leather goods online from our base in Oman.',
        ],
        'about.timeline.5.desc_ar' => [
            'إطلاق مجموعتنا الكاملة عبر الإنترنت — صُنعت في عُمان، وتُوصَّل إلى العالم.',
            'إتاحة منتجاتنا الجلدية المختارة بعناية عبر الإنترنت من مقرنا في عُمان.',
        ],
        'about.seo.meta_description' => [
            "Learn about Artisan Leather's heritage, craftsmanship philosophy, and the skilled artisans behind every handcrafted leather piece made in Muscat, Oman.",
            'Learn about Artisan Leather, an Oman-based leather goods brand focused on genuine materials, verified product information and timeless design.',
        ],
    ];

    public function up(): void
    {
        $this->replaceValues(false);
    }

    public function down(): void
    {
        $this->replaceValues(true);
    }

    private function replaceValues(bool $reverse): void
    {
        foreach (self::CORRECTIONS as $key => [$oldValue, $newValue]) {
            [$from, $to] = $reverse ? [$newValue, $oldValue] : [$oldValue, $newValue];

            DB::table('settings')
                ->where('key', $key)
                ->where('value', $from)
                ->update(['value' => $to, 'updated_at' => now()]);

            Cache::forget("setting:{$key}");
        }

        Cache::forget('public_settings');
    }
};

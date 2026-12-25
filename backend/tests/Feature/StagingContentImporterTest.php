<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Http\Controllers\Api\PostController;
use App\Services\StagingContentImporter;
use App\Support\StagingDatabaseGuard;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\TestCase;

class StagingContentImporterTest extends TestCase
{
    private StagingContentImporter $importer;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        activity()->disableLogging();
        $this->createSchema();
        $this->importer = app(StagingContentImporter::class);
        $this->category = Category::create(['name' => 'Wallets', 'slug' => 'wallets', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();
        parent::tearDown();
    }

    public function test_new_product_and_post_are_created_inactive_and_unpublished_with_multilingual_content(): void
    {
        $productResult = $this->importer->import('product', $this->productPayload(), 'replace', null, 'wallets', true);
        $postResult = $this->importer->import('post', $this->postPayload(), 'replace', null, null, true);

        $product = Product::findOrFail($productResult['id']);
        $post = Post::findOrFail($postResult['id']);
        $this->assertFalse($product->is_active);
        $this->assertSame('محفظة اختبار', $product->name_ar);
        $this->assertFalse($post->is_published);
        $this->assertNull($post->published_at);
        $this->assertSame('শিরোনাম', $post->title_bn);
        $this->assertSame('وصف الصورة', $post->featured_image_alt_ar);
        $this->assertSame('বাংলা ছবির বর্ণনা', $post->featured_image_alt_bn);
        $this->assertSame('English editorial caption.', $post->featured_image_caption);
        $this->assertSame('ai_generated', $post->featured_image_source);
        $this->assertStringNotContainsString('<script', $post->content);
    }

    public function test_partial_updates_preserve_omitted_fields_slug_and_existing_statuses(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Existing Product',
            'description' => 'Keep this description.',
            'price' => '20.000',
            'is_active' => true,
        ]);
        $post = Post::create([
            'title' => 'Existing Post',
            'excerpt' => 'Keep this excerpt.',
            'content' => '<p>Keep this content.</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $this->importer->import('product', ['name_ar' => 'اسم عربي'], 'partial', $product->id, null, true);
        $this->importer->import('post', ['title_bn' => 'বাংলা শিরোনাম', 'is_published' => false], 'partial', $post->id, null, true);

        $this->assertSame('existing-product', $product->fresh()->slug);
        $this->assertSame('Keep this description.', $product->fresh()->description);
        $this->assertTrue($product->fresh()->is_active);
        $this->assertSame('existing-post', $post->fresh()->slug);
        $this->assertSame('Keep this excerpt.', $post->fresh()->excerpt);
        $this->assertTrue($post->fresh()->is_published);
    }

    public function test_partial_image_metadata_updates_preserve_omitted_fields_and_status(): void
    {
        $post = Post::create([
            'title' => 'Image Metadata Post',
            'excerpt' => 'Excerpt.',
            'content' => '<p>Content.</p>',
            'featured_image_alt' => 'Existing English ALT',
            'featured_image_caption' => 'Existing caption',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $this->importer->import('post', [
            'featured_image_alt_ar' => 'وصف عربي',
            'featured_image_alt_bn' => 'বাংলা বর্ণনা',
            'featured_image_caption' => null,
            'featured_image_source' => 'ai_generated',
        ], 'partial', $post->id, null, true);

        $post->refresh();
        $this->assertSame('Existing English ALT', $post->featured_image_alt);
        $this->assertSame('وصف عربي', $post->featured_image_alt_ar);
        $this->assertSame('বাংলা বর্ণনা', $post->featured_image_alt_bn);
        $this->assertNull($post->featured_image_caption);
        $this->assertSame('ai_generated', $post->featured_image_source);
        $this->assertTrue($post->is_published);
        $this->assertSame('image-metadata-post', $post->slug);
    }

    public function test_post_api_localizes_image_metadata_and_varies_by_language(): void
    {
        $post = Post::create([
            'title' => 'Localized Image Post',
            'title_ar' => 'مقال صورة محلية',
            'title_bn' => 'লোকালাইজড ছবির পোস্ট',
            'excerpt' => 'Excerpt.',
            'content' => '<p>Content.</p>',
            'featured_image_alt' => 'English ALT',
            'featured_image_alt_ar' => 'النص البديل العربي',
            'featured_image_alt_bn' => 'বাংলা ALT',
            'featured_image_caption' => 'English caption',
            'featured_image_caption_ar' => 'تعليق عربي',
            'featured_image_caption_bn' => 'বাংলা ক্যাপশন',
            'featured_image_source' => 'ai_generated',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $controller = app(PostController::class);
        $expectations = [
            'en' => ['English ALT', 'English caption', 'AI-generated illustration. Not an actual Artisan Leather product photograph.'],
            'ar' => ['النص البديل العربي', 'تعليق عربي', 'صورة توضيحية مولّدة بالذكاء الاصطناعي، وليست صورة فعلية لأحد منتجات Artisan Leather.'],
            'bn' => ['বাংলা ALT', 'বাংলা ক্যাপশন', 'এআই দিয়ে তৈরি উদাহরণমূলক ছবি; এটি Artisan Leather-এর প্রকৃত পণ্যের ছবি নয়।'],
        ];

        foreach ($expectations as $locale => [$alt, $caption, $disclosure]) {
            $request = Request::create('/api/v1/posts/' . $post->slug, 'GET');
            $request->headers->set('Accept-Language', $locale);
            $response = $controller->show($request, $post->slug);
            $data = $response->getData(true)['data'];

            $this->assertSame($alt, $data['featured_image_alt']);
            $this->assertSame($caption, $data['featured_image_caption']);
            $this->assertSame($disclosure, $data['featured_image_disclosure']);
            $this->assertSame('Accept-Language', $response->headers->get('Vary'));
        }
    }

    public function test_post_api_falls_back_to_english_alt_without_falling_back_captions(): void
    {
        $post = Post::create([
            'title' => 'Legacy Image Post',
            'title_ar' => 'مقال قديم',
            'excerpt' => 'Excerpt.',
            'content' => '<p>Content.</p>',
            'featured_image_alt' => 'Legacy English ALT',
            'featured_image_caption' => 'English-only caption',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
        $request = Request::create('/api/v1/posts/' . $post->slug, 'GET');
        $request->headers->set('Accept-Language', 'ar-OM');

        $data = app(PostController::class)->show($request, $post->slug)->getData(true)['data'];

        $this->assertSame('Legacy English ALT', $data['featured_image_alt']);
        $this->assertNull($data['featured_image_caption']);
        $this->assertNull($data['featured_image_disclosure']);
    }

    public function test_different_existing_slug_and_duplicate_creation_are_rejected(): void
    {
        $post = Post::create([
            'title' => 'Existing Post', 'excerpt' => 'Excerpt', 'content' => '<p>Content</p>', 'is_published' => false,
        ]);

        try {
            $this->importer->import('post', ['slug' => 'replacement', 'title_bn' => 'বাংলা'], 'partial', $post->id, null, true);
            $this->fail('Slug replacement should be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('slug cannot replace', $exception->getMessage());
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Duplicate post detected');
        $this->importer->import('post', $this->postPayload(['slug' => $post->slug]), 'replace', null, null, true);
    }

    public function test_dry_run_and_failed_relationship_write_roll_back_all_changes(): void
    {
        $before = Product::count();
        $result = $this->importer->import('product', $this->productPayload(), 'replace', null, 'wallets', false);
        $this->assertFalse($result['executed']);
        $this->assertSame($before, Product::count());

        $payload = $this->productPayload(['name' => 'Rollback Product', 'slug' => 'rollback-product']);
        $payload['colors'] = [['name' => 'Brown', 'hex' => '#8B4513']];
        Schema::drop('product_colors');
        try {
            $this->importer->import('product', $payload, 'replace', null, 'wallets', true);
            $this->fail('Invalid relationship write should fail.');
        } catch (\Throwable) {
            $this->assertDatabaseMissing('products', ['slug' => 'rollback-product']);
        }
    }

    public function test_guard_rejects_non_staging_connection_before_database_use(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not the approved local SSH tunnel');
        (new StagingDatabaseGuard)->assertSafe(DB::connection());
    }

    private function productPayload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Test Wallet',
            'name_ar' => 'محفظة اختبار',
            'description' => 'English product description.',
            'description_ar' => 'وصف المنتج بالعربية.',
            'price' => '20.000',
            'details' => [['detail' => 'Six card slots', 'detail_ar' => 'ست فتحات بطاقات']],
        ], $overrides);
    }

    private function postPayload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Test Article',
            'title_ar' => 'مقال اختبار',
            'title_bn' => 'শিরোনাম',
            'excerpt' => 'English excerpt.',
            'excerpt_ar' => 'مقتطف عربي.',
            'excerpt_bn' => 'বাংলা সারাংশ।',
            'content' => '<p>English content.</p><script>alert(1)</script>',
            'content_ar' => '<p>محتوى عربي.</p>',
            'content_bn' => '<p>বাংলা বিষয়বস্তু।</p>',
            'featured_image_alt' => 'English image description',
            'featured_image_alt_ar' => 'وصف الصورة',
            'featured_image_alt_bn' => 'বাংলা ছবির বর্ণনা',
            'featured_image_caption' => 'English editorial caption.',
            'featured_image_caption_ar' => 'تعليق تحريري.',
            'featured_image_caption_bn' => 'বাংলা সম্পাদকীয় ক্যাপশন।',
            'featured_image_source' => 'ai_generated',
            'category' => 'general',
            'is_published' => true,
        ], $overrides);
    }

    private function createSchema(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->string('sku')->nullable();
            foreach (['tagline', 'tagline_ar', 'material', 'material_ar', 'leather_type', 'leather_type_ar', 'origin', 'origin_ar', 'cta_label', 'cta_label_ar', 'dimensions', 'dimensions_ar', 'meta_title', 'meta_title_ar'] as $field) {
                $table->string($field)->nullable();
            }
            foreach (['description', 'description_ar', 'story_title', 'story_title_ar', 'story_body', 'story_body_ar', 'care', 'care_ar', 'shipping', 'shipping_ar', 'cta_note', 'cta_note_ar', 'meta_description', 'meta_description_ar'] as $field) {
                $table->text($field)->nullable();
            }
            $table->json('tags')->nullable();
            $table->json('tags_ar')->nullable();
            $table->decimal('price', 10, 3);
            $table->string('cta_type')->default('add_to_cart');
            $table->string('youtube_video_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('title_bn')->nullable();
            $table->string('slug')->unique();
            foreach (['excerpt', 'excerpt_ar', 'excerpt_bn'] as $field) {
                $table->text($field)->nullable();
            }
            $table->longText('content');
            $table->longText('content_ar')->nullable();
            $table->longText('content_bn')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('featured_image_alt')->nullable();
            $table->string('featured_image_alt_ar', 125)->nullable();
            $table->string('featured_image_alt_bn', 125)->nullable();
            $table->text('featured_image_caption')->nullable();
            $table->text('featured_image_caption_ar')->nullable();
            $table->text('featured_image_caption_bn')->nullable();
            $table->string('featured_image_source', 30)->nullable();
            $table->string('category')->default('general');
            $table->json('tags')->nullable();
            $table->string('author')->default('Artisan Leather');
            foreach (['meta_title', 'meta_title_ar', 'meta_title_bn'] as $field) {
                $table->string($field, 70)->nullable();
            }
            foreach (['meta_description', 'meta_description_ar', 'meta_description_bn'] as $field) {
                $table->string($field, 170)->nullable();
            }
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('read_time')->default(3);
            $table->timestamps();
        });
        Schema::create('product_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->text('detail');
            $table->text('detail_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_colors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('hex');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_specifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('label');
            $table->string('label_ar')->nullable();
            $table->string('value');
            $table->string('value_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_faqs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->text('question');
            $table->text('question_ar')->nullable();
            $table->text('answer');
            $table->text('answer_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }
    public function test_jacket_form_mounts_and_validates_nested_repeaters(): void
    {
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Schema::create('brands',function(Blueprint $table){$table->id();$table->string('name');$table->boolean('is_active');});
        Schema::create('order_items',fn(Blueprint $table)=>$table->id());
        (require glob(database_path('migrations/*_add_jacket_options.php'))[0])->up();
        $this->actingAs((new \App\Models\User)->forceFill(['id'=>1,'is_admin'=>true]));
        \Filament\Facades\Filament::setCurrentPanel('admin');
        \Livewire\Livewire::test(\App\Filament\Resources\Products\Pages\CreateProduct::class)
            ->assertSuccessful()->set('data.sized',true)->assertSee('Jacket configuration');
        $example=json_decode(file_get_contents(base_path('../JACKET-IMPORT-EXAMPLE.json')),true);
        $custom=$example;
        $custom['jacket']['mode']='made_to_order';
        $custom['jacket']['variants'][0]['size']='Custom Size';
        $custom['jacket']['limits']=[['field'=>'chest','min'=>75,'max'=>115,'required'=>true]];
        \App\Support\Jacket::check($custom);
        $custom['jacket']['limits'][0]['max']=60;
        $this->assertNotEmpty(\App\Support\ContentJsonImport::validateProduct($custom));
        $custom['jacket']['limits']=[];
        $this->assertNotEmpty(\App\Support\ContentJsonImport::validateProduct($custom));
        $this->assertNotEmpty(\App\Support\ContentJsonImport::validateProduct(['price'=>-2],'partial'));
        $id=$this->importer->import('product',$example,'replace',null,'wallets',true)['id'];
        Schema::create('product_images',function(Blueprint $table){$table->id();$table->integer('product_id');$table->integer('sort_order');});
        Schema::table('products',function(Blueprint $table){foreach(['badge','sort_order','cta_label','cta_label_ar','cta_note','cta_note_ar','bulk_pricing','shared_platforms','youtube_video_url','dimensions','dimensions_ar'] as $key) if(!Schema::hasColumn('products',$key)) $table->text($key)->nullable();});
        $edit=\Livewire\Livewire::test(\App\Filament\Resources\Products\Pages\EditProduct::class,['record'=>$id])
            ->assertSuccessful()->assertSet('data.sized',true)->assertSet('data.jacket.mode','ready_stock');
        $this->assertNotEmpty($edit->get('data.jacket.revision'));
        $this->assertNotEmpty($edit->get('variantVersion'));
        $edit->call('save')->assertHasNoFormErrors();
        $edit->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseCount('product_variants',2);
        $this->assertSame('ready_stock',Product::findOrFail($id)->jacket['mode']);
        $this->assertCount(2,Product::findOrFail($id)->jacketOptions()['variants']);
        $this->assertFalse(Product::findOrFail($id)->is_active);
        $data=$edit->get('data');
        $data['jacket']['variants']=array_values($data['jacket']['variants']);
        $this->assertSame('M',$data['jacket']['variants'][0]['size']);
        $edit->set('data.jacket.mode','enquiry_only')->set('data.price',null);
        $rows=$edit->get('data.jacket.variants');
        foreach ($rows as $key=>$row) $edit->set("data.jacket.variants.$key.price",null);
        $edit->call('save')->assertHasNoFormErrors();
        $fresh=Product::findOrFail($id);
        $this->assertNull($fresh->displayPrice());
        $this->assertFalse($fresh->in_stock);
        $this->assertSame('enquire_only',$fresh->cta_type);
        $this->assertNull($fresh->jacketOptions()['variants'][0]['price']);
        $this->assertArrayNotHasKey('quantity',$fresh->jacketOptions()['variants'][0]);
        $this->assertSame($example['slug'],$fresh->slug);
        $edit->set('data.jacket.mode','ready_stock')->set('data.price','20.000')->set('data.override_chart',false)->set('data.size_guide_id',null)->call('save')->assertHasNoFormErrors();
        $this->assertSame('add_to_cart',$fresh->refresh()->cta_type);
        $this->assertNull($fresh->jacketOptions()['guide']);
        $this->assertEquals(20,$fresh->displayPrice());
    }

    public function test_jacket_dry_run_update_conflicts_and_rollback(): void
    {
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Schema::create('order_items',fn(Blueprint $table)=>$table->id());
        $migration = require glob(database_path('migrations/*_add_jacket_options.php'))[0];
        $migration->up();
        $example = json_decode(file_get_contents(base_path('../JACKET-IMPORT-EXAMPLE.json')),true,512,JSON_THROW_ON_ERROR);
        $run = fn($payload,$execute=false,$id=null)=>$this->importer->import('product',$payload,'replace',$id,'wallets',$execute);
        $run($example);
        $this->assertDatabaseCount('products',0);
        $this->assertDatabaseCount('product_variants',0);
        $this->assertSame([],\App\Support\ContentJsonImport::validateProduct($example));
        $guide=\App\Models\SizeGuide::create(['name'=>'Fixture only','chart'=>$example['jacket']['guide']]);
        $withShared=$example;
        unset($withShared['jacket']['guide']);
        $withShared['size_guide_id']=$guide->id;
        \App\Support\Jacket::check($withShared);
        $shared=$withShared;
        $shared['jacket']['guide']=$example['jacket']['guide'];
        $shared['jacket']['guide']['rows'][0]['chest']=99;
        DB::beginTransaction();
        $temp=\App\Support\Jacket::save(new Product,['category_id'=>$this->category->id]+$shared);
        $this->assertSame(99,$temp->jacketOptions()['guide']['rows'][0]['chest']);
        $this->assertEquals(100,$guide->fresh()->chart['rows'][0]['chest']);
        $this->assertFalse($temp->is_active);
        DB::rollBack();
        $id = $run($example,true)['id'];
        $record = Product::findOrFail($id);
        $this->assertFalse($record->is_active);
        $this->assertEquals(18,$record->displayPrice());
        $this->assertEquals('سترة اختبار',$record->meta_title_ar);
        $first = $record->variants->first()->id;
        $changed=$example;
        $changed['jacket']['variants'][0]['quantity']=4;
        $stale=$record->variantRevision();
        \App\Support\Jacket::save($record,$changed,$stale);
        try {
            \App\Support\Jacket::save($record,$example,$stale);
            $this->fail('Stale edit');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertStringContainsString('Reload',$error->getMessage());
        }
        $example=$changed;
        $run($example,true,$id);
        $this->assertDatabaseHas('product_variants',['id'=>$first,'quantity'=>4]);
        foreach (['price','sku','pair','duplicate','slug','guide','override','mode'] as $bad) {
            $invalid = $example;
            match($bad) {
                'price'=>$invalid['price']=0,
                'sku'=>$invalid['jacket']['variants'][1]['sku']='FIX-BLK-M',
                'pair'=>$invalid['jacket']['variants'][1]['size']='M',
                'duplicate'=>null,
                'slug'=>$invalid['slug']='wrong',
                'guide'=>$invalid['jacket']['guide']['rows'][0]['chest']=-1,
                'override'=>$invalid['jacket']['variants'][1]['price']='0.000',
                'mode'=>$invalid['jacket']['mode']='inventory',
            };
            try {
                $run($invalid,true,$bad==='duplicate'?null:$id);
                $this->fail($bad);
            } catch (RuntimeException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
        $this->assertDatabaseCount('products',1);
        $this->assertDatabaseCount('product_variants',2);
        $out=$example;
        $out['jacket']['variants'][0]['active']=false;
        $out['jacket']['variants'][1]['quantity']=0;
        \App\Support\Jacket::save($record,$out,$record->variantRevision());
        $resolved=Product::findOrFail($id);
        $this->assertFalse($resolved->in_stock);
        $this->assertCount(1,$resolved->jacketOptions()['variants']);
        $this->assertFalse($resolved->jacketOptions()['variants'][0]['available']);
        $this->assertNotEmpty(\App\Support\ContentJsonImport::validateProduct(['id'=>12,'price'=>2],'partial'));
        $migration->down();
        $this->assertDatabaseCount('products',1);
    }
}

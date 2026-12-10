<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * What the homepage and the school pages show of a school moves from config/homepage.php into the database, so an
 * admin can add a school and it appears on the site. The four schools keep the picture, colour and text the homepage shows,
 * and Sekolah Kosmetik Indonesia gets its six domains as programs.
 */
return new class extends Migration
{
    private const SCHOOLS = [
        'sekolah-kosmetik-indonesia' => ['img/home/family-ski.webp', 'navy', true, 1, 'Pendidikan dan pelatihan industri kosmetik yang mencakup sains kosmetik, formulasi, pengembangan produk kosmetik, manufaktur, hingga regulasi, pengujian, dan pengembangan produk. Menggabungkan teori, pengetahuan ilmiah, pengalaman praktis, dan kebutuhan nyata industri.'],
        'amaizing-class' => ['img/home/family-amaizing.webp', 'blue', false, 2, 'Pembelajaran Artificial Intelligence (AI) untuk membantu riset, analisis informasi, pembuatan konten, penyusunan strategi, hingga otomatisasi pekerjaan dan pengembangan produktivitas.'],
        'dobetter-class' => ['img/home/family-dobetter.webp', 'peach', false, 3, 'Pembelajaran branding dan marketing untuk memahami konsumen, melakukan riset pasar, membangun positioning brand, serta merancang strategi dan campaign pemasaran berbasis insight.'],
        'levelup-class' => ['img/home/family-levelup.webp', 'teal', false, 4, 'Pembelajaran kewirausahaan, pengembangan usaha, leadership, komunikasi, dan keterampilan profesional untuk membantu strategi bisnis, kepemimpinan tim, dan pengambilan keputusan.'],
    ];

    private const COSMETICS_DOMAINS = [
        'Cosmetic Science & Formulation' => 'Sains kosmetik, bahan baku, formulasi, R&D dan inovasi produk.',
        'Skin Science' => 'Biologi kulit, rambut, mekanisme kerja dan efektivitas kosmetik.',
        'Manufacturing & Production' => 'Teknologi produksi, peralatan, scale-up dan operasional pabrik.',
        'Quality, Safety & Regulatory' => 'QA, QC, CPKB, BPOM, keamanan, pengujian dan halal.',
        'Cosmetic Business, Branding, Marketing & Sales' => 'Entrepreneurship, pengembangan bisnis, brand, pasar, konsumen dan penjualan.',
        'AI & Cosmetic Technology' => 'Artificial intelligence dan teknologi digital untuk riset, formulasi, produksi, dan pemasaran kosmetik.',
    ];

    public function up(): void
    {
        Schema::table('course_categories', function (Blueprint $table) {
            $table->string('image')->nullable()->after('description');
            $table->string('theme', 10)->default('navy')->after('image');
            $table->boolean('on_homepage')->default(false)->after('theme');
            $table->boolean('featured')->default(false)->after('on_homepage');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('featured')->index();
        });

        foreach (self::SCHOOLS as $slug => [$image, $theme, $featured, $order, $description]) {
            $school = DB::table('course_categories')->whereNull('parent_id')->where('slug', $slug)->first();
            if ($school) {
                DB::table('course_categories')->where('id', $school->id)->update([
                    'image' => $image, 'theme' => $theme, 'on_homepage' => true, 'featured' => $featured, 'sort_order' => $order,
                    'description' => $description, // the text the homepage shows today
                ]);
            }
        }

        $cosmetics = DB::table('course_categories')->whereNull('parent_id')->where('slug', 'sekolah-kosmetik-indonesia')->value('id');
        foreach ($cosmetics ? self::COSMETICS_DOMAINS : [] as $name => $description) {
            if (! DB::table('course_categories')->where('name', $name)->orWhere('slug', Str::slug($name))->exists()) {
                DB::table('course_categories')->insert(['parent_id' => $cosmetics, 'name' => $name, 'slug' => Str::slug($name), 'description' => $description, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('course_categories', function (Blueprint $table) {
            $table->dropIndex(['sort_order']);
            $table->dropColumn(['image', 'theme', 'on_homepage', 'featured', 'sort_order']);
        });
    }
};

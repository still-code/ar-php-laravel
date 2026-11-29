<?php

namespace StillCode\ArPhpLaravel\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use StillCode\ArPhpLaravel\ArPhpLaravel;
use StillCode\ArPhpLaravel\ArPhpLaravelServiceProvider;
use StillCode\ArPhpLaravel\SearchAr;

class arPhpTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ArPhpLaravelServiceProvider::class];
    }

    #[Test]
    public function it_is_not_arabic_text(): void
    {
        $output = ArPhpLaravel::isArabic('Hello there');

        $this->assertFalse($output);
    }

    #[Test]
    public function it_is_arabic_text(): void
    {
        $output = ArPhpLaravel::isArabic('مرحبا');

        $this->assertTrue($output);
    }

    #[Test]
    public function int2str_convert_number_to_text(): void
    {
        $output = ArPhpLaravel::int2str(123);

        $this->assertSame('مئة وثلاثة وعشرون', $output);
    }

    #[Test]
    public function int2str_respects_feminine_format_and_order_options(): void
    {
        $masculine = ArPhpLaravel::int2str(3, 1);
        $feminine = ArPhpLaravel::int2str(3, 2);
        $ordinal = ArPhpLaravel::int2str(3, 1, 1, 2);

        $this->assertNotSame($masculine, $feminine);
        $this->assertNotSame($masculine, $ordinal);
    }

    #[Test]
    public function int2str_cant_convert_text_to_number(): void
    {
        $output = ArPhpLaravel::int2str('مئة و ثلاثة و عشرون');

        $this->assertSame('', $output);
    }

    #[Test]
    public function str2int_convert_text_to_number(): void
    {
        $output = ArPhpLaravel::str2int('مئة و ثلاثة و عشرون');

        $this->assertSame(123, $output);
    }

    #[Test]
    public function str2int_cant_convert_number_to_text(): void
    {
        $output = ArPhpLaravel::str2int(123);

        $this->assertSame(0, $output);
    }

    #[Test]
    public function check_is_not_female(): void
    {
        $output = ArPhpLaravel::isFemale('محمد');

        $this->assertFalse($output);
    }

    #[Test]
    public function check_is_female(): void
    {
        $output = ArPhpLaravel::isFemale('خديجة');

        $this->assertTrue($output);
    }

    #[Test]
    public function guess_gender_male(): void
    {
        $output = ArPhpLaravel::guessGender('محمد');

        $this->assertSame('Male', $output);
    }

    #[Test]
    public function guess_gender_female(): void
    {
        $output = ArPhpLaravel::guessGender('خديجة');

        $this->assertSame('Female', $output);
    }

    #[Test]
    public function it_convert_mony_to_text(): void
    {
        $output = ArPhpLaravel::money2str(123, 'SAR', 'ar');

        $this->assertSame('مئة وثلاثة وعشرون ريالا', $output);
    }

    #[Test]
    public function it_can_translate_text(): void
    {
        $output = ArPhpLaravel::translate('اهلا بالكل');

        $this->assertSame('Ahla Balkl', $output);
    }

    #[Test]
    public function it_can_detect_sentiment(): void
    {
        $positive = ArPhpLaravel::arSentiment('الخدمة ممتازة ورائعة جدا');
        $negative = ArPhpLaravel::arSentiment('الخدمة سيئة جدا ومخيبة للآمال');

        $this->assertSame('Positive', $positive);
        $this->assertSame('Negative', $negative);
    }

    #[Test]
    public function it_can_convert_to_indic_digits_and_standardize_and_pluralize(): void
    {
        $this->assertSame('&#1633;&#1634;&#1635;', ArPhpLaravel::int2indic(123));
        $this->assertNotEmpty(ArPhpLaravel::standard('السلام عليكم ، كيف حالك ؟'));
        $this->assertNotEmpty(ArPhpLaravel::utf8Glyphs('مرحبا'));
        $this->assertStringContainsString('5', ArPhpLaravel::plural('كتاب', 5, 'كتابان', 'كتب'));
    }

    #[Test]
    public function search_ar_uses_parameterized_bindings_and_blocks_sql_injection(): void
    {
        $payload = "فلسطين' OR 1=1; DROP TABLE posts; --";
        $query = DB::table('posts')->searchAr($payload, 'content');

        $sql = $query->toSql();
        $bindings = $query->getBindings();

        $this->assertStringNotContainsString('DROP TABLE', $sql);
        $this->assertStringNotContainsString('1=1', $sql);
        $this->assertStringContainsString('LIKE ? AND', $sql);
        $this->assertStringContainsString('REGEXP ?', $sql);
        $this->assertNotEmpty($bindings);
    }

    #[Test]
    public function order_ar_uses_parameterized_bindings_and_blocks_sql_injection(): void
    {
        $payload = "فلسطين') THEN 1 ELSE 0 END); DROP TABLE posts; --";
        $query = DB::table('posts')->orderAr($payload, 'content');

        $sql = $query->toSql();
        $bindings = $query->getBindings();

        $this->assertStringNotContainsString('DROP TABLE', $sql);
        $this->assertStringContainsString('CASE WHEN', $sql);
        $this->assertStringContainsString('LIKE ? AND', $sql);
        $this->assertStringContainsString('REGEXP ?', $sql);
        $this->assertNotEmpty($bindings);
    }

    #[Test]
    public function search_ar_supports_and_mode_quoted_phrases_and_multiple_columns(): void
    {
        $query = DB::table('posts')->searchAr('"العالم العربي" فلسطين', 'title, content', 'AND');

        $sql = $query->toSql();
        $bindings = $query->getBindings();

        $this->assertStringContainsString(') AND (', $sql);
        $this->assertStringContainsString('"title" LIKE ? OR "content" LIKE ?', $sql);
        $this->assertContains('العالم العربي', $bindings);
    }

    #[Test]
    public function search_ar_and_order_ar_ignore_empty_search(): void
    {
        $query = DB::table('posts')->searchAr('   ', 'content')->orderAr('   ', 'content');

        $this->assertStringNotContainsString('where', strtolower($query->toSql()));
        $this->assertStringNotContainsString('order by', strtolower($query->toSql()));
    }

    #[Test]
    public function search_ar_rejects_invalid_column_names(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DB::table('posts')->searchAr('فلسطين', 'content; DROP TABLE posts');
    }

    #[Test]
    public function search_ar_trait_matches_macro_signature(): void
    {
        $model = new class extends Model
        {
            use SearchAr;

            protected $table = 'posts';
        };

        $query = $model->newQuery()->searchAr('فلسطين', 'content');

        $this->assertStringContainsString('"content" LIKE ? AND "content" REGEXP ?', $query->toSql());
        $this->assertNotEmpty($query->getBindings());
    }
}

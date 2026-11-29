<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use StillCode\ArPhpLaravel\ArPhpLaravel;
use StillCode\ArPhpLaravel\ArPhpLaravelFacade;
use StillCode\ArPhpLaravel\Macroables;
use StillCode\ArPhpLaravel\SearchAr;

it('detects non-arabic text', function () {
    expect(ArPhpLaravel::isArabic('Hello there'))->toBeFalse();
});

it('detects arabic text', function () {
    expect(ArPhpLaravel::isArabic('مرحبا'))->toBeTrue();
});

it('converts numbers to arabic text', function () {
    expect(ArPhpLaravel::int2str(123))->toBe('مئة وثلاثة وعشرون');
});

it('respects feminine, format, and order options in int2str', function () {
    $masculine = ArPhpLaravel::int2str(3, 1);
    $feminine = ArPhpLaravel::int2str(3, 2);
    $ordinal = ArPhpLaravel::int2str(3, 1, 1, 2);

    expect($masculine)
        ->not->toBe($feminine)
        ->not->toBe($ordinal);
});

it('returns empty string when int2str receives non-numeric text', function () {
    expect(ArPhpLaravel::int2str('مئة و ثلاثة و عشرون'))->toBe('');
});

it('converts arabic text to integer', function () {
    expect(ArPhpLaravel::str2int('مئة و ثلاثة و عشرون'))->toBe(123);
});

it('returns zero when str2int receives a number', function () {
    expect(ArPhpLaravel::str2int(123))->toBe(0);
});

it('checks if a name is not female', function () {
    expect(ArPhpLaravel::isFemale('محمد'))->toBeFalse();
});

it('checks if a name is female', function () {
    expect(ArPhpLaravel::isFemale('خديجة'))->toBeTrue();
});

it('guesses male gender', function () {
    expect(ArPhpLaravel::guessGender('محمد'))->toBe('Male');
});

it('guesses female gender', function () {
    expect(ArPhpLaravel::guessGender('خديجة'))->toBe('Female');
});

it('converts money to arabic text', function () {
    expect(ArPhpLaravel::money2str(123, 'SAR', 'ar'))->toBe('مئة وثلاثة وعشرون ريالا');
});

it('translates arabic text to english', function () {
    expect(ArPhpLaravel::translate('اهلا بالكل'))->toBe('Ahla Balkl');
});

it('detects positive and negative sentiment', function () {
    expect(ArPhpLaravel::arSentiment('الخدمة ممتازة ورائعة جدا'))->toBe('Positive')
        ->and(ArPhpLaravel::arSentiment('الخدمة سيئة جدا ومخيبة للآمال'))->toBe('Negative');
});

it('converts to indic digits, standardizes text, renders glyphs, and pluralizes', function () {
    expect(ArPhpLaravel::int2indic(123))->toBe('&#1633;&#1634;&#1635;')
        ->and(ArPhpLaravel::standard('السلام عليكم ، كيف حالك ؟'))->not->toBeEmpty()
        ->and(ArPhpLaravel::utf8Glyphs('مرحبا'))->not->toBeEmpty()
        ->and(ArPhpLaravel::plural('كتاب', 5, 'كتابان', 'كتب'))->toContain('5');
});

it('uses parameterized bindings in searchAr and blocks SQL injection', function () {
    $payload = "فلسطين' OR 1=1; DROP TABLE posts; --";
    $query = DB::table('posts')->searchAr($payload, 'content');

    expect($query->toSql())
        ->not->toContain('DROP TABLE')
        ->not->toContain('1=1')
        ->toContain('LIKE ? AND')
        ->toContain('REGEXP ?')
        ->and($query->getBindings())->not->toBeEmpty();
});

it('uses parameterized bindings in orderAr and blocks SQL injection', function () {
    $payload = "فلسطين') THEN 1 ELSE 0 END); DROP TABLE posts; --";
    $query = DB::table('posts')->orderAr($payload, 'content');

    expect($query->toSql())
        ->not->toContain('DROP TABLE')
        ->toContain('CASE WHEN')
        ->toContain('LIKE ? AND')
        ->toContain('REGEXP ?')
        ->and($query->getBindings())->not->toBeEmpty();
});

it('supports AND mode, quoted phrases, and multiple columns in searchAr', function () {
    $query = DB::table('posts')->searchAr('"العالم العربي" فلسطين', 'title, content', 'AND');

    expect($query->toSql())
        ->toContain(') AND (')
        ->toContain('"title" LIKE ? OR "content" LIKE ?')
        ->and($query->getBindings())->toContain('العالم العربي');
});

it('ignores empty search strings in searchAr and orderAr', function () {
    $query = DB::table('posts')->searchAr('   ', 'content')->orderAr('   ', 'content');

    expect(strtolower($query->toSql()))
        ->not->toContain('where')
        ->not->toContain('order by');
});

it('rejects invalid column names in searchAr', function () {
    DB::table('posts')->searchAr('فلسطين', 'content; DROP TABLE posts');
})->throws(InvalidArgumentException::class);

it('matches macro signature in the SearchAr trait', function () {
    $model = new class extends Model
    {
        use SearchAr;

        protected $table = 'posts';
    };

    $query = $model->newQuery()->searchAr('فلسطين', 'content')->orderAr('فلسطين', 'content');

    expect($query->toSql())
        ->toContain('"content" LIKE ? AND "content" REGEXP ?')
        ->toContain('order by')
        ->and($query->getBindings())->not->toBeEmpty();

    $scopedQuery = $model->scopeSearchAr($model->newQuery(), 'فلسطين', 'content');
    expect($scopedQuery->toSql())->toContain('"content" LIKE ? AND "content" REGEXP ?');
});

it('transliterates between english and arabic', function () {
    expect(ArPhpLaravel::en2ar('google'))->toBeString()->not->toBeEmpty()
        ->and(ArPhpLaravel::ar2en('خالِد الشَمعَة'))->toBeString()->not->toBeEmpty();
});

it('parses arabic datetime strings with strtotime', function () {
    $result = ArPhpLaravel::strtotime('الخميس القادم', strtotime('2026-01-01'), 'Y-m-d');

    expect($result)->toMatch('/^\d{4}-\d{2}-\d{2}$/');
});

it('summarizes arabic text with arSummary', function () {
    $text = 'اللغة العربية من أقدم اللغات الحية في العالم. يتحدث بها ملايين الناس في الشرق الأوسط وشمال أفريقيا. وهي لغة غنية بالمفردات والأدب والشعر.';
    $summary = ArPhpLaravel::arSummary($text, 'العربية', 1, 0, 0);

    expect($summary)->toBeString()->not->toBeEmpty();
});

it('resolves the package facade', function () {
    expect(ArPhpLaravelFacade::isArabic('مرحبا'))->toBeTrue();
});

it('rejects empty field names in searchAr', function () {
    DB::table('posts')->searchAr('فلسطين', ' , ');
})->throws(InvalidArgumentException::class);

it('skips punctuation-only tokens and supports custom query builders without grammar', function () {
    $fakeQuery = new class
    {
        public string $sql = '';

        /** @var array<int, mixed> */
        public array $bindings = [];

        /** @param array<int, mixed> $bindings */
        public function whereRaw(string $sql, array $bindings = []): static
        {
            $this->sql = $sql;
            $this->bindings = $bindings;

            return $this;
        }
    };

    Macroables::setSearchWheres($fakeQuery, 'فلسطين !!!', 'content');

    expect($fakeQuery->sql)->toContain('content LIKE ? AND content REGEXP ?')
        ->and($fakeQuery->bindings)->toHaveCount(2);
});

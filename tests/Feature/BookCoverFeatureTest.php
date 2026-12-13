<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use App\Support\BookCoverManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookCoverFeatureTest extends TestCase
{
    use RefreshDatabase;

    private bool $reportExisted = false;

    private ?string $reportContents = null;

    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $reportPath = storage_path('app/cover-report.csv');
        $this->reportExisted = is_file($reportPath);
        $this->reportContents = $this->reportExisted ? file_get_contents($reportPath) : null;
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $reportPath = storage_path('app/cover-report.csv');
        if ($this->reportExisted && is_string($this->reportContents)) {
            file_put_contents($reportPath, $this->reportContents);
        } elseif (is_file($reportPath)) {
            unlink($reportPath);
        }

        parent::tearDown();
    }

    public function test_local_slug_cover_is_saved_without_making_http_requests(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();

        $book = Book::create([
            'title' => 'Local File Cover Probe',
            'author' => 'Test Author',
        ]);
        $sourcePath = storage_path('app/cover-sources/local-file-cover-probe.png');
        file_put_contents($sourcePath, $this->portraitPng());
        $this->temporaryFiles[] = $sourcePath;
        $this->assertFileExists($sourcePath);
        $this->assertNotNull(app(BookCoverManager::class)->prepare(
            file_get_contents($sourcePath),
            requirePortrait: true,
            requireMinimumSize: true,
        ));

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Summary: 1 saved')
            ->expectsOutputToContain('Local file');

        $book->refresh();
        $this->assertSame('covers/local-file-cover-probe.png', $book->cover);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'cover' => 'covers/local-file-cover-probe.png',
        ]);
        Storage::disk('public')->assertExists($book->cover);
        $report = file(storage_path('app/cover-report.csv'), FILE_IGNORE_NEW_LINES);
        $this->assertSame(
            [
                'Local File Cover Probe',
                'Local file',
                'storage/app/cover-sources/local-file-cover-probe.png',
                'Local cover file; verify original edition and usage rights.',
                '600 x 900',
                'high',
                'local-file-cover-probe.png',
                '',
                'saved',
            ],
            str_getcsv($report[1]),
        );
        Http::assertNothingSent();
    }

    public function test_all_refetches_existing_covers_while_default_run_skips_them(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Storage::disk('public')->put('covers/old-local-cover.jpg', 'old cover');
        $existing = Book::create([
            'title' => 'Already Covered Probe',
            'author' => 'Test Author',
            'cover' => 'covers/old-local-cover.jpg',
        ]);
        $newBook = Book::create([
            'title' => 'Other Cover Probe',
            'author' => 'Test Author',
        ]);

        foreach ([$existing, $newBook] as $book) {
            $sourcePath = storage_path('app/cover-sources/'.Str::slug($book->title).'.png');
            file_put_contents($sourcePath, $this->portraitPng());
            $this->temporaryFiles[] = $sourcePath;
        }

        $this->artisan('books:fetch-covers', ['--title' => $existing->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('already exists');
        $this->assertSame('covers/old-local-cover.jpg', $existing->fresh()->cover);

        $this->artisan('books:fetch-covers', ['--all' => true])
            ->assertExitCode(0)
            ->expectsOutputToContain('Summary: 2 saved');

        $this->assertSame('covers/already-covered-probe.png', $existing->fresh()->cover);
        $this->assertSame('covers/other-cover-probe.png', $newBook->fresh()->cover);
        Storage::disk('public')->assertMissing('covers/old-local-cover.jpg');
        Http::assertNothingSent();
    }

    public function test_only_low_refetches_low_confidence_books_without_overwriting_local_source_covers(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [['title' => 'Remote Low Probe', 'cover_i' => 303, 'first_publish_year' => 1900]],
            ]),
            'covers.openlibrary.org/b/id/303-L.jpg' => Http::response(
                $this->portraitPng(),
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);
        Storage::disk('public')->put('covers/local-low-probe.png', 'local source cover');
        Storage::disk('public')->put('covers/remote-low-old.png', 'old remote cover');

        $localBook = Book::create([
            'title' => 'Local Low Probe',
            'author' => 'Test Author',
            'cover' => 'covers/local-low-probe.png',
        ]);
        $remoteBook = Book::create([
            'title' => 'Remote Low Probe',
            'author' => 'Test Author',
            'cover' => 'covers/remote-low-old.png',
        ]);
        $unselectedBook = Book::create([
            'title' => 'High Confidence Probe',
            'author' => 'Test Author',
        ]);
        $localSourcePath = storage_path('app/cover-sources/local-low-probe.png');
        file_put_contents($localSourcePath, $this->portraitPng());
        $this->temporaryFiles[] = $localSourcePath;

        $this->writeTestCoverReport([
            ['Local Low Probe', 'Local file', 'storage/app/cover-sources/local-low-probe.png', 'Local note', '600 x 900', 'low', 'local-low-probe.png', '', 'saved'],
            ['Remote Low Probe', 'Wikimedia Commons', 'https://commons.wikimedia.org/wiki/File:Remote.jpg', 'Public domain', '600 x 900', 'low', 'Remote.jpg', 'https://commons.wikimedia.org/wiki/File:Remote.jpg', 'saved'],
            ['High Confidence Probe', 'Wikimedia Commons', '', 'Public domain', '600 x 900', 'high', 'High.jpg', '', 'saved'],
        ]);

        $this->artisan('books:fetch-covers', ['--only-low' => true])
            ->assertExitCode(0)
            ->expectsOutputToContain('Summary: 1 saved')
            ->expectsOutputToContain('Low confidence: Local Low Probe');

        $this->assertSame('covers/local-low-probe.png', $localBook->fresh()->cover);
        $this->assertNotSame('covers/remote-low-old.png', $remoteBook->fresh()->cover);
        $this->assertNull($unselectedBook->fresh()->cover);
        Storage::disk('public')->assertExists('covers/local-low-probe.png');
        Storage::disk('public')->assertMissing('covers/remote-low-old.png');
        Http::assertSentCount(3);
    }

    public function test_commons_cover_is_used_when_no_local_cover_exists(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response([
                'query' => [
                    'pages' => [
                        123 => [
                            'title' => 'File:Commons Cover Probe first edition.png',
                            'imageinfo' => [[
                                'url' => 'https://upload.wikimedia.org/wikipedia/commons/commons-cover.png',
                                'thumburl' => 'https://upload.wikimedia.org/wikipedia/commons/commons-cover.png',
                                'width' => 600,
                                'height' => 900,
                                'extmetadata' => [
                                    'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                                ],
                            ]],
                        ],
                    ],
                ],
            ]),
            'upload.wikimedia.org/wikipedia/commons/commons-cover.png' => Http::response(
                $this->portraitPng(),
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);

        $book = Book::create([
            'title' => 'Commons Cover Probe',
            'author' => 'Test Author',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Summary: 1 saved')
            ->expectsOutputToContain('Wikimedia Commons');

        $book->refresh();
        $this->assertSame('covers/commons-cover-probe.png', $book->cover);
        $this->assertSame('Wikimedia Commons, CC BY-SA 4.0', $book->cover_credit);
        Storage::disk('public')->assertExists($book->cover);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'commons.wikimedia.org/w/api.php')
            && $request->hasHeader('User-Agent', 'LibrarySystem/1.0 student project')
        );
    }

    public function test_commons_rejects_noncover_labels_and_unrelated_titles(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();

        $pages = [];
        $rejectedLabels = [
            'page',
            'scan',
            'pdf',
            'djvu',
            'google',
            'advert',
            'catalog',
            'spine',
            'back cover',
            'sticker',
            'library',
            'p. 12',
        ];
        foreach ($rejectedLabels as $index => $label) {
            $pages[$index] = $this->commonsImagePage(
                "File:Great Expectations {$label}.jpg",
                "https://upload.wikimedia.org/wikipedia/commons/rejected-{$index}.jpg",
            );
        }
        $pages[20] = $this->commonsImagePage(
            'File:The Blue Fairy Book cover.jpg',
            'https://upload.wikimedia.org/wikipedia/commons/blue-fairy-book.jpg',
        );
        $pages[21] = $this->commonsImagePage(
            'File:Great Expectations first edition cover.jpg',
            'https://upload.wikimedia.org/wikipedia/commons/google-books-scan-page.jpg',
        );

        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => $pages]]),
            'openlibrary.org/search.json*' => Http::response(['docs' => []]),
            'upload.wikimedia.org/*' => Http::response($this->portraitPng(), 200, ['Content-Type' => 'image/png']),
        ]);
        $book = Book::create([
            'title' => 'Great Expectations',
            'author' => 'Charles Dickens',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Not found: Great Expectations');

        $this->assertNull($book->fresh()->cover);
        Http::assertSentCount(2);
    }

    public function test_commons_prefers_cover_names_before_the_preferred_portrait_ratio(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response([
                'query' => [
                    'pages' => [
                        1 => $this->commonsImagePage(
                            'File:Ranking Probe first edition cover.jpg',
                            'https://upload.wikimedia.org/wikipedia/commons/preferred-cover.jpg',
                            750,
                            900,
                        ),
                        2 => $this->commonsImagePage(
                            'File:Ranking Probe.jpg',
                            'https://upload.wikimedia.org/wikipedia/commons/ideal-ratio.jpg',
                            600,
                            900,
                        ),
                    ],
                ],
            ]),
            'upload.wikimedia.org/*' => Http::response($this->pngImage(750, 900, 6000), 200, ['Content-Type' => 'image/png']),
        ]);
        $book = Book::create([
            'title' => 'Ranking Probe',
            'author' => 'Rank Author',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Summary: 1 saved');

        $report = file(storage_path('app/cover-report.csv'), FILE_IGNORE_NEW_LINES);
        $reportRow = str_getcsv($report[1]);
        $this->assertSame('https://upload.wikimedia.org/wikipedia/commons/preferred-cover.jpg', $reportRow[2]);
        $this->assertSame('medium', $reportRow[5]);
    }

    public function test_open_library_rejects_noncover_labels_and_unrelated_titles(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();

        $docs = [];
        $rejectedLabels = [
            'page',
            'scan',
            'pdf',
            'djvu',
            'google',
            'advert',
            'catalog',
            'spine',
            'back cover',
            'sticker',
            'library',
            'p. 12',
        ];
        foreach ($rejectedLabels as $index => $label) {
            $docs[] = [
                'title' => "Great Expectations {$label}",
                'first_publish_year' => 1800 + $index,
                'cover_i' => 500 + $index,
            ];
        }
        $docs[] = [
            'title' => 'Great Expectations',
            'filename' => 'library-cover.jpg',
            'cover_i' => 600,
        ];
        $docs[] = [
            'title' => 'The Blue Fairy Book',
            'cover_i' => 601,
        ];

        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'openlibrary.org/search.json*' => Http::response(['docs' => $docs]),
            'covers.openlibrary.org/*' => Http::response($this->portraitPng(), 200, ['Content-Type' => 'image/png']),
        ]);
        $book = Book::create([
            'title' => 'Great Expectations',
            'author' => 'Charles Dickens',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Not found: Great Expectations');

        $this->assertNull($book->fresh()->cover);
        Http::assertSentCount(2);
    }

    public function test_open_library_rejects_the_blue_fairy_book_for_grimms_fairy_tales(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response([
                'query' => [
                    'pages' => [
                        1 => $this->commonsImagePage(
                            'File:The Blue Fairy Book first edition cover.jpg',
                            'https://upload.wikimedia.org/wikipedia/commons/blue-fairy-book.jpg',
                        ),
                    ],
                ],
            ]),
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [
                    ['title' => 'The Blue Fairy Book', 'cover_i' => 601],
                    [
                        'title' => "Grimms' Fairy Tales",
                        'cover_i' => 602,
                        'edition_key' => ['OL602M'],
                    ],
                ],
            ]),
            'covers.openlibrary.org/b/id/602-L.jpg' => Http::response(
                $this->portraitPng(),
                200,
                ['Content-Type' => 'image/png'],
            ),
            'upload.wikimedia.org/*' => Http::response($this->portraitPng(), 200, ['Content-Type' => 'image/png']),
        ]);
        $book = Book::create([
            'title' => "Grimms' Fairy Tales",
            'author' => 'Jacob and Wilhelm Grimm',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Open Library');

        $this->assertSame('covers/grimms-fairy-tales.png', $book->fresh()->cover);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/b/id/602-L.jpg'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/b/id/601-L.jpg')
            || str_contains($request->url(), 'blue-fairy-book.jpg')
        );
    }

    public function test_open_library_cover_is_used_after_commons_has_no_eligible_images(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [
                    ['title' => 'Open Edition Work Probe', 'first_publish_year' => 1900, 'cover_i' => 202],
                    [
                        'title' => 'Open Edition Work Probe',
                        'first_publish_year' => 1818,
                        'cover_i' => 101,
                        'edition_key' => ['OL101M'],
                    ],
                ],
            ]),
            'covers.openlibrary.org/b/id/101-L.jpg' => Http::response(
                $this->portraitPng(),
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);

        $book = Book::create([
            'title' => 'Open Edition Work Probe',
            'author' => 'Test Author',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Summary: 1 saved')
            ->expectsOutputToContain('Open Library');

        $book->refresh();
        $this->assertSame('covers/open-edition-work-probe.png', $book->cover);
        $this->assertSame(
            'Open Library cover archive; edition and cover rights not verified.',
            $book->cover_credit,
        );
        Storage::disk('public')->assertExists($book->cover);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/b/id/101-L.jpg'));
        $report = file(storage_path('app/cover-report.csv'), FILE_IGNORE_NEW_LINES);
        $reportRow = str_getcsv($report[1]);
        $this->assertSame('medium', $reportRow[5]);
        $this->assertSame('101-L.jpg', $reportRow[6]);
        $this->assertSame('https://openlibrary.org/books/OL101M', $reportRow[7]);
    }

    public function test_command_reports_books_without_a_usable_cover(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'openlibrary.org/search.json*' => Http::response(['docs' => []]),
        ]);

        $book = Book::create([
            'title' => 'Cover Not Found Probe',
            'author' => 'Test Author',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('not found');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'cover' => null,
        ]);
        $csv = file(storage_path('app/cover-report.csv'), FILE_IGNORE_NEW_LINES);
        $this->assertSame(
            ['title', 'source used', 'image URL', 'license/credit', 'width x height', 'confidence', 'file name', 'source page link', 'status'],
            str_getcsv($csv[0]),
        );
        $this->assertSame(
            ['Cover Not Found Probe', '', '', '', '', 'low', '', '', 'not found'],
            str_getcsv($csv[1]),
        );
    }

    public function test_network_failures_are_reported_as_not_found_instead_of_crashing(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response([], 503),
            'openlibrary.org/search.json*' => Http::failedConnection(),
        ]);
        $book = Book::create([
            'title' => 'Failed Request Cover Probe',
            'author' => 'Test Author',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title])
            ->assertExitCode(0)
            ->expectsOutputToContain('Not found: Failed Request Cover Probe');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'cover' => null,
        ]);
    }

    public function test_command_skips_landscape_and_too_small_local_images(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'openlibrary.org/search.json*' => Http::response(['docs' => []]),
        ]);

        $landscape = Book::create([
            'title' => 'Landscape Cover Probe',
            'author' => 'Test Author',
        ]);
        $small = Book::create([
            'title' => 'Small Cover Probe',
            'author' => 'Test Author',
        ]);
        $sources = [
            [$landscape, $this->pngImage(900, 600, 6000)],
            [$small, $this->pngImage(600, 900, 100)],
        ];

        foreach ($sources as [$book, $contents]) {
            $sourcePath = storage_path('app/cover-sources/'.Str::slug($book->title).'.png');
            file_put_contents($sourcePath, $contents);
            $this->temporaryFiles[] = $sourcePath;
        }

        $this->artisan('books:fetch-covers')
            ->assertExitCode(0)
            ->expectsOutputToContain('2 skipped');

        foreach ([$landscape, $small] as $book) {
            $this->assertDatabaseHas('books', [
                'id' => $book->id,
                'cover' => null,
            ]);
        }
        $csv = file(storage_path('app/cover-report.csv'), FILE_IGNORE_NEW_LINES);
        $this->assertSame('skipped', str_getcsv($csv[1])[8]);
        $this->assertSame('skipped', str_getcsv($csv[2])[8]);
    }

    public function test_dry_run_finds_a_cover_without_saving_it_or_a_report(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'commons.wikimedia.org/w/api.php*' => Http::response(['query' => ['pages' => []]]),
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [['title' => 'Dry Run Cover Probe', 'first_publish_year' => 1818, 'cover_i' => 303]],
            ]),
            'covers.openlibrary.org/b/id/303-L.jpg' => Http::response(
                $this->portraitPng(),
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);

        $book = Book::create([
            'title' => 'Dry Run Cover Probe',
            'author' => 'Test Author',
        ]);

        $this->artisan('books:fetch-covers', ['--title' => $book->title, '--dry-run' => true])
            ->assertExitCode(0)
            ->expectsOutputToContain('Dry run');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'cover' => null,
        ]);
        if ($this->reportExisted) {
            $this->assertSame(
                $this->reportContents,
                file_get_contents(storage_path('app/cover-report.csv')),
            );
        } else {
            $this->assertFileDoesNotExist(storage_path('app/cover-report.csv'));
        }
        Storage::disk('public')->assertMissing('covers/dry-run-cover-probe.png');
    }

    public function test_admin_upload_replaces_the_old_cover_and_saves_credit(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        Storage::disk('public')->put('covers/old-cover.jpg', 'old cover');
        $book = Book::create([
            'title' => 'Upload Cover Probe',
            'author' => 'Test Author',
            'cover' => 'covers/old-cover.jpg',
            'cover_credit' => 'Old credit',
        ]);

        $response = $this->actingAs($admin)->put(route('books.update', $book), [
            'title' => $book->title,
            'author' => $book->author,
            'cover' => UploadedFile::fake()->createWithContent('new-cover.png', $this->portraitPng()),
            'cover_credit' => 'Uploaded cover, public domain',
        ]);

        $response->assertRedirect(route('books.index'));
        $book->refresh();
        $this->assertSame('Uploaded cover, public domain', $book->cover_credit);
        Storage::disk('public')->assertMissing('covers/old-cover.jpg');
        Storage::disk('public')->assertExists($book->cover);
    }

    public function test_admin_can_download_a_cover_from_a_pasted_url(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'covers.example.com/new-cover.png' => Http::response(
                $this->portraitPng(),
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $book = Book::create([
            'title' => 'URL Cover Probe',
            'author' => 'Test Author',
        ]);

        $response = $this->actingAs($admin)->put(route('books.update', $book), [
            'title' => $book->title,
            'author' => $book->author,
            'cover_url' => 'https://covers.example.com/new-cover.png',
            'cover_credit' => 'URL cover credit',
        ]);

        $response->assertRedirect(route('books.index'));
        $book->refresh();
        $this->assertMatchesRegularExpression('#^covers/url-cover-probe-[a-zA-Z0-9]{8}\\.png$#', $book->cover);
        $this->assertSame('URL cover credit', $book->cover_credit);
        Storage::disk('public')->assertExists($book->cover);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://covers.example.com/new-cover.png');
    }

    public function test_admin_can_remove_a_cover_and_its_credit(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        Storage::disk('public')->put('covers/remove-cover.jpg', 'cover');
        $book = Book::create([
            'title' => 'Remove Cover Probe',
            'author' => 'Test Author',
            'cover' => 'covers/remove-cover.jpg',
            'cover_credit' => 'Cover credit',
        ]);

        $this->actingAs($admin)
            ->get(route('books.edit', $book))
            ->assertOk()
            ->assertSee('Remove cover')
            ->assertSee('coverPreview');

        $this->actingAs($admin)
            ->from(route('books.edit', $book))
            ->delete(route('books.cover.destroy', $book))
            ->assertRedirect(route('books.edit', $book))
            ->assertSessionHas('success', 'Cover removed.');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'cover' => null,
            'cover_credit' => null,
        ]);
        Storage::disk('public')->assertMissing('covers/remove-cover.jpg');
    }

    private function commonsImagePage(string $title, string $url, int $width = 600, int $height = 900): array
    {
        return [
            'title' => $title,
            'imageinfo' => [[
                'url' => $url,
                'thumburl' => $url,
                'width' => $width,
                'height' => $height,
                'extmetadata' => [
                    'LicenseShortName' => ['value' => 'Public domain'],
                ],
            ]],
        ];
    }

    private function writeTestCoverReport(array $rows): void
    {
        $stream = fopen(storage_path('app/cover-report.csv'), 'w');
        if ($stream === false) {
            throw new \RuntimeException('Could not write the test cover report.');
        }

        fputcsv($stream, [
            'title',
            'source used',
            'image URL',
            'license/credit',
            'width x height',
            'confidence',
            'file name',
            'source page link',
            'status',
        ], escape: '');
        foreach ($rows as $row) {
            fputcsv($stream, $row, escape: '');
        }
        fclose($stream);
    }

    private function portraitPng(): string
    {
        return $this->pngImage(600, 900, 6000);
    }

    private function pngImage(int $width, int $height, int $padding): string
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r9sAAAAASUVORK5CYII=');
        $png = substr_replace($png, pack('N', $width).pack('N', $height), 16, 8);

        return $png.str_repeat('x', $padding);
    }
}

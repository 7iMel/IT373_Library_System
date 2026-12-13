<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Support\BookCoverManager;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class FetchBookCovers extends Command
{
    protected $signature = 'books:fetch-covers {--all : Refetch books that already have a cover} {--title= : Process one exact book title} {--dry-run : Find matches without saving covers or a report} {--only-low : Refetch only books marked low confidence in the previous report}';

    protected $description = 'Find and save original or first-edition book covers.';

    private bool $hasMadeRequest = false;

    private bool $foundInvalidImage = false;

    public function handle(BookCoverManager $coverManager): int
    {
        $books = Book::query()
            ->whereNull('archived_at')
            ->orderBy('title')
            ->get();

        if ($this->option('title')) {
            $title = Str::lower(trim((string) $this->option('title')));
            $books = $books->filter(fn (Book $book) => Str::lower($book->title) === $title)->values();

            if ($books->isEmpty()) {
                $this->error('No catalog book matches the requested title.');

                return self::FAILURE;
            }
        }

        $coverMap = require database_path('data/book_covers.php');
        $previousReport = $this->readPreviousReport();
        $onlyLow = (bool) $this->option('only-low');

        if ($onlyLow) {
            $lowConfidenceTitles = array_keys(array_filter(
                $previousReport,
                fn (array $row) => strtolower($row['confidence'] ?? '') === 'low',
            ));

            if ($lowConfidenceTitles === []) {
                $this->warn('No low-confidence books were found in storage/app/cover-report.csv.');

                return self::SUCCESS;
            }

            $lowConfidenceTitles = array_fill_keys($lowConfidenceTitles, true);
            $books = $books->filter(fn (Book $book) => isset($lowConfidenceTitles[$book->title]))->values();

            if ($books->isEmpty()) {
                $this->info('No selected books have low confidence.');

                return self::SUCCESS;
            }
        }

        $reportRows = [];
        $notFoundTitles = [];
        $skippedTitles = [];
        $lowConfidenceTitles = [];
        $notFoundCount = 0;
        $saved = 0;
        $skipped = 0;
        $matched = 0;
        $dryRun = (bool) $this->option('dry-run');

        foreach ($books as $book) {
            $entry = $coverMap[$book->title] ?? [];
            $previous = $previousReport[$book->title] ?? [];
            $localSourceCover = $book->cover && $this->isCoverFromLocalSource($book, $entry, $previous);

            if ($book->cover && ! $this->option('all') && (! $onlyLow || $localSourceCover)) {
                $row = $this->existingCoverReportRow($book, $previous);
                $reportRows[] = $row;
                $skipped++;
                $skippedTitles[] = $book->title;
                if ($row[5] === 'low') {
                    $lowConfidenceTitles[] = $book->title;
                }
                $this->line("Skipped {$book->title}: a cover already exists (use --all to refetch).");

                continue;
            }

            $this->foundInvalidImage = false;
            $source = $this->findCover($book, $entry, $coverManager);

            if ($source === null) {
                $status = $this->foundInvalidImage ? 'skipped' : 'not found';
                $reportRows[] = $this->reportRow($book, '', '', '', null, $status, 'low');
                $lowConfidenceTitles[] = $book->title;
                if ($status === 'skipped') {
                    $skipped++;
                    $skippedTitles[] = $book->title;
                } else {
                    $notFoundCount++;
                    $notFoundTitles[] = $book->title;
                }
                $this->warn("{$status}: {$book->title}");

                continue;
            }

            $matched++;
            $dimensions = $source['prepared']['width'].' x '.$source['prepared']['height'];
            $this->line("Matched {$book->title}: {$source['source']} ({$dimensions})");

            if (! $dryRun) {
                try {
                    $stored = $coverManager->store(
                        $source['prepared']['contents'],
                        Str::slug($book->title),
                    );
                } catch (InvalidArgumentException|RuntimeException $exception) {
                    $reportRows[] = $this->reportRow(
                        $book,
                        $source['source'],
                        $source['url'],
                        $source['credit'],
                        $source['prepared'],
                        'skipped',
                        $source['confidence'],
                        $source['file_name'],
                        $source['source_page'],
                    );
                    if ($source['confidence'] === 'low') {
                        $lowConfidenceTitles[] = $book->title;
                    }
                    $skipped++;
                    $skippedTitles[] = $book->title;
                    $this->warn("Could not save cover for {$book->title}: {$exception->getMessage()}");

                    continue;
                }

                $oldCover = $book->cover;
                $book->update([
                    'cover' => $stored['path'],
                    'cover_credit' => $source['credit'],
                ]);
                if ($oldCover && $oldCover !== $stored['path']) {
                    Storage::disk('public')->delete($oldCover);
                }

                $saved++;
            }

            $reportRows[] = $this->reportRow(
                $book,
                $source['source'],
                $source['url'],
                $source['credit'],
                $source['prepared'],
                $dryRun ? 'skipped' : 'saved',
                $source['confidence'],
                $source['file_name'],
                $source['source_page'],
            );
            if ($source['confidence'] === 'low') {
                $lowConfidenceTitles[] = $book->title;
            }
        }

        if (! $dryRun && ! $this->writeReport($reportRows)) {
            $this->error('Could not write storage/app/cover-report.csv.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("Summary: {$saved} saved, {$notFoundCount} not found, {$skipped} skipped, {$matched} matched.");
        if ($notFoundTitles !== []) {
            $this->line('Not found: '.implode(', ', $notFoundTitles));
        }
        if ($skippedTitles !== []) {
            $this->line('Skipped: '.implode(', ', $skippedTitles));
        }
        if ($dryRun) {
            $this->comment('Dry run: no covers or report file were saved.');
        }
        if ($lowConfidenceTitles !== []) {
            $this->line('Low confidence: '.implode(', ', array_unique($lowConfidenceTitles)));
        }

        return self::SUCCESS;
    }

    private function findCover(Book $book, array $entry, BookCoverManager $coverManager): ?array
    {
        $directory = storage_path('app/cover-sources');
        foreach ($this->localSourceFilenames($book, $entry) as $filename) {
            $path = $directory.DIRECTORY_SEPARATOR.$filename;
            if (! is_file($path)) {
                continue;
            }

            $contents = file_get_contents($path);
            if (! is_string($contents)) {
                continue;
            }

            $candidate = $this->candidate(
                $contents,
                'Local file',
                'storage/app/cover-sources/'.$filename,
                $entry['note'] ?? 'Local cover file; verify original edition and usage rights.',
                $coverManager,
                [
                    'file_name' => $filename,
                    'confidence' => 'high',
                ],
            );
            if ($candidate !== null) {
                return $candidate;
            }
        }

        if (! empty($entry['url']) && is_string($entry['url'])) {
            $contents = $this->download($entry['url'], $coverManager);
            if ($contents !== null) {
                $candidate = $this->candidate(
                    $contents,
                    'URL map',
                    $entry['url'],
                    $entry['note'] ?? 'Source/license not verified.',
                    $coverManager,
                    [
                        'file_name' => $this->fileNameFromUrl($entry['url']),
                        'confidence' => 'high',
                    ],
                );
                if ($candidate !== null) {
                    return $candidate;
                }
            }
        }

        $candidate = $this->findOnWikimedia($book, $coverManager);
        if ($candidate !== null) {
            return $candidate;
        }

        return $this->findOnOpenLibrary($book, $coverManager);
    }

    private function findOnWikimedia(Book $book, BookCoverManager $coverManager): ?array
    {
        $data = $this->requestJson('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query',
            'generator' => 'search',
            'gsrsearch' => "{$book->title} {$book->author} first edition cover",
            'gsrnamespace' => 6,
            'gsrlimit' => 20,
            'prop' => 'imageinfo',
            'iiprop' => 'url|size|extmetadata',
            'iiurlwidth' => 600,
            'format' => 'json',
        ]);

        $pages = $data['query']['pages'] ?? [];
        if (! is_array($pages)) {
            return null;
        }
        $pages = array_values($pages);
        $candidates = [];

        foreach ($pages as $page) {
            if (! is_array($page)) {
                continue;
            }

            $imageInfo = $page['imageinfo'][0] ?? null;
            if (! is_array($imageInfo)) {
                continue;
            }

            $fileTitle = (string) ($page['title'] ?? '');
            $url = $imageInfo['thumburl'] ?? $imageInfo['url'] ?? null;
            if (! is_string($url) || $url === '') {
                continue;
            }

            $fileName = preg_replace('/^File:/i', '', str_replace('_', ' ', $fileTitle)) ?: $this->fileNameFromUrl($url);
            $originalFileName = $this->fileNameFromUrl((string) ($imageInfo['url'] ?? $url));
            if ($this->isRejectedFileLabel($fileTitle)
                || $this->isRejectedFileLabel($this->fileNameFromUrl($url))
                || $this->isRejectedFileLabel($originalFileName)
            ) {
                continue;
            }

            $titleMatches = $this->titleMatches($book, $fileTitle);
            if (! $titleMatches && ! $this->authorSurnameMatches($book, $fileTitle)) {
                continue;
            }

            $metadata = $imageInfo['extmetadata'] ?? [];
            if (! is_array($metadata)) {
                continue;
            }

            $license = strip_tags((string) ($metadata['LicenseShortName']['value'] ?? ''));
            $width = (int) ($imageInfo['width'] ?? 0);
            $height = (int) ($imageInfo['height'] ?? 0);
            if (! $this->isFreeLicense($license) || $width <= 0 || $height <= $width) {
                continue;
            }

            $candidates[] = [
                'url' => $url,
                'license' => $license,
                'file_name' => $fileName,
                'source_page' => 'https://commons.wikimedia.org/wiki/'.rawurlencode(str_replace(' ', '_', $fileTitle)),
                'title_matches' => $titleMatches,
                'preferred_name' => $this->hasPreferredName($fileTitle) || $this->hasPreferredName($this->fileNameFromUrl($url)),
                'preferred_ratio' => $width / $height >= 0.55 && $width / $height <= 0.8,
                'credit' => 'Wikimedia Commons, '.($license ?: 'free license'),
            ];
        }

        usort($candidates, function (array $left, array $right): int {
            return ($right['preferred_name'] <=> $left['preferred_name'])
                ?: ($right['preferred_ratio'] <=> $left['preferred_ratio'])
                ?: ($right['title_matches'] <=> $left['title_matches']);
        });

        foreach ($candidates as $candidate) {
            $contents = $this->download($candidate['url'], $coverManager);
            if ($contents === null) {
                continue;
            }

            $result = $this->candidate(
                $contents,
                'Wikimedia Commons',
                $candidate['url'],
                $candidate['credit'],
                $coverManager,
                [
                    'file_name' => $candidate['file_name'],
                    'source_page' => $candidate['source_page'],
                    'preferred_name' => $candidate['preferred_name'],
                    'title_matches' => $candidate['title_matches'],
                ],
            );
            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    private function findOnOpenLibrary(Book $book, BookCoverManager $coverManager): ?array
    {
        $data = $this->requestJson('https://openlibrary.org/search.json', [
            'title' => $book->title,
            'author' => $book->author,
            'fields' => 'title,first_publish_year,cover_i,edition_key,cover_edition_key,key',
            'limit' => 100,
        ]);

        $docs = $data['docs'] ?? [];
        if (! is_array($docs)) {
            return null;
        }

        $editions = [];
        foreach ($docs as $edition) {
            if (! is_array($edition) || empty($edition['cover_i'])) {
                continue;
            }

            $title = is_string($edition['title'] ?? null) ? $edition['title'] : '';
            $fileName = is_string($edition['filename'] ?? null)
                ? $edition['filename']
                : (int) $edition['cover_i'].'-L.jpg';
            if ($title === ''
                || $this->isRejectedFileLabel($title)
                || $this->isRejectedFileLabel($fileName)
                || $this->isRejectedFileLabel((int) $edition['cover_i'].'-L.jpg')
            ) {
                continue;
            }

            $titleMatches = $this->titleMatches($book, $title);
            if (! $titleMatches && ! $this->authorSurnameMatches($book, $title)) {
                continue;
            }

            $editions[] = [
                'edition' => $edition,
                'title_matches' => $titleMatches,
                'preferred_name' => $this->hasPreferredName($title) || $this->hasPreferredName($fileName),
                'file_name' => $fileName,
                'source_page' => $this->openLibraryPageUrl($edition),
            ];
        }

        usort($editions, function (array $left, array $right): int {
            return ($right['preferred_name'] <=> $left['preferred_name'])
                ?: (($left['edition']['first_publish_year'] ?? PHP_INT_MAX) <=> ($right['edition']['first_publish_year'] ?? PHP_INT_MAX));
        });

        $best = null;
        foreach ($editions as $candidateEdition) {
            if ($best !== null && ! $candidateEdition['preferred_name']) {
                return $best;
            }

            $edition = $candidateEdition['edition'];
            $url = 'https://covers.openlibrary.org/b/id/'.(int) $edition['cover_i'].'-L.jpg';
            $contents = $this->download($url, $coverManager);
            if ($contents === null) {
                continue;
            }

            $result = $this->candidate(
                $contents,
                'Open Library',
                $url,
                'Open Library cover archive; edition and cover rights not verified.',
                $coverManager,
                [
                    'file_name' => $candidateEdition['file_name'],
                    'source_page' => $candidateEdition['source_page'],
                    'preferred_name' => $candidateEdition['preferred_name'],
                    'title_matches' => $candidateEdition['title_matches'],
                ],
            );
            if ($result === null) {
                continue;
            }
            if ($best === null) {
                $best = $result;
            }
            if ($result['preferred_ratio']) {
                return $result;
            }
        }

        return $best;
    }

    private function candidate(
        string $contents,
        string $source,
        string $url,
        string $credit,
        BookCoverManager $coverManager,
        array $details = [],
    ): ?array {
        $prepared = $coverManager->prepare($contents, requirePortrait: true, requireMinimumSize: true);
        if ($prepared === null) {
            $this->foundInvalidImage = true;

            return null;
        }

        $ratio = $prepared['width'] / $prepared['height'];
        $preferredRatio = $ratio >= 0.55 && $ratio <= 0.8;
        $preferredName = (bool) ($details['preferred_name'] ?? false);
        $titleMatches = (bool) ($details['title_matches'] ?? true);
        $confidence = $details['confidence'] ?? (
            $titleMatches && $preferredName && $preferredRatio
                ? 'high'
                : ($preferredName || $preferredRatio ? 'medium' : 'low')
        );

        return [
            'source' => $source,
            'url' => $url,
            'credit' => $credit,
            'prepared' => $prepared,
            'file_name' => $details['file_name'] ?? $this->fileNameFromUrl($url),
            'source_page' => $details['source_page'] ?? '',
            'preferred_name' => $preferredName,
            'preferred_ratio' => $preferredRatio,
            'title_matches' => $titleMatches,
            'confidence' => $confidence,
        ];
    }

    private function localSourceFilenames(Book $book, array $entry): array
    {
        $filenames = [
            Str::slug($book->title).'.jpg',
            Str::slug($book->title).'.jpeg',
            Str::slug($book->title).'.png',
            Str::slug($book->title).'.webp',
        ];

        if (isset($entry['file']) && is_string($entry['file']) && $entry['file'] !== '') {
            $filenames[] = $entry['file'];
        }

        return array_values(array_unique(array_filter(
            $filenames,
            fn (string $filename) => basename($filename) === $filename,
        )));
    }

    private function isCoverFromLocalSource(Book $book, array $entry, array $previous): bool
    {
        if (($previous['source used'] ?? '') === 'Local file') {
            return true;
        }

        $savedName = 'covers/'.Str::slug($book->title).'.';
        if (! Str::startsWith((string) $book->cover, $savedName)) {
            return false;
        }

        foreach ($this->localSourceFilenames($book, $entry) as $filename) {
            if (is_file(storage_path('app/cover-sources/'.$filename))) {
                return true;
            }
        }

        return false;
    }

    private function isRejectedFileLabel(string $label): bool
    {
        $label = Str::lower(Str::ascii(str_replace('_', ' ', rawurldecode($label))));

        foreach (['page', 'scan', 'pdf', 'djvu', 'google', 'advert', 'catalog', 'spine', 'sticker', 'library'] as $term) {
            if (str_contains($label, $term)) {
                return true;
            }
        }

        return (bool) preg_match('/\bback\s+cover\b/i', $label)
            || (bool) preg_match('/\bp\.?\s*\d+\b/i', $label);
    }

    private function titleMatches(Book $book, string $label): bool
    {
        $titleWords = array_values(array_diff(
            $this->normalizedWords($book->title),
            ['the', 'a', 'of'],
        ));
        $labelWords = $this->normalizedWords($label);

        return $titleWords !== [] && array_diff($titleWords, $labelWords) === [];
    }

    private function authorSurnameMatches(Book $book, string $label): bool
    {
        $author = trim($book->author);
        if (str_contains($author, ',')) {
            $author = explode(',', $author, 2)[0];
        }

        $authorWords = $this->normalizedWords($author);
        $surname = end($authorWords);

        return is_string($surname) && $surname !== ''
            && in_array($surname, $this->normalizedWords($label), true);
    }

    private function normalizedWords(string $value): array
    {
        preg_match_all('/[a-z0-9]+/', Str::lower(Str::ascii($value)), $matches);

        return $matches[0];
    }

    private function hasPreferredName(string $name): bool
    {
        $name = Str::lower(Str::ascii(str_replace('_', ' ', $name)));

        return (bool) preg_match('/\b(?:cover|title\s+page|first\s+edition)\b/', $name);
    }

    private function fileNameFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) ? basename(rawurldecode($path)) : '';
    }

    private function openLibraryPageUrl(array $edition): string
    {
        $coverEditionKey = $edition['cover_edition_key'] ?? '';
        if (is_string($coverEditionKey) && preg_match('/^OL\d+M$/', $coverEditionKey)) {
            return 'https://openlibrary.org/books/'.$coverEditionKey;
        }

        $editionKeys = $edition['edition_key'] ?? [];
        $editionKey = is_array($editionKeys) ? ($editionKeys[0] ?? '') : '';
        if (is_string($editionKey) && preg_match('/^OL\d+M$/', $editionKey)) {
            return 'https://openlibrary.org/books/'.$editionKey;
        }

        $key = $edition['key'] ?? '';
        if (is_string($key) && preg_match('#^/(?:books|works)/[A-Za-z0-9]+$#', $key)) {
            return 'https://openlibrary.org'.$key;
        }

        return 'https://openlibrary.org/search?q='.rawurlencode((string) ($edition['title'] ?? ''));
    }

    private function download(string $url, BookCoverManager $coverManager): ?string
    {
        $this->waitBetweenRequests();

        try {
            return $coverManager->download($url);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return null;
        }
    }

    private function requestJson(string $url, array $query): array
    {
        $response = $this->request($url, $query);
        if (! $response?->successful()) {
            return [];
        }

        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    private function request(string $url, array $query): ?Response
    {
        $this->waitBetweenRequests();

        try {
            return Http::connectTimeout(5)
                ->timeout(20)
                ->withUserAgent('LibrarySystem/1.0 student project')
                ->get($url, $query);
        } catch (ConnectionException) {
            return null;
        }
    }

    private function waitBetweenRequests(): void
    {
        if ($this->hasMadeRequest && ! app()->runningUnitTests()) {
            sleep(1);
        }
        $this->hasMadeRequest = true;
    }

    private function isFreeLicense(string $license): bool
    {
        return (bool) preg_match('/public domain|\\bcc0\\b|\\bcc[- ]by(?:[- ]sa)?(?![- ](?:nc|nd))\\b/i', $license);
    }

    private function readPreviousReport(): array
    {
        $path = storage_path('app/cover-report.csv');
        if (! is_file($path)) {
            return [];
        }

        $stream = fopen($path, 'r');
        if ($stream === false) {
            return [];
        }

        $headers = fgetcsv($stream, escape: '');
        if (! is_array($headers) || ! in_array('title', $headers, true)) {
            fclose($stream);

            return [];
        }

        $rows = [];
        while (($values = fgetcsv($stream, escape: '')) !== false) {
            $row = [];
            foreach ($headers as $index => $header) {
                if (is_string($header)) {
                    $row[$header] = $values[$index] ?? '';
                }
            }

            if (($row['title'] ?? '') !== '') {
                $rows[$row['title']] = $row;
            }
        }

        fclose($stream);

        return $rows;
    }

    private function existingCoverReportRow(Book $book, array $previous): array
    {
        return [
            $book->title,
            $previous['source used'] ?? 'Existing cover',
            $previous['image URL'] ?? (string) $book->cover,
            $previous['license/credit'] ?? (string) ($book->cover_credit ?? ''),
            $previous['width x height'] ?? '',
            $previous['confidence'] ?? 'low',
            $previous['file name'] ?? basename((string) $book->cover),
            $previous['source page link'] ?? '',
            'skipped',
        ];
    }

    private function reportRow(
        Book $book,
        string $source,
        string $url,
        string $credit,
        ?array $image,
        string $status,
        string $confidence = 'low',
        string $fileName = '',
        string $sourcePage = '',
    ): array {
        return [
            $book->title,
            $source,
            $url,
            $credit,
            $image === null ? '' : $image['width'].' x '.$image['height'],
            $confidence,
            $fileName,
            $sourcePage,
            $status,
        ];
    }

    private function writeReport(array $rows): bool
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return false;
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
        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        return is_string($contents)
            && file_put_contents(storage_path('app/cover-report.csv'), $contents) !== false;
    }
}

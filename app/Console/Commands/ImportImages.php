<?php

namespace App\Console\Commands;

use App\Models\ItineraryDay;
use App\Models\Media;
use App\Models\Package;
use App\Models\Post;
use App\Models\UrlPath;
use App\Services\ImageStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class ImportImages extends Command
{
    protected $signature = 'content:images {--limit=0 : Stop after this many downloads}';

    protected $description = 'Copy the images referenced by imported content onto this site';

    /** Only the site being replaced may be downloaded from. */
    private const SOURCE = 'https://gorailtravel.com/';

    public function handle(ImageStore $store): int
    {
        $have = Media::whereNotNull('source_url')->pluck('source_url')->flip();
        $todo = array_values(array_filter($this->referenced(), fn ($url) => str_starts_with($url, self::SOURCE) && ! isset($have[$url])));
        if ($limit = (int) $this->option('limit')) {
            $todo = array_slice($todo, 0, $limit);
        }

        $this->info(count($todo).' images to copy.');
        $failed = 0;

        foreach (array_chunk($todo, 4) as $number => $chunk) {
            $responses = Http::pool(fn ($pool) => array_map(
                fn ($url) => $pool->withUserAgent('Mozilla/5.0 (site-migration)')->timeout(90)->get($url), $chunk
            ));

            foreach ($chunk as $i => $url) {
                try {
                    $response = $responses[$i];
                    if ($response instanceof Throwable || ! $response->successful()) {
                        throw new \RuntimeException('download failed');
                    }
                    $store->store($response->body(), basename(parse_url($url, PHP_URL_PATH)), ['source_url' => $url]);
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn($url.' — '.$e->getMessage());
                }
            }

            if ($number % 25 === 24) {
                $this->line(($number + 1) * 4 .' done');
            }
        }

        $this->info('Finished. Failed: '.$failed);

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function referenced(): array
    {
        $found = [];
        $collect = function ($value) use (&$found) {
            if (is_string($value) && str_starts_with($value, 'http') && preg_match('/\.(jpe?g|png|webp|gif)$/i', $value)) {
                $found[$value] = true;
            }
        };

        Package::query()->select('id', 'social_image', 'gallery', 'map', 'highlights', 'overnights')->each(function (Package $p) use ($collect, &$found) {
            $collect($p->social_image);
            array_map($collect, $p->gallery ?? []);
            foreach ([$p->map, $p->highlights, $p->overnights] as $html) {
                preg_match_all('/<img[^>]*\ssrc="([^"]+)"/i', (string) $html, $m);
                array_map($collect, $m[1]);
            }
        });
        // The itinerary shows one picture per day.
        ItineraryDay::query()->select('id', 'images')->each(fn (ItineraryDay $d) => $collect($d->images[0] ?? null));
        Post::query()->pluck('image')->each($collect);
        UrlPath::query()->whereNotNull('sections')->each(function (UrlPath $row) use ($collect) {
            $sections = $row->sections;
            array_walk_recursive($sections, $collect);
        });

        return array_keys($found);
    }
}

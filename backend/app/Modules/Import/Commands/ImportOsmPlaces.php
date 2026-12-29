<?php

namespace App\Modules\Import\Commands;

use App\Enums\OsmType;
use App\Modules\Import\Services\OsmPbfReader;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportOsmPlaces extends Command
{
    protected $signature = 'import:osm-places';

    protected $description = 'Синхронизация объектов инфраструктуры из полной выгрузки OSM по ЮФО';

    public function handle(): int
    {
        $files = glob(storage_path('app/imports/osm/*.osm.pbf')) ?: [];
        if (count($files) !== 1 || ! preg_match('/^south-fed-district-(?:latest|\d{6})\.osm\.pbf$/D', basename($files[0]))) {
            $this->error('В storage/app/imports/osm нужен один файл south-fed-district-<дата или latest>.osm.pbf.');

            return self::FAILURE;
        }

        $db = DB::connection();
        if (! $db->scalar("SELECT pg_try_advisory_lock(hashtext('import:osm-places'))")) {
            $this->error('Импорт OSM уже выполняется.');

            return self::FAILURE;
        }

        try {
            $db->statement('CREATE TEMP TABLE osm_features (osm_type text, osm_id bigint, category text, name text, brand text, geom geometry(Geometry,4326))');
            $this->readPlaces(new OsmPbfReader($files[0]), $db);

            $db->transaction(function () use ($db): void {
                if (! $db->table('osm_features')->exists()) {
                    throw new \RuntimeException('В выгрузке не найдено мест. Каталог сохранён.');
                }

                $db->statement(<<<'SQL'
                    INSERT INTO place_categories (id, code, created_at, updated_at)
                    SELECT gen_random_uuid(), category, now(), now()
                    FROM (SELECT DISTINCT category FROM osm_features) categories
                    ON CONFLICT (code) DO NOTHING
                    SQL);
                $db->statement(<<<'SQL'
                    INSERT INTO brands (id, name, created_at, updated_at)
                    SELECT gen_random_uuid(), brand, now(), now()
                    FROM (SELECT DISTINCT brand FROM osm_features WHERE brand IS NOT NULL) names
                    ON CONFLICT (name) DO NOTHING
                    SQL);
                $db->statement(<<<'SQL'
                    CREATE TEMP TABLE osm_snapshot ON COMMIT DROP AS
                    SELECT f.osm_type,
                           f.osm_id, f.name, c.id AS place_category_id, b.id AS brand_id,
                           ST_PointOnSurface(f.geom)::geography AS location
                    FROM osm_features f
                    JOIN place_categories c ON c.code = f.category
                    LEFT JOIN brands b ON b.name = f.brand
                    SQL);
                $saved = $db->affectingStatement(<<<'SQL'
                    INSERT INTO places (id, osm_type, osm_id, name, place_category_id, brand_id, location, is_active, created_at, updated_at)
                    SELECT gen_random_uuid(), osm_type, osm_id, name, place_category_id, brand_id, location, true, now(), now()
                    FROM osm_snapshot
                    ON CONFLICT (osm_type, osm_id) DO UPDATE
                    SET name = excluded.name, place_category_id = excluded.place_category_id, brand_id = excluded.brand_id,
                        location = excluded.location, is_active = true, updated_at = now()
                    WHERE (places.name, places.place_category_id, places.brand_id, ST_AsEWKB(places.location::geometry), places.is_active)
                       IS DISTINCT FROM (excluded.name, excluded.place_category_id, excluded.brand_id, ST_AsEWKB(excluded.location::geometry), true)
                    SQL);
                $inactive = $db->affectingStatement(<<<'SQL'
                    UPDATE places p SET is_active = false, updated_at = now()
                    WHERE p.is_active AND NOT EXISTS (
                        SELECT s.osm_id FROM osm_snapshot s WHERE s.osm_type = p.osm_type AND s.osm_id = p.osm_id
                    )
                    SQL);
                $this->info("Добавлено или обновлено: {$saved}. Помечено неактивными: {$inactive}.");
            });
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            $db->select("SELECT pg_advisory_unlock(hashtext('import:osm-places'))");
        }

        return self::SUCCESS;
    }

    private function readPlaces(OsmPbfReader $reader, Connection $db): void
    {
        $db->statement('CREATE TEMP TABLE osm_relations (id bigint PRIMARY KEY, category text, name text, brand text, ways bigint[])');
        $db->statement('CREATE TEMP TABLE osm_ways (id bigint PRIMARY KEY, category text, name text, brand text, nodes bigint[])');
        $memberWays = [];
        $rows = [];
        $this->info('Читаю составные объекты.');
        foreach ($reader->entities(OsmType::Relation) as [$id, $tags, $ways]) {
            if (($tags['type'] ?? null) !== 'multipolygon' || ! $ways || ! ($category = $this->category($tags))) {
                continue;
            }
            foreach ($ways as $way) {
                $memberWays[$way] = true;
            }
            $rows[] = ['id' => $id, 'category' => $category, 'name' => $tags['name'] ?? null, 'brand' => $tags['brand'] ?? null, 'ways' => '{'.implode(',', $ways).'}'];
            if (count($rows) >= 500) {
                $db->table('osm_relations')->insert($rows);
                $rows = [];
            }
        }
        $db->table('osm_relations')->insert($rows);

        $this->info('Читаю контуры и линии.');
        $rows = [];
        foreach ($reader->entities(OsmType::Way) as [$id, $tags, $packed]) {
            $category = $this->category($tags);
            if ($category === null && ! isset($memberWays[$id])) {
                continue;
            }
            $nodes = iterator_to_array($reader->references($packed), false);
            $rows[] = ['id' => $id, 'category' => $category, 'name' => $tags['name'] ?? null, 'brand' => $tags['brand'] ?? null, 'nodes' => '{'.implode(',', $nodes).'}'];
            if (count($rows) >= 500) {
                $db->table('osm_ways')->insert($rows);
                $rows = [];
            }
        }
        $db->table('osm_ways')->insert($rows);

        $this->info('Читаю координаты объектов.');
        $db->statement('CREATE TEMP TABLE osm_needed AS SELECT DISTINCT unnest(nodes) AS id FROM osm_ways');
        $db->statement('CREATE UNIQUE INDEX ON osm_needed (id)');
        $db->statement('CREATE TEMP TABLE osm_coordinates (id bigint PRIMARY KEY, geom geometry(Point,4326))');
        $bucket = null;
        $needed = $points = $rows = [];
        foreach ($reader->entities(OsmType::Node) as [$id, $tags, $lon, $lat]) {
            // Load only the references in this ID range, even for large regional files.
            $range = intdiv($id, 1_000_000);
            if ($range !== $bucket) {
                $bucket = $range;
                $needed = array_fill_keys($db->table('osm_needed')->whereBetween('id', [$range * 1_000_000, ($range + 1) * 1_000_000 - 1])->pluck('id')->all(), true);
            }
            $category = $tags ? $this->category($tags) : null;
            if (! isset($needed[$id]) && $category === null) {
                continue;
            }
            $geom = "SRID=4326;POINT({$lon} {$lat})";
            if (isset($needed[$id])) {
                $points[] = ['id' => $id, 'geom' => $geom];
                if (count($points) >= 1000) {
                    $db->table('osm_coordinates')->insert($points);
                    $points = [];
                }
            }
            if ($category !== null) {
                $rows[] = ['osm_type' => OsmType::Node->value, 'osm_id' => $id, 'category' => $category, 'name' => $tags['name'] ?? null, 'brand' => $tags['brand'] ?? null, 'geom' => $geom];
                if (count($rows) >= 500) {
                    $db->table('osm_features')->insert($rows);
                    $rows = [];
                }
            }
        }
        $db->table('osm_coordinates')->insert($points);
        $db->table('osm_features')->insert($rows);
        $db->statement(<<<'SQL'
            CREATE TEMP TABLE osm_lines AS
            SELECT w.id, ST_RemoveRepeatedPoints(ST_MakeLine(c.geom ORDER BY n.seq)) AS geom
            FROM osm_ways w CROSS JOIN LATERAL unnest(w.nodes) WITH ORDINALITY AS n(id, seq)
            JOIN osm_coordinates c ON c.id = n.id
            GROUP BY w.id HAVING count(*) = cardinality(w.nodes) AND count(*) >= 2
            SQL);
        $db->statement('CREATE UNIQUE INDEX ON osm_lines (id)');
        $db->statement(<<<'SQL'
            INSERT INTO osm_features
            SELECT ?, w.id, w.category, w.name, w.brand,
                   CASE WHEN ST_IsClosed(l.geom) THEN ST_MakePolygon(l.geom) ELSE l.geom END
            FROM osm_lines l JOIN osm_ways w USING (id)
            WHERE w.category IS NOT NULL AND ST_Length(l.geom) > 0
              AND (NOT ST_IsClosed(l.geom) OR ST_NPoints(l.geom) >= 4)
            SQL, [OsmType::Way->value]);
        $db->statement(<<<'SQL'
            INSERT INTO osm_features
            SELECT ?, r.id, r.category, r.name, r.brand, a.geom
            FROM osm_relations r CROSS JOIN LATERAL (
                SELECT ST_BuildArea(ST_Collect(l.geom)) AS geom
                FROM unnest(r.ways) AS member(id) JOIN osm_lines l ON l.id = member.id
            ) a WHERE NOT ST_IsEmpty(a.geom)
            SQL, [OsmType::Relation->value]);
    }

    private function category(array $tags): ?string
    {
        if (isset($tags['shop']) && ! in_array($tags['shop'], ['no', 'vacant', 'closed'], true)) {
            return 'shop='.$tags['shop'];
        }

        foreach ([
            'amenity' => ['school', 'kindergarten', 'college', 'university', 'pharmacy', 'hospital', 'clinic', 'doctors', 'cafe', 'restaurant', 'bar', 'pub', 'fast_food', 'marketplace', 'bus_station'],
            'leisure' => ['park', 'playground'],
            'highway' => ['bus_stop'],
            'public_transport' => ['platform', 'station'],
            'railway' => ['station', 'halt', 'tram_stop'],
        ] as $key => $values) {
            if (isset($tags[$key]) && in_array($tags[$key], $values, true)) {
                return $key.'='.$tags[$key];
            }
        }

        return null;
    }
}

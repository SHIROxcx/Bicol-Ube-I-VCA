<?php

namespace App\Services;

use App\Models\Actor;
use App\Models\AdminBoundary;
use App\Models\CropWindow;
use App\Models\Flow;
use App\Models\MapLayer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * GeoJSON for the map and the spatial queries. Geometry is stored planar (SRID 0)
 * with x = longitude and y = latitude, the same order GeoJSON uses.
 */
class MapService
{
    public function actors(): array
    {
        return $this->collection($this->located()->map(fn (Actor $a) => $this->point($a->longitude, $a->latitude, [
            // Popup fields only: no contact person and no free-text note (they can hold phone numbers).
            'record_id' => $a->record_id, 'organization' => $a->organization, 'type' => $a->type,
            'municipality' => $a->municipality, 'province' => $a->province, 'evidence_stage' => $a->evidence_stage,
            'url' => route('actors.show', $a),
        ])));
    }

    /** @return Collection<int, Actor> */
    public function missingActors(): Collection
    {
        return Actor::where(fn ($q) => $q->whereNull('latitude')->orWhereNull('longitude'))->orderBy('record_id')->get();
    }

    /**
     * Producers and crop-calendar entries grouped by municipality.
     *
     * @return array{features: list<array>, missing: list<string>}
     */
    public function clusters(): array
    {
        $crops = CropWindow::whereNotNull('record_id')->orderBy('harvest_start')->get()->groupBy('record_id');
        $groups = Actor::whereNotNull('municipality')
            ->where(fn ($q) => $q->where('type', 'Producer')->orWhereIn('record_id', $crops->keys()))
            ->get()->groupBy(fn (Actor $a) => mb_strtolower("{$a->province}|{$a->municipality}"));

        $features = $missing = [];
        foreach ($groups as $members) {
            $first = $members->first();
            $located = $members->filter(fn (Actor $a) => $a->latitude !== null);
            $position = $located->isNotEmpty()
                ? [round($located->avg('longitude'), 6), round($located->avg('latitude'), 6)]
                : $this->placePosition("{$first->municipality}, {$first->province}");

            if (! $position) {
                $missing[] = "{$first->municipality}, {$first->province}";

                continue;
            }

            $features[] = $this->point($position[0], $position[1], [
                'municipality' => $first->municipality,
                'province' => $first->province,
                'producers' => $members->where('type', 'Producer')->count(),
                'area_ha' => round((float) $members->sum('area_ha'), 4),
                'est_volume_mt' => round((float) $members->sum('est_volume_mt'), 3),
                'harvests' => $members->flatMap(fn (Actor $a) => $crops->get($a->record_id, []))
                    ->map(fn (CropWindow $c) => $c->harvest_raw ?: $c->harvest_start?->toDateString())->filter()->unique()->values()->all(),
            ]);
        }

        return ['features' => $features, 'missing' => $missing];
    }

    /** @return array{features: list<array>, missing: list<array{flow_id: string, end: string}>} */
    public function flows(): array
    {
        $flows = Flow::orderBy('channel')->orderBy('flow_id')->get();
        $actors = Actor::whereIn('record_id', $flows->pluck('origin_record_id')->merge($flows->pluck('destination_record_id'))->filter())
            ->get()->keyBy(fn (Actor $a) => mb_strtoupper($a->record_id));

        $features = $missing = [];
        foreach ($flows as $flow) {
            $ends = [];
            $labels = [];
            foreach (['origin', 'destination'] as $end) {
                $actor = $actors->get(mb_strtoupper((string) $flow->{"{$end}_record_id"}));
                $labels[$end] = $actor?->organization ?? $flow->{"{$end}_place"} ?? $flow->{"{$end}_record_id"};

                // Record position first, then typed coordinates, then a boundary of the same name.
                $ends[$end] = match (true) {
                    $actor?->latitude !== null => [$actor->longitude, $actor->latitude],
                    $flow->{"{$end}_lat"} !== null => [$flow->{"{$end}_lng"}, $flow->{"{$end}_lat"}],
                    default => $this->placePosition($flow->{"{$end}_place"}),
                };
                if (! $ends[$end]) {
                    $missing[] = ['flow_id' => $flow->flow_id, 'end' => $end];
                }
            }

            if ($ends['origin'] && $ends['destination']) {
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => ['type' => 'LineString', 'coordinates' => [$ends['origin'], $ends['destination']]],
                    'properties' => [
                        'flow_id' => $flow->flow_id, 'channel' => $flow->channel, 'volume_mt_per_month' => $flow->volume_mt_per_month,
                        'origin' => $labels['origin'], 'destination' => $labels['destination'],
                    ],
                ];
            }
        }

        return ['features' => $features, 'missing' => $missing];
    }

    public function boundaries(?string $level = null): array
    {
        $rows = AdminBoundary::query()->when($level, fn ($q) => $q->where('level', $level))
            ->selectRaw('name, level, ST_AsGeoJSON(geom, 5) as geometry')->orderByRaw("level = 'municipality'")->get();

        return $this->collection($rows->map(fn ($row) => [
            'type' => 'Feature', 'geometry' => json_decode($row->geometry), 'properties' => ['name' => $row->name, 'level' => $row->level],
        ]));
    }

    public function hazard(MapLayer $layer): array
    {
        $rows = $layer->features()->selectRaw('properties, ST_AsGeoJSON(geom, 6) as geometry')->get();

        return $this->collection($rows->map(fn ($row) => [
            'type' => 'Feature', 'geometry' => json_decode($row->geometry), 'properties' => (object) ($row->properties ?? []),
        ]));
    }

    /** @return Collection<int, Actor> actors whose point lies inside any polygon of the layer */
    public function actorsInside(MapLayer $layer): Collection
    {
        return Actor::whereNotNull('latitude')->whereNotNull('longitude')->whereExists(fn ($query) => $query->from('map_layer_features')
            ->where('map_layer_id', $layer->id)
            ->whereRaw('ST_Contains(map_layer_features.geom, POINT(actors.longitude, actors.latitude))'))
            ->orderBy('record_id')->get();
    }

    /**
     * Saves an uploaded GeoJSON file of hazard zones. All of it, or none of it.
     *
     * @throws InvalidArgumentException with a message for the person uploading
     */
    public function storeLayer(array $attributes, string $geojson, User $user): MapLayer
    {
        $features = $this->readFeatures($geojson);

        return DB::transaction(function () use ($attributes, $features, $user) {
            $layer = MapLayer::create([...$attributes, 'uploaded_by' => $user->id]);

            foreach ($features as $i => $feature) {
                $this->insertGeometry($i + 1, 'insert into map_layer_features (map_layer_id, properties, geom) values (?, ?, ST_GeomFromGeoJSON(?, 2, 0))', [
                    $layer->id, json_encode((object) ($feature['properties'] ?? [])), json_encode($feature['geometry']),
                ]);
            }
            if ($layer->features()->whereRaw('not ST_IsValid(geom)')->exists()) {
                throw new InvalidArgumentException('A polygon in the file is invalid (it may cross itself). Repair the geometry and upload again.');
            }

            return $layer;
        });
    }

    /** Replaces boundaries of one level from a GeoJSON file. Returns how many were saved. */
    public function importBoundaries(string $geojson, string $level, string $codeKey, string $nameKey, ?string $provinceKey = null, string $prefix = ''): int
    {
        $features = $this->readFeatures($geojson);

        return DB::transaction(function () use ($features, $level, $codeKey, $nameKey, $provinceKey, $prefix) {
            $saved = 0;
            foreach ($features as $i => $feature) {
                $code = (string) ($feature['properties'][$codeKey] ?? '');
                $name = (string) ($feature['properties'][$nameKey] ?? '');
                if ($code === '' || $name === '' || ! str_starts_with($code, $prefix)) {
                    continue;
                }
                AdminBoundary::where('psgc_code', $code)->delete();
                $this->insertGeometry($i + 1, 'insert into admin_boundaries (psgc_code, level, name, province_name, geom) values (?, ?, ?, ?, ST_GeomFromGeoJSON(?, 2, 0))', [
                    $code, $level, $name, $provinceKey ? ($feature['properties'][$provinceKey] ?? null) : null, json_encode($feature['geometry']),
                ]);
                $saved++;
            }

            return $saved;
        });
    }

    /** The database is the last judge of a geometry; its refusal becomes a message for the uploader. */
    private function insertGeometry(int $number, string $sql, array $bindings): void
    {
        try {
            DB::insert($sql, $bindings);
        } catch (QueryException) {
            throw new InvalidArgumentException("Feature {$number} could not be read as a polygon. Every ring must end on its first point.");
        }
    }

    /** [longitude, latitude] of "Municipality, Province" or a province name, taken from the boundaries. */
    private function placePosition(?string $place): ?array
    {
        if (! $place) {
            return null;
        }
        [$name, $province] = array_pad(array_map('trim', explode(',', $place, 2)), 2, null);
        // The masterlist writes "Naga City"; the official boundary names say "City of Naga".
        $names = [$name];
        if (preg_match('/^(.+) City$/i', $name, $m)) {
            $names[] = "City of {$m[1]}";
        } elseif (preg_match('/^City of (.+)$/i', $name, $m)) {
            $names[] = "{$m[1]} City";
        }

        $row = AdminBoundary::whereIn('name', $names)
            ->when($province, fn ($q) => $q->where(fn ($q) => $q->whereNull('province_name')->orWhere('province_name', $province)))
            ->orderByRaw("level = 'province'")
            ->selectRaw('ST_X(ST_Centroid(geom)) as lng, ST_Y(ST_Centroid(geom)) as lat')->first();

        return $row ? [round((float) $row->lng, 6), round((float) $row->lat, 6)] : null;
    }

    /** Polygon features with longitude/latitude positions inside the Philippines. */
    private function readFeatures(string $geojson): array
    {
        $data = json_decode($geojson, true);
        if (($data['type'] ?? null) !== 'FeatureCollection' || empty($data['features']) || ! is_array($data['features'])) {
            throw new InvalidArgumentException('The file must be a GeoJSON FeatureCollection with at least one feature.');
        }

        foreach ($data['features'] as $i => $feature) {
            $number = $i + 1;
            $type = $feature['geometry']['type'] ?? null;
            if (! in_array($type, ['Polygon', 'MultiPolygon'], true)) {
                throw new InvalidArgumentException("Feature {$number} is not a Polygon or MultiPolygon.");
            }
            $coordinates = $feature['geometry']['coordinates'] ?? null;
            if (! $this->validRings($coordinates, $type === 'Polygon' ? 2 : 3)) {
                throw new InvalidArgumentException("Feature {$number} has broken coordinates. Use WGS84 longitude and latitude (EPSG:4326).");
            }
        }

        return $data['features'];
    }

    /** $depth levels of lists above the [lng, lat] positions; every ring needs four or more. */
    private function validRings(mixed $value, int $depth): bool
    {
        if (! is_array($value) || ! array_is_list($value) || $value === []) {
            return false;
        }
        if ($depth === 0) {
            return count($value) >= 2 && is_numeric($value[0]) && is_numeric($value[1])
                && $value[0] >= 115 && $value[0] <= 128 && $value[1] >= 4 && $value[1] <= 22;
        }
        if ($depth === 1 && count($value) < 4) {
            return false;
        }

        foreach ($value as $child) {
            if (! $this->validRings($child, $depth - 1)) {
                return false;
            }
        }

        return true;
    }

    private function located(): Collection
    {
        return Actor::whereNotNull('latitude')->whereNotNull('longitude')->orderBy('record_id')->get();
    }

    private function point(float $lng, float $lat, array $properties): array
    {
        return ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [$lng, $lat]], 'properties' => $properties];
    }

    private function collection(iterable $features): array
    {
        return ['type' => 'FeatureCollection', 'features' => collect($features)->values()->all()];
    }
}

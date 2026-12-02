<?php

use App\Models\Actor;
use App\Models\AdminBoundary;
use App\Models\Flow;
use App\Models\MapLayer;
use Database\Seeders\OfficeSeeder;
use Illuminate\Http\UploadedFile;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(OfficeSeeder::class);
    importTemplates();
    // Made-up test positions, not real farm locations.
    Actor::where('record_id', 'P004')->update(['latitude' => 12.9, 'longitude' => 123.7]);
    Actor::where('record_id', 'P001')->update(['latitude' => 13.2, 'longitude' => 123.65]);
});

function square(float $west, float $south, float $east, float $north, array $properties = []): array
{
    return ['type' => 'Feature', 'properties' => $properties, 'geometry' => ['type' => 'Polygon', 'coordinates' => [[
        [$west, $south], [$east, $south], [$east, $north], [$west, $north], [$west, $south],
    ]]]];
}

function geojson(array $features): UploadedFile
{
    return UploadedFile::fake()->createWithContent('layer.geojson', json_encode(['type' => 'FeatureCollection', 'features' => $features]));
}

function upload(UploadedFile $file)
{
    return test()->post('/map/hazards', ['name' => 'Flood test', 'hazard_type' => 'flood', 'source' => 'Test', 'license_note' => 'Test only', 'file' => $file]);
}

it('returns only located actors, without contact details or notes', function () {
    $data = $this->actingAs(account('plgu'))->getJson('/map/actors.geojson')->assertOk()->json();

    expect($data['type'])->toBe('FeatureCollection')->and($data['features'])->toHaveCount(2);
    $properties = collect($data['features'])->firstWhere('properties.record_id', 'P004')['properties'];
    expect(array_keys($properties))->toBe(['record_id', 'organization', 'type', 'municipality', 'province', 'evidence_stage', 'url'])
        ->and(json_encode($data))->not->toContain('Mangampo');
    expect(collect($data['features'])->firstWhere('properties.record_id', 'P004')['geometry']['coordinates'])->toBe([123.7, 12.9]);
});

it('lists records without coordinates instead of dropping them', function () {
    $this->actingAs(account())->get('/map')->assertSee('Missing location')->assertSee('E039')->assertSee('18 records');
});

it('groups producers by municipality for the cluster layer', function () {
    Actor::where('record_id', 'P013')->update(['municipality' => 'Camalig', 'latitude' => 13.3, 'longitude' => 123.75]);

    $features = $this->actingAs(account())->getJson('/map/clusters.geojson')->json('features');
    $camalig = collect($features)->firstWhere('properties.municipality', 'Camalig');

    expect($camalig['properties']['producers'])->toBe(2)
        ->and($camalig['properties']['area_ha'])->toEqual(2.8)
        ->and($camalig['geometry']['coordinates'])->toEqual([123.7, 13.25]);
});

it('draws flows from record positions, typed coordinates or boundary names, and reports the rest', function () {
    AdminBoundary::query()->getConnection()->insert(
        'insert into admin_boundaries (psgc_code, level, name, province_name, geom) values (?, ?, ?, ?, ST_GeomFromGeoJSON(?, 2, 0))',
        ['050500000', 'province', 'Albay', null, json_encode(square(123, 13, 124, 14)['geometry'])],
    );
    Flow::create(['flow_id' => 'F1', 'channel' => 'MC3', 'origin_record_id' => 'P004', 'destination_lat' => 14.6, 'destination_lng' => 121.0, 'volume_mt_per_month' => 40]);
    Flow::create(['flow_id' => 'F2', 'channel' => 'MC1', 'origin_record_id' => 'P001', 'destination_place' => 'albay']);
    Flow::create(['flow_id' => 'F3', 'channel' => 'MC2', 'origin_record_id' => 'P001', 'destination_place' => 'Atlantis']);

    $data = $this->actingAs(account())->getJson('/map/flows.geojson')->json();
    $byId = collect($data['features'])->keyBy('properties.flow_id');

    expect($byId->keys()->sort()->values()->all())->toBe(['F1', 'F2'])
        ->and($byId['F1']['geometry']['coordinates'])->toEqual([[123.7, 12.9], [121.0, 14.6]])
        ->and($byId['F2']['geometry']['coordinates'][1])->toEqual([123.5, 13.5]);
    $this->get('/map')->assertSee('F3');
});

it('finds a city by either spelling, "Naga City" (masterlist) or "City of Naga" (official boundary names)', function () {
    AdminBoundary::query()->getConnection()->insert(
        'insert into admin_boundaries (psgc_code, level, name, province_name, geom) values (?, ?, ?, ?, ST_GeomFromGeoJSON(?, 2, 0))',
        ['501702000', 'municipality', 'City of Naga', 'Camarines Sur', json_encode(square(123, 13, 124, 14)['geometry'])],
    );
    Flow::create(['flow_id' => 'F1', 'channel' => 'MC1', 'origin_record_id' => 'P001', 'destination_place' => 'Naga City, Camarines Sur']);
    Flow::create(['flow_id' => 'F2', 'channel' => 'MC1', 'origin_record_id' => 'P001', 'destination_place' => 'City of Naga, Camarines Sur']);
    Flow::create(['flow_id' => 'F3', 'channel' => 'MC1', 'origin_record_id' => 'P001', 'destination_place' => 'Naga City, Albay']);

    $drawn = collect($this->actingAs(account())->getJson('/map/flows.geojson')->json('features'))->pluck('properties.flow_id')->sort()->values()->all();

    expect($drawn)->toBe(['F1', 'F2']); // F3 names another province, so it stays "Missing location"
});

it('stores an uploaded hazard layer and counts the actors inside it', function () {
    $this->actingAs(account('amia'));

    upload(geojson([square(123.5, 12.8, 123.9, 13.0, ['zone' => 'A'])]))->assertSessionHas('status');

    $layer = MapLayer::sole();
    expect($layer->features()->count())->toBe(1)->and(Activity::where('event', 'map_layer')->count())->toBe(1);

    $inside = $this->getJson("/map/hazards/{$layer->id}/actors")->assertOk()->json();
    expect($inside['count'])->toBe(1)->and($inside['actors'][0]['record_id'])->toBe('P004');

    $features = $this->getJson("/map/hazards/{$layer->id}.geojson")->json('features');
    expect($features[0]['properties'])->toBe(['zone' => 'A'])->and($features[0]['geometry']['type'])->toBe('Polygon');

    $this->delete("/map/hazards/{$layer->id}")->assertRedirect();
    expect(MapLayer::count())->toBe(0);
});

it('rejects a file that is not usable GeoJSON and keeps nothing', function (string $content) {
    $this->actingAs(account('amia'));

    upload(UploadedFile::fake()->createWithContent('bad.geojson', $content))->assertSessionHasErrors('file');

    expect(MapLayer::count())->toBe(0);
})->with([
    'not json' => ['hello'],
    'no features' => ['{"type":"FeatureCollection","features":[]}'],
    'broken geometry' => ['{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Polygon","coordinates":"x"}}]}'],
    'projected coordinates' => ['{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Point","coordinates":[500000,1450000]}}]}'],
    'lines only' => ['{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"LineString","coordinates":[[123,13],[124,14]]}}]}'],
    'unclosed ring' => ['{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Polygon","coordinates":[[[123,13],[124,13],[124,14],[123,14]]]}}]}'],
    'self-crossing polygon' => ['{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Polygon","coordinates":[[[123,13],[124,14],[124,13],[123,14],[123,13]]]}}]}'],
]);

it('imports boundaries from a GeoJSON file and serves them', function () {
    $path = storage_path('framework/testing/boundaries.geojson');
    file_put_contents($path, json_encode(['type' => 'FeatureCollection', 'features' => [
        square(123, 13, 124, 14, ['ADM1_PCODE' => 'PH05005', 'ADM1_EN' => 'Albay']),
    ]]));

    $this->artisan('map:import-boundaries', ['file' => $path, 'level' => 'province', '--code' => 'ADM1_PCODE', '--name' => 'ADM1_EN'])
        ->assertSuccessful();
    unlink($path);

    $data = $this->actingAs(account())->getJson('/map/boundaries.geojson')->json();
    expect($data['features'][0]['properties'])->toBe(['name' => 'Albay', 'level' => 'province'])
        ->and($data['features'][0]['geometry']['type'])->toBe('Polygon');
});

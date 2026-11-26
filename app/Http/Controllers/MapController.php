<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\AdminBoundary;
use App\Models\MapLayer;
use App\Services\MapService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class MapController extends Controller
{
    public function __construct(private MapService $map) {}

    public function index(): View
    {
        return view('map', [
            'layers' => MapLayer::with('uploader.office')->withCount('features')->latest('id')->get(),
            'hazardTypes' => MapLayer::HAZARD_TYPES,
            'missingActors' => $this->map->missingActors(),
            'missingClusters' => $this->map->clusters()['missing'],
            'missingFlows' => $this->map->flows()['missing'],
            'hasBoundaries' => AdminBoundary::exists(),
        ]);
    }

    public function actors(): JsonResponse
    {
        return response()->json($this->map->actors());
    }

    public function clusters(): JsonResponse
    {
        return response()->json(['type' => 'FeatureCollection', 'features' => $this->map->clusters()['features']]);
    }

    public function flows(): JsonResponse
    {
        return response()->json(['type' => 'FeatureCollection', 'features' => $this->map->flows()['features']]);
    }

    public function boundaries(Request $request): JsonResponse
    {
        $level = $request->query('level');

        return response()->json($this->map->boundaries(in_array($level, ['province', 'municipality'], true) ? $level : null));
    }

    public function hazard(MapLayer $layer): JsonResponse
    {
        return response()->json($this->map->hazard($layer));
    }

    public function actorsInside(MapLayer $layer): JsonResponse
    {
        $actors = $this->map->actorsInside($layer);

        return response()->json([
            'count' => $actors->count(),
            'actors' => $actors->map(fn (Actor $a) => [
                'record_id' => $a->record_id, 'organization' => $a->organization, 'municipality' => $a->municipality,
                'url' => route('actors.show', $a),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'hazard_type' => ['required', Rule::in(array_keys(MapLayer::HAZARD_TYPES))],
            'source' => ['required', 'string', 'max:255'],
            'license_note' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:10240', 'extensions:geojson,json'],
        ]);

        try {
            $layer = $this->map->storeLayer(collect($data)->except('file')->all(), $request->file('file')->get(), $request->user());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        Audit::log('map_layer', "Uploaded hazard layer \"{$layer->name}\"", $layer, ['source' => $layer->source]);

        return redirect()->route('map')->with('status', "Layer \"{$layer->name}\" uploaded.");
    }

    public function destroy(MapLayer $layer): RedirectResponse
    {
        $layer->delete();
        Audit::log('map_layer', "Removed hazard layer \"{$layer->name}\"", $layer);

        return redirect()->route('map')->with('status', "Layer \"{$layer->name}\" removed.");
    }
}

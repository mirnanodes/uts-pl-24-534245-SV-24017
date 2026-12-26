<?php

namespace App\Http\Controllers\Api;

use App\Enums\GearCategory;
use App\Enums\GearCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\CleaningRequest;
use App\Http\Requests\GearRequest;
use App\Http\Resources\GearResource;
use App\Models\Gear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class GearController extends Controller
{
    private const MAX_PER_PAGE = 50;

    /**
     * GET /api/gears: paginated list with optional search & category filter.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 10), 1), self::MAX_PER_PAGE);

        $gears = Gear::query()
            ->search($request->string('search')->trim()->toString())
            ->ofCategory($request->string('category')->toString())
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return GearResource::collection($gears);
    }

    /**
     * POST /api/gears
     */
    public function store(GearRequest $request): JsonResponse
    {
        $gear = Gear::create($request->validated());

        Log::info('Data alat baru disimpan', [
            'event' => 'gear.created',
            'user_id' => $request->user()?->id,
            'gear_id' => $gear->id,
            'category' => $gear->category->value,
        ]);

        return GearResource::make($gear)
            ->additional(['message' => 'Alat berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * GET /api/gears/{gear}
     */
    public function show(Gear $gear): GearResource
    {
        return GearResource::make($gear);
    }

    /**
     * PUT/PATCH /api/gears/{gear}
     */
    public function update(GearRequest $request, Gear $gear): GearResource
    {
        $gear->update($request->validated());

        Log::info('Data alat diperbarui', [
            'event' => 'gear.updated',
            'user_id' => $request->user()?->id,
            'gear_id' => $gear->id,
            'changed_fields' => array_keys($gear->getChanges()),
        ]);

        return GearResource::make($gear)
            ->additional(['message' => 'Alat berhasil diperbarui.']);
    }

    /**
     * DELETE /api/gears/{gear}
     */
    public function destroy(Request $request, Gear $gear): JsonResponse
    {
        if ($gear->reservations()->exists()) {
            return response()->json([
                'message' => 'Alat tidak bisa dihapus karena masih punya data reservasi.',
            ], Response::HTTP_CONFLICT);
        }

        $gear->delete();

        Log::info('Data alat dihapus', [
            'event' => 'gear.deleted',
            'user_id' => $request->user()?->id,
            'gear_id' => $gear->id,
        ]);

        return response()->json([
            'message' => 'Alat berhasil dihapus.',
        ]);
    }

    /**
     * PUT /api/gears/{gear}/cleaning: how dirty the gear is and when it will be clean.
     */
    public function cleaning(CleaningRequest $request, Gear $gear): GearResource
    {
        $gear->update([
            'cleaning_level' => $request->validated('cleaning_level'),
            'cleaning_done_at' => Carbon::parse($request->validated('cleaning_done_at'))->utc(),
        ]);

        return GearResource::make($gear)
            ->additional(['message' => 'Catatan pembersihan disimpan.']);
    }

    /**
     * GET /api/gear-options: choices for the frontend select inputs.
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'data' => [
                'categories' => GearCategory::options(),
                'conditions' => GearCondition::options(),
            ],
        ]);
    }
}

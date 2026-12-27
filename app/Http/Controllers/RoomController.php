<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use App\Models\Room;
use App\Models\RoomAmenity;
use App\Models\RoomCategory;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');
        $query = Room::with(['category', 'amenities'])->orderBy('room_number');

        if ($archived) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->whereLike('room_number', $term)->orWhereLike('room_type', $term));
        }

        if ($request->filled('category_id')) {
            $query->where('room_category_id', $request->integer('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $rooms = $query->paginate(12)->withQueryString();
        $categories = RoomCategory::orderBy('name')->get();

        return view('rooms.index', compact('rooms', 'categories', 'archived'));
    }

    public function availability(Request $request): View
    {
        $checkIn = $request->filled('check_in_date')
            ? Carbon::parse($request->string('check_in_date'))->toDateString()
            : now()->toDateString();
        $checkOut = $request->filled('check_out_date')
            ? Carbon::parse($request->string('check_out_date'))->toDateString()
            : now()->addDay()->toDateString();

        if ($checkOut <= $checkIn) {
            $checkOut = Carbon::parse($checkIn)->addDay()->toDateString();
        }

        $categories = RoomCategory::where('is_active', true)->orderBy('name')->get();
        $rooms = Room::with(['category', 'amenities'])
            ->where('is_active', true)
            ->when($request->filled('category_id'), fn ($q) => $q->where('room_category_id', $request->integer('category_id')))
            ->orderBy('room_number')
            ->get()
            ->map(function (Room $room) use ($checkIn, $checkOut) {
                $room->available_for_range = $room->isAvailableForDates($checkIn, $checkOut);

                return $room;
            });

        return view('rooms.availability', compact('rooms', 'categories', 'checkIn', 'checkOut'));
    }

    public function create(): View
    {
        $categories = RoomCategory::where('is_active', true)->orderBy('name')->get();
        $amenities = RoomAmenity::where('is_active', true)->orderBy('name')->get();

        return view('rooms.create', compact('categories', 'amenities'));
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('rooms', 'public');
        }

        $room = Room::create($data);
        $room->amenities()->sync($request->input('amenities', []));

        ActivityLogger::log('room.created', "Created room {$room->room_number}", $room);

        return redirect()->route('rooms.index')->with('success', "Room {$room->room_number} created.");
    }

    public function show(Room $room): View
    {
        $room->load([
            'category',
            'amenities',
            'bookingRooms.booking.customer',
            'outgoingTransfers' => fn ($q) => $q->with(['booking', 'toRoom', 'transferredBy'])->latest('transferred_at'),
            'incomingTransfers' => fn ($q) => $q->with(['booking', 'fromRoom', 'transferredBy'])->latest('transferred_at'),
        ]);

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room): View
    {
        $room->loadMissing(['category', 'amenities']);
        $categories = RoomCategory::where('is_active', true)->orderBy('name')->get();
        $amenities = RoomAmenity::where('is_active', true)->orderBy('name')->get();

        if ($room->category
            && ! $room->category->is_active
            && ! $room->category->trashed()
            && ! $categories->contains('id', $room->category->id)) {
            $categories->push($room->category);
        }

        foreach ($room->amenities as $amenity) {
            if (! $amenity->is_active && ! $amenities->contains('id', $amenity->id)) {
                $amenities->push($amenity);
            }
        }

        return view('rooms.edit', compact('room', 'categories', 'amenities'));
    }

    public function update(StoreRoomRequest $request, Room $room): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            if ($room->image_path) {
                Storage::disk('public')->delete($room->image_path);
            }
            $data['image_path'] = $request->file('image')->store('rooms', 'public');
        }

        $room->loadMissing('category');

        if ($room->category
            && ! $room->category->is_active
            && ! $room->category->trashed()
            && (! array_key_exists('room_category_id', $data)
                || $data['room_category_id'] === null
                || $data['room_category_id'] === '')) {
            $data['room_category_id'] = $room->room_category_id;
        }

        $room->update($data);

        $submittedAmenityIds = array_values(array_unique(array_map('intval', (array) $request->input('amenities', []))));
        $requestedRemovalIds = array_values(array_unique(array_map('intval', (array) $request->input('remove_inactive_amenities', []))));

        $inactiveAttachedIds = $room->amenities()
            ->where('room_amenities.is_active', false)
            ->pluck('room_amenities.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $removedInactiveIds = array_values(array_intersect($inactiveAttachedIds, $requestedRemovalIds));
        $preservedInactiveIds = array_values(array_diff($inactiveAttachedIds, $removedInactiveIds));
        $syncIds = array_values(array_unique(array_merge(
            array_diff($submittedAmenityIds, $removedInactiveIds),
            $preservedInactiveIds
        )));

        $room->amenities()->sync($syncIds);

        ActivityLogger::log('room.updated', "Updated room {$room->room_number}", $room);

        return redirect()->route('rooms.index')->with('success', "Room {$room->room_number} updated.");
    }

    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:available,occupied,reserved,cleaning,maintenance']]);
        $room->update(['status' => $data['status']]);
        ActivityLogger::log('room.status', "Room {$room->room_number} status changed to {$data['status']}", $room);

        return back()->with('success', "Room {$room->room_number} marked as {$data['status']}.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->bookingRooms()->whereHas('booking', fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'checked_in']))->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a room with active reservations.']);
        }

        $room->delete();
        ActivityLogger::log('room.deleted', "Deleted room {$room->room_number}", $room);

        return redirect()->route('rooms.index')->with('success', "Room {$room->room_number} deleted.");
    }

    public function restore(string $room): RedirectResponse
    {
        $room = Room::withTrashed()->findOrFail((int) $room);

        if (! $room->trashed()) {
            return redirect()->route('rooms.show', $room)
                ->with('success', "Room {$room->room_number} is already active.");
        }

        $room->restore();
        ActivityLogger::log('room.restored', "Restored room {$room->room_number}", $room);

        return redirect()->route('rooms.show', $room)
            ->with('success', "Room {$room->room_number} restored successfully.");
    }

    public function categories(): View
    {
        $categories = RoomCategory::withCount('rooms')->orderBy('name')->get();

        return view('rooms.categories', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'max_adults' => ['required', 'integer', 'min:1'],
            'max_children' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(4);
        $data['is_active'] = true;
        $category = RoomCategory::create($data);

        ActivityLogger::log('room_category.created', "Created room category {$category->name}", $category);

        return back()->with('success', 'Room category added.');
    }

    public function updateCategory(Request $request, RoomCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'max_adults' => ['required', 'integer', 'min:1'],
            'max_children' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $category->update($data);

        ActivityLogger::log('room_category.updated', "Updated room category {$category->name}", $category);

        return back()->with('success', "Category {$category->name} updated.");
    }

    public function destroyCategory(RoomCategory $category): RedirectResponse
    {
        if ($category->rooms()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a category that has assigned rooms.']);
        }

        $name = $category->name;
        $category->delete();
        ActivityLogger::log('room_category.deleted', "Deleted room category {$name}");

        return back()->with('success', "Category {$name} deleted.");
    }
}

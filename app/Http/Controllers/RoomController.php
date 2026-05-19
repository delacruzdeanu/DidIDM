<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoomController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $user = $request->user();
        $slug = $this->uniqueSlug($validated['name']);

        $room = Conversation::create([
            'type' => Conversation::TYPE_ROOM,
            'name' => $validated['name'],
            'slug' => $slug,
            'creator_id' => $user->id,
        ]);

        $room->users()->attach($user->id);

        return redirect()->route('chat.show', $room);
    }

    public function join(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('join', $conversation);

        $user = $request->user();

        $conversation->users()->syncWithoutDetaching([$user->id]);

        return redirect()->route('chat.show', $conversation);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $i = 2;

        while (Conversation::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DmController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot DM yourself.');

        $conversation = Conversation::findOrCreateDm($request->user(), $user);

        return redirect()->route('chat.show', $conversation);
    }
}

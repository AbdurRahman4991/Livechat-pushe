<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Message;
use Inertia\Inertia;
use App\Events\MessageSent;

use Illuminate\Support\Facades\Storage;

class SupportController extends Controller
{
     public function index($userId = null)
    {
        $users = User::all();

        $selectedUser = $userId ? User::find($userId) : $users->first();

        $messages = $selectedUser 
            ? Message::where(function($q) use ($selectedUser) {
                $q->where('from_user_id', auth()->id())
                ->where('to_user_id', $selectedUser->id);
            })->orWhere(function($q) use ($selectedUser) {
                $q->where('from_user_id', $selectedUser->id)
                ->where('to_user_id', auth()->id());
            })->orderBy('created_at', 'asc')->get()
            : collect();

        return Inertia::render('Admin/Support', compact('users', 'selectedUser', 'messages'));
    }


   public function send(Request $request)
{
    $request->validate([
        'to_user_id' => 'required|exists:users,id',
        'message' => 'nullable|string',
        'file' => 'nullable|file|max:10240',
    ]);

    $filePath = $request->file ? $request->file->store('support_files', 'public') : null;

    $msg = Message::create([
        'from_user_id' => auth()->id(),
        'to_user_id' => $request->to_user_id,
        'message' => $request->message,
        'file_path' => $filePath,
    ]);

    broadcast(new MessageSent($msg))->toOthers();

    return back();
}


}

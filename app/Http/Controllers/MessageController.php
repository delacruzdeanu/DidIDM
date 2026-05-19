<?php

namespace App\Http\Controllers;

use App\Events\InboxUpdated;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    private const MAX_UPLOAD_KB = 20480;

    private const ALLOWED_MIMES = 'jpg,jpeg,png,gif,webp,mp4,mov,webm,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt';

    public function store(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('send', $conversation);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:4000', 'required_without:attachment'],
            'attachment' => [
                'nullable',
                'file',
                'max:'.self::MAX_UPLOAD_KB,
                'mimes:'.self::ALLOWED_MIMES,
            ],
        ]);

        $attachment = $request->file('attachment');
        $attachmentData = $attachment ? $this->storeAttachment($attachment) : null;

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'] ?? null,
            'attachment_path' => $attachmentData['path'] ?? null,
            'attachment_name' => $attachmentData['name'] ?? null,
            'attachment_mime' => $attachmentData['mime'] ?? null,
            'attachment_size' => $attachmentData['size'] ?? null,
        ]);

        $conversation->touch();

        $message->load('user:id,name');
        $conversation->load('users:id,name');
        $message->setRelation('conversation', $conversation);

        broadcast(new MessageSent($message))->toOthers();

        foreach ($conversation->users->where('id', '!=', $request->user()->id) as $recipient) {
            broadcast(InboxUpdated::fromMessage(
                $message,
                $recipient,
                $recipient->unreadCountFor($conversation),
            ))->toOthers();
        }

        return response()->json([
            'id' => $message->id,
            'body' => $message->body,
            'user' => ['id' => $message->user->id, 'name' => $message->user->name],
            'attachment' => $message->attachment,
            'created_at' => $message->created_at->toIso8601String(),
        ], 201);
    }

    /**
     * @return array{path: string, name: string, mime: string, size: int}
     */
    private function storeAttachment(\Illuminate\Http\UploadedFile $file): array
    {
        $extension = $file->getClientOriginalExtension();
        $folder = 'uploads/'.date('Y/m');
        $filename = Str::random(40).($extension ? '.'.$extension : '');

        $path = $file->storeAs($folder, $filename, 'public');

        return [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?? 0,
        ];
    }
}

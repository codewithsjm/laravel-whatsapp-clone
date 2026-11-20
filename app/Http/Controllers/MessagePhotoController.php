<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessagePhotoController extends Controller
{
    /**
     * Send a chat photo to the people in that chat, and nobody else.
     */
    public function __invoke(Request $request, Message $message): StreamedResponse
    {
        abort_unless($message->conversation->hasMember($request->user()), 403);
        abort_unless($message->photo_path, 404);

        return Storage::response($message->photo_path);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Support\MetaSignedRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Meta Data Deletion Request Callback.
 *
 * Meta POSTs a signed_request when a user removes the app from their Facebook
 * settings. We verify the signature with the app secret, record the request and
 * respond with a status URL and confirmation code, as Meta requires.
 *
 * Phase 2 adds the job that deletes the connected Page/Instagram tokens and data
 * for this app-scoped user id.
 */
class MetaDataDeletionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = MetaSignedRequest::parse($request->input('signed_request'), settings('meta.app_secret'));

        if ($payload === null || empty($payload['user_id'])) {
            return response()->json(['error' => 'Invalid signed_request'], 400);
        }

        $deletion = DataDeletionRequest::create([
            'source' => 'meta_callback',
            'meta_user_id' => (string) $payload['user_id'],
            'status' => 'pending',
        ]);

        return response()->json([
            'url' => route('legal.data-deletion.status', $deletion->confirmation_code),
            'confirmation_code' => $deletion->confirmation_code,
        ]);
    }
}

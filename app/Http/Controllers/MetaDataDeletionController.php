<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Models\MetaConnection;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\DB;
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
 * The connection (user token) and every Page/Instagram account imported
 * through it are deleted immediately.
 */
class MetaDataDeletionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = MetaSignedRequest::parse($request->input('signed_request'), settings('meta.app_secret'));

        if ($payload === null || empty($payload['user_id'])) {
            return response()->json(['error' => 'Invalid signed_request'], 400);
        }

        $metaUserId = (string) $payload['user_id'];

        $removed = DB::transaction(function () use ($metaUserId) {
            $connections = MetaConnection::withoutGlobalScopes()->where('meta_user_id', $metaUserId)->pluck('id');
            $accounts = SocialAccount::withoutGlobalScopes()->whereIn('meta_connection_id', $connections)->delete();
            MetaConnection::withoutGlobalScopes()->whereIn('id', $connections)->delete();

            return $accounts;
        });

        $deletion = DataDeletionRequest::create([
            'source' => 'meta_callback',
            'meta_user_id' => $metaUserId,
            'status' => 'completed',
            'completed_at' => now(),
            'notes' => "Removed Meta login and {$removed} connected account(s).",
        ]);

        return response()->json([
            'url' => route('legal.data-deletion.status', $deletion->confirmation_code),
            'confirmation_code' => $deletion->confirmation_code,
        ]);
    }
}

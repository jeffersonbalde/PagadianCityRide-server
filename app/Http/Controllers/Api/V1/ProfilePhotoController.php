<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\User\ReplaceProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreProfilePhotoRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilePhotoController extends Controller
{
    /**
     * The photo of a passenger. The route is signed: only a link that the app was given works, see `User::photoUrl()`.
     */
    public function show(User $user): StreamedResponse
    {
        abort_if($user->photo_path === null, 404);

        return Storage::response($user->photo_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * The passenger puts a photo on their account, or changes it.
     */
    public function store(StoreProfilePhotoRequest $request, ReplaceProfilePhoto $replacePhoto): UserResource
    {
        return UserResource::make($replacePhoto->handle($request->user(), $request->file('photo')));
    }

    /**
     * The passenger takes the photo away.
     */
    public function destroy(Request $request, ReplaceProfilePhoto $replacePhoto): UserResource
    {
        return UserResource::make($replacePhoto->handle($request->user(), null));
    }
}

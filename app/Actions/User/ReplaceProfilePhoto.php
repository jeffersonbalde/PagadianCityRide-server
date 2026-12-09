<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReplaceProfilePhoto
{
    /**
     * Put a new photo on the account, or take the photo away. The old file is erased, as nobody needs it anymore.
     */
    public function handle(User $user, ?UploadedFile $photo): User
    {
        $old = $user->photo_path;

        if ($photo !== null) {
            $path = $photo->store('profile-photos/'.$user->id);

            abort_if($path === false, 500, 'The photo could not be saved. Try again.');

            $user->photo_path = $path;
        } else {
            $user->photo_path = null;
        }

        $user->save();

        if ($old !== null) {
            Storage::delete($old);
        }

        return $user;
    }
}

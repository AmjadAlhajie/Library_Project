<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function showMyProfile()
    {
        $user = Auth::user();
        $profile = $user->profile;

        return response()->json([
            'name' => $user->name,
            'phone' => $user->phone,
            'location' => $user->location,
            'email' => $user?->email,
            'image' => $profile->image
                ? asset('storage/' . $profile->image)
                : null
        ], 200);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();        
        $profile = $user->profile;
        $validated_data = $request->validated();

        if($request->hasFile('image'))
        {
            $validated_data['image'] = $request->file('image')->store('profiles_photos','public');

            if($profile->image)
            {
                Storage::disk('public')->delete($profile->image);
            }

            $profile->image = $validated_data['image'];
        }

        $user->fill(collect($validated_data)->except('image')->toArray());
        $user->save();
        $profile->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => [
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'location' => $user->location,
                'image' => $profile->image
                    ? asset('storage/' . $profile->image)
                    : null
            ]
        ], 200);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * The authenticated employee's profile.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('roles'));
    }

    /**
     * Update the authenticated employee's profile.
     */
    public function update(ProfileUpdateRequest $request): UserResource
    {
        $data = $request->validated();
        $user = $request->user();

        $user->fill(Arr::only($data, ['name', 'email', 'phone', 'bio']));

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return new UserResource($user->fresh('roles'));
    }
}

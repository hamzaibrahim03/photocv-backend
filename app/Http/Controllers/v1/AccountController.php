<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\v1\Controller;
use App\Http\Responses\GenericResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

/**
 * Self-service profile/password for any authenticated role (Secretary,
 * Speaker, and anyone else without their own dedicated profile screens).
 * Always acts on the logged-in user's own row - no role restriction needed.
 */
class AccountController extends Controller
{
    public function profile(Request $request)
    {
        return GenericResponse::success('Profile fetched successfully.', $this->profileCard($request->user()));
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name'  => 'sometimes|string|max:255',
            'title'      => 'nullable|string|max:255',
            'about'      => 'nullable|string',
            'bio'        => 'nullable|string',
            'phone'      => 'nullable|string|max:50',
            'address'    => 'nullable|string|max:255',
            'city'       => 'nullable|string|max:120',
            'postcode'   => 'nullable|string|max:20',
            'county'     => 'nullable|string|max:120',
            'country'    => 'nullable|string|max:120',
        ]);

        if (array_key_exists('city', $data)) {
            $data['ciy'] = $data['city'];
            unset($data['city']);
        }

        $user = $request->user();
        $user->update($data + ['updated_by' => $user->id]);

        return GenericResponse::success('Profile updated successfully.', $this->profileCard($user->fresh()));
    }

    /**
     * Clubs the authenticated user belongs to (via the club_user pivot),
     * paginated. Used by Secretary/Speaker dashboards, which previously
     * called the single-club /club/public/home endpoint and so could only
     * ever show one club - this returns every club the user is actually a
     * member of, the same relation Judge dashboard's multi-club list is
     * built on.
     */
    public function clubs(Request $request)
    {
        $perPage = (int) $request->input('per_page', 4);

        $clubs = $request->user()
            ->clubs()
            ->with('setting')
            ->orderBy('club_name')
            ->paginate($perPage);

        $clubs->getCollection()->transform(function ($club) {
            $competitionsCount = $club->competitions()->count();
            $nextCompetition = $club->upcomingCompetitions()->orderBy('start_date')->first();
            $eventsCount = $club->events()->count();
            $nextEvent = $club->events()->where('event_date', '>', now())->orderBy('event_date')->first();

            return [
                'id'                 => $club->id,
                'name'               => $club->club_name,
                'description'        => $club->about ?: $club->tag_line,
                'cover_image'        => $club->setting?->header_img_medium_url ?: $club->setting?->logo_url,
                'competitions_count' => $competitionsCount,
                'next_competition'   => $nextCompetition ? [
                    'id'              => $nextCompetition->id,
                    'name'            => $nextCompetition->name,
                    'start_date'      => $nextCompetition->start_date,
                    'remaining_days'  => (int) Carbon::now()->diffInDays($nextCompetition->start_date, false) + 1,
                ] : null,
                'events_count'       => $eventsCount,
                'next_event'         => $nextEvent ? [
                    'id'              => $nextEvent->id,
                    'name'            => $nextEvent->name,
                    'event_date'      => $nextEvent->event_date,
                    'remaining_days'  => (int) Carbon::now()->diffInDays($nextEvent->event_date, false) + 1,
                ] : null,
            ];
        });

        return GenericResponse::success('Clubs fetched successfully.', $clubs);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($data['current_password'], $user->password)) {
            return GenericResponse::error('The current password is incorrect.', 422);
        }

        $user->password = Hash::make($data['new_password']);
        $user->updated_by = $user->id;
        $user->save();

        return GenericResponse::success('Password updated successfully.', null);
    }

    private function profileCard(User $user): array
    {
        return [
            'id'                => $user->id,
            'first_name'        => $user->first_name,
            'last_name'         => $user->last_name,
            'title'             => $user->title,
            'about'             => $user->about,
            'bio'               => $user->bio,
            'email'             => $user->email,
            'phone'             => $user->phone,
            'address'           => $user->address,
            'city'              => $user->ciy,
            'postcode'          => $user->postcode,
            'county'            => $user->county,
            'country'           => $user->country,
            'profile_image_url' => $user->profile_image_url,
        ];
    }
}

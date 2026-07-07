<?php

namespace Modules\Student\Http\Controllers\Portal;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Student\Http\Requests\Portal\UpdateProfileRequest;

class ProfileController extends Controller
{
    protected string $guard = 'student';

    /**
     * Show the student's own profile edit page.
     */
    public function edit(): View
    {
        $student = Auth::guard($this->guard)->user();
        $student->loadMissing('profile');

        return view('student::portal.profile.edit', compact('student'));
    }

    /**
     * Persist the student's profile changes.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var \Modules\Student\Models\Student $student */
        $student = Auth::guard($this->guard)->user();

        $data = $request->validated();

        // ── Avatar upload ──────────────────────────────────────────────
        if ($request->hasFile('avatar')) {
            // Remove the old avatar when it is a local file.
            if ($student->avatar && !str_starts_with($student->avatar, 'http')) {
                Storage::disk('public')->delete($student->avatar);
            }

            $data['avatar'] = 'storage/'.$request->file('avatar')->store('avatars/students', 'public');
        }

        // ── Password change (optional) ─────────────────────────────────
        if (!empty($data['new_password'])) {
            $data['password'] = Hash::make($data['new_password']);
        }

        // Strip keys that are not Student columns before filling.
        $studentFields = [
            'name', 'mobile', 'gender', 'date_of_birth', 'address',
            'preferred_language',
            'school_qualification', 'school_board', 'school_year_of_passing', 'school_grade',
            'qualification', 'specialization', 'institution',
            'board_university', 'year_of_passing', 'grade',
            'avatar', 'password',
        ];

        $student->fill(array_intersect_key($data, array_flip($studentFields)));
        $student->save();

        // ── Extended profile (student_profiles) ───────────────────────
        $profileFields = \Modules\Student\Models\StudentProfile::editableFields();
        $profileData   = array_intersect_key($data, array_flip($profileFields));

        if (!empty($profileData)) {
            $student->profile()->updateOrCreate(
                ['student_id' => $student->id],
                $profileData,
            );
        }

        return back()->with('flash_success', __('Profile updated successfully.'));
    }
}

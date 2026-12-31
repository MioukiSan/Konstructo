<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Staff\ApplicationController as StaffApplicationController;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class WebPortalController extends Controller
{
    public function welcome(): View
    {
        $totalApplications = 0;
        $approvedPermits = 0;
        $registeredUsers = 0;

        try {
            if (Schema::hasTable('application_documents')) {
                $totalApplications = ApplicationDocument::where('status', '!=', 'draft')->count();
                $approvedPermits = ApplicationDocument::whereIn('status', ['approved', 'for-release', 'verified'])->count();
            }
            if (Schema::hasTable('users')) {
                $registeredUsers = User::count();
            }
        } catch (\Throwable $e) {
            // Fallback to zeros if database is unavailable
        }

        return view('applicant.welcome', compact('totalApplications', 'approvedPermits', 'registeredUsers'));
    }

    public function dashboard(): RedirectResponse
    {
        $user = auth()->user();
        if ($user) {
            return match ($user->role) {
                'admin' => redirect()->route('admin.dashboard'),
                'staff' => redirect()->route('staff.dashboard'),
                'applicant' => redirect()->route('applicant.dashboard'),
                default => redirect()->route('login'),
            };
        }

        return redirect()->route('login');
    }

    public function staffCurrentUser(): JsonResponse
    {
        $user = auth()->user();

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user?->id,
                'name' => $user?->name,
                'position' => $user?->position ?? $user?->role ?? 'Staff',
                'email' => $user?->email,
            ],
        ]);
    }

    public function staffSettings(Request $request): Response|View
    {
        $user = auth()->user();
        if (! $user || $user->role !== 'staff' || strtolower($user->profile?->position ?? '') !== 'mayor') {
            abort(403);
        }

        $response = app(SettingsController::class)->index($request);

        if ($response instanceof View) {
            return view('staff.settings', array_merge($response->getData(), ['currentTab' => $request->get('tab', 'system-logs')]));
        }

        return $response;
    }

    public function staffLogsExport(Request $request): Response
    {
        $user = auth()->user();
        if (! $user || $user->role !== 'staff' || strtolower($user->profile?->position ?? '') !== 'mayor') {
            abort(403);
        }

        return app(SettingsController::class)->exportLogs($request);
    }

    public function staffApplicationDetails($id): View
    {
        return view('staff.application-details', ['applicationId' => $id]);
    }

    public function staffActivityHistory($id): View
    {
        return view('staff.activity-history', ['applicationId' => $id]);
    }

    public function applicantApplicationDetails($id): View
    {
        return view('applicant.application-details', ['applicationId' => $id]);
    }

    public function applicantActivityHistory($id): View
    {
        return view('applicant.activity-history', ['applicationId' => $id]);
    }

    public function adminActivityHistory($id): View
    {
        return view('admin.activity-history', ['applicationId' => $id]);
    }

    public function applicantStep1(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $applicationId = $request->get('id');
        if (! $applicationId) {
            return redirect()->route('applicant.applications')->with('error', 'Application ID is required.');
        }

        $application = ApplicationDocument::where('user_id', $user->id)
            ->where('id', $applicationId)
            ->with('ownershipVerification')
            ->first();

        if (! $application) {
            return redirect()->route('applicant.applications')->with('error', 'Application not found.');
        }

        return view('applicant.application.step1', compact('application'));
    }

    public function applicantStep2(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $applicationId = $request->get('id');
        if (! $applicationId) {
            return redirect()->route('applicant.applications')->with('error', 'Application ID is required.');
        }

        $application = ApplicationDocument::where('user_id', $user->id)
            ->where('id', $applicationId)
            ->with('ownershipVerification')
            ->first();

        if (! $application) {
            return redirect()->route('applicant.applications')->with('error', 'Application not found.');
        }

        $ownership = $application->ownershipVerification;
        if (! $ownership) {
            return redirect()->route('applicant.application.step1', ['id' => $applicationId])->with('error', 'Please complete ownership verification first.');
        }
        if (empty($ownership->tct_link) || empty($ownership->tax_declaration_link) || empty($ownership->current_tax_receipt_link)) {
            return redirect()->route('applicant.application.step1', ['id' => $applicationId])->with('error', 'Please complete all required ownership documents.');
        }
        if (! $application->step1_completed) {
            return redirect()->route('applicant.application.step1', ['id' => $applicationId])->with('error', 'Please complete ownership verification first.');
        }

        return view('applicant.application.step2', compact('application'));
    }

    public function applicantStep3(Request $request): View|RedirectResponse
    {
        return $this->renderApplicantStep($request, 'applicant.application.step3');
    }

    public function applicantStep4(Request $request): View|RedirectResponse
    {
        return $this->renderApplicantStep($request, 'applicant.application.step4');
    }

    public function applicantStep5(Request $request): View|RedirectResponse
    {
        return $this->renderApplicantStep($request, 'applicant.application.step5');
    }

    public function applicantAssessment($id)
    {
        $this->authorizeApplicantApplication($id);

        return app(StaffApplicationController::class)->getAssessment($id);
    }

    public function applicantBfpData($id)
    {
        $this->authorizeApplicantApplication($id);

        return app(StaffApplicationController::class)->getBfpData($id);
    }

    public function applicantCpdoStatus($id)
    {
        $this->authorizeApplicantApplication($id);

        return app(StaffApplicationController::class)->getCPDOStatus($id);
    }

    public function applicantCpdoAssessment($id)
    {
        $this->authorizeApplicantApplication($id);

        return app(StaffApplicationController::class)->getCPDOAssessment($id);
    }

    public function profileInfo(): JsonResponse
    {
        $user = Auth::user();
        $profile = $user->profile;

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'role' => $user->role,
                'profile' => $profile ? [
                    'position' => $profile->position,
                    'specialization' => $profile->specialization,
                ] : null,
            ],
        ]);
    }

    public function usersList(): JsonResponse
    {
        /** @var User|null $current */
        $current = auth()->user();
        $query = User::where('id', '!=', auth()->id())
            ->select('id', 'first_name', 'last_name', 'email', 'role');

        if ($current === null || ! in_array($current->role, ['staff', 'admin'], true)) {
            $query->whereIn('role', ['staff', 'admin']);
        }

        $users = $query->get()
            ->map(function (User $user): array {
                return [
                    'id' => $user->id,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'initials' => $user->initials,
                    'avatar_url' => $user->avatar_url,
                ];
            });

        return response()->json($users);
    }

    private function renderApplicantStep(Request $request, string $view): View|RedirectResponse
    {
        $user = Auth::user();
        $applicationId = $request->get('id');
        if (! $applicationId) {
            return redirect()->route('applicant.applications')->with('error', 'Application ID is required.');
        }

        $application = ApplicationDocument::where('user_id', $user->id)
            ->where('id', $applicationId)
            ->first();

        if (! $application) {
            return redirect()->route('applicant.applications')->with('error', 'Application not found.');
        }

        return view($view, compact('application'));
    }

    private function authorizeApplicantApplication($id): void
    {
        abort_unless(
            ApplicationDocument::where('id', $id)->where('user_id', Auth::id())->exists(),
            403
        );
    }
}

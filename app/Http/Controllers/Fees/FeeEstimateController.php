<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Services\FeeEstimateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeEstimateController extends Controller
{
    public function index(Request $request, FeeEstimateService $estimates): View
    {
        $sessionId = (int) ($request->integer('academic_session_id')
            ?: $request->session()->get('academic_session_id')
            ?: AcademicSession::query()->current()->value('id'));
        $classId = (int) $request->integer('school_class_id');

        $estimate = null;
        if ($classId > 0 && $sessionId > 0) {
            $estimate = $estimates->forClassAndSession($classId, $sessionId);
        }

        return view('fees.estimate', [
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'sessionId' => $sessionId,
            'classId' => $classId ?: null,
            'estimate' => $estimate,
        ]);
    }

    public function show(Request $request, FeeEstimateService $estimates): JsonResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
        ]);

        return response()->json([
            'estimate' => $estimates->forClassAndSession(
                (int) $data['school_class_id'],
                (int) $data['academic_session_id'],
            ),
        ]);
    }
}

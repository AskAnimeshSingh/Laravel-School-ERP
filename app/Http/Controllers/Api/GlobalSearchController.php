<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AccessScope;
use App\Services\SidebarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request, SidebarService $sidebarService): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $needle = mb_strtolower($q);
        $results = [];

        foreach ($sidebarService->forUser($request->user()) as $item) {
            $this->collectMatches($item, $needle, $results);

            foreach ($item['children'] as $child) {
                $this->collectMatches($child, $needle, $results);
            }
        }

        if ($request->user()->hasAnyPermission('students.view', 'admissions.view')) {
            app(AccessScope::class)->students(Student::query(), $request->user())
                ->where(function ($query) use ($q): void {
                    $query->where('admission_no', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%");
                })
                ->limit(8)
                ->get()
                ->each(function (Student $student) use (&$results): void {
                    $results[] = [
                        'type' => 'student',
                        'title' => $student->admission_no.' · '.$student->fullName(),
                        'href' => route('students.show', $student),
                    ];
                });
        }

        return response()->json([
            'results' => array_slice($results, 0, 12),
        ]);
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<array<string, mixed>>  $results
     */
    private function collectMatches(array $item, string $needle, array &$results): void
    {
        $label = mb_strtolower((string) ($item['label'] ?? ''));

        if (! str_contains($label, $needle) || empty($item['href'])) {
            return;
        }

        $results[] = [
            'type' => 'menu',
            'title' => $item['label'],
            'href' => $item['href'],
        ];
    }
}

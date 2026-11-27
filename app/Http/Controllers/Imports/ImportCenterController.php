<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use App\Services\Imports\ImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportCenterController extends Controller
{
    public function index(Request $request): View
    {
        $batches = ImportBatch::query()
            ->with('uploader')
            ->when(
                ! $request->user()->hasPermission('imports.commit'),
                fn ($q) => $q->where('uploaded_by', $request->user()->id),
            )
            ->latest()
            ->paginate(20);

        return view('imports.index', [
            'batches' => $batches,
            'modules' => app(ImportService::class)->supportedModules(),
        ]);
    }

    public function create(Request $request): View
    {
        $module = $request->query('module');
        $modules = app(ImportService::class)->supportedModules();

        if ($module && ! in_array($module, $modules, true)) {
            $module = null;
        }

        return view('imports.create', [
            'modules' => $modules,
            'selectedModule' => $module,
        ]);
    }

    public function store(Request $request, ImportService $imports): RedirectResponse
    {
        $data = $request->validate([
            'module' => ['required', 'in:'.implode(',', $imports->supportedModules())],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $batch = $imports->upload($data['module'], $request->file('file'), $request->user());

        try {
            $imports->dryRun($batch);
        } catch (RuntimeException $exception) {
            $batch->update(['status' => ImportBatch::STATUS_FAILED, 'summary' => ['error' => $exception->getMessage()]]);

            return redirect()
                ->route('imports.show', $batch)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('imports.show', $batch)
            ->with('success', 'File uploaded and validated. Review rows before commit.');
    }

    public function show(ImportBatch $batch): View
    {
        $batch->load(['rows' => fn ($q) => $q->orderBy('row_number')->limit(200), 'uploader']);

        return view('imports.show', [
            'batch' => $batch,
        ]);
    }

    public function dryRun(ImportBatch $batch, ImportService $imports): RedirectResponse
    {
        try {
            $imports->dryRun($batch);
        } catch (RuntimeException $exception) {
            $batch->update(['status' => ImportBatch::STATUS_FAILED, 'summary' => ['error' => $exception->getMessage()]]);

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Dry-run validation completed.');
    }

    public function commit(Request $request, ImportBatch $batch, ImportService $imports): RedirectResponse
    {
        try {
            $imports->commit($batch, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('imports.show', $batch)
            ->with('success', "Committed {$batch->committed_rows} row(s).");
    }

    public function template(string $module, ImportService $imports): StreamedResponse
    {
        abort_unless(in_array($module, $imports->supportedModules(), true), 404);

        $headers = $imports->templateHeaders($module);
        $filename = "import-template-{$module}.csv";

        return response()->streamDownload(function () use ($headers): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}

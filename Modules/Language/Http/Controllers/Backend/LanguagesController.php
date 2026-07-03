<?php

namespace Modules\Language\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Language\Exports\SheetExport;
use Modules\Language\Models\Language;
use Modules\Language\Services\LanguageImporter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\DataTables;

class LanguagesController extends BackendBaseController
{
    use Authorizable;

    /** Column order shared by the export and the template (round-trippable). */
    private const IMPORT_COLUMNS = ['code', 'name', 'native_name', 'is_source', 'is_translation_target', 'sort_order', 'status'];

    public function __construct()
    {
        $this->module_title = 'Languages';
        $this->module_name  = 'languages';
        $this->module_path  = 'language::backend';
        $this->module_icon  = 'ti ti-language';
        $this->module_model = Language::class;
    }

    /**
     * DataTables feed with the language-specific columns + a row action cell.
     */
    public function index_data(): JsonResponse
    {
        $data = Language::select(
            'id', 'code', 'name', 'native_name',
            'is_source', 'is_translation_target', 'sort_order', 'status', 'updated_at'
        );

        return DataTables::of($data)
            ->addColumn('action', fn ($row) => view('language::backend.languages.action_column', ['row' => $row]))
            ->editColumn('name', fn ($row) => $row->name)
            ->editColumn('code', fn ($row) => '<span class="badge bg-light text-dark border">'.e($row->code).'</span>')
            ->editColumn('is_source', fn ($row) => $row->is_source
                ? '<span class="badge bg-primary">'.__('language::text.source').'</span>'
                : '<span class="text-muted">—</span>')
            ->editColumn('is_translation_target', fn ($row) => $row->is_translation_target
                ? '<span class="badge bg-info">'.__('language::text.target').'</span>'
                : '<span class="text-muted">—</span>')
            ->editColumn('status', fn ($row) => $row->status_label)
            ->editColumn('updated_at', function ($row) {
                $diff = Carbon::now()->diffInHours($row->updated_at);

                return $diff < 25 ? $row->updated_at->diffForHumans() : $row->updated_at->isoFormat('llll');
            })
            ->rawColumns(['action', 'code', 'is_source', 'is_translation_target', 'status'])
            ->orderColumns(['id'], '-:column $1')
            ->make(true);
    }

    /**
     * Select2 feed (name/code search) — overrides the base, which searches `slug`.
     */
    public function index_list(Request $request): JsonResponse
    {
        $term = trim((string) $request->q);

        if ($term === '') {
            return response()->json([]);
        }

        $results = Language::query()
            ->where(fn ($q) => $q->where('name', 'LIKE', "%{$term}%")->orWhere('code', 'LIKE', "%{$term}%"))
            ->active()
            ->limit(10)
            ->get(['id', 'name'])
            ->map(fn ($l) => ['id' => $l->id, 'text' => $l->name]);

        return response()->json($results);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        $language = Language::create($data);
        $this->syncSingleSource($language);

        flash("Language '{$language->name}' added.")->success()->important();
        logUserAccess("{$this->module_title} Store | Id: {$language->id}");

        return redirect("admin/{$this->module_name}");
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $language = Language::findOrFail($id);

        $language->update($this->validateData($request, (int) $id));
        $this->syncSingleSource($language);

        flash("Language '{$language->name}' updated.")->success()->important();
        logUserAccess("{$this->module_title} Update | Id: {$language->id}");

        return redirect()->route("backend.{$this->module_name}.show", $language->id);
    }

    /**
     * Validate + normalise the language payload (lowercased code, checkbox flags).
     *
     * @return array<string, mixed>
     */
    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'code'        => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('languages', 'code')->ignore($ignoreId)],
            'name'        => ['required', 'string', 'max:191'],
            'native_name' => ['nullable', 'string', 'max:191'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
            'status'      => ['required', 'in:0,1'],
        ]);

        return [
            'code'                  => strtolower(trim($validated['code'])),
            'name'                  => $validated['name'],
            'native_name'           => $validated['native_name'] ?? null,
            'sort_order'            => (int) ($validated['sort_order'] ?? 0),
            'status'                => (int) $validated['status'],
            'is_translation_target' => $request->boolean('is_translation_target'),
            'is_source'             => $request->boolean('is_source'),
        ];
    }

    /**
     * Keep a single source language: when this one is the source, clear the flag
     * on every other row. Query-builder update bypasses model events, so bust the
     * lookup cache explicitly.
     */
    private function syncSingleSource(Language $language): void
    {
        if ($language->is_source) {
            Language::where('id', '!=', $language->id)->where('is_source', true)->update(['is_source' => false]);
        }

        Cache::forget('languages.lookup');
    }

    // ── Excel import / export ────────────────────────────────────────────

    /**
     * Export every language to an Excel file. The column layout matches the
     * importer exactly, so an exported file can be edited and re-imported.
     */
    public function export(): BinaryFileResponse
    {
        $rows = Language::orderBy('sort_order')->orderBy('name')->get()->map(fn (Language $l) => [
            $l->code,
            $l->name,
            $l->native_name,
            $l->is_source ? 1 : 0,
            $l->is_translation_target ? 1 : 0,
            $l->sort_order,
            $l->status,
        ]);

        logUserAccess("{$this->module_title} Export | Rows: {$rows->count()}");

        return Excel::download(new SheetExport(self::IMPORT_COLUMNS, $rows), 'languages.xlsx');
    }

    /**
     * Download a ready-to-fill Excel template (header + one example row).
     */
    public function importTemplate(): BinaryFileResponse
    {
        $example = collect([['hi', 'Hindi', 'हिन्दी', 0, 1, 1, 1]]);

        return Excel::download(new SheetExport(self::IMPORT_COLUMNS, $example), 'languages-template.xlsx');
    }

    /**
     * Import (upsert) languages from an uploaded Excel/CSV file. Validation and
     * the atomic write live in {@see LanguageImporter}; here we just surface the
     * outcome through the standard flash channel.
     */
    public function import(Request $request, LanguageImporter $importer): RedirectResponse
    {
        $request->validate(
            ['import_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:4096']],
            [],
            ['import_file' => __('language::text.import_file')]
        );

        $result = $importer->import($request->file('import_file'));

        if (! empty($result['errors'])) {
            flash(__('language::text.import_failed_heading').' '.implode(' | ', $result['errors']))->error()->important();

            return redirect()->route("backend.{$this->module_name}.index");
        }

        flash(__('language::text.import_success', ['count' => $result['count']]))->success()->important();
        logUserAccess("{$this->module_title} Import | Rows: {$result['count']}");

        return redirect()->route("backend.{$this->module_name}.index");
    }
}

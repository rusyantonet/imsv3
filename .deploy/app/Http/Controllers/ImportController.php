<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\Import\Importer;
use App\Services\Import\ImportService;
use App\Support\CurrentProject;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    private const PENDING_KEY = 'import_pending';
    private const PENDING_DIR = 'imports/pending';

    public function __construct(private ImportService $service) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Unit::class);

        return Inertia::render('imports/Index', [
            'types' => collect($this->service->importers())
                ->map(fn(Importer $importer, string $key) => [
                    'key' => $key,
                    'label' => $importer->label(),
                ])
                ->values()
                ->all(),
            'hasPending' => $this->pending($request) !== null,
        ]);
    }

    /** Template CSV (pemisah titik koma + BOM UTF-8 agar terbuka benar di Excel Indonesia). */
    public function template(string $type): StreamedResponse
    {
        Gate::authorize('viewAny', Unit::class);

        $importer = $this->service->importer($type);
        $headers = array_column($importer->columns(), 'header');
        $examples = $importer->example();

        return response()->streamDownload(function () use ($headers, $examples): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '');

            foreach ($examples as $row) {
                fputcsv($out, $row, ';', '"', '');
            }

            fclose($out);
        }, "template-import-{$type}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Unggah file lalu periksa. Belum menyimpan apa pun. */
    public function check(Request $request): RedirectResponse
    {
        Gate::authorize('create', Unit::class);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys($this->service->importers()))],
            'file' => [
                'required',
                'file',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (
                        $value instanceof UploadedFile
                        && ! in_array(strtolower($value->getClientOriginalExtension()), ['csv', 'txt'], true)
                    ) {
                        $fail('File harus berformat CSV (.csv).');
                    }
                },
            ],
        ], [
            'type.required' => 'Pilih jenis data.',
            'type.in' => 'Jenis data tidak valid.',
            'file.required' => 'Pilih file CSV.',
            'file.file' => 'File tidak valid.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
            'file.uploaded' => 'File gagal diunggah. Periksa ukuran file.',
        ]);

        $this->discard($request);
        $this->cleanup();

        $disk = Storage::disk(ImportService::DISK);
        $file = $request->file('file');
        $path = $file->storeAs(self::PENDING_DIR, Str::random(40) . '.csv', ImportService::DISK);

        if (! $path) {
            throw ValidationException::withMessages(['file' => 'File gagal disimpan. Coba lagi.']);
        }

        ImportService::raiseLimits();

        $analysis = $this->service->analyzeFile($data['type'], $disk->path($path));

        if ($analysis['fatal'] !== null) {
            $disk->delete($path);

            throw ValidationException::withMessages(['file' => $analysis['fatal']]);
        }

        $request->session()->put(self::PENDING_KEY, [
            'type' => $data['type'],
            'path' => $path,
            'filename' => Str::limit(basename((string) $file->getClientOriginalName()), 200, ''),
            'project_id' => app(CurrentProject::class)->id(),
            'user_id' => $request->user()->getKey(),
        ]);

        return redirect()->route('imports.preview');
    }

    public function preview(Request $request): Response|RedirectResponse
    {
        Gate::authorize('create', Unit::class);

        $pending = $this->pending($request);

        if ($pending === null) {
            return redirect()->route('imports.index')
                ->with('error', 'Tidak ada file yang sedang diperiksa. Unggah file lebih dulu.');
        }

        ImportService::raiseLimits();

        $disk = Storage::disk(ImportService::DISK);
        $analysis = $this->service->analyzeFile($pending['type'], $disk->path($pending['path']));

        if ($analysis['fatal'] !== null) {
            $this->discard($request);

            return redirect()->route('imports.index')->with('error', $analysis['fatal']);
        }

        return Inertia::render('imports/Preview', [
            'type_label' => $this->service->importer($pending['type'])->label(),
            'filename' => $pending['filename'],
            'rows_total' => $analysis['rows_total'],
            'summary' => collect($analysis['summary'])
                ->map(fn($value, $label) => ['label' => $label, 'value' => $value])
                ->values()
                ->all(),
            'warnings' => $analysis['warnings'],
            'errors' => array_slice($analysis['errors'], 0, 100),
            'errors_total' => count($analysis['errors']),
            'sample' => $analysis['sample'],
            'can_commit' => $analysis['errors'] === [],
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        Gate::authorize('create', Unit::class);

        $pending = $this->pending($request);

        if ($pending === null) {
            return redirect()->route('imports.index')
                ->with('error', 'Tidak ada file yang sedang diperiksa. Unggah file lebih dulu.');
        }

        ImportService::raiseLimits();

        $disk = Storage::disk(ImportService::DISK);
        $result = $this->service->commit(
            $pending['type'],
            $disk->path($pending['path']),
            $request->user(),
        );

        if (! $result['ok']) {
            return redirect()->route('imports.preview')
                ->with('error', $result['error'] ?? 'Masih ada kesalahan pada file, jadi tidak ada yang disimpan. Perbaiki file lalu unggah ulang.');
        }

        $this->discard($request);

        $label = $this->service->importer($pending['type'])->label();

        return redirect()->route('imports.index')
            ->with('success', "Import {$label} berhasil: {$result['created_count']} data ditambahkan.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        Gate::authorize('create', Unit::class);

        $this->discard($request);

        return redirect()->route('imports.index')->with('success', 'Pemeriksaan dibatalkan. Tidak ada data yang disimpan.');
    }

    /**
     * File yang sedang menunggu konfirmasi (milik sesi ini, project ini, dan user ini).
     *
     * @return array{type: string, path: string, filename: string, project_id: ?string, user_id: string}|null
     */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_KEY);

        if (! is_array($pending)) {
            return null;
        }

        $valid = isset($pending['type'], $pending['path'], $pending['filename'])
            && ($pending['project_id'] ?? null) === app(CurrentProject::class)->id()
            && ($pending['user_id'] ?? null) === $request->user()->getKey()
            && str_starts_with((string) $pending['path'], self::PENDING_DIR . '/')
            && Storage::disk(ImportService::DISK)->exists($pending['path']);

        if (! $valid) {
            $this->discard($request);

            return null;
        }

        return $pending;
    }

    private function discard(Request $request): void
    {
        $pending = $request->session()->get(self::PENDING_KEY);

        if (is_array($pending) && isset($pending['path']) && str_starts_with((string) $pending['path'], self::PENDING_DIR . '/')) {
            Storage::disk(ImportService::DISK)->delete($pending['path']);
        }

        $request->session()->forget(self::PENDING_KEY);
    }

    /** Hapus file sisa (tidak pernah dikonfirmasi) yang lebih dari 24 jam. */
    private function cleanup(): void
    {
        $disk = Storage::disk(ImportService::DISK);

        foreach ($disk->files(self::PENDING_DIR) as $file) {
            if (now()->getTimestamp() - $disk->lastModified($file) > 86400) {
                $disk->delete($file);
            }
        }
    }
}

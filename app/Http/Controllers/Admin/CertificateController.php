<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        $query = Certificate::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('issuer', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $certificates = $query->orderBy('order')->orderByDesc('created_at')->paginate(12);

        return view('admin.certificates.index', compact('certificates'));
    }

    public function create()
    {
        return view('admin.certificates.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|in:brochure,certificate,degree,award,transcript,personal,other',
            'visibility' => 'nullable|string|in:public,private',
            'issuer' => 'nullable|string|max:255',
            'issue_date' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|mimetypes:application/pdf,image/jpeg,image/png,image/webp|max:25600',
            'thumbnail' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|mimetypes:application/pdf,image/jpeg,image/png,image/webp|max:10240',
            'extra_files' => 'nullable|array|max:10',
            'extra_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|mimetypes:application/pdf,image/jpeg,image/png,image/webp|max:25600',
            'featured' => 'nullable|boolean',
            'order' => 'nullable|integer',
            'translations' => 'nullable|array',
            'translations.en.title' => 'nullable|string|max:255',
            'translations.en.issuer' => 'nullable|string|max:255',
            'translations.en.description' => 'nullable|string',
            'translations.vi.title' => 'nullable|string|max:255',
            'translations.vi.issuer' => 'nullable|string|max:255',
            'translations.vi.description' => 'nullable|string',
        ]);

        $visibility = $validated['visibility'] ?? (
            in_array($validated['category'], Certificate::PRIVATE_DEFAULT_CATEGORIES, true)
                ? Certificate::VISIBILITY_PRIVATE
                : Certificate::VISIBILITY_PUBLIC
        );
        $disk = $visibility === Certificate::VISIBILITY_PRIVATE ? 'private' : 'public';
        $validated['visibility'] = $visibility;
        $validated['storage_disk'] = $disk;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $sizeBytes = $file->getSize();
            $fileSize = $this->formatBytes($sizeBytes);

            $storedPath = $file->store('certificates', $disk);
            $validated['file_path'] = $storedPath;
            $validated['file_type'] = $this->detectStoredFileType($file);
            $validated['file_size'] = $fileSize;
        }

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('certificates/thumbs', $disk);
        }

        // Handle multiple additional PDF / Document attachments
        $extraFiles = [];
        if ($request->hasFile('extra_files')) {
            foreach ($request->file('extra_files') as $extraFile) {
                $storedExtra = $extraFile->store('certificates/extras', $disk);
                $extraFiles[] = [
                    'name' => $this->sanitizeDisplayFileName($extraFile->getClientOriginalName()),
                    'path' => $storedExtra,
                    'disk' => $disk,
                    'size' => $this->formatBytes($extraFile->getSize()),
                    'type' => $this->detectStoredFileType($extraFile),
                ];
            }
        }
        $validated['extra_files'] = $extraFiles;

        $validated['featured'] = $visibility === Certificate::VISIBILITY_PUBLIC && $request->boolean('featured');
        $validated['order'] = (int) ($validated['order'] ?? 0);
        $validated['translations'] = Certificate::sanitizeTranslations($request->input('translations'), ['title', 'issuer', 'description']);

        Certificate::create($validated);

        return redirect()->route('admin.certificates.index')->with('success', 'Tài liệu / Giấy khen đã được thêm thành công!');
    }

    public function edit($id)
    {
        $certificate = Certificate::findOrFail($id);
        return view('admin.certificates.edit', compact('certificate'));
    }

    public function update(Request $request, $id)
    {
        $certificate = Certificate::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|in:brochure,certificate,degree,award,transcript,personal,other',
            'visibility' => 'nullable|string|in:public,private',
            'issuer' => 'nullable|string|max:255',
            'issue_date' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|mimetypes:application/pdf,image/jpeg,image/png,image/webp|max:25600',
            'thumbnail' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|mimetypes:application/pdf,image/jpeg,image/png,image/webp|max:10240',
            'extra_files' => 'nullable|array|max:10',
            'extra_files.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|mimetypes:application/pdf,image/jpeg,image/png,image/webp|max:25600',
            'remove_extra_files' => 'nullable|array',
            'featured' => 'nullable|boolean',
            'order' => 'nullable|integer',
            'translations' => 'nullable|array',
            'translations.en.title' => 'nullable|string|max:255',
            'translations.en.issuer' => 'nullable|string|max:255',
            'translations.en.description' => 'nullable|string',
            'translations.vi.title' => 'nullable|string|max:255',
            'translations.vi.issuer' => 'nullable|string|max:255',
            'translations.vi.description' => 'nullable|string',
        ]);

        $oldDisk = $certificate->resolvedDisk();
        $visibility = $validated['visibility'] ?? ($certificate->visibility ?: Certificate::VISIBILITY_PUBLIC);
        $targetDisk = $visibility === Certificate::VISIBILITY_PRIVATE ? 'private' : 'public';
        $validated['visibility'] = $visibility;
        $validated['storage_disk'] = $targetDisk;

        if ($request->hasFile('file')) {
            if ($certificate->file_path && Storage::disk($oldDisk)->exists($certificate->file_path)) {
                Storage::disk($oldDisk)->delete($certificate->file_path);
            }

            $file = $request->file('file');
            $sizeBytes = $file->getSize();
            $fileSize = $this->formatBytes($sizeBytes);

            $storedPath = $file->store('certificates', $targetDisk);
            $validated['file_path'] = $storedPath;
            $validated['file_type'] = $this->detectStoredFileType($file);
            $validated['file_size'] = $fileSize;
        } elseif ($oldDisk !== $targetDisk && $certificate->file_path && Storage::disk($oldDisk)->exists($certificate->file_path)) {
            // Safely relocate file when admin explicitly toggles visibility between public & private
            $bytes = Storage::disk($oldDisk)->get($certificate->file_path);
            if (Storage::disk($targetDisk)->put($certificate->file_path, $bytes) && Storage::disk($targetDisk)->exists($certificate->file_path)) {
                Storage::disk($oldDisk)->delete($certificate->file_path);
            }
        }

        if ($request->hasFile('thumbnail')) {
            if ($certificate->thumbnail && Storage::disk($oldDisk)->exists($certificate->thumbnail)) {
                Storage::disk($oldDisk)->delete($certificate->thumbnail);
            }
            $validated['thumbnail'] = $request->file('thumbnail')->store('certificates/thumbs', $targetDisk);
        } elseif ($oldDisk !== $targetDisk && $certificate->thumbnail && Storage::disk($oldDisk)->exists($certificate->thumbnail)) {
            $bytes = Storage::disk($oldDisk)->get($certificate->thumbnail);
            if (Storage::disk($targetDisk)->put($certificate->thumbnail, $bytes) && Storage::disk($targetDisk)->exists($certificate->thumbnail)) {
                Storage::disk($oldDisk)->delete($certificate->thumbnail);
            }
        }

        // Manage Extra Attached Files
        $currentExtras = $certificate->extra_files ?? [];

        // Remove files checked for deletion
        if ($request->filled('remove_extra_files')) {
            $removeList = (array) $request->input('remove_extra_files', []);
            $kept = [];
            foreach ($currentExtras as $idx => $item) {
                $extraDisk = ($item['disk'] ?? $oldDisk) === 'private' ? 'private' : 'public';
                if (in_array((string) $idx, $removeList, true) || in_array($item['path'] ?? '', $removeList, true)) {
                    if (!empty($item['path']) && Storage::disk($extraDisk)->exists($item['path'])) {
                        Storage::disk($extraDisk)->delete($item['path']);
                    }
                } else {
                    $kept[] = $item;
                }
            }
            $currentExtras = $kept;
        }

        // Relocate existing extras if visibility changed
        if ($oldDisk !== $targetDisk) {
            foreach ($currentExtras as &$item) {
                $itemDisk = ($item['disk'] ?? $oldDisk) === 'private' ? 'private' : 'public';
                $itemPath = (string) ($item['path'] ?? '');
                if ($itemPath !== '' && $itemDisk !== $targetDisk && Storage::disk($itemDisk)->exists($itemPath)) {
                    $bytes = Storage::disk($itemDisk)->get($itemPath);
                    if (Storage::disk($targetDisk)->put($itemPath, $bytes) && Storage::disk($targetDisk)->exists($itemPath)) {
                        Storage::disk($itemDisk)->delete($itemPath);
                        $item['disk'] = $targetDisk;
                    }
                }
            }
            unset($item);
        }

        // Add newly uploaded extra files
        if ($request->hasFile('extra_files')) {
            foreach ($request->file('extra_files') as $extraFile) {
                $storedExtra = $extraFile->store('certificates/extras', $targetDisk);
                $currentExtras[] = [
                    'name' => $this->sanitizeDisplayFileName($extraFile->getClientOriginalName()),
                    'path' => $storedExtra,
                    'disk' => $targetDisk,
                    'size' => $this->formatBytes($extraFile->getSize()),
                    'type' => $this->detectStoredFileType($extraFile),
                ];
            }
        }
        $validated['extra_files'] = $currentExtras;

        $validated['featured'] = $visibility === Certificate::VISIBILITY_PUBLIC && $request->boolean('featured');
        $validated['order'] = (int) ($validated['order'] ?? 0);
        if ($request->has('translations')) {
            $validated['translations'] = Certificate::sanitizeTranslations($request->input('translations'), ['title', 'issuer', 'description']);
        }

        $certificate->update($validated);

        return redirect()->route('admin.certificates.index')->with('success', 'Thông tin tài liệu / giấy khen đã được cập nhật thành công!');
    }

    public function destroy($id)
    {
        $certificate = Certificate::findOrFail($id);
        $disk = $certificate->resolvedDisk();

        if ($certificate->file_path && Storage::disk($disk)->exists($certificate->file_path)) {
            Storage::disk($disk)->delete($certificate->file_path);
        }
        if ($certificate->thumbnail && Storage::disk($disk)->exists($certificate->thumbnail)) {
            Storage::disk($disk)->delete($certificate->thumbnail);
        }

        // Delete extra files from disk
        if (!empty($certificate->extra_files)) {
            foreach ($certificate->extra_files as $extra) {
                $extraDisk = ($extra['disk'] ?? $disk) === 'private' ? 'private' : 'public';
                if (!empty($extra['path']) && Storage::disk($extraDisk)->exists($extra['path'])) {
                    Storage::disk($extraDisk)->delete($extra['path']);
                }
            }
        }

        $certificate->delete();

        return redirect()->route('admin.certificates.index')->with('success', 'Đã xóa tài liệu / giấy khen thành công!');
    }

    /**
     * Authorized download endpoint for private or admin-managed primary certificate files.
     */
    public function download(Request $request, Certificate $certificate)
    {
        if (!$request->user()?->isAdmin()) {
            abort(403, 'Administrator access required.');
        }

        $disk = $certificate->resolvedDisk();
        $relativePath = (string) $certificate->file_path;

        return $this->streamAuthorizedFile($disk, $relativePath, $this->sanitizeDisplayFileName($certificate->title));
    }

    /**
     * Authorized download endpoint for extra attached certificate files.
     */
    public function downloadExtra(Request $request, Certificate $certificate, int $index)
    {
        if (!$request->user()?->isAdmin()) {
            abort(403, 'Administrator access required.');
        }

        $extras = array_values((array) ($certificate->extra_files ?? []));
        if (!isset($extras[$index]) || empty($extras[$index]['path'])) {
            abort(404);
        }

        $extra = $extras[$index];
        $disk = (($extra['disk'] ?? '') === 'private' || $certificate->isPrivate()) ? 'private' : 'public';
        $displayName = $this->sanitizeDisplayFileName((string) ($extra['name'] ?? basename((string) $extra['path'])));

        return $this->streamAuthorizedFile($disk, (string) $extra['path'], $displayName);
    }

    /**
     * Safely resolve and serve a file strictly confined inside the specified storage disk root.
     */
    private function streamAuthorizedFile(string $disk, string $relativePath, string $downloadName)
    {
        $normalized = str_replace('\\', '/', ltrim($relativePath, '/\\'));
        if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..')) {
            abort(404);
        }

        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '' || str_starts_with($segment, '.')) {
                abort(404);
            }
        }

        $diskRoot = realpath(Storage::disk($disk)->path(''));
        $resolvedFile = realpath(Storage::disk($disk)->path($normalized));
        if ($diskRoot === false || $resolvedFile === false || !is_file($resolvedFile)) {
            abort(404);
        }

        $rootPrefix = rtrim($diskRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($resolvedFile, $rootPrefix)) {
            abort(404);
        }

        $ext = strtolower(pathinfo($resolvedFile, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            abort(403, 'Disallowed document file type.');
        }

        $safeDownloadName = str_ends_with(strtolower($downloadName), '.' . $ext)
            ? $downloadName
            : ($downloadName . '.' . $ext);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Disposition' => 'inline; filename="' . addslashes($safeDownloadName) . '"',
        ];

        $detectedMime = @mime_content_type($resolvedFile);
        if (is_string($detectedMime) && $detectedMime !== '') {
            $headers['Content-Type'] = $detectedMime;
        }

        if (is_readable($resolvedFile)) {
            $response = new \Symfony\Component\HttpFoundation\BinaryFileResponse($resolvedFile, 200, $headers, false);
            $response->setPrivate();
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

            return $response;
        }

        $stream = @fopen($resolvedFile, 'rb');
        if ($stream === false) {
            abort(404);
        }

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }

    private function detectStoredFileType(\Illuminate\Http\UploadedFile $file): string
    {
        $mime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType()));

        return str_starts_with($mime, 'image/') ? 'image' : 'pdf';
    }

    private function sanitizeDisplayFileName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $clean = preg_replace('/[\x00-\x1F\x7F"\'<>|:*?\/\\\\]+/', '_', $base);
        $clean = trim((string) $clean, " ._");

        return $clean !== '' ? mb_substr($clean, 0, 160) : 'document';
    }

    private function formatBytes($bytes, $precision = 1)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

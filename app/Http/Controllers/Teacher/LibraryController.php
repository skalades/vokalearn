<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\LibraryResource;
use App\Models\Major;
use App\Services\SchoolStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $resources = LibraryResource::with(['major', 'uploader'])
            ->when($request->filled('major_id'), fn ($q) => $q->where('major_id', $request->integer('major_id')))
            ->when($request->filled('grade_level'), fn ($q) => $q->where('grade_level', $request->integer('grade_level')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.trim((string) $request->input('q')).'%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('teacher.library.index', [
            'resources' => $resources,
            'majors' => Major::orderBy('name')->get(),
        ]);
    }

    public function destroy(LibraryResource $resource, SchoolStorageService $storage): RedirectResponse
    {
        if ((int) $resource->uploaded_by !== (int) auth()->id() && auth()->user()->role !== 'admin-sekolah') {
            abort(403, 'Anda hanya dapat menghapus bahan ajar yang Anda unggah.');
        }

        $storage->deleteFile($resource->file_path);
        $resource->delete();

        return back()->with('success', 'Bahan ajar dihapus dari E-Library.');
    }

    public function store(Request $request, SchoolStorageService $storage): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'major_id' => ['nullable', $this->tenantExists('majors')],
            'grade_level' => ['nullable', 'integer', 'in:10,11,12,13'],
            'category' => ['required', 'in:modul_ajar,lkpd,buku_paket,job_sheet'],
            'description' => ['nullable', 'string'],
            'external_url' => ['nullable', 'url:http,https'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,jpg,jpeg,png,webp,mp4', 'max:20480'],
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $storage->storeFile($request->file('file'), auth()->user()->school_id, 'library');
        }

        LibraryResource::create([
            'major_id' => $data['major_id'] ?? null,
            'grade_level' => $data['grade_level'] ?? null,
            'uploaded_by' => auth()->id(),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'file_path' => $filePath,
            'external_url' => $data['external_url'] ?? null,
            'category' => $data['category'],
        ]);

        return back()->with('success', 'Bahan ajar ditambahkan ke E-Library Jurusan.');
    }
}

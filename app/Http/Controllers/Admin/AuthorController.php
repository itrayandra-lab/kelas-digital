<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Article authors, picked from a dropdown in the article form. */
class AuthorController extends Controller
{
    public function index()
    {
        $authors = Author::withCount('articles')->orderBy('name')->paginate(50);

        return view('admin.authors.index', compact('authors'));
    }

    public function create()
    {
        return view('admin.authors.form', ['author' => new Author]);
    }

    public function store(Request $request)
    {
        Author::create($this->data($request));

        return redirect()->route('admin.authors.index')->with('success', 'Penulis ditambahkan.');
    }

    public function edit(Author $author)
    {
        return view('admin.authors.form', compact('author'));
    }

    public function update(Request $request, Author $author)
    {
        $author->update($this->data($request, $author));

        return redirect()->route('admin.authors.index')->with('success', 'Penulis disimpan. Namanya ikut berubah di semua artikelnya.');
    }

    public function destroy(Author $author)
    {
        if ($author->articles()->exists()) {
            return back()->with('error', "{$author->name} masih tercatat sebagai penulis artikel. Ganti penulisnya di artikel itu dulu.");
        }

        $author->delete();

        return back()->with('success', 'Penulis dihapus.');
    }

    private function data(Request $request, ?Author $author = null): array
    {
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:255', Rule::unique('authors', 'name')->ignore($author)]],
            ['name.unique' => 'Penulis dengan nama ini sudah ada.'],
        );

        return ['name' => trim($data['name'])];
    }
}

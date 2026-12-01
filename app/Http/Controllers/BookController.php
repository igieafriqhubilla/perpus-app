<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $books = Book::when($request->search, function ($query, $search) {
            $query->where('judul', 'like', "%{$search}%")
                  ->orWhere('pengarang', 'like', "%{$search}%")
                  ->orWhere('kode_buku', 'like', "%{$search}%");
        })->latest()->paginate(10)->withQueryString();

        return inertia('Books/Index', [
            'books' => $books,
            'search' => $request->search, // dikirim balik ke Vue agar kotak pencarian tetap terisi
        ]);
    }

    /**
     * Endpoint JSON untuk live search buku (dipanggil oleh Axios).
     */
    public function search(Request $request)
    {
        // Kata kunci dibaca dari alamat, misalnya /books/search?q=laravel
        $kataKunci = $request->query('q', '');

        // Tiga kondisi (judul ATAU pengarang ATAU penerbit) dikelompokkan di dalam
        // satu function, lalu diambil maksimal 10 baris dengan kolom yang diperlukan saja
        $books = Book::where(function ($query) use ($kataKunci) {
                $query->where('judul', 'like', "%{$kataKunci}%")
                      ->orWhere('pengarang', 'like', "%{$kataKunci}%")
                      ->orWhere('penerbit', 'like', "%{$kataKunci}%"); // Latihan Mandiri 2
            })
            ->latest()
            ->limit(10)
            ->get(['id', 'kode_buku', 'judul', 'pengarang', 'penerbit', 'stok']); // + penerbit

        // response()->json() mengirim data mentah (JSON), bukan halaman Inertia
        return response()->json($books);
    }

    /**
     * Endpoint JSON untuk validasi realtime: apakah kode buku masih tersedia?
     * (Latihan Mandiri 3)
     */
    public function cekKode(Request $request)
    {
        // Kode buku yang sedang diketik, misalnya /books/cek-kode?kode_buku=BK-101
        $kodeBuku = $request->query('kode_buku', '');

        // abaikan = id buku yang sedang diedit (kosong pada form tambah)
        $abaikanId = $request->query('abaikan');

        // Apakah ada buku lain yang sudah memakai kode ini?
        $sudahDipakai = Book::where('kode_buku', $kodeBuku)
            ->when($abaikanId, function ($query, $id) {
                // Jika ada id yang diabaikan, jangan hitung buku itu sendiri
                $query->where('id', '!=', $id);
            })
            ->exists();

        // Dibalas sebagai JSON, misalnya {"tersedia":true}
        return response()->json([
            'tersedia' => ! $sudahDipakai,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return inertia('Books/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Aturan unique:books TETAP dipertahankan: validasi realtime hanya memberi
        // tahu, server yang memutuskan
        $validated = $request->validate([
            'kode_buku' => 'required|unique:books',
            'judul'     => 'required|max:255',
            'pengarang' => 'required|max:255',
            'penerbit'  => 'nullable|max:255',
            'tahun'     => 'nullable|digits:4',
            'stok'      => 'required|integer|min:0',
        ], [
            'stok.required' => 'Stok wajib diisi.',
            'stok.integer'  => 'Stok harus berupa bilangan bulat.',
            'stok.min'      => 'Stok tidak boleh bernilai negatif.',
        ]);

        Book::create($validated);

        return redirect()->route('books.index')->with('success', 'Buku berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Book $book)
    {
        return inertia('Books/Edit', [
            'book' => $book,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'kode_buku' => 'required|unique:books,kode_buku,' . $book->id,
            'judul'     => 'required|max:255',
            'pengarang' => 'required|max:255',
            'penerbit'  => 'nullable|max:255',
            'tahun'     => 'nullable|digits:4',
            'stok'      => 'required|integer|min:0',
        ]);

        $book->update($validated);

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        $book->delete();

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil dihapus');
    }
}
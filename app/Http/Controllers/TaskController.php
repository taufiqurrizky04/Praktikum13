<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Mengambil semua task yang ada pada database dan mengirim ke halaman utama.
     */
    public function index(Request $request)
    {
        $tasks = Task::all();

        if ($request->expectsJson()) {
            return response()->json($tasks);
        }

        return view('index', compact('tasks'));
    }

    /**
     * Menyimpan data task baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
        ], [
            'name.required' => 'Nama tugas tidak boleh kosong.',
            'name.max' => 'Nama tugas maksimal 255 karakter.',
            'description.required' => 'Deskripsi tugas tidak boleh kosong.',
        ]);

        $task = Task::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => 'pending',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tugas berhasil ditambahkan.',
                'data' => $task,
            ], 201);
        }

        return redirect('/')->with('success', 'Tugas berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit task berdasarkan task yang dipilih.
     */
    public function edit($id)
    {
        $task = Task::findOrFail($id);

        return view('edit', compact('task'));
    }

    /**
     * Memperbaharui data task yang dipilih berdasarkan id.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'status' => 'required|in:pending,completed',
        ], [
            'name.required' => 'Nama tugas tidak boleh kosong.',
            'name.max' => 'Nama tugas maksimal 255 karakter.',
            'description.required' => 'Deskripsi tugas tidak boleh kosong.',
            'status.required' => 'Status tugas wajib dipilih.',
            'status.in' => 'Status tugas harus pending atau completed.',
        ]);

        $task = Task::findOrFail($id);
        $task->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tugas berhasil diperbarui.',
                'data' => $task,
            ]);
        }

        return redirect('/')->with('success', 'Tugas berhasil diperbarui.');
    }

    /**
     * Menghapus data task yang dipilih berdasarkan id.
     */
    public function delete(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tugas berhasil dihapus.',
            ]);
        }

        return redirect('/')->with('success', 'Tugas berhasil dihapus.');
    }
}

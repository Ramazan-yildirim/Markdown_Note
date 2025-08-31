<?php

namespace App\Http\Controllers;

use App\Models\Not;
use App\Models\KullaniciGiris;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $userId = (int) $request->user_id;
        $query = Not::query()->where('user_id', $userId);
        return response()->json($query->latest('id')->paginate(15));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'markdown_content' => ['required', 'string'],
        ]);

        $userId = (int) $request->user_id;
        // Kullanici id varlığını doğrula
        if (!KullaniciGiris::whereKey($userId)->exists()) {
            return response()->json([
                'message' => 'Invalid X-User-Id',
                'errors' => ['X-User-Id' => ['User not found in kullanici_giris']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $note = Not::create([
            'user_id' => $userId,
            'title' => $validated['title'],
            'markdown_content' => $validated['markdown_content'],
        ]);
        return response()->json($note, Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     * Implicit Route Model Binding
     */
    public function show(Request $request, Not $not)
    {
        if ($not->user_id !== (int) $request->user_id) {
            return response()->json(['message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }
        return response()->json($not);
    }

    /**
     * Update the specified resource in storage.
     * Implicit Route Model Binding
     */
    public function update(Request $request, Not $not)
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'markdown_content' => ['sometimes', 'required', 'string'],
        ]);
        if ($not->user_id !== (int) $request->user_id) {
            return response()->json(['message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }
        $not->fill($validated)->save();
        return response()->json($not);
    }

    /**
     * Remove the specified resource from storage.
     * Implicit Route Model Binding
     */
    public function destroy(Request $request, Not $not)
    {
        if ($not->user_id !== (int) $request->user_id) {
            return response()->json(['message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }
        $not->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}

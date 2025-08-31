<?php

namespace App\Http\Controllers;

use App\Models\KullaniciGiris;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class KullaniciGirisController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(KullaniciGiris::query()->paginate(15));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_name' => ['required', 'string', 'max:255', 'unique:kullanici_giris,user_name'],
            'password'  => ['required', 'string', 'min:6'],
        ]);

        $model = KullaniciGiris::create([
            'user_name' => $validated['user_name'],
            'password'  => $validated['password'],
        ]);

        return response()->json($model, Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     * Implicit Route Model Binding
     */
    public function show(KullaniciGiris $kullaniciGiris)
    {
        return response()->json($kullaniciGiris);
    }

    /**
     * Update the specified resource in storage.
     * Implicit Route Model Binding
     */
    public function update(Request $request, KullaniciGiris $kullaniciGiris)
    {
        $validated = $request->validate([
            'user_name' => ['sometimes', 'required', 'string', 'max:255', 'unique:kullanici_giris,user_name,' . $kullaniciGiris->id],
            'password'  => ['sometimes', 'nullable', 'string', 'min:6'],
        ]);

        if (array_key_exists('user_name', $validated)) {
            $kullaniciGiris->user_name = $validated['user_name'];
        }
        if (array_key_exists('password', $validated) && $validated['password']) {
            $kullaniciGiris->password = $validated['password'];
        }
        $kullaniciGiris->save();

        return response()->json($kullaniciGiris);
    }

    /**
     * Remove the specified resource from storage.
     * Implicit Route Model Binding
     */
    public function destroy(KullaniciGiris $kullaniciGiris)
    {
        $kullaniciGiris->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}

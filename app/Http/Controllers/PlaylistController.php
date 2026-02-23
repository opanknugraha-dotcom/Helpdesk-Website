<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Playlist;

class PlaylistController extends Controller
{
    public function index()
    {
        return response()->json(Playlist::all());
    }

    public function store(Request $request)
    {
        $playlist = Playlist::create(
            $request->only('name')
        );

        return response()->json($playlist);
    }
}
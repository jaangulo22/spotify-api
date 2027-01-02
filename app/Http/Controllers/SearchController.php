<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Song;
use App\Models\Artist;
use App\Models\Album;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        // Limpieza del texto que se ingresa en el buscador
        $query = strtolower(trim($request->input('query', '')));

        if (empty($query)) {
            return response()->json(['songs' => [], 'artists' => [], 'albums' => []]);
        }

        // Procesar el título de la canción a minúsculas en la consulta
        $songs = Song::with(['album.artist', 'album.genre'])
            ->whereRaw('LOWER(title) LIKE ?', ["%{$query}%"])
            ->take(10)
            ->get();

        // Procesar el nombre del artista a minúsculas en la consulta (incluyendo su último álbum para la foto)
        $artists = Artist::with(['albums' => function ($q) {
                $q->orderByDesc('release_date')->orderByDesc('created_at');
            }])
            ->whereRaw('LOWER(stage_name) LIKE ?', ["%{$query}%"])
            ->take(10)
            ->get();

        // Procesar el título del álbum a minúsculas
        $albums = Album::with([
                'artist',
                'genre',
                'songs' => function ($q) {
                    $q->orderBy('track_number')->orderBy('created_at');
                }
            ])
            ->whereRaw('LOWER(title) LIKE ?', ["%{$query}%"])
            ->orderByDesc('release_date')
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        return response()->json([
            'songs' => $songs,
            'artists' => $artists,
            'albums' => $albums,
        ]);
    }
}
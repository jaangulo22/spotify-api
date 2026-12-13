<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Song;
use App\Http\Resources\ArtistResource;
use App\Http\Resources\SongResource;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArtistController extends Controller
{
    /**
     * Busca un artista por UUID o por stage_name (case-insensitive).
     */
    private function findArtist(string $identifier): ?Artist
    {
        $decoded = urldecode($identifier);

        if (Str::isUuid($decoded)) {
            return Artist::find($decoded);
        }

        return Artist::whereRaw('LOWER(stage_name) = ?', [mb_strtolower($decoded)])->first();
    }

    // Listar artistas verificados o con álbumes publicados
    public function index()
    {
        $artists = Artist::with([
            'albums' => fn ($q) => $q->orderByDesc('release_date')->orderByDesc('created_at'),
            'albums.genre',
        ])
            ->withCount('albums')
            ->where(function ($query) {
                $query->where('verification_status', 'verified')
                    ->orWhereHas('albums');
            })
            ->orderBy('stage_name')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => ArtistResource::collection($artists),
        ]);
    }

    public function store(Request $request)
    {
        // evitar que un usuario artista o en proceso del mismo, que no pueda hacer mas solicitudes
        if ($request->user()->artist) {
            return response()->json([
                'success' => false,
                'message' => 'Ya tienes una solicitud en proceso o ya eres artista.'
            ], 403);
        }

        $validated = $request->validate([
            'stage_name' => ['required', 'string', 'max:255', Rule::unique('artists', 'stage_name')],
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['verification_status'] = 'pending';

        $artist = Artist::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Artista creado exitosamente',
            'data'    => new ArtistResource($artist)
        ], 201);
    }

    // ver informacion del artista junto con sus álbumes lanzados
    public function show(string $artist)
    {
        $artistModel = $this->findArtist($artist);

        if (!$artistModel) {
            return response()->json([
                'success' => false,
                'message' => 'Artista no encontrado.'
            ], 404);
        }

        $artistModel->load([
            'albums' => fn ($q) => $q->orderByDesc('release_date')->orderByDesc('created_at'),
            'albums.genre',
            'albums.songs' => fn ($q) => $q->orderBy('track_number')->orderBy('created_at'),
        ]);

        return response()->json([
            'success' => true,
            'data'    => new ArtistResource($artistModel)
        ]);
    }

    // actualizar informacion del artista
    public function update(Request $request, Artist $artist)
    {
        // con esto se verifica que el usuario que quiere actualizar sea este perfil
        if ($request->user()->id !== $artist->user_id) {
            return response()->json(['message' => 'No tienes permiso para editar este perfil'], 403);
        }

        $validated = $request->validate([
            'stage_name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('artists')->ignore($artist->id)],
        ]);

        $artist->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Perfil de artista actualizado',
            'data'    => new ArtistResource($artist)
        ]);
    }

    // eliminar perfil de artista
    public function destroy(Request $request, Artist $artist)
    {
        // igual que el update, verificamos que sea el usuario de este perfil
        if ($request->user()->id !== $artist->user_id) {
            return response()->json(['message' => 'No tienes permiso para eliminar este perfil'], 403);
        }

        $artist->delete();

        return response()->json([
            'success' => true,
            'message' => 'Perfil de artista eliminado correctamente'
        ]);
    }

    // ver todas las canciones de un artista
    public function songs(string $artist)
    {
        $artistModel = $this->findArtist($artist);

        if (!$artistModel) {
            return response()->json([
                'success' => false,
                'message' => 'Artista no encontrado.'
            ], 404);
        }

        $songs = Song::with(['album.artist', 'album.genre'])
            ->whereHas('album', function ($query) use ($artistModel) {
                $query->where('artist_id', $artistModel->id);
            })
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => SongResource::collection($songs),
        ]);
    }
}

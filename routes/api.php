<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SongController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\ArtistRequestController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\PlayHistoryController;
use App\Models\Genre;
use App\Http\Controllers\Admin\UserController as AdminUserController;

// rutas publicas
Route::post('/login', [LoginController::class, 'login']);
Route::post('/register', [RegisterController::class, 'register']);
Route::get('/search', [SearchController::class, 'index']);
Route::get('/artists', [ArtistController::class, 'index']);
Route::get('/artists/{artist}', [ArtistController::class, 'show']);
Route::get('/artists/{artist}/songs', [ArtistController::class, 'songs']);
Route::get('/albums', [AlbumController::class, 'index']);
Route::get('/albums/{album}', [AlbumController::class, 'show']);
Route::get('/songs', [SongController::class, 'index']);
Route::get('/songs/{song}', [SongController::class, 'show']);

// Obtener Generos
Route::get('/genres', function () {
    return response()->json([
        'data' => Genre::select('id', 'name')->orderBy('name')->get()
    ]);
});

// estas rutas si requieren autenticacion
Route::middleware('auth:sanctum')->group(function () {

    // gestion del perfil del usuario
    Route::get('/user', [UserController::class, 'profile']);
    Route::put('/user', [UserController::class, 'update']);
    Route::put('/user/password', [UserController::class, 'updatePassword']);
    Route::delete('/user', [UserController::class, 'destroy']);

    // gestion de canciones
    Route::post('/songs', [SongController::class, 'store']);
    Route::match(['put', 'post', 'patch'], '/songs/{song}', [SongController::class, 'update']);
    Route::delete('/songs/{song}', [SongController::class, 'destroy']);

    // creacion y gestion de artista
    Route::post('/artists', [ArtistController::class, 'store']);
    Route::put('/artists/{artist}', [ArtistController::class, 'update']);
    Route::delete('/artists/{artist}', [ArtistController::class, 'destroy']);

    // creacion de solicitud para perfil de artista
    Route::post('/artist-request', [ProfileController::class, 'requestArtistAccount']);

    // creacion de albums
    Route::post('/albums', [AlbumController::class, 'store']);
    Route::match(['put', 'post', 'patch'], '/albums/{album}', [AlbumController::class, 'update']);
    Route::delete('/albums/{album}', [AlbumController::class, 'destroy']);

    // gestion de favoritos (like o me gusta)
    Route::get('/favorites/songs', [FavoriteController::class, 'index']);
    Route::post('/favorites/songs/{song}', [FavoriteController::class, 'store']);
    Route::delete('/favorites/songs/{song}', [FavoriteController::class, 'destroy']);

    // gestión de playlists
    Route::get('/playlists', [PlaylistController::class, 'index']);
    Route::post('/playlists', [PlaylistController::class, 'store']);
    Route::get('/playlists/{playlist}', [PlaylistController::class, 'show']);
    Route::delete('/playlists/{playlist}', [PlaylistController::class, 'destroy']);
    Route::put('/playlists/{playlist}', [PlaylistController::class, 'update']);

    // agregar y quitar canciones de una playlist
    Route::post('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'addSong']);
    Route::delete('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong']);

    // historial de reproducciones
    Route::get('/history', [PlayHistoryController::class, 'index']);
    Route::post('/history/{song}', [PlayHistoryController::class, 'store']);

    // panel del admin
    Route::prefix('admin')->middleware('is_admin')->group(function () {
        Route::get('/artist-requests', [ArtistRequestController::class, 'index']);
        Route::put('/artist-requests/{artist}/approve', [ArtistRequestController::class, 'approve']);
        Route::patch('/artist-requests/{artist}/reject', [ArtistRequestController::class, 'reject']);

        // gestión de perfiles de artistas (incluye artistas sin usuario para reclamar)
        Route::get('/artists', [AdminUserController::class, 'artists']);
        Route::post('/artists', [AdminUserController::class, 'storeArtist']);
        Route::put('/artists/{artist}', [AdminUserController::class, 'updateArtist']);
        Route::delete('/artists/{artist}', [AdminUserController::class, 'destroyArtist']);

        // gestión general de usuarios (oyentes, artistas y administradores)
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{user}', [AdminUserController::class, 'show']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
    });

});
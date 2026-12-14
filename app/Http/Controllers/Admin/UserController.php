<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


class UserController extends Controller
{
    // ver todos los usuarios, con filtro(opcional ya sea por rol o busqueda)
    public function index(Request $request)
    {
        $query = User::with(['role', 'artist']);

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->search));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(username) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"]);
            });
        }

        $users = $query->orderByDesc('created_at')->get();

        return response()->json([
            'success' => true,
            'data'    => $users,
        ], 200);

    }


    // ver a un usuario específico
    public function show(User $user)
    {
        $user->load(['role', 'artist']);

        return response()->json([
            'success' => true,
            'data'    => $user,
        ], 200);
    }


    // crear un usuario con cualquier rol
    public function store(Request $request)
    {
        $validated = $request->validate([
            'username'   => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
            'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password'   => ['required', 'string', 'min:8'],
            'role_id'    => ['required', 'integer', Rule::exists('roles', 'id')],
            'avatar_url' => ['nullable', 'string'],
            'stage_name' => ['nullable', 'string', 'max:255', Rule::unique('artists', 'stage_name')],
        ]);

        // si es rol artista (2) y no mandan stage_name aparte, se usa el username como nombre artistico
        if ((int) $validated['role_id'] === 2 && empty($validated['stage_name'])) {
            if (Artist::where('stage_name', $validated['username'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El nombre artístico ya está en uso. Especifica un stage_name diferente.',
                    'errors'  => ['stage_name' => ['Este nombre artístico ya está registrado.']],
                ], 422);
            }
            $validated['stage_name'] = $validated['username'];
        }

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'username'   => $validated['username'],
                'email'      => $validated['email'],
                'password'   => $validated['password'],
                'role_id'    => $validated['role_id'],
                'avatar_url' => $validated['avatar_url'] ?? null,
            ]);

            if ((int) $validated['role_id'] === 2) {
                Artist::create([
                    'user_id'             => $user->id,
                    'stage_name'          => $validated['stage_name'],
                    'verification_status' => 'verified',
                ]);
            }

            return $user;

        });

        $user->load(['role', 'artist']);

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado exitosamente.',
            'data'    => $user,
        ], 201);
    }

    // actualziar datos o cambiar el rol de un usuario
    public function update(Request $request, User $user)
    {

        $validated = $request->validate([
            'username'   => ['sometimes', 'required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email'      => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'   => ['nullable', 'string', 'min:8'],
            'role_id'    => ['sometimes', 'required', 'integer', Rule::exists('roles', 'id')],
            'avatar_url' => ['nullable', 'string'],
            'stage_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('artists', 'stage_name')->ignore(optional($user->artist)->id),
            ],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $newRoleId = isset($validated['role_id']) ? (int) $validated['role_id'] : (int) $user->role_id;
        $stageName = $validated['stage_name'] ?? null;
        unset($validated['stage_name']);

        if ($newRoleId === 2 && !$user->artist && empty($stageName)) {
            $candidateName = $validated['username'] ?? $user->username;
            if (Artist::where('stage_name', $candidateName)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El nombre artístico ya está en uso. Especifica un stage_name diferente.',
                    'errors'  => ['stage_name' => ['Este nombre artístico ya está registrado.']],
                ], 422);
            }
            $stageName = $candidateName;
        }

        DB::transaction(function () use ($user, $validated, $newRoleId, $stageName) {
            $user->update($validated);

            if ($newRoleId === 2) {
                if ($user->artist) {
                    $artistData = ['verification_status' => 'verified'];
                    if (!empty($stageName)) {
                        $artistData['stage_name'] = $stageName;
                    }
                    $user->artist->update($artistData);
                } else {
                    Artist::create([
                        'user_id'             => $user->id,
                        'stage_name'          => $stageName,
                        'verification_status' => 'verified',
                    ]);
                }
            }
        });

        $user->load(['role', 'artist']);

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente.',
            'data'    => $user,
        ], 200);

    }

    // eliminard un usuario
    public function destroy(Request $request, User $user)
    {

        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar tu propia cuenta de administrador.',
            ], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado correctamente.',
        ], 200);
        
    }

    // GESTIÓN DE PERFILES DE ARTISTAS (CON O SIN USUARIO ASOCIADO)

    public function artists(Request $request)
    {
        $query = Artist::with('user')->orderBy('stage_name');

        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->search));
            $query->whereRaw('LOWER(stage_name) LIKE ?', ["%{$search}%"]);
        }

        return response()->json([
            'success' => true,
            'data'    => $query->get(),
        ], 200);
    }

    // Crear perfil de artista solo con stage_name (sin usuario, listo para ser reclamado)
    public function storeArtist(Request $request)
    {
        $validated = $request->validate([
            'stage_name' => ['required', 'string', 'max:255', Rule::unique('artists', 'stage_name')],
        ]);

        $artist = Artist::create([
            'stage_name'          => trim($validated['stage_name']),
            'user_id'             => null,
            'verification_status' => 'verified',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perfil de artista creado. Ahora puede ser reclamado por un usuario.',
            'data'    => $artist,
        ], 201);
    }

    public function updateArtist(Request $request, Artist $artist)
    {
        $validated = $request->validate([
            'stage_name' => ['required', 'string', 'max:255', Rule::unique('artists', 'stage_name')->ignore($artist->id)],
        ]);

        $artist->update([
            'stage_name' => trim($validated['stage_name']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perfil de artista actualizado correctamente.',
            'data'    => $artist->fresh('user'),
        ], 200);
    }

    public function destroyArtist(Artist $artist)
    {
        $artist->delete();

        return response()->json([
            'success' => true,
            'message' => 'Perfil de artista eliminado correctamente.',
        ], 200);
    }

}
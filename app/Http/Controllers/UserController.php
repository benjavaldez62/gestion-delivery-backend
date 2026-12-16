<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    #[OA\Put(
        path: '/api/profile',
        summary: 'Actualizar el perfil del usuario autenticado',
        tags: ['Usuarios'],
        requestBody: new OA\RequestBody(
            required: true,
            description: 'El correo electrónico identifica la cuenta y no puede modificarse desde este endpoint. No incluir email en la solicitud.',
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 25, example: 'Marta Duglas'),
                    new OA\Property(property: 'telefono', type: 'string', nullable: true, maxLength: 26, pattern: '^\\+?[0-9]{1,25}$', example: '+5493455124468'),
                    new OA\Property(property: 'direccion', type: 'string', nullable: true, maxLength: 25, example: 'SM de Oro 79'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Perfil actualizado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 422, description: 'Los datos no son válidos o se intentó modificar el correo electrónico.'),
        ]
    )]
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:25', 'regex:/\S/'],
            'email' => ['missing'],
            'telefono' => ['nullable', 'string', 'regex:/^\+?[0-9]{1,25}$/'],
            'direccion' => ['nullable', 'string', 'max:25', 'regex:/\S/'],
        ]);

        $user->fill($validated)->save();

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'user' => new UserResource($user->load('role')),
        ]);
    }

    /* ==============
    *   MOSTRAR TODO
    *  ============== */
    #[OA\Get(
        path: '/api/users',
        summary: 'Listar todos los usuarios',
        tags: ['Usuarios'],
        responses: [
            new OA\Response(response: 200, description: 'Usuarios obtenidos correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'No hay usuarios disponibles para mostrar.'),
            new OA\Response(response: 500, description: 'Error al obtener los usuarios.'),
        ]
    )]
    public function index(Request $request)
    {
        try {
            $usersQuery = User::with('role');

            if (! $this->esSuperAdmin($request)) {
                $superAdminRoleIds = Role::withTrashed()
                    ->whereRaw('LOWER(TRIM(nombre)) = ?', ['superadmin'])
                    ->select('id');

                $usersQuery->whereNotIn('role_id', $superAdminRoleIds);
            }

            $users = $usersQuery->get();

            // Caso NO hay usuarios
            if ($users->isEmpty()) {
                return response()->json([
                    'message' => 'No hay usuarios disponibles para mostrar.',
                ], 404);
            }

            // Caso SÍ hay usuarios para mostrar
            return response()->json([
                'message' => 'Usuarios obtenidos correctamente.',
                'usuarios' => UserResource::collection($users),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al obtener los usuarios.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /* ===========================
    *   MOSTRAR UNO EN PARTICULAR
    *  =========================== */
    #[OA\Get(
        path: '/api/users/{id}',
        summary: 'Obtener un usuario por ID',
        tags: ['Usuarios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del usuario',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Usuario obtenido correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Usuario no encontrado.'),
            new OA\Response(response: 500, description: 'Error al obtener el usuario.'),
        ]
    )]
    public function show($id)
    {
        try {
            // Traemos el usuario solicitado por id
            $user = User::with('role')->findOrFail($id);

            // CASO 200: Mostramos el usuario obtenido
            return response()->json([
                'message' => 'Usuario obtenido correctamente.',
                'usuario' => new UserResource($user),
            ], 200);
        } catch (ModelNotFoundException $e) {
            // CASO 404: No encontrado
            return response()->json([
                'message' => 'Usuario no encontrado.',
            ], 404);
        } catch (\Exception $e) {
            // CASO 500: cualquier otro error
            return response()->json([
                'message' => 'Error al obtener el usuario.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /* ===================================
    *   FRONTEND - FORMULARIO PARA CREAR
    *  =================================== */
    public function create()
    {
        //
    }

    /* =============
    *   CREAR
    *  ============= */
    #[OA\Post(
        path: '/api/users',
        summary: 'Crear un nuevo usuario',
        tags: ['Usuarios'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'role_id'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Celeste Ferrari'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'celesteferrari@gmail.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: '12345678'),
                    new OA\Property(property: 'role_id', type: 'integer', example: 2, description: 'ID del rol del usuario: 1=Admin, 2=Cocinero, 3=Repartidor.'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Usuario creado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 422, description: 'Los datos proporcionados no son válidos.'),
            new OA\Response(response: 500, description: 'Error interno al crear el usuario.'),
        ]
    )]
    public function store(Request $request)
    {
        try {
            // Validar los datos recibidos
            $validated = $request->validate(
                [
                    'name' => ['required', 'string', 'max:150'],
                    'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                    'password' => ['required', 'string', 'min:8'],
                    'role_id' => ['required', 'integer', 'exists:roles,id'],
                ],
                [
                    'name.required' => 'El campo nombre es obligatorio.',
                    'name.string' => 'El nombre debe ser una cadena de caracteres.',
                    'name.max' => 'El nombre no debe superar los 150 caracteres.',
                    'email.required' => 'El email es obligatorio.',
                    'email.string' => 'El email debe ser una cadena de caracteres.',
                    'email.email' => 'El email porporcionado no es válido.',
                    'email.max' => 'El email no debe superar los 255 caracteres.',
                    'email.unique' => 'El email proporcionado ya está registrado.',
                    'password.required' => 'El campo de contraseña es obligatorio.',
                    'password.string' => 'La contraseña debe ser una cadena de texto.',
                    'password.min' => 'La contraseña debe contener al menos 8 caracteres.',
                    'role_id.required' => 'Es obligatorio asignar un rol al usuario.',
                    'role_id.integer' => 'El rol debe ser un número entero.',
                    'role_id.exists' => 'El rol proporcionado no existe.',
                ]
            );

            $role = Role::find($validated['role_id']);
            if (! $role) {
                return response()->json([
                    'message' => 'El rol proporcionado no existe o está desactivado.',
                ], 422);
            }

            if (
                mb_strtolower(trim($role->nombre)) === 'superadmin'
                && mb_strtolower(trim($request->user()->role?->nombre ?? '')) !== 'superadmin'
            ) {
                return response()->json([
                    'message' => 'Solo un SuperAdmin puede asignar ese rol.',
                ], 403);
            }

            // Creamos el usuario
            $user = new User;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->password = $validated['password'];
            $user->activo = true; // por defecto, está activo al crearse
            $user->role_id = $role->id;

            $user->save();

            // CASO 201, mandamos mensaje
            return response()->json([
                'message' => 'Usuario creado correctamente.',
                'user' => $user,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Los datos proporcionados no son válidos.',
                'error' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al intentar crear el usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /* ===================================
    *   FRONTEND - FORMULARIO PARA EDITAR
    *  =================================== */
    public function edit(string $id)
    {
        //
    }

    /* =============
    *   ACTUALIZAR
    *  ============= */
    #[OA\Put(
        path: '/api/users/{id}',
        summary: 'Actualizar un usuario por ID',
        tags: ['Usuarios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del usuario a actualizar',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'role_id', 'activo', 'telefono', 'direccion'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, minLength: 8, example: 'Marta Duglas'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'martaduglas@ejemplo.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: '12345678'),
                    new OA\Property(property: 'role_id', type: 'integer', example: 2),
                    new OA\Property(property: 'telefono', type: 'string', minLength: 7, maxLength: 10, example: '+5493455124468'),
                    new OA\Property(property: 'direccion', type: 'string', maxLength: 255, minLength: 5, example: 'SM de Oro 79'),
                    new OA\Property(property: 'activo', type: 'boolean', example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Usuario actualizado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado o se intentó modificar una cuenta SuperAdmin, el rol propio o desactivar la propia cuenta.'),
            new OA\Response(response: 404, description: 'Usuario no encontrado.'),
            new OA\Response(response: 409, description: 'No se puede cambiar el rol mientras tenga pedidos activos asignados.'),
            new OA\Response(response: 422, description: 'Los datos proporcionados no son válidos.'),
            new OA\Response(response: 500, description: 'Error al intentar actualizar un usuario.'),
        ]
    )]
    public function update(Request $request, $id)
    {
        try {
            // Buscamos el usuario a actualizar
            $user = User::findOrFail($id);
            $authUser = $request->user();
            $authRole = mb_strtolower(trim($authUser->role?->nombre ?? ''));
            $targetRole = mb_strtolower(trim($user->role?->nombre ?? ''));

            if (
                $targetRole === 'superadmin'
                && $authRole !== 'superadmin'
                && ! $authUser->is($user)
            ) {
                return response()->json([
                    'message' => 'Solo un SuperAdmin puede modificar cuentas SuperAdmin.',
                ], 403);
            }

            $validated = $request->validate(
                [
                    'name' => [
                        'sometimes',
                        'required',
                        'string',
                        'min:8',
                        'max:150',
                    ],
                    'email' => [
                        'sometimes',
                        'required',
                        'string',
                        'email',
                        'max:255',
                        Rule::unique('users', 'email')->ignore($user->id),
                    ],
                    'password' => [
                        'sometimes',
                        'required',
                        'string',
                        'min:8',
                    ],
                    'role_id' => [
                        'sometimes',
                        'required',
                        'integer',
                        'exists:roles,id',
                    ],
                    'telefono' => [
                        'sometimes',
                        'required',
                        'string',
                        'min:10',
                        'max:15',
                    ],
                    'direccion' => [
                        'sometimes',
                        'required',
                        'string',
                        'min:5',
                        'max:255',
                    ],
                    'activo' => [
                        'sometimes',
                        'required',
                        'boolean',
                    ],
                ],
                // mensajes de validación
                [
                    'name.required' => 'Es obligatiorio el campo name.',
                    'name.string' => 'El nombre debe ser una cadena de texto.',
                    'name.min' => 'El nombre completo debe contener al menos 8 caracteres',
                    'name.max' => 'El nombre completo no debe superar los 150 caracteres.',
                    'email.required' => 'El campo de email es obligatorio.',
                    'email.string' => 'El correo electrónico debe ser una cadena de caracteres.',
                    'email.email' => 'El correo electrónico debe ser válido.',
                    'email.max' => 'El correo electrónico no debe superar los 255 caracteres.',
                    'email.unique' => 'Ya existe un usuario con ese mismo correo.',
                    'password.required' => 'El campo de contraseña es obligatorio.',
                    'password.string' => 'La contraseña debe ser una cadena de caracteres.',
                    'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                    'role_id.required' => 'Es obligatorio asignar al usuario un ROL.',
                    'role_id.integer' => 'El ID del rol del usuario debe ser un número entero.',
                    'role_id.exists' => 'No existe ningún rol con ese ID.',
                    'telefono.required' => 'Es obligatorio el campo telefono.',
                    'telefono.string' => 'El telefono debe ser una cadena de texto.',
                    'telefono.min' => 'El teléfono debe tener al menos 10 dígitos.',
                    'telefono.max' => 'El teléfono no debe superar los 15 dígitos.',
                    'direccion.required' => 'El campo de dirección es obligatorio.',
                    'direccion.string' => 'La dirección debe ser una caden de caracteres.',
                    'direccion.min' => 'La dirección debe tener al menos 5 caracteres.',
                    'direccion.max' => 'La dirección no debe superar los 255 caracteres.',
                    'activo.required' => 'El campo activo es obligatorio.',
                    'activo.boolean' => 'El campo activo debe ser booleano.',
                ]
            );

            if ($request->user()->is($user)) {
                if (array_key_exists('role_id', $validated)) {
                    return response()->json([
                        'message' => 'No puedes modificar el rol de tu propia cuenta.',
                    ], 403);
                }

                if (array_key_exists('activo', $validated) && ! $request->boolean('activo')) {
                    return response()->json([
                        'message' => 'No puedes desactivar tu propia cuenta.',
                    ], 403);
                }
            }

            $roleIdChanged = array_key_exists('role_id', $validated)
                && (int) $validated['role_id'] !== (int) $user->role_id;

            if ($roleIdChanged && $targetRole === 'administrador' && $authRole !== 'superadmin') {
                return response()->json([
                    'message' => 'Solo un SuperAdmin puede cambiar el rol de una cuenta Administrador.',
                ], 403);
            }

            $newRole = isset($validated['role_id'])
                ? mb_strtolower(trim(Role::find($validated['role_id'])?->nombre ?? ''))
                : null;

            if (
                $authRole !== 'superadmin'
                && array_key_exists('role_id', $validated)
                && (int) $validated['role_id'] !== (int) $user->role_id
                && ($targetRole === 'superadmin' || $newRole === 'superadmin')
            ) {
                return response()->json([
                    'message' => 'Solo un SuperAdmin puede cambiar asignaciones de ese rol.',
                ], 403);
            }

            if (
                $roleIdChanged
                && in_array($targetRole, ['cocinero', 'repartidor'], true)
                && $this->tienePedidosActivosAsignados($user)
            ) {
                return response()->json([
                    'message' => 'No se puede cambiar el rol porque tiene pedidos activos asignados.',
                ], 409);
            }

            // Actualizamos el usuario de forma segura únicamente con los campos validados presentes
            $user->fill($validated);
            $user->save();

            // Retornamos respuesta exitosa
            return response()->json([
                'message' => 'Usuario actualizado correctamente.',
                'user' => new UserResource($user),
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Usuario no encontrado.',
                'error' => $e->getMessage(),
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Los datos proporcionados no son válidos.',
                'error' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al intentar actualizar el usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /* =============
    *   ELIMINAR
    *  ============= */
    #[OA\Delete(
        path: '/api/users/{id}',
        summary: 'Elimina un usuario por ID',
        tags: ['Usuarios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del usuario a eliminar',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Usuario eliminado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Usuario no encontrado.'),
            new OA\Response(response: 409, description: 'No se puede desactivar personal con pedidos activos asignados o usuarios relacionados.'),
            new OA\Response(response: 422, description: 'El ID del usuario no es válido.'),
            new OA\Response(response: 500, description: 'Error al intentar eliminar al usuario.'),
        ]
    )]
    public function destroy(Request $request, $id)
    {
        try {
            // Traemos el user autenticado
            $authUser = $request->user();

            // Importante 1 - ID debe ser válido
            if (! is_numeric($id) || (int) $id <= 0) {
                return response()->json([
                    'message' => 'El ID del usuario no es válido.',
                ], 422);
            }

            // Buscamos el usuario a eliminar (find devuelve null para responder 404 en lugar de 500)
            $user = User::with('role')->find($id);

            // Importante 2 - Verificamos si el usuario existe antes de eliminarlo
            if (! $user) {
                return response()->json([
                    'message' => 'Usuario no encontrado.',
                ], 404);
            }

            // Importante 3 - NO se permite la auto-eliminación
            if ($authUser->id === $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes eliminar tu propio usuario.',
                ], 403);
            }

            // Roles en minúsculas: del autenticado y del que se quiere eliminar
            $authRole = strtolower($authUser->role?->nombre ?? '');
            $userRole = strtolower($user->role?->nombre ?? '');

            // Solo un SuperAdmin puede eliminar otra cuenta SuperAdmin.
            if ($userRole === 'superadmin' && $authRole !== 'superadmin') {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes eliminar a un superadmin.',
                ], 403);
            }

            // 2da validación: solo un superadmin puede borrar a un admin
            if ($userRole === 'administrador' && $authRole !== 'superadmin') {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes eliminar a un administrador.',
                ], 403);
            }

            if (
                in_array($userRole, ['cocinero', 'repartidor'], true)
                && $this->tienePedidosActivosAsignados($user)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede desactivar al usuario porque tiene pedidos activos asignados. Completa esos pedidos antes de continuar. ',
                ], 409);
            }

            // Cambiamos la disponibilidad a 'false' antes de eliminarlo
            $user->activo = false;
            $user->save();

            // Eliminamos el usuario -desactivación lógica-
            $user->delete();

            // Mostramos respuesta exitosa
            return response()->json([
                'message' => 'Usuario eliminado correctamente.',
            ], 200);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'No se puede eliminar el usuario porque está siendo utilizado en otros registros.',
                'error' => $e->getMessage(),
            ], 409);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al intentar eliminar al usuario.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /* =============
    *   RESTAURAR
    *  ============= */
    #[OA\Put(
        path: '/api/users/{id}/restore',
        summary: 'Restaurar un usuario eliminado',
        tags: ['Usuarios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del usuario a restaurar',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Usuario restaurado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Usuario no encontrado.'),
            new OA\Response(response: 409, description: 'El usuario no está eliminado.'),
            new OA\Response(response: 422, description: 'El ID proporcionado no es válido.'),
            new OA\Response(response: 500, description: 'Error interno al restaurar al usuario.'),
        ]
    )]
    public function restore(string $id)
    {
        try {
            // Validamos que se nos pase un ID válido
            if (! is_numeric($id) || (int) $id <= 0) {
                return response()->json([
                    'message' => 'El ID proporcionado no es válido.',
                ], 422);
            }

            // Buscamos el usuario desactivado a restaurar
            $user = User::withTrashed()->find($id);

            // CASO 404: no se encuentra el user pasado por ID
            if (! $user) {
                return response()->json([
                    'message' => 'Usuario no encontrado.',
                ], 404);
            }

            // CASO 409: el user pasado NO está eliminado
            if (! $user->trashed()) {
                return response()->json([
                    'message' => 'El usuario no está eliminado.',
                ], 409);
            }

            // CASO 200: restauramos y retornamos mensaje exitoso
            $user->restore();

            // Cambiamos la disponibilidad por 'true'
            $user->activo = true;
            $user->save();

            return response()->json([
                'message' => 'Usuario restaurado correctamente.',
                'user' => new UserResource($user),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al intentar restaurar al usuario.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /* ===================================
    *   LISTAR LOS USUARIOS DESACTIVADOS
    *  =================================== */
    #[OA\Get(
        path: '/api/users-desactivados',
        summary: 'Listar los usuarios desactivados',
        tags: ['Usuarios'],
        responses: [
            new OA\Response(response: 200, description: 'Usuarios desactivados obtenidos correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'No hay usuarios desactivados para mostrar.'),
            new OA\Response(response: 500, description: 'Error al intentar obtener los usuarios desactivados.'),
        ],
    )]
    public function indexDesactivados(Request $request)
    {
        try {
            $usersQuery = User::with('role')->onlyTrashed();

            if (! $this->esSuperAdmin($request)) {
                $superAdminRoleIds = Role::withTrashed()
                    ->whereRaw('LOWER(TRIM(nombre)) = ?', ['superadmin'])
                    ->select('id');

                $usersQuery->whereNotIn('role_id', $superAdminRoleIds);
            }

            $usersDesactivados = $usersQuery->get();

            // Caso 404: NO hay nada inhabilitado -> retornamos mensaje.
            if ($usersDesactivados->isEmpty()) {
                return response()->json([
                    'message' => 'No hay usuarios desactivados para mostrar.',
                ], 404);
            }

            // Caso 200: retornamos lo desactivado
            return response()->json([
                'message' => 'Usuarios desactivados obtenidos correctamente.',
                'usuariosDesactivados' => UserResource::collection($usersDesactivados),
            ], 200);
        } catch (\Exception $e) {
            // Caso 500: Falla en el servidor -> retornamos mensaje.
            return response()->json([
                'message' => 'Error al intentar obtener los usuarios desactivados.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function tienePedidosActivosAsignados(User $user): bool
    {
        return $user->pedidosComoCocinero()
            ->whereDoesntHave('estadoPedido', fn ($query) => $query->whereRaw("LOWER(TRIM(nombre)) IN ('entregado', 'cancelado')"))
            ->exists()
            || $user->pedidosComoRepartidor()
                ->whereDoesntHave('estadoPedido', fn ($query) => $query->whereRaw("LOWER(TRIM(nombre)) IN ('entregado', 'cancelado')"))
                ->exists();
    }

    private function esSuperAdmin(Request $request): bool
    {
        return mb_strtolower(trim($request->user()->role?->nombre ?? '')) === 'superadmin';
    }
}

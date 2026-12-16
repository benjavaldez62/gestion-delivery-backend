<?php

namespace App\Http\Controllers;

use App\Http\Resources\RoleResource;
use App\Models\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class RoleController extends Controller
{
    private const ROLES_BASE = ['administrador', 'superadmin', 'cocinero', 'repartidor'];

    #[OA\Get(
        path: '/api/roles',
        summary: 'Listar todos los roles',
        tags: ['Roles'],
        responses: [
            new OA\Response(response: 200, description: 'Roles obtenidos correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'No hay roles disponibles.'),
            new OA\Response(response: 500, description: 'Error interno del servidor.'),
        ]
    )]
    public function index(Request $request)
    {
        try {
            $rolesQuery = Role::query();

            if (! $this->esSuperAdmin($request)) {
                $rolesQuery->whereRaw('LOWER(TRIM(nombre)) != ?', ['superadmin']);
            }

            $roles = $rolesQuery->get();

            if ($roles->isEmpty()) {
                return response()->json([
                    'message' => 'No hay roles disponibles.',
                ], 404);
            }

            return response()->json([
                'message' => 'Roles obtenidos correctamente.',
                'roles' => RoleResource::collection($roles),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error interno al obtener los roles.',
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/roles-desactivados',
        summary: 'Listar todos los roles desactivados',
        tags: ['Roles'],
        responses: [
            new OA\Response(response: 200, description: 'Roles desactivados obtenidos correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'No hay roles desactivados disponibles.'),
            new OA\Response(response: 500, description: 'Error interno del servidor.'),
        ]
    )]
    public function indexDesactivados(Request $request)
    {
        try {
            $rolesQuery = Role::onlyTrashed();

            if (! $this->esSuperAdmin($request)) {
                $rolesQuery->whereRaw('LOWER(TRIM(nombre)) != ?', ['superadmin']);
            }

            $rolesDesactivados = $rolesQuery->get();

            // Validación si NO hay roles desactivadas. Mostramos mensaje de error 404.
            if ($rolesDesactivados->isEmpty()) {
                return response()->json([
                    'message' => 'No hay roles desactivados .',
                ], 404);
            }

            // Si existen roles desactivadas, las retornamos.
            return response()->json([
                'message' => 'Roles desactivados obtenidos correctamente.',
                'rolesDesactivados' => RoleResource::collection($rolesDesactivados),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error interno al obtener los roles desactivados.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    #[OA\Post(
        path: '/api/roles',
        summary: 'Crear un nuevo rol',
        tags: ['Roles'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', maxLength: 30, example: 'Administrador'),
                    new OA\Property(property: 'descripcion', type: 'string', maxLength: 255, nullable: true, example: 'Rol con todos los permisos'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Rol creado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 409, description: 'No se puede crear un rol con nombre reservado del sistema.'),
            new OA\Response(response: 422, description: 'Error de validación.'),
            new OA\Response(response: 500, description: 'Error interno al crear el rol.'),
        ]
    )]
    public function store(Request $request)
    {
        //
        try {
            $nombre = $request->input('nombre');
            if (
                is_string($nombre)
                && in_array(mb_strtolower(trim($nombre)), self::ROLES_BASE, true)
            ) {
                return response()->json([
                    'message' => 'No se puede crear un rol con nombre reservado del sistema.',
                ], 409);
            }

            $validated = $request->validate([
                'nombre' => 'required|string|max:30|unique:roles,nombre',
                'descripcion' => 'nullable|string|max:255',
            ], [
                'nombre.required' => 'El nombre del rol es obligatorio.',
                'nombre.string' => 'El nombre del rol debe ser una cadena de texto.',
                'nombre.max' => 'El nombre del rol no debe exceder los 30 caracteres.',
                'nombre.unique' => 'Ya existe un rol con ese nombre.',
                'descripcion.string' => 'La descripción del rol debe ser una cadena de texto.',
                'descripcion.max' => 'La descripción del rol no debe exceder los 255 caracteres.',
            ]);

            // Crear Rol
            $role = new Role;
            $role->nombre = $validated['nombre'];
            $role->descripcion = $validated['descripcion'] ?? null;
            $role->save();

            return response()->json([
                'message' => 'Rol creado correctamente',
                'rol' => new RoleResource($role),
            ], 201);
        } catch (ValidationException $e) {
            // Captura errores de validación
            return response()->json([
                'message' => 'Error de validación.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            // Captura cualquier otro error
            return response()->json([
                'message' => 'Error interno al crear el rol.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/roles/{id}',
        summary: 'Obtener un rol por ID',
        tags: ['Roles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del rol',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Rol obtenido exitosamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Rol no encontrado.'),
            new OA\Response(response: 500, description: 'Error interno al obtener el rol.'),
        ]
    )]
    public function show($id)
    {
        try {
            $roles = Role::findOrFail($id);

            return response()->json([
                'rol' => new RoleResource($roles),
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Rol no encontrado.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error interno al obtener el rol',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role)
    {
        //
    }

    #[OA\Put(
        path: '/api/roles/{id}',
        summary: 'Actualizar un rol por ID',
        tags: ['Roles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del rol a actualizar',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nombre'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', maxLength: 30, example: 'Cajero'),
                    new OA\Property(property: 'descripcion', type: 'string', maxLength: 255, nullable: true, example: 'Rol para gestión de cobros'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Rol actualizado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Rol no encontrado.'),
            new OA\Response(response: 409, description: 'No se puede cambiar el nombre de un rol base del sistema.'),
            new OA\Response(response: 422, description: 'Error de validación.'),
            new OA\Response(response: 500, description: 'Error interno al actualizar el rol.'),
        ]
    )]
    public function update(Request $request, $id)
    {
        try {
            // Buscar el rol por su ID
            $role = Role::findOrFail($id);
            $authRole = $request->user()->role?->nombre;

            // Validar los datos
            $validated = $request->validate([
                'nombre' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('roles', 'nombre')->ignore($role->id),
                ],
                'descripcion' => 'nullable|string|max:255',
            ], [
                'nombre.required' => 'El nombre del rol es obligatorio.',
                'nombre.string' => 'El nombre del rol debe ser una cadena de texto.',
                'nombre.max' => 'El nombre del rol no debe exceder los 30 caracteres.',
                'nombre.unique' => 'Ya existe un rol con ese nombre.',
                'descripcion.string' => 'La descripción del rol debe ser una cadena de texto.',
                'descripcion.max' => 'La descripción del rol no debe exceder los 255 caracteres.',
            ]);

            $isBaseRole = in_array(strtolower(trim($role->nombre)), self::ROLES_BASE, true);
            $isRenaming = array_key_exists('nombre', $validated) && $validated['nombre'] !== $role->nombre;

            if (
                $authRole
                && strcasecmp(trim($authRole), trim($role->nombre)) === 0
                && $isRenaming
            ) {
                return response()->json([
                    'message' => 'No puedes modificar el rol asignado a tu cuenta.',
                ], 403);
            }

            if (
                $isRenaming
                && (
                    $isBaseRole
                    || in_array(strtolower(trim($validated['nombre'])), self::ROLES_BASE, true)
                )
            ) {
                return response()->json([
                    'message' => 'No se puede cambiar el nombre de un rol base ni asignar ese nombre a otro rol.',
                ], 409);
            }

            // Actualizar el rol
            if (array_key_exists('nombre', $validated)) {
                $role->nombre = $validated['nombre'];
            }
            if (array_key_exists('descripcion', $validated)) {
                $role->descripcion = $validated['descripcion'] ?? null;
            }

            $role->save();

            // Respuesta JSON
            return response()->json([
                'message' => 'Rol actualizado correctamente.',
                'rol' => [
                    'nombre' => $role->nombre,
                    'descripcion' => $role->descripcion,
                ],
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Rol no encontrado.',
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            // Captura cualquier otro error
            return response()->json([
                'message' => 'Error interno al actualizar el rol.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    #[OA\Delete(
        path: '/api/roles/{id}',
        summary: 'Eliminar un rol por ID',
        tags: ['Roles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del rol a eliminar',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Rol eliminado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Rol no encontrado.'),
            new OA\Response(response: 409, description: 'No se puede desactivar un rol base o un rol con usuarios asociados.'),
            new OA\Response(response: 422, description: 'El ID del rol no es válido.'),
            new OA\Response(response: 500, description: 'Error interno al eliminar el rol.'),
        ]
    )]
    public function destroy(Request $request, $id)
    {
        try {
            // Verificar que el ID sea válido
            if (! is_numeric($id) || (int) $id <= 0) {
                return response()->json([
                    'message' => 'El ID del rol no es válido.',
                ], 422);
            }

            // Buscar el rol
            $role = Role::findOrFail($id);

            if (in_array(strtolower(trim($role->nombre)), self::ROLES_BASE, true)) {
                return response()->json([
                    'message' => 'No se puede desactivar un rol base del sistema.',
                ], 409);
            }

            if ($role->users()->withTrashed()->exists()) {
                return response()->json([
                    'message' => 'No se puede desactivar un rol que tiene usuarios asociados.',
                ], 409);
            }

            // Eliminar el rol
            $role->delete();

            // Respuesta exitosa
            return response()->json([
                'message' => 'Rol eliminado correctamente.',
            ], 200);

        } catch (QueryException $e) {
            // Error relacionado con la base de datos
            return response()->json([
                'message' => 'Error - No se puede eliminar el rol porque está siendo utilizado por otros registros.',
            ], 409);

        } catch (\Exception $e) {
            // Error general
            return response()->json([
                'message' => 'Error interno al eliminar el rol.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    #[OA\Put(
        path: '/api/roles/{id}/restore',
        summary: 'Restaurar un rol eliminado',
        tags: ['Roles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID del rol a restaurar',
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Rol restaurado correctamente.'),
            new OA\Response(response: 401, description: 'No autenticado.'),
            new OA\Response(response: 403, description: 'No autorizado.'),
            new OA\Response(response: 404, description: 'Rol no encontrado.'),
            new OA\Response(response: 409, description: 'El rol no está eliminado.'),
            new OA\Response(response: 422, description: 'El ID no es válido.'),
            new OA\Response(response: 500, description: 'Error interno al restaurar el rol.'),
        ]
    )]
    public function restore($id)
    {
        try {
            if (! is_numeric($id) || (int) $id <= 0) {
                return response()->json([
                    'message' => 'El ID del rol no es válido.',
                ], 422);
            }

            $role = Role::withTrashed()->find($id);

            if (! $role) {
                return response()->json([
                    'message' => 'Rol no encontrado.',
                ], 404);
            }

            if (! $role->trashed()) {
                return response()->json([
                    'message' => 'El rol no está eliminado.',
                ], 409);
            }

            $role->restore();

            return response()->json([
                'message' => 'Rol restaurado correctamente.',
                'rol' => new RoleResource($role),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error interno al restaurar el rol.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function esSuperAdmin(Request $request): bool
    {
        return mb_strtolower(trim($request->user()->role?->nombre ?? '')) === 'superadmin';
    }
}

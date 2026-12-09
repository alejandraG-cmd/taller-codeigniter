<?php

namespace App\Controllers\Pqrs;

use App\Controllers\BaseApiController;
use App\Models\PqrsModel;
use App\Models\PqrsResponseModel;
use App\Models\PqrsStatusModel;
use App\Models\PqrsTypeModel;
use App\Models\UserModel;
use App\Models\UserRoleModel;

class PqrsController extends BaseApiController
{
    protected PqrsModel $pqrsModel;
    protected PqrsResponseModel $responseModel;
    protected PqrsTypeModel $typeModel;
    protected PqrsStatusModel $statusModel;
    protected UserModel $userModel;
    protected UserRoleModel $userRoleModel;

    public function __construct()
    {
        $this->pqrsModel     = new PqrsModel();
        $this->responseModel = new PqrsResponseModel();
        $this->typeModel     = new PqrsTypeModel();
        $this->statusModel   = new PqrsStatusModel();
        $this->userModel     = new UserModel();
        $this->userRoleModel = new UserRoleModel();
    }

    /**
     * Determina si el usuario autenticado tiene rol administrativo (admin o manager).
     */
    private function isPrivilegedUser(int $userId): bool
    {
        $roles = $this->userRoleModel->getRolesByUserId($userId);
        foreach ($roles as $role) {
            if (in_array(strtolower($role['name']), ['admin', 'manager'], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * GET /api/pqrs
     * Admin/Manager ve todas las PQRS (con filtros opcionales status_id, pqrs_type_id);
     * Usuario regular solo ve sus propias PQRS.
     */
    public function showAll()
    {
        $currentUser = $this->request->user ?? [];
        $userId      = (int) ($currentUser['id'] ?? 0);

        $statusId = $this->request->getGet('status_id');
        $typeId   = $this->request->getGet('pqrs_type_id');

        $filterUserId = $this->isPrivilegedUser($userId) ? null : $userId;

        $pqrsList = $this->pqrsModel->getWithDetails(
            $filterUserId,
            $statusId !== null && $statusId !== '' ? (int) $statusId : null,
            $typeId !== null && $typeId !== '' ? (int) $typeId : null
        );

        return $this->respondSuccess($pqrsList, 'PQRS obtenidas correctamente.');
    }

    /**
     * GET /api/pqrs/{id}
     */
    public function showId($id = null)
    {
        $currentUser = $this->request->user ?? [];
        $userId      = (int) ($currentUser['id'] ?? 0);

        $pqrs = $this->pqrsModel->getDetailById((int) $id);
        if (!$pqrs) {
            return $this->respondError('PQRS no encontrada.', 404);
        }

        if (!$this->isPrivilegedUser($userId) && (int) $pqrs['user_id'] !== $userId) {
            return $this->respondError('No tiene permisos para ver esta PQRS.', 403);
        }

        return $this->respondSuccess($pqrs, 'PQRS obtenida correctamente.');
    }

    /**
     * POST /api/pqrs
     * Body: { "pqrs_type_id": 1, "subject": "...", "description": "..." }
     */
    public function create()
    {
        $currentUser = $this->request->user ?? [];
        $userId      = (int) ($currentUser['id'] ?? 0);
        $input       = $this->request->getJSON(true);

        $required = ['pqrs_type_id', 'subject', 'description'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return $this->respondError("El campo {$field} es obligatorio.", 400);
            }
        }

        if (!$this->typeModel->find($input['pqrs_type_id'])) {
            return $this->respondError('Tipo de PQRS no encontrado.', 404);
        }

        $trackingNumber = $this->pqrsModel->generateTrackingNumber();

        $id = $this->pqrsModel->insert([
            'tracking_number' => $trackingNumber,
            'user_id'         => $userId,
            'pqrs_type_id'    => (int) $input['pqrs_type_id'],
            'pqrs_status_id'  => 1, // Radicada
            'subject'         => $input['subject'],
            'description'     => $input['description'],
        ]);

        $created = $this->pqrsModel->getDetailById((int) $id);

        return $this->respondSuccess($created, 'PQRS radicada correctamente.', 201);
    }

    /**
     * PUT /api/pqrs/{id}/status
     * Body: { "pqrs_status_id": 2, "assigned_to": 1 }
     */
    public function updateStatus($id = null)
    {
        $currentUser = $this->request->user ?? [];
        $userId      = (int) ($currentUser['id'] ?? 0);

        if (!$this->isPrivilegedUser($userId)) {
            return $this->respondError('No tiene permisos para cambiar el estado de la PQRS.', 403);
        }

        $pqrs = $this->pqrsModel->find($id);
        if (!$pqrs) {
            return $this->respondError('PQRS no encontrada.', 404);
        }

        $input = $this->request->getJSON(true);
        if (empty($input)) {
            return $this->respondError('No se enviaron datos para actualizar.', 400);
        }

        $data = [];
        if (isset($input['pqrs_status_id'])) {
            if (!$this->statusModel->find($input['pqrs_status_id'])) {
                return $this->respondError('Estado de PQRS no encontrado.', 404);
            }
            $data['pqrs_status_id'] = (int) $input['pqrs_status_id'];
        }

        if (array_key_exists('assigned_to', $input)) {
            if ($input['assigned_to'] !== null && !$this->userModel->find($input['assigned_to'])) {
                return $this->respondError('Usuario asignado no encontrado.', 404);
            }
            $data['assigned_to'] = $input['assigned_to'] !== null ? (int) $input['assigned_to'] : null;
        }

        if (empty($data)) {
            return $this->respondError('Debe enviar pqrs_status_id o assigned_to.', 400);
        }

        $this->pqrsModel->update($id, $data);
        $updated = $this->pqrsModel->getDetailById((int) $id);

        return $this->respondSuccess($updated, 'PQRS actualizada correctamente.');
    }

    /**
     * POST /api/pqrs/{id}/responses
     * Body: { "message": "..." }
     */
    public function addResponse($id = null)
    {
        $currentUser = $this->request->user ?? [];
        $userId      = (int) ($currentUser['id'] ?? 0);

        $pqrs = $this->pqrsModel->find($id);
        if (!$pqrs) {
            return $this->respondError('PQRS no encontrada.', 404);
        }

        if (!$this->isPrivilegedUser($userId) && (int) $pqrs['user_id'] !== $userId) {
            return $this->respondError('No tiene permisos para responder esta PQRS.', 403);
        }

        $input = $this->request->getJSON(true);
        if (empty($input['message'])) {
            return $this->respondError('El campo message es obligatorio.', 400);
        }

        $responseId = $this->responseModel->insert([
            'pqrs_id' => (int) $id,
            'user_id' => $userId,
            'message' => $input['message'],
        ]);

        $response = $this->responseModel->find($responseId);

        return $this->respondSuccess($response, 'Respuesta registrada correctamente.', 201);
    }
}

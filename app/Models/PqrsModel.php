<?php

namespace App\Models;

use CodeIgniter\Model;

class PqrsModel extends Model
{
    protected $table            = 'pqrs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tracking_number',
        'user_id',
        'pqrs_type_id',
        'pqrs_status_id',
        'assigned_to',
        'subject',
        'description',
    ];

    protected bool $allowEmptyInserts = false;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * Retorna PQRS con datos de tipo, estado, autor y asignado.
     */
    public function getWithDetails(?int $userId = null, ?int $statusId = null, ?int $typeId = null): array
    {
        $builder = $this->select(
            'pqrs.*, pqrs_type.name as type_name, pqrs_status.name as status_name, pqrs_status.color as status_color, '
            . 'u.username as user_username, u.email as user_email, '
            . 'assignee.username as assigned_username'
        )
            ->join('pqrs_type', 'pqrs_type.id = pqrs.pqrs_type_id')
            ->join('pqrs_status', 'pqrs_status.id = pqrs.pqrs_status_id')
            ->join('user as u', 'u.id = pqrs.user_id')
            ->join('user as assignee', 'assignee.id = pqrs.assigned_to', 'left');

        if ($userId !== null) {
            $builder->where('pqrs.user_id', $userId);
        }
        if ($statusId !== null) {
            $builder->where('pqrs.pqrs_status_id', $statusId);
        }
        if ($typeId !== null) {
            $builder->where('pqrs.pqrs_type_id', $typeId);
        }

        return $builder->orderBy('pqrs.id', 'DESC')->findAll();
    }

    /**
     * Retorna una PQRS por ID con detalle y respuestas.
     */
    public function getDetailById(int $id): ?array
    {
        $pqrs = $this->select(
            'pqrs.*, pqrs_type.name as type_name, pqrs_status.name as status_name, pqrs_status.color as status_color, '
            . 'u.username as user_username, u.email as user_email, '
            . 'assignee.username as assigned_username'
        )
            ->join('pqrs_type', 'pqrs_type.id = pqrs.pqrs_type_id')
            ->join('pqrs_status', 'pqrs_status.id = pqrs.pqrs_status_id')
            ->join('user as u', 'u.id = pqrs.user_id')
            ->join('user as assignee', 'assignee.id = pqrs.assigned_to', 'left')
            ->where('pqrs.id', $id)
            ->first();

        if (!$pqrs) {
            return null;
        }

        $responseModel     = new PqrsResponseModel();
        $pqrs['responses'] = $responseModel->getByPqrsId($id);

        return $pqrs;
    }

    /**
     * Genera un número de radicado único.
     */
    public function generateTrackingNumber(): string
    {
        $year = date('Y');
        do {
            $random         = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $trackingNumber = "PQRS-{$year}-{$random}";
            $exists         = $this->where('tracking_number', $trackingNumber)->first();
        } while ($exists);

        return $trackingNumber;
    }
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class PqrsResponseModel extends Model
{
    protected $table            = 'pqrs_response';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['pqrs_id','user_id','message'];

    protected bool $allowEmptyInserts = false;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    /**
     * Retorna todas las respuestas de una PQRS ordenadas cronológicamente.
     */
    public function getByPqrsId(int $pqrsId): array
    {
        return $this->select('pqrs_response.*, user.username as author_username, user.email as author_email')
            ->join('user', 'user.id = pqrs_response.user_id')
            ->where('pqrs_response.pqrs_id', $pqrsId)
            ->orderBy('pqrs_response.created_at', 'ASC')
            ->findAll();
    }
}

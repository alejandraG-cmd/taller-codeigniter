<?php

namespace App\Controllers\Catalog;

use App\Controllers\BaseApiController;
use App\Models\DocumentTypeModel;
use App\Models\PqrsStatusModel;
use App\Models\PqrsTypeModel;
use App\Models\UserStatusModel;

class CatalogController extends BaseApiController
{
    public function pqrsTypes()
    {
        $model = new PqrsTypeModel();
        return $this->respondSuccess($model->orderBy('id', 'ASC')->findAll(), 'Tipos de PQRS obtenidos correctamente.');
    }

    public function pqrsStatuses()
    {
        $model = new PqrsStatusModel();
        return $this->respondSuccess($model->orderBy('id', 'ASC')->findAll(), 'Estados de PQRS obtenidos correctamente.');
    }

    public function documentTypes()
    {
        $model = new DocumentTypeModel();
        return $this->respondSuccess($model->orderBy('id', 'ASC')->findAll(), 'Tipos de documento obtenidos correctamente.');
    }

    public function userStatuses()
    {
        $model = new UserStatusModel();
        return $this->respondSuccess($model->orderBy('id', 'ASC')->findAll(), 'Estados de usuario obtenidos correctamente.');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['entity_type', 'entity_id', 'external_system', 'external_id'])]
class ExternalReference extends Model
{
}

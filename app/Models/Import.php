<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'status', 'rows_imported', 'rows_skipped'])]
class Import extends Model
{
    use HasUuids;
}

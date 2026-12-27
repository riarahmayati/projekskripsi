<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('jenis_pupuk')]
#[Fillable(['nama'])]
class JenisPupuk extends Model
{
    //
}
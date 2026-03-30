<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientModel extends Model
{
    use HasFactory;

    protected $table = 'patients';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'cpf',
        'sus_card',
    ];
}

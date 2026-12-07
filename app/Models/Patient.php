<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\InsuranceType;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $medical_record_no
 * @property string|null $nik
 * @property string $full_name
 * @property string|null $birth_place
 * @property Carbon|null $birth_date
 * @property int|null $estimated_age
 * @property Gender $gender
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $blood_type
 * @property string|null $religion
 * @property string|null $marital_status
 * @property string|null $occupation
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_phone
 * @property InsuranceType $insurance_type
 * @property string|null $insurance_no
 * @property bool $is_incomplete
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'medical_record_no',
    'nik',
    'full_name',
    'birth_place',
    'birth_date',
    'estimated_age',
    'gender',
    'address',
    'phone',
    'email',
    'blood_type',
    'religion',
    'marital_status',
    'occupation',
    'emergency_contact_name',
    'emergency_contact_phone',
    'insurance_type',
    'insurance_no',
    'is_incomplete',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'estimated_age' => 'integer',
            'gender' => Gender::class,
            'insurance_type' => InsuranceType::class,
            'is_incomplete' => 'boolean',
        ];
    }
}

<?php

namespace App\Http\Controllers\Staff;

use App\Enums\PermissionName;
use App\Exceptions\DuplicateNikException;
use App\Exceptions\MedicalRecordNumberExhaustedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\PatientIndexRequest;
use App\Http\Requests\Staff\PatientRequest;
use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function __construct(private readonly PatientService $patients) {}

    public function index(PatientIndexRequest $request): Response
    {
        $this->authorize('viewAny', Patient::class);

        $filters = $this->filters($request->validated());
        $canViewFull = $request->user()->can(PermissionName::ViewFullPatient->value);

        $patients = $this->patients
            ->search($filters)
            ->through(fn (Patient $patient): array => $this->patients->listPayload($patient, $canViewFull));

        return Inertia::render('staff/patients/Index', [
            'patients' => $patients,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Patient::class);

        return Inertia::render('staff/patients/Create');
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $this->authorize('create', Patient::class);

        try {
            $patient = $this->patients->create($request->validated());
        } catch (DuplicateNikException $exception) {
            throw ValidationException::withMessages([
                'nik' => $exception->getMessage(),
            ]);
        } catch (MedicalRecordNumberExhaustedException $exception) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $exception->getMessage(),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pasien {$patient->full_name} berhasil didaftarkan dengan nomor rekam medis {$patient->medical_record_no}.",
        ]);

        return to_route('staff.patients.index');
    }

    public function edit(Patient $patient): Response
    {
        $this->authorize('update', $patient);

        return Inertia::render('staff/patients/Edit', [
            'patient' => $this->patients->detailPayload($patient),
            'canEditIdentity' => request()->user()->can('updateIdentity', $patient),
        ]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $this->authorize('update', $patient);

        if ($this->patients->identityIsChanged($patient, $request->validated())
            && ! $request->user()->can('updateIdentity', $patient)) {
            abort(403);
        }

        try {
            $this->patients->update($patient, $request->validated());
        } catch (DuplicateNikException $exception) {
            throw ValidationException::withMessages([
                'nik' => $exception->getMessage(),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data pasien berhasil diperbarui.',
        ]);

        return to_route('staff.patients.index');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{search: string, birth_date: string|null, per_page: int, sort: string, direction: 'asc'|'desc'}
     */
    private function filters(array $validated): array
    {
        return [
            'search' => is_string($validated['search'] ?? null) ? trim($validated['search']) : '',
            'birth_date' => is_string($validated['birth_date'] ?? null) ? $validated['birth_date'] : null,
            'per_page' => (int) ($validated['per_page'] ?? 10),
            'sort' => is_string($validated['sort'] ?? null) ? $validated['sort'] : 'full_name',
            'direction' => ($validated['direction'] ?? null) === 'desc' ? 'desc' : 'asc',
        ];
    }
}

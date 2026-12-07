<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DoctorIndexRequest;
use App\Http\Requests\Admin\DoctorRequest;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Services\DoctorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    public function __construct(private readonly DoctorService $doctors) {}

    public function index(DoctorIndexRequest $request): Response
    {
        $this->authorize('viewAny', Doctor::class);

        $filters = $this->filters($request->validated());

        $query = Doctor::query()
            ->with('clinic')
            ->when($filters['search'] !== '', fn (Builder $builder): Builder => $builder
                ->where(fn (Builder $search): Builder => $search
                    ->where('code', 'like', '%'.$filters['search'].'%')
                    ->orWhere('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('specialty', 'like', '%'.$filters['search'].'%')
                    ->orWhereHas('clinic', fn (Builder $clinic): Builder => $clinic
                        ->where('name', 'like', '%'.$filters['search'].'%'))))
            ->when($filters['status'] === 'active', fn (Builder $builder): Builder => $builder->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $builder): Builder => $builder->where('is_active', false))
            ->when($filters['clinic'] !== null, fn (Builder $builder): Builder => $builder->where('clinic_id', $filters['clinic']));

        $doctors = $query
            ->orderBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'code' => $doctor->code,
                'name' => $doctor->name,
                'specialty' => $doctor->specialty,
                'clinic' => $doctor->clinic === null ? null : [
                    'id' => $doctor->clinic->id,
                    'name' => $doctor->clinic->name,
                ],
                'is_active' => $doctor->is_active,
            ]);

        return Inertia::render('admin/doctors/Index', [
            'doctors' => $doctors,
            'clinics' => $this->clinicOptions(),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Doctor::class);

        return Inertia::render('admin/doctors/Create', [
            'clinics' => $this->clinicOptions(),
        ]);
    }

    public function store(DoctorRequest $request): RedirectResponse
    {
        $this->authorize('create', Doctor::class);

        $doctor = $this->doctors->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Dokter {$doctor->name} berhasil ditambahkan.",
        ]);

        return to_route('admin.doctors.index');
    }

    public function edit(Doctor $doctor): Response
    {
        $this->authorize('update', $doctor);

        return Inertia::render('admin/doctors/Edit', [
            'doctor' => [
                'id' => $doctor->id,
                'code' => $doctor->code,
                'name' => $doctor->name,
                'specialty' => $doctor->specialty,
                'clinic_id' => $doctor->clinic_id,
                'is_active' => $doctor->is_active,
            ],
            'clinics' => $this->clinicOptions($doctor),
        ]);
    }

    public function update(DoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $this->doctors->update($doctor, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data dokter berhasil diperbarui.',
        ]);

        return to_route('admin.doctors.index');
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        $this->authorize('delete', $doctor);

        $this->doctors->delete($doctor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Dokter {$doctor->name} berhasil dihapus. Jadwal praktiknya tetap tersimpan.",
        ]);

        return to_route('admin.doctors.index');
    }

    /**
     * Active clinics are selectable. When editing a doctor whose clinic has
     * become inactive, the current clinic stays visible so the relation is not
     * silently changed.
     *
     * @return array<int, array{id: int, code: string, name: string, is_active: bool}>
     */
    private function clinicOptions(?Doctor $doctor = null): array
    {
        $clinics = Clinic::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($doctor !== null && ! $clinics->contains(fn (Clinic $clinic): bool => $clinic->id === $doctor->clinic_id)) {
            $currentClinic = Clinic::withTrashed()->find($doctor->clinic_id);

            if ($currentClinic !== null) {
                $clinics->push($currentClinic);
            }
        }

        return $clinics
            ->map(fn (Clinic $clinic): array => [
                'id' => $clinic->id,
                'code' => $clinic->code,
                'name' => $clinic->name,
                'is_active' => $clinic->is_active,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{search: string, status: string, clinic: int|null, per_page: int, sort: string, direction: 'asc'|'desc'}
     */
    private function filters(array $validated): array
    {
        return [
            'search' => is_string($validated['search'] ?? null) ? trim($validated['search']) : '',
            'status' => is_string($validated['status'] ?? null) ? $validated['status'] : 'all',
            'clinic' => isset($validated['clinic']) ? (int) $validated['clinic'] : null,
            'per_page' => (int) ($validated['per_page'] ?? 10),
            'sort' => is_string($validated['sort'] ?? null) ? $validated['sort'] : 'name',
            'direction' => ($validated['direction'] ?? null) === 'desc' ? 'desc' : 'asc',
        ];
    }
}

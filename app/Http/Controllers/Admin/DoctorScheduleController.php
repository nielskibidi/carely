<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DoctorScheduleIndexRequest;
use App\Http\Requests\Admin\DoctorScheduleRequest;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Services\DoctorScheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DoctorScheduleController extends Controller
{
    public function __construct(private readonly DoctorScheduleService $schedules) {}

    public function index(DoctorScheduleIndexRequest $request): Response
    {
        $this->authorize('viewAny', DoctorSchedule::class);

        $filters = $this->filters($request->validated());

        $query = DoctorSchedule::query()
            ->with('doctor.clinic')
            ->whereHas('doctor')
            ->when($filters['search'] !== '', fn (Builder $builder): Builder => $builder
                ->whereHas('doctor', fn (Builder $doctor): Builder => $doctor
                    ->where('code', 'like', '%'.$filters['search'].'%')
                    ->orWhere('name', 'like', '%'.$filters['search'].'%')))
            ->when($filters['doctor'] !== null, fn (Builder $builder): Builder => $builder->where('doctor_id', $filters['doctor']))
            ->when($filters['clinic'] !== null, fn (Builder $builder): Builder => $builder
                ->whereHas('doctor', fn (Builder $doctor): Builder => $doctor->where('clinic_id', $filters['clinic'])))
            ->when($filters['day'] !== null, fn (Builder $builder): Builder => $builder->where('day_of_week', $filters['day']));

        $schedules = $query
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(function (DoctorSchedule $schedule): array {
                $doctor = $schedule->doctor;
                $clinic = $doctor?->clinic;

                return [
                    'id' => $schedule->id,
                    'doctor' => $doctor === null ? null : [
                        'id' => $doctor->id,
                        'code' => $doctor->code,
                        'name' => $doctor->name,
                    ],
                    'clinic' => $clinic === null ? null : [
                        'id' => $clinic->id,
                        'name' => $clinic->name,
                    ],
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'quota' => $schedule->quota,
                    'slot_minutes' => $schedule->slot_minutes,
                ];
            });

        return Inertia::render('admin/schedules/Index', [
            'schedules' => $schedules,
            'doctors' => $this->doctorFilterOptions(),
            'clinics' => $this->clinicFilterOptions(),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', DoctorSchedule::class);

        return Inertia::render('admin/schedules/Create', [
            'doctors' => $this->doctorOptions(),
        ]);
    }

    public function store(DoctorScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', DoctorSchedule::class);

        $schedule = $this->schedules->create($request->validated());
        $schedule->loadMissing('doctor');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Jadwal praktik '.$schedule->doctor->name.' berhasil ditambahkan.',
        ]);

        return to_route('admin.schedules.index');
    }

    public function edit(DoctorSchedule $schedule): Response
    {
        $this->authorize('update', $schedule);

        return Inertia::render('admin/schedules/Edit', [
            'schedule' => [
                'id' => $schedule->id,
                'doctor_id' => $schedule->doctor_id,
                'day_of_week' => $schedule->day_of_week,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'quota' => $schedule->quota,
                'slot_minutes' => $schedule->slot_minutes,
            ],
            'doctors' => $this->doctorOptions($schedule),
        ]);
    }

    public function update(DoctorScheduleRequest $request, DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $this->schedules->update($schedule, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Jadwal praktik berhasil diperbarui.',
        ]);

        return to_route('admin.schedules.index');
    }

    public function destroy(DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);

        $this->schedules->delete($schedule);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Jadwal praktik berhasil dihapus.',
        ]);

        return to_route('admin.schedules.index');
    }

    /**
     * Active doctors are selectable. When editing a schedule whose doctor has
     * become inactive, the current doctor stays visible so the relation is not
     * silently changed.
     *
     * @return array<int, array{id: int, code: string, name: string, clinic: string|null}>
     */
    private function doctorOptions(?DoctorSchedule $schedule = null): array
    {
        $doctors = Doctor::query()
            ->with('clinic')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($schedule !== null && ! $doctors->contains(fn (Doctor $doctor): bool => $doctor->id === $schedule->doctor_id)) {
            $currentDoctor = Doctor::withTrashed()->with('clinic')->find($schedule->doctor_id);

            if ($currentDoctor !== null) {
                $doctors->push($currentDoctor);
            }
        }

        return $doctors
            ->map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'code' => $doctor->code,
                'name' => $doctor->name,
                'clinic' => $doctor->clinic?->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: int, code: string, name: string}>
     */
    private function doctorFilterOptions(): array
    {
        return Doctor::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'code' => $doctor->code,
                'name' => $doctor->name,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function clinicFilterOptions(): array
    {
        return Clinic::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Clinic $clinic): array => [
                'id' => $clinic->id,
                'name' => $clinic->name,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{search: string, doctor: int|null, clinic: int|null, day: int|null, per_page: int, sort: string, direction: 'asc'|'desc'}
     */
    private function filters(array $validated): array
    {
        return [
            'search' => is_string($validated['search'] ?? null) ? trim($validated['search']) : '',
            'doctor' => isset($validated['doctor']) ? (int) $validated['doctor'] : null,
            'clinic' => isset($validated['clinic']) ? (int) $validated['clinic'] : null,
            'day' => isset($validated['day']) ? (int) $validated['day'] : null,
            'per_page' => (int) ($validated['per_page'] ?? 10),
            'sort' => is_string($validated['sort'] ?? null) ? $validated['sort'] : 'day_of_week',
            'direction' => ($validated['direction'] ?? null) === 'desc' ? 'desc' : 'asc',
        ];
    }
}

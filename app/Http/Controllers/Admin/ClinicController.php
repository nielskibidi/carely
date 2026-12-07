<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ClinicInUseException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClinicIndexRequest;
use App\Http\Requests\Admin\ClinicRequest;
use App\Models\Clinic;
use App\Services\ClinicService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClinicController extends Controller
{
    public function __construct(private readonly ClinicService $clinics) {}

    public function index(ClinicIndexRequest $request): Response
    {
        $this->authorize('viewAny', Clinic::class);

        $filters = $this->filters($request->validated());

        $query = Clinic::query()
            ->when($filters['search'] !== '', fn (Builder $builder): Builder => $builder
                ->where(fn (Builder $search): Builder => $search
                    ->where('code', 'like', '%'.$filters['search'].'%')
                    ->orWhere('name', 'like', '%'.$filters['search'].'%')))
            ->when($filters['status'] === 'active', fn (Builder $builder): Builder => $builder->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $builder): Builder => $builder->where('is_active', false));

        $clinics = $query
            ->orderBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Clinic $clinic): array => [
                'id' => $clinic->id,
                'code' => $clinic->code,
                'name' => $clinic->name,
                'is_active' => $clinic->is_active,
            ]);

        return Inertia::render('admin/clinics/Index', [
            'clinics' => $clinics,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Clinic::class);

        return Inertia::render('admin/clinics/Create');
    }

    public function store(ClinicRequest $request): RedirectResponse
    {
        $this->authorize('create', Clinic::class);

        $clinic = $this->clinics->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Poli {$clinic->name} berhasil ditambahkan.",
        ]);

        return to_route('admin.clinics.index');
    }

    public function edit(Clinic $clinic): Response
    {
        $this->authorize('update', $clinic);

        return Inertia::render('admin/clinics/Edit', [
            'clinic' => [
                'id' => $clinic->id,
                'code' => $clinic->code,
                'name' => $clinic->name,
                'is_active' => $clinic->is_active,
            ],
        ]);
    }

    public function update(ClinicRequest $request, Clinic $clinic): RedirectResponse
    {
        $this->authorize('update', $clinic);

        $this->clinics->update($clinic, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data poli berhasil diperbarui.',
        ]);

        return to_route('admin.clinics.index');
    }

    public function destroy(Clinic $clinic): RedirectResponse
    {
        $this->authorize('delete', $clinic);

        try {
            $this->clinics->delete($clinic);
        } catch (ClinicInUseException $exception) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $exception->getMessage(),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Poli {$clinic->name} berhasil dihapus.",
        ]);

        return to_route('admin.clinics.index');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{search: string, status: string, per_page: int, sort: string, direction: 'asc'|'desc'}
     */
    private function filters(array $validated): array
    {
        return [
            'search' => is_string($validated['search'] ?? null) ? trim($validated['search']) : '',
            'status' => is_string($validated['status'] ?? null) ? $validated['status'] : 'all',
            'per_page' => (int) ($validated['per_page'] ?? 10),
            'sort' => is_string($validated['sort'] ?? null) ? $validated['sort'] : 'name',
            'direction' => ($validated['direction'] ?? null) === 'desc' ? 'desc' : 'asc',
        ];
    }
}

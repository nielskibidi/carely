<?php

namespace App\Http\Responses;

use App\Services\RoleNavigationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RegisterResponse implements RegisterResponseContract
{
    public function __construct(private readonly RoleNavigationService $navigation) {}

    /**
     * New self-registered accounts have no role yet, so they land on the safe
     * public page with a clear message instead of a forbidden dashboard.
     */
    public function toResponse($request): Response
    {
        /** @var Request $request */
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        $user = $request->user();

        if (! $this->navigation->hasKnownRole($user)) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'Akun berhasil dibuat. Akun Anda belum memiliki akses. Hubungi petugas pendaftaran.',
            ]);
        }

        return redirect()->to($this->navigation->homeUrl($user));
    }
}

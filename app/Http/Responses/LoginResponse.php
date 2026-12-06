<?php

namespace App\Http\Responses;

use App\Services\RoleNavigationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function __construct(private readonly RoleNavigationService $navigation) {}

    /**
     * Send the user to the start page that belongs to their role.
     */
    public function toResponse($request): Response
    {
        /** @var Request $request */
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $user = $request->user();

        if (! $this->navigation->hasKnownRole($user)) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Akun Anda belum memiliki peran yang dikenali. Hubungi petugas pendaftaran.',
            ]);

            // Do not honor an intended URL: the account cannot open app pages
            // until an administrator assigns a role.
            return redirect()->to($this->navigation->homeUrl($user));
        }

        return redirect()->intended($this->navigation->homeUrl($user));
    }
}

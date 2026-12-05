<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Cita;
use App\Models\Reporte;
use App\Services\ArchivoPrivadoService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(
        ProfileDeleteRequest $request,
        ArchivoPrivadoService $archivos
    ): RedirectResponse {
        $user = $request->user();

        Auth::logout();

        DB::transaction(function () use ($user, $archivos) {
            $reportes = Reporte::query()
                ->whereIn(
                    'cita_id',
                    Cita::withTrashed()
                        ->where('user_id', $user->id)
                        ->select('id')
                )
                ->get();

            foreach ($reportes as $reporte) {
                $ruta = $reporte->ruta;

                $archivos->eliminarReporte($reporte);

                DB::afterCommit(function () use ($archivos, $ruta) {
                    $archivos->procesarEliminacion($ruta);
                });
            }

            $user->delete();
        });

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}

<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\SolicitudIngresoPanel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SesionPanelController extends Controller
{
    public function formulario(): View
    {
        return view('panel.sesion.ingresar');
    }

    public function iniciar(SolicitudIngresoPanel $solicitud): RedirectResponse
    {
        $credenciales = $solicitud->safe()->only(['email', 'password']);

        if (! Auth::attempt($credenciales, $solicitud->boolean('remember'))) {
            return back()
                ->withInput($solicitud->only('email'))
                ->withErrors(['email' => 'El correo o la contraseña no son correctos.']);
        }

        $solicitud->session()->regenerate();

        if (! $solicitud->user()->tieneAccesoAlPanel()) {
            Auth::logout();
            $solicitud->session()->invalidate();
            $solicitud->session()->regenerateToken();

            return back()
                ->withInput($solicitud->only('email'))
                ->withErrors(['email' => 'Tu cuenta no tiene una sucursal asignada. Pide al Administrador que la configure.']);
        }

        return redirect()->intended(route('panel.inicio'));
    }

    public function cerrar(Request $solicitud): RedirectResponse
    {
        Auth::logout();

        $solicitud->session()->invalidate();
        $solicitud->session()->regenerateToken();

        return redirect()->route('panel.ingresar');
    }
}

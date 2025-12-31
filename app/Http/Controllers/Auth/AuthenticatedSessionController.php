<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class AuthenticatedSessionController extends Controller
{
    // Bloqueos progresivos (segundos)
    private const BLOQUEO_1     = 10;
    private const BLOQUEO_2     = 20;
    private const BLOQUEO_3     = 30;
    private const BLOQUEO_TOPE  = 30;   // Tope (4to en adelante)
    private const DECAY_PERIOD  = 3600; // Mantener registro de fallos en caché (segundos) -> 1 hora

    /**
     * Mostrar login
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Iniciar sesión
     */
    public function store(Request $request)
    {
        $ip  = $request->ip();
        $key = $this->getCacheKey($ip);

        // Guardar la IP en cache si no existe (para "recordar" intentos posteriores)
        $this->ensureIpCacheExists($key);

        //  Revisar bloqueo
        if ($this->estaBloqueado($key)) {
            return $this->redirigirBloqueo($ip, $key);
        }

        // 2 Validación de credenciales
        $credentials = $request->validate([
            'rut'      => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        //  Intentar login
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->bloquearIp($key);
            return $this->redirigirBloqueo($ip, $key);
        }

        // Login exitoso → resetear intentos
        $request->session()->regenerate();
        Cache::forget($key);

        $user = Auth::user();

        //  Verificar estado del usuario
        if ($user->usu_estado != 1) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'status' => 'Tu cuenta está inactiva.',
            ]);
        }

        //  Redirección final
        return redirect()->intended(route('dashboard'));
    }

    /**
     * Cerrar sesión
     */
    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Obtener la key de bloqueo para la IP
     */
    private function getCacheKey(string $ip): string
    {
        return "login_bloqueo_{$ip}";
    }

    /**
     * Asegura que exista una entrada en cache para la IP (fallos = 0 inicialmente).
     */
    private function ensureIpCacheExists(string $key): void
    {
        if (!Cache::has($key)) {
            Cache::put($key, [
                'fallos'    => 0,
                'expira_en' => 0,
                'tiempo'    => 0,
                'ultimo'    => time(),
            ], now()->addSeconds(self::DECAY_PERIOD));
        }
    }

    /**
     * Determina si la IP está actualmente bloqueada (expira_en > now).
     * NOTA: No borramos la entrada cuando expira — queremos conservar 'fallos'
     * durante DECAY_PERIOD para que la siguiente falla escale a 20, 30, etc.
     */
    private function estaBloqueado(string $key): bool
    {
        $data = Cache::get($key);

        if (!$data || !is_array($data)) {
            return false;
        }

        return (isset($data['expira_en']) && (int)$data['expira_en'] > time());
    }

    /**
     * Incrementa fallos y establece bloqueo progresivo: 10 -> 20 -> 30 -> 30 (tope).
     * Los datos se guardan con TTL = DECAY_PERIOD para conservar historial.
     */
    private function bloquearIp(string $key): void
    {
        $now  = time();
        $data = Cache::get($key, [
            'fallos'    => 0,
            'expira_en' => 0,
            'tiempo'    => 0,
            'ultimo'    => $now,
        ]);

        // Incrementar fallos (aunque el bloqueo anterior haya expirado)
        $fallosPrev = (int)($data['fallos'] ?? 0);
        $fallos = $fallosPrev + 1;

        // Determinar tiempo según número de fallos
        if ($fallos === 1) {
            $tiempo = self::BLOQUEO_1;
        } elseif ($fallos === 2) {
            $tiempo = self::BLOQUEO_2;
        } elseif ($fallos === 3) {
            $tiempo = self::BLOQUEO_3;
        } else {
            $tiempo = self::BLOQUEO_TOPE;
        }

        $expiraEn = $now + $tiempo;

        // Guardar con TTL largo para conservar el conteo de fallos
        Cache::put($key, [
            'fallos'    => $fallos,
            'expira_en' => $expiraEn,
            'tiempo'    => $tiempo,
            'ultimo'    => $now,
        ], now()->addSeconds(self::DECAY_PERIOD));
    }

    /**
     * Redirigir a la vista de bloqueo con tiempo restante real
     */
    private function redirigirBloqueo(string $ip, string $key)
    {
        $tiempoRestante = 0;
        $data = Cache::get($key);

        if ($data && isset($data['expira_en'])) {
            $tiempoRestante = max(0, (int)$data['expira_en'] - time());
        }

        return redirect()->route('bloqueado', [
            'ip'     => $ip,
            'tiempo' => $tiempoRestante,
        ]);
    }
}

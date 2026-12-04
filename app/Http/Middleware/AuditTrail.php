<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mencatat aksi yang mengubah data (POST/PUT/PATCH/DELETE) oleh user
 * yang sudah login, sebagai audit trail sederhana.
 */
class AuditTrail
{
    private const METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->user() || ! in_array($request->method(), self::METHODS, true)) {
            return $response;
        }

        try {
            [$subjectType, $subjectId] = $this->subject($request);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'role' => $request->user()->role,
                'method' => $request->method(),
                'route' => $request->route()?->getName(),
                'path' => mb_substr($request->path(), 0, 255),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'ip_address' => $request->ip(),
            ]);
        } catch (Throwable $exception) {
            // Jangan pernah menggagalkan request hanya karena audit log.
            report($exception);
        }

        return $response;
    }

    /**
     * Ambil model pertama dari parameter route sebagai subjek audit.
     *
     * @return array{0: ?string, 1: ?int}
     */
    private function subject(Request $request): array
    {
        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model) {
                $kunci = $parameter->getKey();

                if (is_int($kunci)) {
                    return [$parameter::class, $kunci];
                }

                return [$parameter::class, is_numeric($kunci) ? (int) $kunci : null];
            }
        }

        return [null, null];
    }
}

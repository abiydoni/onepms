<?php

namespace App\Filters;

use App\Libraries\SecurityGuard;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Protects /internal/super-admin/* endpoints so only the standalone
 * SuperAdmin deployment can call them using a shared secret key
 * (and optional IP whitelist).
 */
class InternalApiFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expectedKey = trim((string) (env('SA_API_KEY') ?: env('INTERNAL_API_KEY') ?: ''));
        if ($expectedKey === '') {
            return service('response')
                ->setStatusCode(503)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Internal API is not configured (SA_API_KEY / INTERNAL_API_KEY is empty).',
                ]);
        }

        // Optional IP whitelist (comma-separated, e.g. "127.0.0.1,10.0.0.5")
        $allowedIpsRaw = trim((string) (env('INTERNAL_API_ALLOWED_IPS') ?? ''));
        if ($allowedIpsRaw !== '') {
            $clientIp   = SecurityGuard::getClientIp($request);
            $allowedIps = array_values(array_filter(array_map('trim', explode(',', $allowedIpsRaw))));
            if (! in_array($clientIp, $allowedIps, true)) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Forbidden: IP not allowed for Internal API.',
                    ]);
            }
        }

        $providedKey = trim((string) (
            $request->getHeaderLine('X-Internal-Api-Key')
            ?: $request->getHeaderLine('X-SA-Api-Key')
        ));
        if ($providedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Unauthorized: invalid internal API key.',
                ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}


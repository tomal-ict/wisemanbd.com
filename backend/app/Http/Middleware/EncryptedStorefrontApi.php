<?php

namespace App\Http\Middleware;

use App\Services\EncryptedTransportService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EncryptedStorefrontApi
{
    /** @var EncryptedTransportService */
    private $transport;

    public function __construct(EncryptedTransportService $transport)
    {
        $this->transport = $transport;
    }

    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('X-Wm-Token') ?: $request->query('_wm_token');
        $tokenInfo = $this->transport->verifyToken(is_string($token) ? $token : null);

        if (!$tokenInfo) {
            return response()->json([
                'success' => false,
                'code'    => 'WM_TOKEN_INVALID',
                'message' => 'Security token is invalid or expired.',
            ], 403);
        }

        $method = strtoupper($request->method());
        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            $body = $request->all();
            if (!isset($body['_wm_enc'])) {
                $rawJson = json_decode((string) $request->getContent(), true);
                if (is_array($rawJson)) {
                    $body = $rawJson;
                }
            }

            if (!is_array($body) || ($body['_wm_enc'] ?? null) !== EncryptedTransportService::ENVELOPE_VERSION) {
                return response()->json([
                    'success' => false,
                    'code'    => 'WM_PLAIN_REJECTED',
                    'message' => 'Encrypted envelope required.',
                ], 403);
            }

            $decrypted = $this->transport->decryptEnvelope($body, $tokenInfo['seed'], $tokenInfo['nonce']);
            if ($decrypted === null) {
                return response()->json([
                    'success' => false,
                    'code'    => 'WM_TAMPER_REJECTED',
                    'message' => 'Encrypted payload verification failed.',
                ], 403);
            }

            $request->replace($decrypted);
        }

        $response = $next($request);

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $encrypted = $this->transport->encryptPayload($data, $tokenInfo['seed'], $tokenInfo['nonce']);
            $response->setData($encrypted);
            $response->headers->set('X-Wm-Encrypted', '1');
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return $response;
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class FilamentScreenProfiler
{
    public function __construct(
        private readonly Kernel $kernel,
    ) {
    }

    /**
     * @param  array<string, string>  $screens
     * @return array<int, array<string, int|string|float>>
     */
    public function profile(User $user, array $screens): array
    {
        $results = [];

        foreach ($screens as $label => $path) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            auth()->guard('web')->login($user);

            $request = Request::create($path, 'GET');
            $request->setLaravelSession(app('session')->driver());
            $request->headers->set('Accept', 'text/html');
            $request->setUserResolver(fn () => $user);

            $startedAt = hrtime(true);
            /** @var Response $response */
            $response = $this->kernel->handle($request);
            $elapsedMs = (hrtime(true) - $startedAt) / 1_000_000;
            $this->kernel->terminate($request, $response);
            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            $results[] = [
                'screen' => $label,
                'path' => $path,
                'status' => $response->getStatusCode(),
                'time_ms' => round($elapsedMs, 2),
                'sql_time_ms' => round(collect($queries)->sum('time'), 2),
                'query_count' => count($queries),
                'response_kb' => round(strlen($response->getContent()) / 1024, 2),
            ];
        }

        auth()->guard('web')->logout();

        return $results;
    }
}

<?php

namespace Tests\Support;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Programmable stand-in for graph.facebook.com.
 *
 *   $graph->on('POST', '123/media', ['id' => 'c1']);            // always
 *   $graph->queue('GET', 'c1', [['status_code' => 'IN_PROGRESS'], ['status_code' => 'FINISHED']]);
 *
 * Paths are matched without the version prefix. Every request is recorded.
 */
class FakeGraph
{
    /** @var array<string, array{responses: list<mixed>, repeat: bool}> */
    private array $routes = [];

    /** @var list<array{method: string, path: string, data: array, headers: array}> */
    public array $requests = [];

    public static function install(): self
    {
        $graph = new self;
        Http::fake(fn (Request $request) => $graph->handle($request));

        return $graph;
    }

    public function on(string $method, string $path, array|Closure $response, int $status = 200): self
    {
        $this->routes[strtoupper($method).' '.$path] = ['responses' => [[$response, $status]], 'repeat' => true];

        return $this;
    }

    public function queue(string $method, string $path, array $responses): self
    {
        $this->routes[strtoupper($method).' '.$path] = ['responses' => array_map(fn ($r) => [$r, 200], $responses), 'repeat' => false];

        return $this;
    }

    public function error(string $method, string $path, int $code, string $message = 'Error', int $status = 400, ?bool $transient = null): self
    {
        return $this->on($method, $path, ['error' => array_filter(['message' => $message, 'code' => $code, 'is_transient' => $transient], fn ($v) => $v !== null)], $status);
    }

    /** @return list<array{method: string, path: string, data: array, headers: array}> */
    public function sent(string $method, string $path): array
    {
        return array_values(array_filter($this->requests, fn ($r) => $r['method'] === strtoupper($method) && $r['path'] === $path));
    }

    public function handle(Request $request): PromiseInterface
    {
        $url = parse_url($request->url());
        $path = preg_replace('#^/v\d+\.\d+/#', '', $url['path'] ?? '');
        if (($url['host'] ?? '') === 'rupload.facebook.com') {
            $path = 'rupload/'.basename($path);
        }

        parse_str($url['query'] ?? '', $query);
        $body = [];
        parse_str((string) $request->body(), $body);

        $this->requests[] = [
            'method' => $request->method(),
            'path' => $path,
            'data' => $request->method() === 'GET' ? $query : $body,
            'headers' => $request->headers(),
        ];

        $key = $request->method().' '.$path;

        if (! isset($this->routes[$key])) {
            return Http::response(['error' => ['message' => "FakeGraph: no route for {$key}", 'code' => 100]], 400);
        }

        $route = &$this->routes[$key];
        [$response, $status] = $route['repeat'] ? $route['responses'][0] : (array_shift($route['responses']) ?? [['error' => ['message' => "FakeGraph: {$key} exhausted", 'code' => 100]], 400]);

        if ($response instanceof Closure) {
            $response = $response($request);
        }

        return Http::response($response, $status);
    }
}

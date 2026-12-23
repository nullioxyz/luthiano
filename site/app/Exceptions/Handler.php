<?php

namespace App\Exceptions;

use App\Services\CatalogService;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // Página 404 com o visual do site. Painel, arquivos e chamadas de dados ficam com a resposta padrão.
        $this->renderable(function (NotFoundHttpException $error, Request $request) {
            if (! $request->isMethod('GET') || $request->expectsJson() || $request->is('gestao', 'gestao/*', 'media/*', 'build/*', 'images/*')) {
                return null;
            }

            return Inertia::render('Site/NotFound', [
                ...app(CatalogService::class)->layout(),
                'meta_title' => config('site.titles.page_not_found'),
            ])->toResponse($request)->setStatusCode(404);
        });
    }
}

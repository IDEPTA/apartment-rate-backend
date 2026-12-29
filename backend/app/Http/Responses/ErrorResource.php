<?php

namespace App\Http\Responses;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Единый формат ошибок API.
 * Shared API error response format.
 */
class ErrorResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Формирует безопасное тело ответа об ошибке.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $exception = $this->resource;
        $status = $this->statusCode();

        $message = match (true) {
            $exception instanceof ValidationException => $exception->getMessage(),
            $status === 503 => 'Сервис временно недоступен.',
            $status >= 500 => 'Не удалось выполнить запрос.',
            $exception instanceof HttpExceptionInterface
                && $exception->getMessage() !== '' => $exception->getMessage(),
            default => Response::$statusTexts[$status] ?? 'Не удалось выполнить запрос.',
        };

        $data = [
            'message' => $message,
            'success' => false,
        ];

        if ($exception instanceof ValidationException) {
            $data['errors'] = $exception->errors();
        }

        return $data;
    }

    /**
     * Определяет HTTP-статус по типу исключения.
     *
     * @return int
     */
    protected function statusCode(): int
    {
        $exception = $this->resource;

        return match (true) {
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => $exception->status() ?? 403,
            $exception instanceof ModelNotFoundException,
            $exception instanceof FileNotFoundException => 404,
            $exception instanceof ValidationException => $exception->status,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
    }

    /**
     * Устанавливает статус и заголовки ответа, регистрирует серверные ошибки.
     *
     * @param Request $request
     * @param JsonResponse $response
     *
     * @return void
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        $exception = $this->resource;
        $status = $this->statusCode();

        if ($status >= 500) {
            report($exception);
        }

        $response->setStatusCode($status);

        if ($exception instanceof HttpExceptionInterface) {
            $response->headers->add($exception->getHeaders());
        }
    }
}

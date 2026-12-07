<?php

declare(strict_types=1);

namespace app\controllers;

use Throwable;
use Yii;
use yii\base\ErrorHandler;
use yii\web\Application;
use yii\web\HttpException;
use yii\web\Response;

/**
 * Единый JSON-ответ об ошибках: 422/404/500 в формате {error: {code, message, details?}}.
 */
final class JsonErrorHandler extends ErrorHandler
{
    /**
     * @param Throwable $exception
     */
    protected function renderException($exception): void
    {
        /** @var Application $app */
        $app = Yii::$app;
        $request = $app->getRequest();
        $status = $exception instanceof HttpException ? $exception->statusCode : 500;

        // Verb-правило не совпадает при другом методе, и запрос доходит до 404.
        if ($status === 404
            && strtoupper($request->getMethod()) !== 'POST'
            && trim($request->getPathInfo(), '/') === 'api/cart/calculate'
        ) {
            $status = 405;
            $app->getResponse()->getHeaders()->set('Allow', 'POST');
        }

        $codes = [
            400 => 'bad_request',
            401 => 'unauthorized',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            422 => 'validation_failed',
            500 => 'internal_error',
        ];

        $response = $app->getResponse();
        $response->setStatusCode($status);
        $response->format = Response::FORMAT_JSON;
        $message = match ($status) {
            405 => 'Метод не поддерживается',
            default => $status >= 500 ? 'Внутренняя ошибка сервера' : $exception->getMessage(),
        };
        $response->data = [
            'error' => [
                'code' => $codes[$status] ?? 'error',
                'message' => $message,
            ],
        ];
        $response->send();
    }
}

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
        $status = $exception instanceof HttpException ? $exception->statusCode : 500;
        $codes = [
            400 => 'bad_request',
            401 => 'unauthorized',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            422 => 'validation_failed',
            500 => 'internal_error',
        ];

        /** @var Application $app */
        $app = Yii::$app;
        $response = $app->getResponse();
        $response->setStatusCode($status);
        $response->format = Response::FORMAT_JSON;
        $response->data = [
            'error' => [
                'code' => $codes[$status] ?? 'error',
                'message' => $status >= 500 ? 'Внутренняя ошибка сервера' : $exception->getMessage(),
            ],
        ];
        $response->send();
    }
}

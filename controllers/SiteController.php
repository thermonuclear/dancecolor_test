<?php

declare(strict_types=1);

namespace app\controllers;

use yii\web\Controller;

/**
 * Временная заглушка страницы корзины (фронтенд появится на этапе 6).
 */
final class SiteController extends Controller
{
    public function actionIndex(): string
    {
        return '<h1>Корзина</h1>';
    }
}

<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use yii\web\Application;
use yii\web\Controller;

/**
 * Оболочка страницы корзины: готовый Vue-бандл либо временная заглушка.
 */
final class SiteController extends Controller
{
    public function actionIndex(): string
    {
        $bundle = dirname(__DIR__) . '/web/app/index.html';
        if (is_file($bundle)) {
            /** @var Application $app */
            $app = Yii::$app;
            $app->getResponse()->getHeaders()->set('Content-Type', 'text/html; charset=UTF-8');

            return (string) file_get_contents($bundle);
        }

        return '<h1>Корзина</h1>';
    }
}

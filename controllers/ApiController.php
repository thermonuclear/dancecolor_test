<?php

declare(strict_types=1);

namespace app\controllers;

use app\forms\CartRequestForm;
use app\services\CartCalculator;
use app\services\CartException;
use app\services\CatalogService;
use Yii;
use yii\base\Module;
use yii\filters\VerbFilter;
use yii\web\Application;
use yii\web\Controller;
use yii\web\Response;

/**
 * Тонкий API-слой: разбор запроса, форма, сервис, JSON-ответ.
 */
final class ApiController extends Controller
{
    /**
     * @param string $id
     * @param Module $module
     * @param array<string, mixed> $config
     */
    public function __construct(
        $id,
        $module,
        private readonly CartCalculator $calculator,
        private readonly CatalogService $catalogService,
        private readonly CartRequestForm $form,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'catalog' => ['GET'],
                    'calculate' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action): bool
    {
        // JSON API без CSRF; для страниц проверка остаётся включённой.
        $this->enableCsrfValidation = false;
        /** @var Application $app */
        $app = Yii::$app;
        $app->getResponse()->format = Response::FORMAT_JSON;

        return parent::beforeAction($action);
    }

    /**
     * POST /api/cart/calculate.
     *
     * @return array<string, mixed>
     */
    public function actionCalculate(): array
    {
        /** @var Application $app */
        $app = Yii::$app;
        $body = $app->getRequest()->getBodyParams();
        $this->form->load(is_array($body) ? $body : [], '');

        if (!$this->form->validate()) {
            return $this->error(422, 'validation_failed', 'Некорректные данные запроса', $this->form->getErrors());
        }

        try {
            return $this->calculator->calculate($this->form->toCartInput())->toArray();
        } catch (CartException $exception) {
            return $this->error(422, $exception->errorCode, $exception->getMessage(), $exception->details);
        }
    }

    /**
     * GET /api/catalog.
     *
     * @return array<string, mixed>
     */
    public function actionCatalog(): array
    {
        return $this->catalogService->getCatalog();
    }

    /**
     * @param array<string, mixed> $details
     * @return array<string, mixed>
     */
    private function error(int $status, string $code, string $message, array $details = []): array
    {
        /** @var Application $app */
        $app = Yii::$app;
        $app->getResponse()->setStatusCode($status);

        $error = ['code' => $code, 'message' => $message];
        if ($details !== []) {
            $error['details'] = $details;
        }

        return ['error' => $error];
    }
}

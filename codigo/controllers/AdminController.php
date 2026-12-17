<?php

namespace app\controllers;

use Yii;
use app\models\Usuario;
use yii\filters\AccessControl;
use yii\web\Controller;

/**
 * Muestra el panel de administración.
 */
class AdminController extends Controller
{
    /**
     * Restringe el acceso a administradores.
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => static function ($rule, $action): bool {
                                $usuario = Yii::$app->user->identity;

                                return $usuario instanceof Usuario && $usuario->esAdministrador();
                            },
                        ],
                    ],
                ],
            ]
        );
    }

    /**
     * Muestra la portada del panel de administración.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        return $this->render('index');
    }
}

<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Evento;
use app\models\LoginForm;
use app\models\Negocio;
use app\models\Sector;
use yii\base\Security;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

/**
 * Controlador de la parte pública: portada, acceso (login / logout) y
 * página "acerca de".
 *
 * El alta de usuarios (registro) está en UsuarioController::actionRegistro().
 */
class SiteController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly Security $security,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        // Sólo los usuarios identificados pueden cerrar sesión.
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
        ];
    }

    /**
     * Portada pública: sectores, negocios destacados y próximos eventos.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        $sectores = Sector::find()
            ->where(['id_sector_padre' => null])
            ->orderBy(['nombre' => SORT_ASC])
            ->all();

        $negociosDestacados = Negocio::find()
            ->with('sector')
            ->where(['activo' => 1])
            ->orderBy(['fecha_creacion' => SORT_DESC])
            ->limit(6)
            ->all();

        $proximosEventos = Evento::find()
            ->with('negocio')
            ->where(['activo' => Evento::ACTIVO])
            ->andWhere(['>=', 'fecha_inicio', date('Y-m-d H:i:s')])
            ->orderBy(['fecha_inicio' => SORT_ASC])
            ->limit(3)
            ->all();

        return $this->render('index', [
            'sectores' => $sectores,
            'negociosDestacados' => $negociosDestacados,
            'proximosEventos' => $proximosEventos,
        ]);
    }

    /**
     * Login. Tras entrar vuelve a la página que se intentaba abrir (o a la portada).
     *
     * @return Response|string
     */
    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm($this->security);

        if ($model->load($this->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Logout (sólo por POST).
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Página "acerca de".
     *
     * @return string
     */
    public function actionAbout(): string
    {
        return $this->render('about');
    }
}
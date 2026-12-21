<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'name' => 'Reservas OnLine',
    'basePath' => dirname(__DIR__),
    'sourceLanguage' => 'es',//EPSZ-DAW2: Lenguaje de los lenguajes de la aplicación.
    'language' => 'es',//EPSZ-DAW2: Lenguaje de salida de la aplicación. Se puede configurar en ejecución.
    'vendorPath' => YII_VENDOR,//EPSZ-DAW2: Se define en la entrada "index.php".
    'bootstrap' => ['log'],
    'container' => [
        'singletons' => [
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                // send all mails to a file by default.
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
        ],
        'definitions' => [
          //EPSZ-DAW2: Hacer que el DI sustituya los LinkPager base por el de BS5.
          \yii\widgets\LinkPager::class => \yii\bootstrap5\LinkPager::class,
        ],
    ],
    'aliases' => [
        //EPSZ-DAW2: Reconocer y aplicar el uso de alias:
        //--> https://www.yiiframework.com/doc/guide/2.0/en/concept-aliases#predefined-aliases
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'EPSZ_DAW2_2026-27',
            'parsers' => [
                'application/json' => \yii\web\JsonParser::class,
            ],
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'user' => [
            //--'identityClass' => \app\models\User::class,
            'identityClass' => \app\models\Usuario::class,
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'GET api/negocios' => 'api/negocios',
                'GET api/negocios/<id:\d+>' => 'api/negocio',
                'GET api/negocios/<id_negocio:\d+>/servicios' => 'api/servicios',
                'GET api/negocios/<id_negocio:\d+>/recursos' => 'api/recursos',
                'GET api/negocios/<id_negocio:\d+>/horarios' => 'api/horarios',
                'GET api/negocios/<id_negocio:\d+>/excepciones' => 'api/excepciones',
                'GET api/negocios/<id_negocio:\d+>/comentarios' => 'api/comentarios',
                'GET api/sectores' => 'api/sectores',
                'GET api/etiquetas' => 'api/etiquetas',
                'GET api/eventos' => 'api/eventos',
                'GET api/eventos/<id:\d+>' => 'api/evento',
                'GET api/anuncios' => 'api/anuncios',
                'GET api/negocios/<id_negocio:\d+>/disponibilidad' => 'api/disponibilidad',
                'POST api/reservas' => 'api/crear-reserva',
                'GET api/mis-reservas' => 'api/mis-reservas',
                'POST api/reservas/<id:\d+>/cancelar' => 'api/cancelar-reserva',
                'POST api/eventos/<id:\d+>/inscribirse' => 'api/inscribirse-evento',
                'GET api/mis-entradas' => 'api/mis-entradas',
                'POST api/negocios/<id_negocio:\d+>/comentarios' => 'api/crear-comentario',
                'POST api/lista-espera' => 'api/crear-lista-espera',
                'POST api/seguimientos' => 'api/crear-seguimiento',
                'DELETE api/seguimientos/<id:\d+>' => 'api/eliminar-seguimiento',
            ],
        ],
        
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;

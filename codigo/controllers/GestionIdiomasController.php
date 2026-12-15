<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Usuario;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class GestionIdiomasController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true,
                    'roles' => ['@'],
                    'matchCallback' => fn() => Yii::$app->user->identity instanceof Usuario && Yii::$app->user->identity->isAdmin(),
                ]],
            ],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['toggle' => ['POST'], 'delete' => ['POST']]],
        ];
    }

    public function actionIndex(): string
    {
        $filas = (new Query())->from('{{%configuracion}}')->where(['like', 'variable', 'idioma_%', false])->orderBy('variable')->all();
        $idiomas = [];
        foreach ($filas as $f) {
            [$nombre, $activo] = array_pad(explode('|', (string)$f['valor']), 2, '1');
            $idiomas[] = [
                'id' => (int)$f['id_configuracion'],
                'codigo' => substr((string)$f['variable'], 7),
                'nombre' => $nombre,
                'activo' => (int)$activo,
            ];
        }
        return $this->render('index', compact('idiomas'));
    }

    public function actionGuardar(): Response|string
    {
        $req = Yii::$app->request;
        $codigo = strtolower(trim((string)$req->post('codigo', $req->get('codigo', ''))));
        $nombre = trim((string)$req->post('nombre', ''));
        $activo = (int)$req->post('activo', 0);

        if ($req->isPost && preg_match('/^[a-z]{2,5}$/', $codigo) && $nombre !== '') {
            $variable = 'idioma_' . $codigo;
            $valor = $nombre . '|' . ($activo ? '1' : '0');
            $existe = (new Query())->from('{{%configuracion}}')->where(['variable' => $variable])->one();
            if ($existe) {
                Yii::$app->db->createCommand()->update('{{%configuracion}}', ['valor' => $valor], ['variable' => $variable])->execute();
            } else {
                Yii::$app->db->createCommand()->insert('{{%configuracion}}', ['variable' => $variable, 'valor' => $valor])->execute();
            }
            Yii::$app->session->setFlash('success', "Idioma {$nombre} ({$codigo}) guardado.");
            return $this->redirect(['index']);
        }

        $actual = ['codigo' => $codigo, 'nombre' => '', 'activo' => 1];
        if ($codigo !== '') {
            $fila = (new Query())->from('{{%configuracion}}')->where(['variable' => 'idioma_' . $codigo])->one();
            if ($fila) {
                [$n, $a] = array_pad(explode('|', (string)$fila['valor']), 2, '1');
                $actual = ['codigo' => $codigo, 'nombre' => $n, 'activo' => (int)$a];
            }
        }
        return $this->render('_form', compact('actual'));
    }

    public function actionToggle(int $id): Response
    {
        $fila = (new Query())->from('{{%configuracion}}')->where(['id_configuracion' => $id])->one();
        if ($fila) {
            [$nombre, $activo] = array_pad(explode('|', (string)$fila['valor']), 2, '1');
            $nuevo = ((int)$activo === 1) ? '0' : '1';
            Yii::$app->db->createCommand()->update('{{%configuracion}}', ['valor' => "{$nombre}|{$nuevo}"], ['id_configuracion' => $id])->execute();
        }
        return $this->redirect(['index']);
    }

    public function actionDelete(int $id): Response
    {
        Yii::$app->db->createCommand()->delete('{{%configuracion}}', ['id_configuracion' => $id])->execute();
        Yii::$app->session->setFlash('success', 'Idioma eliminado.');
        return $this->redirect(['index']);
    }
}

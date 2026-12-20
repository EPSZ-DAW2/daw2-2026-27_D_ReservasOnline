<?php

declare(strict_types=1);

namespace app\controllers;

use yii\web\Controller;

/**
 * Controlador de pruebas de la plantilla: comprueba que funcionan los
 * componentes de JUI y Bootstrap 5 (vista "test/index").
 *
 * NOTA: es sólo para desarrollo. Conviene borrarlo (junto con "views/test")
 * antes de la entrega final.
 */
class TestController extends Controller
{
    /**
     * Página de los Test para ver si funciona el JUI y Bootstrap5.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    public function actionBuscarLenguaje($term = null)
    {
        //Aquí se puede hacer la búsqueda de datos con el dato de consulta
        //recibido. Cualquier consulta en Base de Datos es posible haciendo
        //la adaptación necesaria. Al final se debe obtener un JSON con los
        //datos que queremos devolver como búsqueda para que el componente
        //"JuiAutocomplete" pueda recibirlos.
        $json = [];
        if (!empty($term)) {
            //Simular una búsqueda como si se consultara a una base de datos y
            //con los modelos o registros obtenidos, se preparan los elementos en
            //el array "$json" como espera el "Autocomplete".
            $datos = [
                'c', 'c++', 'java', 'php', 'coldfusion', 'javascript',
                'asp', 'ruby', 'perl', 'python', 'ada', 'cobol', 'erlang',
                'pascal', 'c#',
            ];
            asort($datos); //Ordenar los datos.
            foreach ($datos as $i => $lenguaje) {
                if (preg_match('/' . preg_quote($term, '/') . '/iu', $lenguaje)) {
                    $json[] = ['id' => $i, 'label' => $lenguaje, 'value' => $lenguaje];
                }
            }
        }

        return $this->asJson($json);
    }
}
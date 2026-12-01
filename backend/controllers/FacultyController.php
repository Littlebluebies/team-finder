<?php

namespace app\controllers;

use Yii;
use yii\db\Query;
use yii\filters\VerbFilter;
use yii\rest\Controller;

class FacultyController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['GET']],
            ],
        ]);
    }

    /**
     * Faculty names plus the majors students already entered for each, most common first,
     * so the free-text major field can suggest one spelling instead of many.
     */
    public function actionIndex()
    {
        $faculties = require Yii::getAlias('@app/config/faculties.php');
        $majors = array_fill_keys($faculties, []);

        // ponytail: one GROUP BY over user; add a cache if the user table grows past ~100k rows.
        $rows = (new Query())
            ->select(['faculty', 'major', 'total' => 'COUNT(*)'])
            ->from('user')
            ->where(['faculty' => $faculties])
            ->groupBy(['faculty', 'major'])
            ->orderBy(['total' => SORT_DESC, 'major' => SORT_ASC])
            ->all();
        foreach ($rows as $row) {
            if (count($majors[$row['faculty']]) < 30) {
                $majors[$row['faculty']][] = $row['major'];
            }
        }

        return array_map(static fn($name) => ['name' => $name, 'majors' => $majors[$name]], $faculties);
    }
}

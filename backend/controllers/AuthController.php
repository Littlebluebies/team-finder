<?php

namespace app\controllers;

use Yii;
use app\models\User;
use app\services\EmailVerification;
use app\models\LoginForm;
use app\models\RegisterForm;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\VerbFilter;
use yii\rest\Controller;
use yii\web\UnauthorizedHttpException;

class AuthController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'authenticator' => [
                'class' => HttpBearerAuth::class,
                'only' => ['logout'],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'register' => ['POST'],
                    'login' => ['POST'],
                    'logout' => ['POST'],
                ],
            ],
        ]);
    }

    public function actionRegister()
    {
        $form = new RegisterForm();
        $form->load(Yii::$app->request->getBodyParams(), '');
        $result = $form->register();
        if ($result === null) {
            return $form;
        }

        // Best effort: the user can ask for another code from the site if this one fails.
        try {
            EmailVerification::sendCode(User::findOne($result['user']['id']));
        } catch (\Throwable $exception) {
            Yii::warning('Sign-up email code not sent: ' . $exception->getMessage(), 'email-verification');
        }

        Yii::$app->response->statusCode = 201;
        return $result;
    }

    public function actionLogin()
    {
        $form = new LoginForm();
        $form->load(Yii::$app->request->getBodyParams(), '');
        if (!$form->validate()) {
            return $form;
        }

        $user = $form->authenticate();
        if ($user === null) {
            throw new UnauthorizedHttpException('Invalid email or password.');
        }

        $token = $user->issueAccessToken();
        $user->save(false, ['access_token_hash', 'access_token_expires_at']);
        return ['token' => $token, 'user' => $user->toAuthArray()];
    }

    public function actionLogout()
    {
        $user = Yii::$app->user->getIdentity();
        $user->access_token_hash = null;
        $user->access_token_expires_at = null;
        $user->save(false, ['access_token_hash', 'access_token_expires_at']);

        return ['logged_out' => true];
    }
}

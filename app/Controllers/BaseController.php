<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    protected $helpers = ['url', 'form'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // The jobs run in the console, where there is no session to open.
        $chosen = is_cli() && headers_sent() ? null : session('locale');
        $locale = (string) ($chosen ?? config(\Config\App::class)->defaultLocale);
        if (!in_array($locale, config(\Config\App::class)->supportedLocales, true)) {
            $locale = config(\Config\App::class)->defaultLocale;
        }
        $request->setLocale($locale);
        service('language')->setLocale($locale);
    }

    /**
     * Messages of the last validation, one for each wrong field.
     *
     * @param array<string, string> $labels Language key of each field.
     *
     * @return array<string, string>
     */
    protected function fieldErrors(array $labels): array
    {
        $errors = [];
        foreach (array_keys($this->validator->getErrors()) as $field) {
            $errors[$field] = lang('Common.check_field', [lang($labels[$field])]);
        }

        return $errors;
    }
}

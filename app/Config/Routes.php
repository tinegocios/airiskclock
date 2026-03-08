<?php

namespace Config;

$routes = Services::routes();

$routes->setDefaultNamespace('App\\Controllers');
$routes->setDefaultController('Newsletter');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

$routes->get('/', 'Newsletter::index');
$routes->get('newsletter/latest', 'Newsletter::latest');
$routes->post('newsletter/subscribe', 'Newsletter::subscribe');
$routes->post('newsletter/regenerate', 'Newsletter::regenerate');
$routes->get('cron/newsletter/generate', 'Newsletter::generateFromCron');

$routes->get('health', static fn() => 'ok');

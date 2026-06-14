<?php

use Tracy\Debugger;

require __DIR__ . '/../vendor/autoload.php';

umask(0);

$APP_DIR = __DIR__;
$CLIENT_DIR = $APP_DIR . '/../clients/' . $clientID;
$PUBLIC_DIR = $CLIENT_DIR . '/public';
$PRIVATE_DIR = $CLIENT_DIR . '/private';
$MODULES_DIR = 'modules';

$configurator = new Nette\Configurator;

$configurator->setDebugMode(
    [
        '77.48.134.4',
        '185.91.171.104',
    ]
);
//$configurator->setDebugMode(true);
$configurator->enableDebugger($PRIVATE_DIR . '/log');
$configurator->setTempDirectory($PRIVATE_DIR . '/temp');

Debugger::$email = 'novak@webovky123.cz';

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_STRICT & ~E_NOTICE);


$configurator->createRobotLoader()
	->addDirectory($APP_DIR)
	->addDirectory($PRIVATE_DIR . '/' . $MODULES_DIR)
	->addDirectory($APP_DIR . '/../vendor/others')
	->register();

//add app config
$configurator->addConfig($APP_DIR . '/config/config.neon');

//Database develop
if(file_exists($APP_DIR . '/config/database_develop.neon')) {

	$configurator->addConfig($APP_DIR . '/config/database_develop.neon');

}

$configurator->addParameters([
	'CLIENT_ID'            => $clientID,
	'APP_DIR'              => $APP_DIR,
	'CLIENT_DIR'           => $CLIENT_DIR,
	'PUBLIC_DIR'           => $PUBLIC_DIR,
	'PRIVATE_DIR'          => $PRIVATE_DIR,
	'MODULES_DIR'          => $MODULES_DIR,
	'TEMPLATES_DIR'        => $APP_DIR . '/templates',
	'CLIENT_TEMPLATES_DIR' => $PRIVATE_DIR . '/templates',
	'UPLOADS_DIR'          => 'uploads',
	'ADMIN_ASSETS_FOLDER'  => 'adminAssets',
	'COMMON_DIR'           => $APP_DIR . '/common',
]);

$decoder = new \Nette\Neon\Decoder;
$modules = $decoder->decode(file_get_contents('nette.safe://' . $PRIVATE_DIR . '/modules.neon'));

foreach ( $modules as $module ) {
	$config = ((int) $module['common']) ? $APP_DIR : $PRIVATE_DIR;
	$config .= '/' . $MODULES_DIR . '/' . $module['name'] . 'Module/config/config.neon';

	if ( is_file($config) )
		$configurator->addConfig($config);
}

//add client config
$configurator->addConfig($PRIVATE_DIR . '/config.neon');

$container = $configurator->createContainer();

return $container;

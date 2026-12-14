<?php

use FreePBX\modules\Xmlphonebook\Feed\FeedRequest;
use FreePBX\modules\Xmlphonebook\Feed\Response;

$bootstrap_settings['freepbx_auth'] = false;
require '/etc/freepbx.conf';

$module = FreePBX::Xmlphonebook();
if (isset($_GET['photo'])) {
    $response = $module->photos()->handle($_SERVER['REMOTE_ADDR'], (int) $_GET['photo']);
} else {
    $request = FeedRequest::fromGlobals($_GET, $_SERVER);
    $response = $request === null
        ? Response::error(404, 'Unknown phone book format')
        : $module->feed()->handle($_SERVER['REMOTE_ADDR'], $request);
}
$response->send();

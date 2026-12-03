<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_3_0($module)
{
    $module->unregisterHook('displayAdminLogin');
    $module->unregisterHook('displayHeader');

    return true;
}

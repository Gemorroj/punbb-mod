<?php

require_once \pun_lang_path('pms.php');

if ($pun_config['o_pms_enabled'] && 1 == $pun_user['g_pm']) {
    $links[] = '<li id="navpm"><a href="message_list.php">'.$lang_pms['PM'].'</a>';
}

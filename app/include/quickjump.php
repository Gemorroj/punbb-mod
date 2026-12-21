<?php

if (!\defined('PUN') || !\defined('PUN_ROOT')) {
    exit;
}

return \generate_quickjump_html(isset($forum_id) ? (int) $forum_id : 0, false);

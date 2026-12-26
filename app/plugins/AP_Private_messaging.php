<?php
// Make sure no one attempts to run this script "directly"
if (!\defined('PUN')) {
    exit;
}

// Tell admin_loader.php that this is indeed a plugin and that it is loaded
\define('PUN_PLUGIN_LOADED', 1);
\define('PLUGIN_VERSION', '1.2.3 mod');

if (isset($_POST['form_sent'])) {
    $form = \is_array($_POST['form'] ?? null)
        ? \array_map(static function ($value): string {
            return \is_scalar($value) ? \trim((string) $value) : '';
        }, $_POST['form'])
        : [];
    $allow = \is_array($_POST['allow'] ?? null) ? \array_map('intval', $_POST['allow']) : [];
    $limit = \is_array($_POST['limit'] ?? null) ? \array_map('intval', $_POST['limit']) : [];
    $allowedFormKeys = ['pms_enabled', 'pms_mess_per_page'];

    foreach ($form as $key => $input) {
        if (!\in_array((string) $key, $allowedFormKeys, true)) {
            continue;
        }

        if ('pms_enabled' === $key) {
            $input = (int) $input ? '1' : '0';
        } else {
            $input = (string) \max(0, (int) $input);
        }

        if ((string) ($pun_config['o_'.$key] ?? '') !== $input) {
            $db->query('UPDATE '.$db->prefix.'config SET conf_value=\''.$db->escape($input).'\' WHERE conf_name=\'o_'.$db->escape($key).'\'') || \error('Unable to update board config', __FILE__, __LINE__, $db->error());
        }
    }

    foreach ($allow as $id => $set) {
        $db->query('UPDATE `'.$db->prefix.'groups` SET g_pm='.((int) $set ? 1 : 0).' WHERE g_id='.(int) $id) || \error('Unable to change permissions.', __FILE__, __LINE__, $db->error());
    }
    foreach ($limit as $id => $set) {
        $db->query('UPDATE `'.$db->prefix.'groups` SET g_pm_limit='.(int) $set.' WHERE g_id='.(int) $id) || \error('Unable to change permissions.', __FILE__, __LINE__, $db->error());
    }

    \redirect('admin_loader.php?plugin=AP_Private_messaging.php', 'Опции обновлены. Перенаправление &#x2026;');
} else {
    // Display the admin navigation menu
    \generate_admin_menu($plugin); ?>
<div class="block">
    <h2><span>Личные сообщения - v<?php echo PLUGIN_VERSION; ?></span></h2>

    <div class="box">
        <div class="inbox">
            <p>Этот плагин используется для контроля настроек и разрешений мода личных сообщений (private messaging
                mod).</p>
        </div>
    </div>
</div>

<div class="blockform">
    <h2 class="block2"><span>Опции</span></h2>

    <div class="box">
        <form method="post" action="admin_loader.php?plugin=AP_Private_messaging.php">
            <div class="inform">
                <input type="hidden" name="form_sent" value="1"/>
                <fieldset>
                    <legend>Настройки</legend>
                    <div class="infldset">
                        <table class="aligntop" cellspacing="0">
                            <tr>
                                <th scope="row">Включить личные сообщения</th>
                                <td>
                                    <input type="radio" name="form[pms_enabled]"
                                           value="1"<?php if (1 == $pun_config['o_pms_enabled']) {
                                               echo ' checked="checked"';
                                           } ?> />
                                    <strong>Да</strong>&#160; &#160;<input type="radio" name="form[pms_enabled]"
                                                                           value="0"<?php if (0 == $pun_config['o_pms_enabled']) {
                                                                               echo ' checked="checked"';
                                                                           } ?> />
                                    <strong>Нет</strong>
                                    <span>Если "нет" - все функции личных сообщений будут отключены.</span>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Сообщений на странице</th>
                                <td>
                                    <input type="text" name="form[pms_mess_per_page]" size="50" maxlength="255"
                                           value="<?php echo $pun_config['o_pms_mess_per_page']; ?>"/>
                                    <span>Число сообщений которые будут отображаться на странице в разделе личных сообщений</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </fieldset>
            </div>
            <div class="inform">
                <fieldset>
                    <legend>Разрешения</legend>
                    <div class="infldset">
                        <table class="aligntop" cellspacing="0">
                            <?php
// g_id>'.PUN_ADMIN.' AND
                                                                                                   $result = $db->query('SELECT g_id, g_title, g_pm, g_pm_limit FROM `'.$db->prefix.'groups` WHERE g_id != 3 ORDER BY g_id');
    if (!$result) {
        \error('Unable to fetch user group list', __FILE__, __LINE__, $db->error());
    }
    while ($cur_group = $db->fetch_assoc($result)) {
        ?>
                                <tr>
                                    <th scope="row"><?php echo \pun_htmlspecialchars($cur_group['g_title']); ?></th>
                                    <td>
                                        <input type="radio" name="allow[<?php echo $cur_group['g_id']; ?>]"
                                               value="1"<?php if (1 == $cur_group['g_pm']) {
                                                   echo ' checked="checked"';
                                               } ?> />
                                        <strong>Да</strong>&#160; &#160;<input type="radio"
                                                                               name="allow[<?php echo $cur_group['g_id']; ?>]"
                                                                               value="0"<?php if (0 == $cur_group['g_pm']) {
                                                                                   echo ' checked="checked"';
                                                                               } ?> />
                                        <strong>Нет</strong>
                                        <span>Разрешить этой группе использовать личные сообщения.</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"></th>
                                    <td>
                                        Лимит сообщений: <input type="text"
                                                                name="limit[<?php echo $cur_group['g_id']; ?>]"
                                                                size="20" maxlength="10"
                                                                value="<?php echo $cur_group['g_pm_limit']; ?>"/>
                                        <span>Число сообщений в ящике каждого пользователя.</span>
                                    </td>
                                </tr>
                                <?php
    } ?>

                        </table>
                    </div>
                </fieldset>
            </div>
            <p class="submitend"><input type="submit" name="save" value="Сохранить изменения"/></p>
        </form>
    </div>
</div>

<?php
}

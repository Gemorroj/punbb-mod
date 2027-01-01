{assign var='Not_logged_in' value='Not logged in'}
{assign var='New_reports' value='New reports'}
{assign var='New_messages' value='New messages'}
{assign var='Full_inbox'   value='Full inbox'}

{if $pun_user.is_guest}
    <div class="con">
        {$lang_common.$Not_logged_in}
    </div>
{/if}

{if $pun_user.g_id < $smarty.const.PUN_GUEST}
    {if isset($reports)}
    {* Результат рассчитывается в app/wap/header.php *}
        <div class="con">
            <a href="{$pun_config.o_base_url}/admin_reports.php">{$lang_admin.$New_reports} ({$reports})</a>
        </div>
    {/if}
    {if $pun_config.o_maintenance == 1}
        <div class="con">
            <a href="{$pun_config.o_base_url}/admin_options.php#maintenance">{$lang_admin.maintenance}</a>
        </div>
    {/if}
{/if}

{if isset($new_msgs)}
{* Результат рассчитывается в app/include/pms/wap_header_new_messages.php *}
    <div class="info">
        <a href="message_list.php">{$lang_pms.$New_messages} ({$new_msgs})</a>
    </div>
{/if}

{if isset($full_inbox)}
{* Результат рассчитывается в app/include/pms/wap_header_new_messages.php *}
    <div class="red">
        <a href="message_list.php">{$lang_pms.$Full_inbox}</a>
    </div>
{/if}

{if $read_only_message}
    <div class="msg">
        {$read_only_message}
    </div>
{/if}
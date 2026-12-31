#!/usr/bin/env php
<?php

if ('cli' !== \PHP_SAPI) {
    \http_response_code(404);
    exit(1);
}

require \dirname(__DIR__).'/app/bootstrap.php';

\error_reporting(-1);
\ini_set('display_errors', 'stderr');

try {
    require PUN_ROOT.'config.php';
    require PUN_ROOT.'include/DBLayer.php';
} catch (Throwable $e) {
    \fwrite(\STDERR, 'Unable to connect to database: '.$e->getMessage()."\n");
    exit(1);
}

$q = $db->query('SELECT * FROM `config`');
if (!$q) {
    \fwrite(\STDERR, "Unable to read forum config.\n");
    exit(1);
}
$version = null;
while ($arr = $db->fetch_assoc($q)) {
    if ('o_show_version' === $arr['conf_name']) {
        $version = $arr['conf_value'];

        break;
    }
}
$errors = [];

if (!$version || 1 == $version || ($version < '0.5.2')) {
    $query = $db->query('INSERT INTO `config` (`conf_name`, `conf_value`) VALUES ("o_antiflood", "1"), ("o_antiflood_a", "5"), ("o_antiflood_b", "3600")');

    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('
        CREATE TABLE `spam_regexp` (
        `id` INT( 11 ) NOT NULL AUTO_INCREMENT ,
        `matches` INT( 11 ) unsigned NOT NULL default "0",
        `regexpr` VARCHAR( 255 ) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL ,
        PRIMARY KEY ( `id` )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;
    ');

    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('INSERT INTO `spam_regexp` (`id`, `matches`, `regexpr`) VALUES ("0", "0", "/.*все бесплатно.*/isuU");');

    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.1" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');

    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.1';
}

if ('0.5.1' == $version) {
    $query = $db->query('ALTER TABLE `search_words` CHANGE `word` `word` VARBINARY( 128 ) NOT NULL');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('
        ALTER TABLE `users`
        ADD `sex` ENUM( "0", "1" ) NOT NULL AFTER `url` ,
        ADD `birthday` VARCHAR( 10 ) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL  default \'\' AFTER `sex` ;
    ');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.2" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');

    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.2';
}

if ('0.5.2' == $version) {
    $query = $db->query('
        INSERT INTO `config` (
            `conf_name`, `conf_value`
        ) VALUES (
            "o_show_post_karma", "1"
        );
    ');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('
        CREATE TABLE IF NOT EXISTS `karma` (
        `id` int(10) unsigned NOT NULL default "0",
        `to` int(10) unsigned NOT NULL default "0",
        `vote` tinyint(1) NOT NULL default "0",
        `time` int(10) NOT NULL default "0",
        UNIQUE KEY `id` (`id`,`to`),
        KEY `to` (`to`),
        KEY `to_2` (`to`,`vote`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
    ');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.3" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.3';
}

if ('0.5.3' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.4" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.4';
}

if ('0.5.4' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.5" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.5';
}

if ('0.5.5' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "1.2.22" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_cur_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.6" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.6';
}

if ('0.5.6' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "1.2.23" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_cur_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.7" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.7';
}

if ('0.5.7' == $version) {
    $query = $db->query('ALTER TABLE `karma` CHANGE `vote` `vote` ENUM( "1", "-1" ) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT "1";');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `karma` SET `vote` = "1" WHERE `vote` = "";');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.8" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.8';
}

if ('0.5.8' == $version) {
    $query = $db->query('ALTER TABLE `topics` ADD INDEX `last_post_id_idx` ( `last_post_id` );');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `users` SET `style` = "" WHERE `id` = 1;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `users` SET `style_wap` = "";');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "0.5.9" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('UPDATE `config` SET `conf_value` = "5" WHERE `config`.`conf_name` = "o_spam_gid";');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.5.9';
}

if ('0.5.9' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "0.6.0" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.6.0';
}

if ('0.6.0' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "0.6.1" WHERE CONVERT( `config`.`conf_name` USING utf8 ) = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query("DELETE FROM `config` WHERE `config`.`conf_name` = 'antispam_enabled'");
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('DROP TABLE IF EXISTS spam_repository');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('DROP TABLE IF EXISTS spam_regexp');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query("ALTER TABLE `karma` CHANGE `id` `id` INT(10) UNSIGNED NOT NULL COMMENT 'id user';");
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }
    $query = $db->query("ALTER TABLE `karma` CHANGE `to` `to` INT(10) UNSIGNED NOT NULL COMMENT 'id user to';");
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }
    $query = $db->query('ALTER TABLE `karma` DROP INDEX `to`, DROP INDEX `to_2`, ADD INDEX `to_vote` (`to`, `vote`) USING BTREE;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $query = $db->query('ALTER TABLE `online` DROP INDEX `online_user_id_idx`;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.6.1';
}

if ('0.6.1' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "0.6.2" WHERE `config`.`conf_name` = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $result = $db->query('SHOW TABLE STATUS');
    while ($row = $db->fetch_assoc($result)) {
        if (!$db->query('ALTER TABLE `'.\str_replace('`', '``', $row['Name']).'` CONVERT TO CHARACTER SET utf8mb4;')) {
            $errors[] = \var_export($db->error(), true);
        }
    }

    $version = '0.6.2';
}

if ('0.6.2' == $version) {
    $query = $db->query('UPDATE `config` SET `conf_value` = "0.7.0" WHERE `config`.`conf_name` = "o_show_version" LIMIT 1 ;');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    }

    $version = '0.7.0';
}

if ('0.7.0' == $version) {
    $query = $db->query('ALTER TABLE `online` ENGINE=InnoDB');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    } else {
        $query = $db->query('UPDATE `config` SET `conf_value` = "0.7.1" WHERE `config`.`conf_name` = "o_show_version" LIMIT 1 ;');
        if (!$query) {
            $errors[] = \var_export($db->error(), true);
        }

        $version = '0.7.1';
    }
}

if ('0.7.1' == $version) {
    $query = $db->query('ALTER TABLE `attachments` ADD INDEX `attachments_topic_post_idx` (`topic_id`, `post_id`)');
    if (!$query) {
        $errors[] = \var_export($db->error(), true);
    } else {
        $query = $db->query('UPDATE `config` SET `conf_value` = "0.7.2" WHERE `config`.`conf_name` = "o_show_version" LIMIT 1 ;');
        if (!$query) {
            $errors[] = \var_export($db->error(), true);
        }

        $version = '0.7.2';
    }
}

if (!$errors) {
    foreach (['uploaded', 'uploads_conf', 'uploads_types'] as $legacyUploadsTable) {
        $query = $db->query('DROP TABLE IF EXISTS `'.$db->prefix.$legacyUploadsTable.'`');
        if (!$query) {
            $errors[] = \var_export($db->error(), true);
        }
    }
}

if ($errors) {
    foreach ($errors as $updateError) {
        \fwrite(\STDERR, $updateError."\n");
    }
    exit(1);
}

\fwrite(\STDOUT, "Forum database updated successfully.\n");
exit(0);

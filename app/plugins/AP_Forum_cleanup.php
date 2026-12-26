<?php

if (!\defined('PUN')) {
    exit;
}

\define('PUN_PLUGIN_LOADED', 1);
\define('PLUGIN_VERSION', 1.2);

$pluginUrl = 'admin_loader.php?plugin=AP_Forum_cleanup.php';
$pluginUrlEscaped = \pun_htmlspecialchars($pluginUrl);
$csrfToken = \sha1($pun_user['id'].$pun_user['password'].\get_remote_address());

$query = static function (string $sql, string $errorMessage) use ($db) {
    $result = $db->query($sql);
    if (false === $result) {
        \error($errorMessage, __FILE__, __LINE__, $db->error());
    }

    return $result;
};

$transaction = static function (callable $callback) use ($query): void {
    $query('START TRANSACTION', 'Could not start transaction');
    $callback();
    $query('COMMIT', 'Could not commit transaction');
};

$unlinkFiles = static function (array $files): void {
    foreach (\array_unique($files) as $file) {
        if (\is_string($file) && '' !== $file && \is_file($file)) {
            \unlink($file);
        }
    }
};

$syncForumCounts = static function () use ($db, $query): void {
    $query(
        'UPDATE '.$db->prefix.'forums AS f
        LEFT JOIN (
            SELECT t.forum_id, COUNT(*) AS posts
            FROM '.$db->prefix.'topics AS t
            INNER JOIN '.$db->prefix.'posts AS p ON p.topic_id=t.id
            GROUP BY t.forum_id
        ) AS x ON x.forum_id=f.id
        SET f.num_posts=COALESCE(x.posts, 0)',
        'Could not update post counts'
    );
    $query(
        'UPDATE '.$db->prefix.'forums AS f
        LEFT JOIN (
            SELECT forum_id, COUNT(*) AS topics
            FROM '.$db->prefix.'topics
            GROUP BY forum_id
        ) AS x ON x.forum_id=f.id
        SET f.num_topics=COALESCE(x.topics, 0)',
        'Could not update topic counts'
    );
};

$syncTopicCounts = static function () use ($db, $query): void {
    $query(
        'UPDATE '.$db->prefix.'topics AS t
        LEFT JOIN (
            SELECT topic_id, COUNT(*) - 1 AS replies
            FROM '.$db->prefix.'posts
            GROUP BY topic_id
        ) AS x ON x.topic_id=t.id
        SET t.num_replies=COALESCE(x.replies, 0)',
        'Could not update topic counts'
    );
};

$syncUserPostCounts = static function () use ($db, $query): void {
    $query(
        'UPDATE '.$db->prefix.'users AS u
        LEFT JOIN (
            SELECT poster_id, COUNT(*) AS posts
            FROM '.$db->prefix.'posts
            GROUP BY poster_id
        ) AS x ON x.poster_id=u.id
        SET u.num_posts=COALESCE(x.posts, 0)',
        'Could not update post counts'
    );
};

$syncForumLastPosts = static function () use ($db, $query): void {
    $query(
        'UPDATE '.$db->prefix.'forums AS f
        LEFT JOIN (
            SELECT t.forum_id, MAX(p.id) AS last_post_id
            FROM '.$db->prefix.'topics AS t
            INNER JOIN '.$db->prefix.'posts AS p ON p.topic_id=t.id
            GROUP BY t.forum_id
        ) AS latest ON f.id=latest.forum_id
        LEFT JOIN '.$db->prefix.'posts AS p ON p.id=latest.last_post_id
        SET f.last_post_id=p.id, f.last_post=p.posted, f.last_poster=p.poster',
        'Could not update last post'
    );
};

$syncTopicLastPosts = static function () use ($db, $query): void {
    $query(
        'UPDATE '.$db->prefix.'topics AS t
        LEFT JOIN (
            SELECT p.topic_id, MAX(p.id) AS last_post_id
            FROM '.$db->prefix.'posts AS p
            GROUP BY p.topic_id
        ) AS latest ON t.id=latest.topic_id
        LEFT JOIN '.$db->prefix.'posts AS p ON p.id=latest.last_post_id
        SET t.last_post_id=COALESCE(p.id, 0), t.last_post=COALESCE(p.posted, 0), t.last_poster=p.poster
        WHERE t.moved_to IS NULL OR t.moved_to=0',
        'Could not update last post'
    );
};

$deletePosts = static function (array $postIds, array &$filesToDelete) use ($db, $query, $pun_config): void {
    $postIds = \array_values(\array_unique(\array_map('intval', $postIds)));
    if (!$postIds) {
        return;
    }

    $idList = \implode(',', $postIds);

    include_once PUN_ROOT.'include/search_idx.php';
    \strip_search_index($idList);
    include_once PUN_ROOT.'include/attach/file_upload.php';

    $thumbDir = PUN_PUBLIC_ROOT.$pun_config['file_thumb_path'];
    $thumbFiles = \get_dir_contents($thumbDir);

    $attachmentIds = [];
    $fileCounts = [];
    $result = $query('SELECT id, poster_id, location FROM '.$db->prefix.'attachments WHERE post_id IN('.$idList.')', 'Unable to fetch attachments');
    while ($attachment = $db->fetch_assoc($result)) {
        $attachmentIds[] = (int) $attachment['id'];
        if ($attachment['location']) {
            $filesToDelete[] = PUN_ROOT.$attachment['location'];
        }
        foreach ($thumbFiles as $thumbFile) {
            if (\preg_match('/^'.$attachment['id'].'-[0-9x]+.*/i', $thumbFile)) {
                $filesToDelete[] = $thumbDir.$thumbFile;
            }
        }
        $posterId = (int) $attachment['poster_id'];
        $fileCounts[$posterId] = ($fileCounts[$posterId] ?? 0) + 1;
    }

    if ($attachmentIds) {
        $query('DELETE FROM '.$db->prefix.'attachments WHERE id IN('.\implode(',', $attachmentIds).')', 'Unable to delete attachments');
        foreach ($fileCounts as $posterId => $count) {
            if ($posterId > 0) {
                $query('UPDATE '.$db->prefix.'users SET num_files=IF((num_files-'.$count.')>0, num_files-'.$count.', 0) WHERE id='.$posterId, 'Unable to update users file counter');
            }
        }
    }

    $query('DELETE FROM '.$db->prefix.'posts WHERE id IN('.$idList.')', 'Could not delete posts');
};

$deleteUsers = static function (array $userIds, array &$filesToDelete) use ($db, $query, $pun_config): int {
    $userIds = \array_values(\array_unique(\array_map('intval', $userIds)));
    if (!$userIds) {
        return 0;
    }

    $idList = \implode(',', $userIds);
    $userIdMap = \array_flip($userIds);

    $result = $query('SELECT id, moderators FROM '.$db->prefix.'forums', 'Unable to fetch forum list');
    while ($forum = $db->fetch_assoc($result)) {
        if (!$forum['moderators']) {
            continue;
        }
        $moderators = \unserialize($forum['moderators'], ['allowed_classes' => false]);
        if (!\is_array($moderators) || !$moderators) {
            continue;
        }
        $changed = false;
        foreach ($moderators as $username => $userId) {
            if (isset($userIdMap[(int) $userId])) {
                unset($moderators[$username]);
                $changed = true;
            }
        }
        if ($changed) {
            $value = $moderators ? '\''.$db->escape(\serialize($moderators)).'\'' : 'NULL';
            $query('UPDATE '.$db->prefix.'forums SET moderators='.$value.' WHERE id='.(int) $forum['id'], 'Unable to update forum');
        }
    }

    $query('DELETE FROM '.$db->prefix.'messages WHERE owner IN('.$idList.') OR sender_id IN('.$idList.')', 'Unable to delete messages');
    $query('DELETE FROM '.$db->prefix.'subscriptions WHERE user_id IN('.$idList.')', 'Unable to delete subscriptions');
    $query('DELETE FROM '.$db->prefix.'log_forums WHERE user_id IN('.$idList.')', 'Unable to delete log_forums');
    $query('DELETE FROM '.$db->prefix.'log_topics WHERE user_id IN('.$idList.')', 'Unable to delete log_topics');
    $query('DELETE FROM '.$db->prefix.'log_polls WHERE uid IN('.$idList.')', 'Unable to delete log_polls');
    $query('DELETE FROM '.$db->prefix.'karma WHERE id IN('.$idList.') OR `to` IN('.$idList.')', 'Unable to delete karma');
    $query('UPDATE '.$db->prefix.'polls SET owner=0 WHERE owner IN('.$idList.')', 'Unable to update polls');
    $query('UPDATE '.$db->prefix.'polls SET edit_uid=0 WHERE edit_uid IN('.$idList.')', 'Unable to update polls');
    $query('DELETE FROM '.$db->prefix.'users WHERE id IN('.$idList.')', 'Unable to delete user');

    foreach ($userIds as $userId) {
        foreach (['gif', 'jpg', 'png'] as $extension) {
            $filesToDelete[] = PUN_PUBLIC_ROOT.$pun_config['o_avatars_dir'].'/'.$userId.'.'.$extension;
        }
    }

    return \count($userIds);
};

$deleteOnline = static function (array $userIds) use ($db, $query): void {
    $userIds = \array_values(\array_unique(\array_map('intval', $userIds)));
    if (!$userIds) {
        return;
    }
    $query('DELETE FROM '.$db->prefix.'online WHERE user_id IN('.\implode(',', $userIds).')', 'Unable to remove user from online list');
};

$deleteOrphans = static function (array &$filesToDelete) use ($db, $query, $deletePosts): void {
    $orphanPostIds = [];
    $result = $query(
        'SELECT p.id
        FROM '.$db->prefix.'posts AS p
        LEFT JOIN '.$db->prefix.'topics AS t ON p.topic_id=t.id
        WHERE t.id IS NULL',
        'Unable to fetch orphaned posts'
    );
    while ($row = $db->fetch_assoc($result)) {
        $orphanPostIds[] = (int) $row['id'];
    }
    $deletePosts($orphanPostIds, $filesToDelete);

    $topicIds = [];
    $result = $query(
        'SELECT t.id
        FROM '.$db->prefix.'topics AS t
        LEFT JOIN '.$db->prefix.'forums AS f ON t.forum_id=f.id
        WHERE f.id IS NULL',
        'Unable to fetch orphaned topics'
    );
    while ($row = $db->fetch_assoc($result)) {
        $topicIds[] = (int) $row['id'];
    }
    $result = $query(
        'SELECT t.id
        FROM '.$db->prefix.'topics AS t
        LEFT JOIN '.$db->prefix.'posts AS p ON p.topic_id=t.id
        LEFT JOIN '.$db->prefix.'topics AS target ON t.moved_to=target.id
        WHERE p.id IS NULL AND (t.moved_to IS NULL OR target.id IS NULL)',
        'Unable to fetch orphaned topics'
    );
    while ($row = $db->fetch_assoc($result)) {
        $topicIds[] = (int) $row['id'];
    }
    $topicIds = \array_values(\array_unique($topicIds));
    if (!$topicIds) {
        return;
    }

    $result = $query(
        'SELECT id
        FROM '.$db->prefix.'topics
        WHERE moved_to IN('.\implode(',', $topicIds).')',
        'Unable to fetch orphaned topics'
    );
    while ($row = $db->fetch_assoc($result)) {
        $topicIds[] = (int) $row['id'];
    }
    $topicIds = \array_values(\array_unique($topicIds));
    $topicIdList = \implode(',', $topicIds);

    $postIds = [];
    $result = $query('SELECT id FROM '.$db->prefix.'posts WHERE topic_id IN('.$topicIdList.')', 'Unable to fetch posts');
    while ($row = $db->fetch_assoc($result)) {
        $postIds[] = (int) $row['id'];
    }
    $deletePosts($postIds, $filesToDelete);

    $pollIds = [];
    $result = $query('SELECT has_poll FROM '.$db->prefix.'topics WHERE id IN('.$topicIdList.') AND has_poll > 0', 'Unable to fetch polls');
    while ($row = $db->fetch_assoc($result)) {
        $pollIds[] = (int) $row['has_poll'];
    }
    if ($pollIds) {
        $pollIdList = \implode(',', $pollIds);
        $query('DELETE FROM '.$db->prefix.'polls WHERE id IN('.$pollIdList.')', 'Unable to delete polls');
        $query('DELETE FROM '.$db->prefix.'log_polls WHERE pid IN('.$pollIdList.')', 'Unable to delete info for log_polls');
    }

    $query('DELETE FROM '.$db->prefix.'subscriptions WHERE topic_id IN('.$topicIdList.')', 'Unable to delete subscriptions');
    $query('DELETE FROM '.$db->prefix.'log_topics WHERE topic_id IN('.$topicIdList.')', 'Unable to delete log_topics');
    $query('DELETE FROM '.$db->prefix.'topics WHERE id IN('.$topicIdList.')', 'Could not delete topics');
};

$obsoleteUsersCondition = 'u.num_posts < 1 AND u.num_files < 1
    AND NOT EXISTS (SELECT 1 FROM '.$db->prefix.'posts AS p WHERE p.poster_id=u.id)
    AND NOT EXISTS (SELECT 1 FROM '.$db->prefix.'attachments AS a WHERE a.poster_id=u.id)
    AND u.last_visit < UNIX_TIMESTAMP() - 31536000
    AND u.group_id >= '.PUN_MEMBER;

$action = null;
foreach (['cleanup', 'forum_post_sync', 'topic_post_sync', 'user_post_sync', 'forum_last_post', 'topic_last_post', 'delete_orphans', 'delete_obsolete_users'] as $candidate) {
    if (isset($_POST[$candidate])) {
        $action = $candidate;
        break;
    }
}

if (null !== $action) {
    if (!\hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        \message($lang_common['Bad referrer']);
    }

    if ('cleanup' === $action) {
        @\set_time_limit(600);
        $rawIps = \trim((string) ($_POST['ip_addys'] ?? ''));
        $ips = \preg_split('/\s+/', $rawIps, -1, \PREG_SPLIT_NO_EMPTY);
        if (!$ips) {
            \message('Вы должны задать IP адреса!');
        }

        $escapedIps = [];
        foreach ($ips as $ip) {
            if (false === \filter_var($ip, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4)) {
                \message('Некорректный IP адрес: '.\pun_htmlspecialchars($ip));
            }
            $escapedIps[] = '\''.$db->escape($ip).'\'';
        }
        $ipList = \implode(',', $escapedIps);
        $filesToDelete = [];

        $query('START TRANSACTION', 'Could not start transaction');

        $postIds = [];
        $result = $query(
            'SELECT p.id
            FROM '.$db->prefix.'posts AS p
            WHERE p.poster_ip IN('.$ipList.')
            AND p.poster_id NOT IN (
                SELECT u.id FROM '.$db->prefix.'users AS u
                WHERE u.id > 1 AND u.group_id < '.PUN_MEMBER.'
            )',
            'Unable to fetch posts'
        );
        while ($row = $db->fetch_assoc($result)) {
            $postIds[] = (int) $row['id'];
        }
        $deletePosts($postIds, $filesToDelete);

        $userIds = [];
        $result = $query(
            'SELECT id
            FROM '.$db->prefix.'users
            WHERE registration_ip IN('.$ipList.')
            AND id > 1
            AND group_id >= '.PUN_MEMBER.'
            AND id <> '.(int) $pun_user['id'],
            'Unable to fetch users'
        );
        while ($row = $db->fetch_assoc($result)) {
            $userIds[] = (int) $row['id'];
        }
        $deleteUsers($userIds, $filesToDelete);
        if ($userIds) {
            $userIdList = \implode(',', $userIds);
            $query('UPDATE '.$db->prefix.'posts SET poster_id=1 WHERE poster_id IN('.$userIdList.')', 'Could not update posts');
            $query('UPDATE '.$db->prefix.'attachments SET poster_id=1 WHERE poster_id IN('.$userIdList.')', 'Could not update attachments');
        }

        $deleteOrphans($filesToDelete);
        $syncForumCounts();
        $syncTopicCounts();
        $syncUserPostCounts();
        $syncForumLastPosts();
        $syncTopicLastPosts();

        $query('COMMIT', 'Could not commit transaction');
        $unlinkFiles($filesToDelete);
        $deleteOnline($userIds);
        \redirect($pluginUrl, 'Форумы очищены');
    } elseif ('forum_post_sync' === $action) {
        $transaction(static function () use ($syncForumCounts): void {
            $syncForumCounts();
        });
        \redirect($pluginUrl, 'Форумы синхронизированы');
    } elseif ('topic_post_sync' === $action) {
        $transaction(static function () use ($syncTopicCounts): void {
            $syncTopicCounts();
        });
        \redirect($pluginUrl, 'Темы синхронизированы');
    } elseif ('user_post_sync' === $action) {
        $transaction(static function () use ($syncUserPostCounts): void {
            $syncUserPostCounts();
        });
        \redirect($pluginUrl, 'Количество сообщений пользователей синхронизированы');
    } elseif ('forum_last_post' === $action) {
        $transaction(static function () use ($syncForumLastPosts): void {
            $syncForumLastPosts();
        });
        \redirect($pluginUrl, 'Последние сообщения форума синхронизированы');
    } elseif ('topic_last_post' === $action) {
        $transaction(static function () use ($syncTopicLastPosts): void {
            $syncTopicLastPosts();
        });
        \redirect($pluginUrl, 'Последние сообщения тем синхронизированы');
    } elseif ('delete_orphans' === $action) {
        $filesToDelete = [];
        $transaction(static function () use ($deleteOrphans, &$filesToDelete): void {
            $deleteOrphans($filesToDelete);
        });
        $unlinkFiles($filesToDelete);
        \redirect($pluginUrl, 'Предки удалены');
    } elseif ('delete_obsolete_users' === $action) {
        @\set_time_limit(600);
        $filesToDelete = [];
        $userIds = [];

        $query('START TRANSACTION', 'Could not start transaction');
        $result = $query('SELECT u.id FROM '.$db->prefix.'users AS u WHERE '.$obsoleteUsersCondition.' FOR UPDATE', 'Unable to fetch users');
        while ($row = $db->fetch_assoc($result)) {
            $userIds[] = (int) $row['id'];
        }
        $deletedUsers = $deleteUsers($userIds, $filesToDelete);
        $query('COMMIT', 'Could not commit transaction');

        $unlinkFiles($filesToDelete);
        $deleteOnline($userIds);
        \redirect($pluginUrl, 'Удалено пользователей: '.$deletedUsers);
    }
}

$result = $query('SELECT COUNT(*) FROM '.$db->prefix.'users AS u WHERE '.$obsoleteUsersCondition, 'Unable to fetch users');
$obsoleteUsersCount = (int) $db->result($result);

\generate_admin_menu($plugin); ?>
<div class="block">
    <h2><span>Очистка форумов - v<?php echo PLUGIN_VERSION; ?></span></h2>

    <div class="box">
        <div class="inbox">
            <p>Этот плагин используется для очистки от лишних сообщений спамеров и редактирует базу данных приводя в
                соответствие не совпадающие вещи.</p>
        </div>
    </div>
</div>

<div class="block">
    <h2 class="block2"><span>Очистка от спама</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>" onsubmit="return confirm('Удалить все сообщения и пользователей с указанных IP?')">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Позволяет навести порядок после атаки спамеров. Работает так: вы вводите один или несколько IP
                    адресов (разделены пробелами) и все сообщения и пользователи с этими IP удаляются вместе с другими
                    операциями очистки. Администраторы, модераторы, гости и текущий пользователь не удаляются.</p>
                <table class="aligntop" cellspacing="0">
                    <tr>
                        <th scope="row">IP Адреса</th>
                        <td>
                            <input type="text" name="ip_addys" size="50" maxlength="255"/><br/>
                            <span>Введите один или больше IP адресов разделенных пробелами для удаления из форума (причем рекомендуется также забанить эти IP адреса в разделе банов админ-панели).</span>
                        </td>
                    </tr>
                </table>
            </div>
            <p class="submitend">
                <input type="submit" name="cleanup" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Синхронизировать показатели сообщений/тем форума</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Исправляет несоответствующие действительности показатели количества сообщений/тем каждого форума
                    (обычно если вы редактировали базу данных в ручную) пересчитать верно.</p>
            </div>
            <p class="submitend">
                <input type="submit" name="forum_post_sync" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Синхронизировать количество ответов в темах</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Исправляет сбившееся количество ответов каждой темы (обычно если вы редактировали базу данных в
                    ручную) и пересчитывает верно</p>
            </div>
            <p class="submitend">
                <input type="submit" name="topic_post_sync" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Синхронизировать количество пользовательских сообщений</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Исправляет сбившееся количество сообщений каждого пользователя (обычно если вы удаляли какие то
                    сообщения в базе данных) и пересчитывает верно.</p>
            </div>
            <p class="submitend">
                <input type="submit" name="user_post_sync" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Синхронизировать последние сообщения форума</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Исправляет список последних постов каждого форума. Обычно эта проблема бывает после чистки от спама
                    или после редактирования базы данных.</p>
            </div>
            <p class="submitend">
                <input type="submit" name="forum_last_post" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Синхронизировать последние сообщения тем</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Исправляет список последних постов каждой темы. Обычно эта проблема бывает после чистки от спама или
                    после редактирования базы данных.</p>
            </div>
            <p class="submitend">
                <input type="submit" name="topic_last_post" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Удалить предков</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Удаляет все сообщения чьи родительские темы были удалены, или наоборот темы которые не содержат
                    сообщений и все темы, чьи родительские форумы были удалены. Обычно эта проблема бывает после
                    редактирования базы данных.</p>
            </div>
            <p class="submitend">
                <input type="submit" name="delete_orphans" value="Отправить" />
            </p>
        </form>
    </div>

    <h2 class="block2"><span>Удалить старых пользователей</span></h2>
    <div class="box">
        <form method="post" action="<?php echo $pluginUrlEscaped; ?>" onsubmit="return confirm('Удалить пользователей: <?php echo $obsoleteUsersCount; ?>?')">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>"/>
            <div class="inbox">
                <p>Удаляет пользователей (кроме администраторов, модераторов и гостей), у которых нет сообщений и вложений,
                    а последнее посещение было более года назад. Будет удалено сейчас: <strong><?php echo $obsoleteUsersCount; ?></strong>.</p>
            </div>
            <p class="submitend">
                <input type="submit" name="delete_obsolete_users" value="Отправить" />
            </p>
        </form>
    </div>
</div>
<?php

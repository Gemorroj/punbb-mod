<?php

\define('MAX_DIR_UPLOAD', 100); // here is constant for maximum size of all uploaded files in the dir uploaded/ (in Mbytes)

require PUN_ROOT.'include/common.php';

$s_nump = isset($_GET['nump']) ? (int) $_GET['nump'] : 20;
$s_cat = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;
$s_file = isset($_GET['filter_file']) && \is_string($_GET['filter_file']) ? \trim($_GET['filter_file']) : '';
$s_user = isset($_GET['filter_user']) && \is_string($_GET['filter_user']) ? \trim($_GET['filter_user']) : '';
$s_desc = isset($_GET['filter_desc']) && \is_string($_GET['filter_desc']) ? \trim($_GET['filter_desc']) : '';
$s_sort = isset($_GET['sort']) ? (int) $_GET['sort'] : 5;
$s_u = isset($_GET['u']) ? ((int) $_GET['u'] ? 1 : 0) : 1;
$s_page = isset($_GET['page']) ? (int) $_GET['page'] : 0;

if ($s_page < 0) {
    $s_page = 0;
}
if ($s_nump < 5 || $s_nump > 200) {
    $s_nump = 10;
}

$filter_params = ['nump' => $s_nump];
if ($s_cat) {
    $filter_params['cat'] = $s_cat;
}
if ('' !== $s_file) {
    $filter_params['filter_file'] = $s_file;
}
if ('' !== $s_user) {
    $filter_params['filter_user'] = $s_user;
}
if ('' !== $s_desc) {
    $filter_params['filter_desc'] = $s_desc;
}
if (5 != $s_sort) {
    $filter_params['sort'] = $s_sort;
}
if (1 != $s_u) {
    $filter_params['u'] = $s_u;
}
if ($s_page > 0) {
    $filter_params['page'] = $s_page;
}

$upload_url = static function (array $params = []) use ($filter_params): string {
    return \pun_current_path().'?'.\http_build_query(\array_merge($filter_params, $params), '', '&');
};

$page_title = \pun_htmlspecialchars($pun_config['o_board_title']).' &#187; Upload';
// Load the viewtopic.php language file
require PUN_ROOT.'lang/'.$pun_user['language'].'/topic.php';

require PUN_ROOT.'lang/'.$pun_user['language'].'/uploads.php';

// Check permissions
$upl_conf = $db->fetch_assoc($db->query('SELECT * FROM '.$db->prefix.'uploads_conf WHERE g_id = '.$pun_user['g_id']));
if (!$upl_conf) {
    $upl_conf = $db->fetch_assoc($db->query('SELECT * FROM '.$db->prefix.'uploads_conf WHERE g_id = 0'));
}

$result = $db->query('SELECT g_id, g_title FROM `'.$db->prefix.'groups`');
if (!$result) {
    \error('Unable to get usergroups', __FILE__, __LINE__, $db->error());
}
$i = 0;
while ($i < $db->num_rows($result)) {
    $groups[$i] = $db->fetch_assoc($result);
    $perms[$i] = $db->fetch_assoc($db->query('SELECT * FROM '.$db->prefix.'uploads_conf WHERE g_id = '.$groups[$i]['g_id']));
    if (!$perms[$i]) {
        $perms[$i] = $db->fetch_assoc($db->query('SELECT * FROM '.$db->prefix.'uploads_conf WHERE g_id = 0'));
    }
    ++$i;
}

if (isset($_GET['file'])) {
    // This block was taken from attachment.php (great thanks to Frank Hagstrom (frank.hagstrom+punbb@gmail.com),
    // an author of Attachment mod).
    // lets download a file
    $file_name = $_GET['file'];
    $file_name = \str_replace(['/', '\\'], '_', $file_name); // убираем слэши и бэкслэши, которые могут использоваться в Lin-Win в качестве пути

    if (!$upl_conf['p_view']) {
        \message($lang_common['No permission']);
    }
    if (!$upl_conf['p_globalview']) {
        // check if user can access this file
        $result = $db->query('SELECT uid FROM '.$db->prefix.'uploaded WHERE file=\''.$db->escape($file_name).'\' AND uid = '.$pun_user['id'].' LIMIT 1');
        if (!$result) {
            \error('Error getting this file', __FILE__, __LINE__, $db->error());
        }
        if (!$db->fetch_assoc($result)) {
            \message($lang_common['No permission']);
        }
    }

    if (!\is_file(PUN_ROOT.'uploaded/'.$file_name)) {
        \message($lang_common['Bad request']);
    }

    // update number of downloads
    $result = $db->query('UPDATE '.$db->prefix.'uploaded SET downs=downs+1 WHERE file=\''.$db->escape($file_name).'\' LIMIT 1');
    if (!$result) {
        \error($lang_uploads['Err counter'], __FILE__, __LINE__, $db->error());
    }

    \download(PUN_ROOT.'uploaded/'.$file_name, $file_name);
}

require_once PUN_ROOT.'header.php';

echo '<strong><a href="index.php">'.\pun_htmlspecialchars($pun_config['o_board_title']).'</a> &#187; <a href="'.\pun_current_path().'">'.$lang_uploads['Uploader'].'</a>';
if (!isset($_GET['uploadit']) && 1 == $upl_conf['p_upload']) {
    echo ' &#187; <a href="'.\pun_current_path().'?uploadit=1">'.$lang_uploads['Upload file'].'</a>';
}
echo '</strong><br /><br /><div class="block"><h2><span>'.$lang_uploads['Uploader'].'</span></h2><div class="box"><div class="inbox">';

$message_exit = static function (string $message): never {
    echo '</div></div></div>';
    \message($message);
};

// ////////////////////////////////////////////////////
$result = $db->query('SELECT id,type,exts FROM '.$db->prefix.'uploads_types');
if (!$result) {
    \error('Unable to get types', __FILE__, __LINE__, $db->error());
}
$exts = '';
$cats = $ids = [];
while ($ar = $db->fetch_assoc($result)) {
    $exts .= $ar['exts'].' ';
    $cats[] .= $ar['type'];
    $ids[] .= $ar['id'];
}
// ///////////////////////////////

$exts = \trim($exts); // now we have all file types in one string
if (!$upl_conf['p_view']) {
    echo '<div id="announce" class="block"><h2><span><strong>'.$lang_uploads['Not allowed'].'</strong></span></h2><div class="box"><div class="inbox"><div><strong>'.$lang_uploads['Not allowed mes'].'</strong></div></div></div></div>';
} elseif (isset($_GET['uploadit'])) {
    if (1 == $upl_conf['p_upload']) {
        $maxsize = $upl_conf['u_fsize'];
        $rules = \str_replace('%SIZE%', $maxsize, $lang_uploads['Upload rules mes']);
        $rules = \str_replace('%EXT%', $exts, $rules);

        echo '<div class="inform"><fieldset><legend>'.$lang_uploads['Upload file'].'</legend><div class="infldset"><form method="post" action="'.\pun_current_path().'?" enctype="multipart/form-data"><div><strong>'.$lang_uploads['Upload rules'].'</strong><br /><br />'.$rules.'<br /><br /><table><tr><td align="right">'.$lang_uploads['File'].':</td><td><input type="file" name="file" size="70" maxlength="200" /></td></tr><tr><td align="right">'.$lang_uploads['Descr'].'</td><td><input type="text" name="descr" size="70" maxlength="100" /></td></tr><tr><td align="center"><input type="submit" name="act" value="'.$lang_uploads['Upload file'].'" /></td><td> </td></tr></table></div></form></div></fieldset></div>';
    } else {
        echo '<div id="announce" class="block"><h2><span><strong>'.$lang_uploads['Not allowed'].'</strong></span></h2><div class="box"><div class="inbox"><div><strong>'.$lang_uploads['Not allowed mes'].'</strong></div></div></div></div>';
    }
} elseif (isset($_POST['act'])) {
    // try to upload a file
    if (1 != $upl_conf['p_upload']) {
        $message_exit($lang_uploads['Not allowed']);
    }
    if (!isset($_FILES['file']) || !\is_array($_FILES['file']) || !isset($_FILES['file']['error']) || !\is_int($_FILES['file']['error'])) {
        $message_exit($lang_uploads['Err no file']);
    }

    $upload_error = $_FILES['file']['error'];
    if (\UPLOAD_ERR_NO_FILE === $upload_error) {
        $message_exit($lang_uploads['Err no file']);
    }
    if (\UPLOAD_ERR_INI_SIZE === $upload_error || \UPLOAD_ERR_FORM_SIZE === $upload_error) {
        $message_exit($lang_uploads['Err file big']);
    }
    if (\UPLOAD_ERR_OK !== $upload_error) {
        $message_exit($lang_uploads['Err file couldnot']);
    }

    $temp_name = $_FILES['file']['tmp_name'] ?? '';
    $file_name = isset($_FILES['file']['name']) && \is_string($_FILES['file']['name']) ? $_FILES['file']['name'] : '';
    $file_size = \round(((int) ($_FILES['file']['size'] ?? 0)) / 1024);

    $result = $db->query('SELECT COALESCE(SUM(`size`), 0) FROM `'.$db->prefix.'uploaded`');
    if (!$result) {
        \error('Unable to calculate uploaded files size', __FILE__, __LINE__, $db->error());
    }
    $uploaded_size = (float) $db->result($result);

    // Here could be check of MAX_DIR_UPLOAD > 100 Mbytes, for example
    if (($uploaded_size + $file_size) > MAX_DIR_UPLOAD * 1024) {
        $message_exit('The directory is full. Contact administrator, please.');
    } elseif (!$file_name) {
        $message_exit($lang_uploads['Err no file']);
    } elseif (\file_exists(PUN_ROOT.'uploaded/'.$file_name)) {
        $message_exit($lang_uploads['Err file exists']);
    } elseif ($file_size > $upl_conf['u_fsize']) {
        $message_exit($lang_uploads['Err file big']);
    } elseif (!\in_array('.'.\strtolower(\pathinfo($file_name, \PATHINFO_EXTENSION)), \explode(' ', $exts), true)) {
        $message_exit($lang_uploads['Err file type']);
    } elseif (\mb_strlen($file_name) > 255) {
        $message_exit($lang_uploads['Err file name big']);
    } else {
        // file matches
        if (!\move_uploaded_file($temp_name, PUN_ROOT.'uploaded/'.$file_name) || !\is_file(PUN_ROOT.'uploaded/'.$file_name)) {
            \error('{'.\pun_htmlspecialchars($file_name).'} - '.$lang_uploads['Err file couldnot'], __FILE__, __LINE__);
        }

        // lets deal with description
        $descript = \mb_substr($_POST['descr'], 0, 1000);

        $result = $db->query('
            INSERT INTO '.$db->prefix.'uploaded (
                `file`, `user`, `uid`, `user_stat`, `data`, `size`, `downs`, `descr`
            ) VALUES (
                "'.$db->escape($file_name).'", "'.$db->escape($pun_user['username']).'", "'.$pun_user['id'].'", "'.$db->escape($pun_user['g_user_title']).'", '.$_SERVER['REQUEST_TIME'].', '.$file_size.', 0, "'.$db->escape($descript).'"
            )
        ');
        if (!$result) {
            @\unlink(PUN_ROOT.'uploaded/'.$file_name);
            \error('Unable to add upload data', __FILE__, __LINE__, $db->error());
        }

        echo '<div class="inform"><fieldset><legend>'.$lang_uploads['Upload file'].'</legend><div class="infldset"><div><strong>'.$lang_uploads['File uploaded'].'<a href="'.\pun_current_path().'?file='.\rawurlencode($file_name).'">'.$pun_config['o_base_url'].'/uploads.php?file='.\pun_htmlspecialchars($file_name).'</a></strong></div></div></fieldset></div>';
    }
} elseif (isset($_GET['del'])) {
    $delfile = $_GET['del'];
    $delfile = \str_replace(['/', '\\'], '_', $delfile); // убираем слэши и бэкслэши, которые могут использоваться в Lin-Win в качестве пути

    if ((1 != $upl_conf['p_delete']) && (1 != $upl_conf['p_globaldelete'])) {
        $message_exit($lang_uploads['Not allowed']);
    }
    if (!$upl_conf['p_globaldelete']) {
        $result = $db->query('SELECT uid FROM '.$db->prefix.'uploaded WHERE file = \''.$db->escape($delfile).'\' AND uid = '.$pun_user['id'].' LIMIT 1');
        if (!$result) {
            \error('Error getting this file', __FILE__, __LINE__, $db->error());
        }
        if (!$db->fetch_assoc($result)) {
            $message_exit($lang_uploads['Not allowed']);
        }
    }
    if (!\file_exists(PUN_ROOT.'uploaded/'.$delfile)) {
        $message_exit($lang_uploads['Err file not found']);
    } else {
        if (!@\unlink(PUN_ROOT.'uploaded/'.$delfile)) {
            \error('Unable to delete uploaded file', __FILE__, __LINE__);
        }
        $result = $db->query('DELETE FROM '.$db->prefix.'uploaded WHERE file=\''.$db->escape($delfile).'\'');
        if (!$result) {
            \error('Unable to delete file from table', __FILE__, __LINE__, $db->error());
        }

        echo '<div class="inform"><fieldset><legend>'.$lang_uploads['Delete'].'</legend><div class="infldset"><div>'.\pun_htmlspecialchars($delfile).$lang_uploads['File deleted'].'</div></div></fieldset></div>';
    }
} else {
    $refr = static function (int $sort) use ($upload_url, $s_u): string {
        return '<a href="'.\pun_htmlspecialchars($upload_url(['u' => $s_u ? 0 : 1, 'sort' => $sort])).'">';
    };
    $sql = 1;
    // lets try to filter records
    if ('' !== $s_file) {
        $sql .= ' AND file LIKE "%'.$db->escape($s_file).'%"';
    }
    if ('' !== $s_user) {
        $sql .= ' AND user LIKE "%'.$db->escape($s_user).'%"';
    }
    if ('' !== $s_desc) {
        $sql .= ' AND descr LIKE "%'.$db->escape($s_desc).'%"';
    }
    $cat = (int) $s_cat;
    if ($cat > 0) {
        $result = $db->query('SELECT exts FROM '.$db->prefix.'uploads_types WHERE id = '.$cat);
        if (!$result) {
            \error('Unable to get types', __FILE__, __LINE__, $db->error());
        }
        $extens = [];
        if ($ar = $db->fetch_assoc($result)) {
            $extens = \explode(' ', $ar['exts']);
        }
        if (\count($extens) > 0) {
            $sql .= ' AND (file LIKE "%'.$extens[0].'"';
            for ($i = 1, $all = \count($extens); $i < $all; ++$i) {
                $sql .= ' OR file LIKE "%'.$extens[$i].'"';
            }
            $sql .= ')';
        }
    }

    $sorto = ' ORDER BY data DESC';
    // try to sort on specified column
    $s = (int) $s_sort;
    $sorto = ' ORDER BY ';
    $sorters = ['id', 'file', 'size', 'user', 'user_stat', 'data', 'downs', 'descr'];
    if ($s < 1 || $s >= \count($sorters)) {
        $s = 1;
    }
    $sorto .= $sorters[$s];
    if ($s_u) {
        $sorto .= ' DESC';
    }
    if (5 != $s) {
        $sorto .= ', data DESC';
    }
    $pages = [10, 20, 30, 50, 100];

    echo '<div class="inform"><fieldset><legend>'.$lang_uploads['Filter'].'</legend><div class="infldset"><form method="get" action="'.\pun_current_path().'"><table><tr><td>'.$lang_uploads['Pages'].'</td><td>'.$lang_uploads['Categ'].'</td><td>'.$lang_uploads['Part'].'</td><td>'.$lang_uploads['Posted by'].'</td><td>'.$lang_uploads['Desc'].'</td></tr><tr><td><select id="nump" name="nump">';

    for ($i = 0, $all = \count($pages); $i < $all; ++$i) {
        echo '<option value="'.$pages[$i].'"';
        if ($s_nump == $pages[$i]) {
            echo ' selected="selected"';
        }
        echo '>'.$pages[$i].'</option>';
    }

    echo '</select></td><td><select id="cat" name="cat"><option value="0">'.$lang_uploads['All'].'</option>';

    for ($i = 0, $all = \count($cats); $i < $all; ++$i) {
        echo '<option value="'.$ids[$i].'"';
        if ($s_cat == $ids[$i]) {
            echo ' selected="selected"';
        }
        echo '>'.$cats[$i].'</option>';
    }

    echo '</select></td><td><input type="text" id="filter_file" name="filter_file" size="20" maxlength="200" value="'.\pun_htmlspecialchars($s_file).'" /></td><td><input type="text" id="filter_user" name="filter_user" size="20" maxlength="100" value="'.\pun_htmlspecialchars($s_user).'" /></td><td><input type="text" id="filter_desc" name="filter_desc" size="20" maxlength="200" value="'.\pun_htmlspecialchars($s_desc).'" /></td></tr><tr><td colspan="5"><input type="hidden" name="page" value="0" /><input type="hidden" name="sort" value="'.(int) $s_sort.'" /><input type="hidden" name="u" value="'.(int) $s_u.'" /><input type="submit" name="filter" value="'.$lang_uploads['Enable filter'].'" />&#160; &#160; &#160; <input name="filter" type="button" onclick="window.location=\''.\pun_current_path().'\';" value="'.$lang_uploads['Reset filter'].'" /></td></tr></table></form></div></fieldset></div>';

    if ($upl_conf['p_globalview']) {
        $result = $db->query('SELECT COUNT(1) FROM '.$db->prefix.'uploaded WHERE '.$sql.$sorto);
        if (!$result) {
            \error('Error getting file list', __FILE__, __LINE__, $db->error());
        }
    } else {
        $result = $db->query('SELECT COUNT(1) FROM '.$db->prefix.'uploaded WHERE '.$sql.' AND uid = '.$pun_user['id'].$sorto);
        if (!$result) {
            \error('Error getting file list', __FILE__, __LINE__, $db->error());
        }
    }
    $allrec = $db->result($result); // amount of all records satisfying our query
    $currec = $s_page * $s_nump;
    $kolvop = \ceil($allrec / $s_nump); // number of pages
    $cp = (0 == $kolvop ? 1 : $kolvop); // real
    $temppage = $s_page + 1;
    $flist = \str_replace('%NUM%', $allrec, $lang_uploads['File list']);
    $flist = \str_replace('%CUR%', $temppage, $flist);
    $flist = \str_replace('%ALL%', $cp, $flist);

    echo '<div class="inform"><fieldset><legend>'.$flist.'</legend><div class="infldset">'.$lang_uploads['Upload warn'].'<br /><br /><table class="punmain" cellspacing="1" cellpadding="4"><tr class="punhead"><th class="punhead" style="width:15%">'.$refr(1).$lang_uploads['File'].'</a></th><th class="punhead" style="width:8%">'.$refr(2).$lang_uploads['Size'].'</a></th><th class="punhead" style="width:14%">'.$refr(3).$lang_uploads['Posted by'].'</a></th><th class="punhead" style="width:14%">'.$refr(4).$lang_uploads['Rang'].'</a></th><th class="punhead" style="width:10%">'.$refr(5).$lang_uploads['Date'].'</a></th><th class="punhead" style="width:5%">'.$refr(6).$lang_uploads['Downloaded'].'</a></th><th class="punhead" style="width:24%;white-space:normal">'.$refr(7).$lang_uploads['Desc'].'</a></th>';

    if ($upl_conf['p_delete']) {
        echo '<th class="punhead" style="width:6%">'.$lang_uploads['Delete'].'</th>';
    }

    echo '</tr>';

    if ($upl_conf['p_globalview']) {
        $result = $db->query('SELECT * FROM '.$db->prefix.'uploaded WHERE '.$sql.$sorto.' LIMIT '.$currec.','.$s_nump);
        if (!$result) {
            \error('Error getting file list', __FILE__, __LINE__, $db->error());
        }
    } else {
        $result = $db->query('SELECT * FROM '.$db->prefix.'uploaded WHERE '.$sql.' AND uid = '.$pun_user['id'].$sorto.' LIMIT '.$currec.','.$s_nump);
        if (!$result) {
            \error('Error getting file list', __FILE__, __LINE__, $db->error());
        }
    }

    // fetching file list
    while ($info = $db->fetch_assoc($result)) {
        echo '<tr class="puntopic">';

        // lets do some words wrapping
        if (\mb_strlen($info['file']) > 30) {
            $fl = $info['file'];
            // try to split it
            $ext = \explode('.', $fl);
            $fn = \mb_strlen($ext[\count($ext) - 1]);
            if ($fn > 0 && $fn < 20) {
                $fl = \mb_substr($fl, 0, 27 - $fn).'...'.$ext[\count($ext) - 1];
            } else {
                $fl = \mb_substr($fl, 0, 30); // just first 30 letters of file name
            }
            $fl = \pun_htmlspecialchars($fl);
        } else {
            $fl = \pun_htmlspecialchars($info['file']);
        }
        $ds = \pun_htmlspecialchars($info['descr']);

        echo '<td class="puncon1"><a href="'.\pun_current_path().'?file='.\rawurlencode($info['file']).'">'.$fl.'</a></td><td class="puncon2" align="center">'.\round(@\filesize(PUN_ROOT.'uploaded/'.$info['file']) / 1024, 1).' kb</td><td class="puncon1" align="center"><a href="profile.php?id='.$info['uid'].'">'.\pun_htmlspecialchars($info['user']).'</a></td><td class="puncon1">'.$info['user_stat'].'</td><td class="puncon1" align="center"><span title="'.\date('H:i:s', $info['data']).'">'.\format_time($info['data'], true).'</span></td><td class="puncon1" align="center">'.$info['downs'].'</td><td class="puncon1">'.$ds.'</td>';

        if ($upl_conf['p_globaldelete']) {
            echo '<td class="puncon1" align="center"><a href="'.\pun_current_path().'?del='.\rawurlencode($info['file']).'">'.$lang_uploads['Delete'].'</a></td>';
        } elseif ($upl_conf['p_delete']) {
            if ($info['uid'] == $pun_user['id']) {
                echo '<td class="puncon1" align="center"><a href="'.\pun_current_path().'?del='.\rawurlencode($info['file']).'">'.$lang_uploads['Delete'].'</a></td>';
            } else {
                echo '<td class="puncon1" align="center">----</td>';
            }
        }

        echo '</tr>';
    } // while

    echo '</table><br />';

    if ($cp > 1) {
        echo $lang_uploads['Go to page'];
        for ($i = 1; $i <= $cp; ++$i) {
            if (($i - 1) == $s_page) {
                echo ' '.$i.' ';
            } else {
                echo ' <a href="'.\pun_htmlspecialchars($upload_url(['page' => $i - 1])).'">'.$i.'</a> ';
            }
        }
    }

    echo '</div></fieldset></div>';
}
echo '</div></div></div>';

$footer_style = 'index';

require_once PUN_ROOT.'footer.php';

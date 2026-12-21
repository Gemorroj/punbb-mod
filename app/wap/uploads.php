<?php

require_once PUN_ROOT.'include/common.php';

// Наверно лучше сделать для конкретного действия отдельный шаблон.
// Загрузка/Результат/Показ

/*
 * Maximum size of all uploaded files in the dir uploaded.
 * Size in Mbytes.
*/
\define('MAX_DIR_UPLOAD', 100);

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
$filter_query = \http_build_query($filter_params, '', '&amp;');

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

require_once PUN_ROOT.'lang/'.$pun_user['language'].'/uploads.php';

if (isset($_GET['file'])) {
    // This block was taken from attachment.php (great thanks to Frank Hagstrom (frank.hagstrom+punbb@gmail.com),
    // an author of Attachment mod).
    // lets download a file
    $file_name = $_GET['file'];
    $file_name = \str_replace(['/', '\\'], '_', $file_name); // убираем слэши и бэкслэши, которые могут использоваться в Lin-Win в качестве пути

    if (!$upl_conf['p_view']) {
        \wap_message($lang_common['No permission']);
    }
    if (!$upl_conf['p_globalview']) {
        // check if user can access this file
        $result = $db->query('SELECT uid FROM '.$db->prefix.'uploaded WHERE file=\''.$db->escape($file_name).'\' AND uid = '.$pun_user['id'].' LIMIT 1');
        if (!$result) {
            \error('Error getting this file', __FILE__, __LINE__, $db->error());
        }
        if (!$db->fetch_assoc($result)) {
            \wap_message($lang_common['No permission']);
        }
    }

    if (!\is_file(PUN_ROOT.'uploaded/'.$file_name)) {
        \wap_message($lang_common['Bad request']);
    }

    // update number of downloads
    $result = $db->query('UPDATE '.$db->prefix.'uploaded SET downs=downs+1 WHERE file=\''.$db->escape($file_name).'\' LIMIT 1');
    if (!$result) {
        \error($lang_uploads['Err counter'], __FILE__, __LINE__, $db->error());
    }

    \download(PUN_ROOT.'uploaded/'.$file_name, $file_name);
}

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

if (isset($_GET['uploadit'])) {
    if (1 == $upl_conf['p_upload']) {
        $maxsize = $upl_conf['u_fsize'];
        $rules = \str_replace('%SIZE%', $maxsize, $lang_uploads['Upload rules mes']);
        $rules = \str_replace('%EXT%', $exts, $rules);
    }
} elseif (isset($_POST['act'])) {
    // try to upload a file
    if (1 != $upl_conf['p_upload']) {
        \wap_message($lang_uploads['Not allowed']);
    }
    if (!isset($_FILES['file']) || !\is_array($_FILES['file']) || !isset($_FILES['file']['error']) || !\is_int($_FILES['file']['error'])) {
        \wap_message($lang_uploads['Err no file']);
    }

    $upload_error = $_FILES['file']['error'];
    if (\UPLOAD_ERR_NO_FILE === $upload_error) {
        \wap_message($lang_uploads['Err no file']);
    }
    if (\UPLOAD_ERR_INI_SIZE === $upload_error || \UPLOAD_ERR_FORM_SIZE === $upload_error) {
        \wap_message($lang_uploads['Err file big']);
    }
    if (\UPLOAD_ERR_OK !== $upload_error) {
        \wap_message($lang_uploads['Err file couldnot']);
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
        \wap_message('The directory is full. Contact administrator, please.');
    } elseif (!$file_name) {
        \wap_message($lang_uploads['Err no file']);
    } elseif (\file_exists(PUN_ROOT.'uploaded/'.$file_name)) {
        \wap_message($lang_uploads['Err file exists']);
    } elseif ($file_size > $upl_conf['u_fsize']) {
        \wap_message($lang_uploads['Err file big']);
    } elseif (!\in_array('.'.\strtolower(\pathinfo($file_name, \PATHINFO_EXTENSION)), \explode(' ', $exts), true)) {
        \wap_message($lang_uploads['Err file type']);
    } elseif (\mb_strlen($file_name) > 255) {
        \wap_message($lang_uploads['Err file name big']);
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
    }
} elseif (isset($_GET['del'])) {
    $delfile = $_GET['del'];
    $delfile = \str_replace(['/', '\\'], '_', $delfile); // убираем слэши и бэкслэши, которые могут использоваться в Lin-Win в качестве пути

    if ((1 != $upl_conf['p_delete']) && (1 != $upl_conf['p_globaldelete'])) {
        \wap_message($lang_uploads['Not allowed']);
    }
    if (!$upl_conf['p_globaldelete']) {
        $result = $db->query('SELECT uid FROM '.$db->prefix.'uploaded WHERE file=\''.$db->escape($delfile).'\' AND uid = '.$pun_user['id'].' LIMIT 1');
        if (!$result) {
            \error('Error getting this file', __FILE__, __LINE__, $db->error());
        }
        if (!$db->fetch_assoc($result)) {
            \wap_message($lang_uploads['Not allowed']);
        }
    }

    if (!\file_exists(PUN_ROOT.'uploaded/'.$delfile)) {
        \wap_message($lang_uploads['Err file not found']);
    } else {
        if (!@\unlink(PUN_ROOT.'uploaded/'.$delfile)) {
            \error('Unable to delete uploaded file', __FILE__, __LINE__);
        }
        $result = $db->query('DELETE FROM '.$db->prefix.'uploaded WHERE file=\''.$db->escape($delfile).'\'');
        if (!$result) {
            \error('Unable to delete file from table', __FILE__, __LINE__, $db->error());
        }
    }
} else {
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

    $pages = [5, 10, 20, 30, 50, 100];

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

    while ($info = $db->fetch_assoc($result)) {
        $info['sizeValue'] = 'kb';
        $files[] = $info;
    }
}

// + Language
require_once PUN_ROOT.'lang/'.$pun_user['language'].'/topic.php';
// string #97 $lang_uploads
// - Language

require_once PUN_ROOT.'wap/header.php';

$page_title = $pun_config['o_board_title'].' / '.$lang_uploads['Uploader'];
$smarty->assign('page_title', $page_title);
$smarty->assign('lang_uploads', $lang_uploads);
$smarty->assign('upl_conf', $upl_conf);
$smarty->assign('rules', @$rules);
$smarty->assign('file_name', @$file_name);
$smarty->assign('delfile', @$delfile);
$smarty->assign('pages', @$pages);
$smarty->assign('s_nump', $s_nump);
$smarty->assign('s_cat', $s_cat);
$smarty->assign('s_file', $s_file);
$smarty->assign('s_user', $s_user);
$smarty->assign('s_desc', $s_desc);
$smarty->assign('s_sort', $s_sort);
$smarty->assign('s_page', $s_page);
$smarty->assign('flist', @$flist);
$smarty->assign('files', @$files);
$smarty->assign('cp', @$cp);
$smarty->assign('s_u', $s_u);
$smarty->assign('u_next', $s_u ? 0 : 1);
$smarty->assign('filter_query', $filter_query);
// $smarty->assign('',           $);

$smarty->display('uploads.tpl');

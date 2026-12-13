<?php
if ($loggedIn) {
    $type = $_POST['type'] ?? '';
    $searchName = sanitizeString($_POST['search'] ?? '', 'search_format');
    $system = $_POST['system'] ?? '';
    $systemOnly = !empty($_POST['systemOnly']);

    if ($systems->verifySystem($system)) {
        $join = $systemOnly ? 'INNER JOIN' : 'LEFT JOIN';
        $search = $mysql->prepare("SELECT a.name, IF(s.itemID IS NULL, 0, 1) AS systemSkill
            FROM charAutocomplete a $join charAutocomplete_systems s
                ON a.itemID = s.itemID AND s.`system` = ?
            WHERE a.approved = 1 AND a.type = ? AND a.searchName LIKE ?
            ORDER BY systemSkill DESC, a.name LIMIT 5");
        $search->execute([$system, $type, "%{$searchName}%"]);
        $lastType = null;
        foreach ($search->fetchAll() as $item) {
            $classes = [];
            if (!$item['systemSkill']) $classes[] = 'nonSystemItem';
            if ($lastType !== null && $item['systemSkill'] != $lastType) $classes[] = 'lineAbove';
            $lastType = $item['systemSkill'];
            $class = $classes ? ' class="' . implode(' ', $classes) . '"' : '';
            echo '<a href=""' . $class . '>' . htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') . "</a>\n";
        }
    }
}

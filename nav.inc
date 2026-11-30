<?php
/*
  filename: nav.inc
  author: Minh Nguyen
  created: 16/11/2026
  description: Main menu, highlights the link of the page that is open.
*/

$this_file = basename($_SERVER["SCRIPT_NAME"]);

// A page can set $current_page before including header.inc
if (!isset($current_page)) {
    $current_page = $this_file;
}

$menu_items = array(
    "index.php" => "Home",
    "jobs.php"  => "Job Descriptions",
    "apply.php" => "Apply",
    "about.php" => "About"
);
?>
    <nav aria-label="Main">
      <ul class="menu">
<?php
foreach ($menu_items as $menu_file => $menu_label) {
    if ($menu_file == $current_page) {
        // "page" when the link is the open page, "true" when the open page only belongs to that section
        if ($menu_file == $this_file) {
            $current_value = "page";
        } else {
            $current_value = "true";
        }
        echo "        <li><a href=\"$menu_file\" aria-current=\"$current_value\">$menu_label</a></li>\n";
    } else {
        echo "        <li><a href=\"$menu_file\">$menu_label</a></li>\n";
    }
}
?>
      </ul>
    </nav>

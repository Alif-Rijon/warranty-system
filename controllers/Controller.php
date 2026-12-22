<?php
// NEW: Controller.php - parent class of all controllers.
class Controller {
    // Show one file of the views folder. $data becomes normal variables inside the view:
    // render("admin/users", compact("staff")) -> the view can use $staff
    protected function render($view, $data = []) {
        extract($data);
        require __DIR__ . "/../views/" . $view . ".php";
    }
}

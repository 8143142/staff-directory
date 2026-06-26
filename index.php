<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/employees.php';
require_once __DIR__ . '/includes/export.php';
require_once __DIR__ . '/includes/users.php';
require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/employments.php';
require_once __DIR__ . '/includes/migrate.php';

Auth::init();
Migrate::run();

function employeeFormState(int $id, array $post): array {
    $employee = Employees::get($id);
    if (!$employee) {
        $employee = $post;
        $employee['id'] = $id;
    }
    if (!empty($post['employments']) && is_array($post['employments'])) {
        $employee['employments'] = array_values($post['employments']);
    }
    if (!empty($post['educations']) && is_array($post['educations'])) {
        $employee['educations'] = array_values($post['educations']);
    }
    return $employee;
}

$page = $_GET['page'] ?? 'directory';
$action = $_POST['action'] ?? '';
$login_error = null;
$save_error  = null;
$user_error  = null;
$password_error = null;
$password_success = null;

// --- POST обработка ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'login':
            if (Auth::login($_POST['username'] ?? '', $_POST['password'] ?? '')) {
                header('Location: ' . APP_URL . '/index.php');
                exit;
            }
            $login_error = 'Неверный логин или пароль.';
            $page = 'login';
            break;

        case 'logout':
            Auth::logout();
            header('Location: ' . APP_URL . '/index.php?page=login');
            exit;

        case 'save_employee':
            Auth::requireAdmin();
            $id = (int)($_POST['id'] ?? 0);
            $result = Employees::save($_POST, $id);
            if (is_array($result) && isset($result['error'])) {
                $save_error = $result['error'];
                $page = 'employee_form';
                $employee = $_POST;
                $employee['id'] = $id;
            } else {
                if (!empty($_FILES['avatar'])) {
                    $upload = Employees::handleAvatarUpload((int)$result, $_FILES['avatar']);
                    if (is_array($upload) && isset($upload['error'])) {
                        $save_error = $upload['error'];
                        $page = 'employee_form';
                        $employee = employeeFormState((int)$result, $_POST);
                        break;
                    }
                }
                $docs = Employees::handleAllDocumentUploads((int)$result, $_FILES, $_POST);
                if (is_array($docs) && isset($docs['error'])) {
                    $save_error = $docs['error'];
                    $page = 'employee_form';
                    $employee = employeeFormState((int)$result, $_POST);
                    break;
                }
                header('Location: ' . APP_URL . '/index.php?page=view&id=' . $result);
                exit;
            }
            break;

        case 'delete_doc':
            Auth::requireAdmin();
            Documents::delete((int)($_POST['doc_id'] ?? 0));
            $eid = (int)($_POST['employee_id'] ?? 0);
            header('Location: ' . APP_URL . '/index.php?page=edit&id=' . $eid);
            exit;

        case 'delete_employee':
            Auth::requireAdmin();
            Employees::delete((int)($_POST['id'] ?? 0));
            header('Location: ' . APP_URL . '/index.php');
            exit;

        case 'save_user':
            Auth::requireAdmin();
            $uid = (int)($_POST['id'] ?? 0);
            $result = $uid ? Users::update($uid, $_POST) : Users::create($_POST);
            if (is_array($result) && isset($result['error'])) {
                $user_error = $result['error'];
                $page = 'users';
            } else {
                header('Location: ' . APP_URL . '/index.php?page=users&saved=1');
                exit;
            }
            break;

        case 'delete_user':
            Auth::requireAdmin();
            Users::delete((int)($_POST['id'] ?? 0));
            header('Location: ' . APP_URL . '/index.php?page=users');
            exit;

        case 'change_password':
            Auth::requireLogin();
            $result = Users::changePassword(
                (int)($_SESSION['user_id'] ?? 0),
                $_POST['current_password'] ?? '',
                $_POST['new_password'] ?? '',
                $_POST['confirm_password'] ?? ''
            );
            if (is_array($result) && isset($result['error'])) {
                $password_error = $result['error'];
                $page = 'account';
            } else {
                $password_success = 'Пароль успешно изменён.';
                $page = 'account';
            }
            break;

        case 'reset_user_password':
            Auth::requireAdmin();
            $uid = (int)($_POST['user_id'] ?? 0);
            if ($uid === (int)($_SESSION['user_id'] ?? 0)) {
                $user_error = 'Свой пароль меняйте в разделе «Пароль».';
                $page = 'users';
                break;
            }
            $result = Users::resetPassword($uid, $_POST['new_password'] ?? '');
            if (is_array($result) && isset($result['error'])) {
                $user_error = $result['error'];
            } else {
                header('Location: ' . APP_URL . '/index.php?page=users&saved=1');
                exit;
            }
            $page = 'users';
            break;
    }
}

// --- Защита страниц ---
if ($page !== 'login' && $page !== 'install' && !Auth::check()) {
    if (!DB::isInstalled() && $page !== 'install') {
        header('Location: ' . APP_URL . '/install.php');
        exit;
    }
    header('Location: ' . APP_URL . '/index.php?page=login');
    exit;
}

// --- Данные для страниц ---
$statuses    = Employees::statuses();
$departments  = Employees::getDepartments();
$universities = Employees::getUniversities();
$specialties  = Employees::getSpecialties();
$stats       = Employees::stats();
$user        = Auth::user();

$search_params = [
    'search'         => trim($_GET['search'] ?? ''),
    'status'         => $_GET['status'] ?? '',
    'department'     => $_GET['department'] ?? '',
    'edu_university' => $_GET['edu_university'] ?? '',
    'edu_specialty'  => $_GET['edu_specialty'] ?? '',
    'orderby'        => $_GET['orderby'] ?? 'last_name',
    'order'          => $_GET['order'] ?? 'ASC',
    'page'           => (int)($_GET['p'] ?? 1),
    'per_page'       => 20,
];

// Скачивание документа с проверкой прав
if ($page === 'doc' && Auth::check()) {
    Documents::stream((int)($_GET['id'] ?? 0));
}

// Экспорт Excel (CSV)
if ($page === 'export' && Auth::check()) {
    $type = $_GET['type'] ?? 'all';
    if ($type === 'education' && !Permissions::canExportEducation()) {
        http_response_code(403);
        die('Экспорт образования недоступен для вашей роли.');
    }
    if (!empty($_GET['id'])) {
        $emp = Employees::get((int)$_GET['id']);
        $rows = $emp ? Export::prepareRows($emp) : [];
    } else {
        $export_params = $search_params;
        $export_params['per_page'] = 5000;
        $export_params['page'] = 1;
        $result = Employees::search($export_params);
        $rows = [];
        foreach ($result['items'] as $e) {
            foreach (Export::prepareRows($e) as $row) {
                $rows[] = $row;
            }
        }
    }
    $cols = Permissions::exportColumns($type);
    $fname = ($type === 'education' ? 'obrazovanie_' : 'sotrudniki_') . date('Y-m-d') . '.csv';
    Export::csv($rows, $fname, $cols);
}

// --- Рендер ---
function render(string $page_file, array $vars = []): void {
    global $page;
    $vars['page'] = $page;
    extract($vars);
    include __DIR__ . '/pages/layout/header.php';
    include __DIR__ . "/pages/{$page_file}.php";
    include __DIR__ . '/pages/layout/footer.php';
}

switch ($page) {
    case 'login':
        render('login', compact('login_error'));
        break;

    case 'view':
        $employee = Employees::get((int)($_GET['id'] ?? 0));
        if (!$employee) { header('Location: ' . APP_URL); exit; }
        if (Auth::isReadOnly()) {
            $result = Employees::search($search_params);
            $documents = Documents::forEmployee((int)$employee['id']);
            render('viewer_browse', compact('result', 'search_params', 'statuses', 'departments', 'stats', 'user', 'universities', 'specialties', 'employee', 'documents'));
            break;
        }
        $documents = Documents::forEmployee((int)$employee['id']);
        render('view', compact('employee', 'statuses', 'user', 'documents'));
        break;

    case 'add':
    case 'edit':
        Auth::requireAdmin();
        $employee = $page === 'edit'
            ? Employees::get((int)($_GET['id'] ?? 0))
            : [];
        if ($page === 'edit' && !$employee) { header('Location: ' . APP_URL); exit; }
        $documents = $employee ? Documents::forEmployee((int)$employee['id']) : [];
        render('employee_form', compact('employee', 'statuses', 'departments', 'save_error', 'user', 'documents'));
        break;

    case 'users':
        Auth::requireAdmin();
        $users_list = Users::all();
        render('users', compact('users_list', 'user_error', 'user'));
        break;

    case 'account':
        Auth::requireLogin();
        render('account', compact('user', 'password_error', 'password_success'));
        break;

    default:
        $result = Employees::search($search_params);
        if (Auth::isReadOnly()) {
            render('viewer_browse', compact('result', 'search_params', 'statuses', 'departments', 'stats', 'user', 'universities', 'specialties'));
        } else {
            render('directory', compact('result', 'search_params', 'statuses', 'departments', 'stats', 'user', 'universities', 'specialties'));
        }
        break;
}

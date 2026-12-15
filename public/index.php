<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DocumentController;
use App\Controllers\PrintController;
use App\Controllers\StudentController;
use App\Controllers\SupportController;
use App\Helpers\Auth;
use App\Helpers\Env;
use App\Helpers\Response;

$basePath = dirname(__DIR__);

if (is_file($basePath . '/vendor/autoload.php')) {
    require_once $basePath . '/vendor/autoload.php';
}

spl_autoload_register(function (string $class) use ($basePath): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = $basePath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $rel . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

Env::load($basePath . '/.env');
Auth::startSession();

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($requestUri, $scriptDir)) {
    $requestUri = substr($requestUri, strlen($scriptDir));
}
$route = '/' . trim($requestUri, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Routing table
if ($route === '/' && $method === 'GET') {
    if (!Auth::check()) {
        Response::redirect('login');
    }
    Response::redirect(Auth::isRole('binus_support') ? 'support/dashboard' : 'student/dashboard');
}

if ($route === '/login' && $method === 'GET') {
    (new AuthController())->showLogin();
} elseif ($route === '/login' && $method === 'POST') {
    (new AuthController())->login();
} elseif ($route === '/register' && $method === 'GET') {
    (new AuthController())->showRegister();
} elseif ($route === '/register' && $method === 'POST') {
    (new AuthController())->register();
} elseif ($route === '/logout' && $method === 'POST') {
    (new AuthController())->logout();
}
// Student Routes
elseif ($route === '/student/dashboard' && $method === 'GET') {
    (new StudentController())->dashboard();
} elseif ($route === '/student/profile' && $method === 'GET') {
    (new StudentController())->profile();
} elseif ($route === '/student/profile' && $method === 'POST') {
    (new StudentController())->updateProfile();
} elseif ($route === '/student/apply/new' && $method === 'GET') {
    (new StudentController())->showApply('new');
} elseif ($route === '/student/apply/renewal' && $method === 'GET') {
    (new StudentController())->showApply('renewal');
} elseif ($route === '/student/apply' && $method === 'POST') {
    (new StudentController())->submitApply();
} elseif (preg_match('#^/student/applications/(\d+)$#', $route, $m) && $method === 'GET') {
    (new StudentController())->showApplication((int) $m[1]);
} elseif (preg_match('#^/student/applications/(\d+)/resubmit$#', $route, $m) && $method === 'POST') {
    (new StudentController())->resubmitRevision((int) $m[1]);
} elseif ($route === '/student/notifications/read' && $method === 'POST') {
    (new StudentController())->markNotificationsRead();
}
// BINUS Support Routes
elseif ($route === '/support/dashboard' && $method === 'GET') {
    (new SupportController())->dashboard();
} elseif ($route === '/support/students' && $method === 'GET') {
    (new SupportController())->students();
} elseif (preg_match('#^/support/students/(\d+)/verify$#', $route, $m) && $method === 'POST') {
    (new SupportController())->toggleStudentVerification((int) $m[1]);
} elseif ($route === '/support/applications' && $method === 'GET') {
    (new SupportController())->applications();
} elseif (preg_match('#^/support/applications/(\d+)$#', $route, $m) && $method === 'GET') {
    (new SupportController())->applicationDetail((int) $m[1]);
} elseif (preg_match('#^/support/applications/(\d+)/verify-payment$#', $route, $m) && $method === 'POST') {
    (new SupportController())->verifyPayment((int) $m[1]);
} elseif (preg_match('#^/support/applications/(\d+)/approve$#', $route, $m) && $method === 'POST') {
    (new SupportController())->approveApplication((int) $m[1]);
} elseif (preg_match('#^/support/applications/(\d+)/reject$#', $route, $m) && $method === 'POST') {
    (new SupportController())->rejectApplication((int) $m[1]);
} elseif (preg_match('#^/support/applications/(\d+)/revision$#', $route, $m) && $method === 'POST') {
    (new SupportController())->requestRevision((int) $m[1]);
} elseif (preg_match('#^/support/applications/(\d+)/retry-pdf$#', $route, $m) && $method === 'POST') {
    (new SupportController())->retryDocumentGeneration((int) $m[1]);
} elseif ($route === '/support/settings' && $method === 'GET') {
    (new SupportController())->settings();
} elseif ($route === '/support/settings/general' && $method === 'POST') {
    (new SupportController())->saveSettings();
} elseif ($route === '/support/settings/period' && $method === 'POST') {
    (new SupportController())->savePeriod();
} elseif ($route === '/support/settings/template' && $method === 'POST') {
    (new SupportController())->saveTemplate();
} elseif ($route === '/support/audit-logs' && $method === 'GET') {
    (new SupportController())->auditLogs();
}
// Print Center
elseif ($route === '/support/print-center' && $method === 'GET') {
    (new PrintController())->index();
} elseif ($route === '/support/print-center/generate' && $method === 'POST') {
    (new PrintController())->generateBatch();
} elseif (preg_match('#^/support/print-center/batches/(\d+)/confirm-print$#', $route, $m) && $method === 'POST') {
    (new PrintController())->confirmPrinted((int) $m[1]);
}
// Protected Document Downloads
elseif (preg_match('#^/documents/payment/(\d+)$#', $route, $m) && $method === 'GET') {
    (new DocumentController())->downloadPaymentProof((int) $m[1]);
} elseif (preg_match('#^/documents/attachment/(\d+)$#', $route, $m) && $method === 'GET') {
    (new DocumentController())->downloadApplicationDoc((int) $m[1]);
} elseif (preg_match('#^/documents/form/(\d+)$#', $route, $m) && $method === 'GET') {
    (new DocumentController())->downloadIndividualForm((int) $m[1]);
} elseif (preg_match('#^/documents/batch/(\d+)/pdf$#', $route, $m) && $method === 'GET') {
    (new DocumentController())->downloadBatchPdf((int) $m[1]);
} elseif (preg_match('#^/documents/batch/(\d+)/zip$#', $route, $m) && $method === 'GET') {
    (new DocumentController())->downloadBatchZip((int) $m[1]);
} else {
    http_response_code(404);
    Response::view('errors/404', ['pageTitle' => 'Halaman Tidak Ditemukan'], 'app');
}

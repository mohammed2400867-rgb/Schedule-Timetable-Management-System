<?php

//die('DEBUG: CORRECT INDEX.PHP IS RUNNING');
/**
 * Front Controller — Schedule Timetable Management System (SchedMS)
 * Pure PHP + XAMPP MySQL MVC entrypoint.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';

require_once __DIR__ . '/models/BaseModel.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Faculty.php';
require_once __DIR__ . '/models/Course.php';
require_once __DIR__ . '/models/Instructor.php';
require_once __DIR__ . '/models/Room.php';
require_once __DIR__ . '/models/Building.php';
require_once __DIR__ . '/models/Schedule.php';
require_once __DIR__ . '/models/Semester.php';
require_once __DIR__ . '/models/SchedulePlan.php';
require_once __DIR__ . '/models/ScheduleRequest.php';
require_once __DIR__ . '/models/StudentRequest.php';
require_once __DIR__ . '/models/Message.php';
require_once __DIR__ . '/models/AuditLog.php';

require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/CrudController.php';
require_once __DIR__ . '/controllers/ScheduleController.php';
require_once __DIR__ . '/controllers/SemesterController.php';
require_once __DIR__ . '/controllers/PlanController.php';
require_once __DIR__ . '/controllers/ScheduleRequestController.php';
require_once __DIR__ . '/controllers/StudentRequestController.php';
require_once __DIR__ . '/controllers/MessageController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/PageController.php';
require_once __DIR__ . '/routes/web.php';
require_once __DIR__ . '/seed.php';

function handleAppException(Throwable $e): void
{
    $isApi = strpos(resolveRoutePath(), '/api/') === 0;

    if ($e instanceof PDOException) {
        $sqlState = (string) $e->getCode();
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($driverCode === 1062 || $sqlState === '23000') {
            $msg = 'A record with that value already exists.';
            $status = 409;
        } elseif ($driverCode === 1452) {
            $msg = 'Referenced record does not exist.';
            $status = 400;
        } elseif ($driverCode === 2002 || $driverCode === 1045 || $sqlState === 'HY000') {
            $msg = 'Cannot connect to XAMPP MySQL. Make sure MySQL is started in XAMPP Control Panel.';
            $status = 503;
        } else {
            $msg = 'Database error occurred.';
            $status = 500;
        }
    } else {
        $msg = 'Internal server error.';
        $status = 500;
    }

    error_log('SchedMS Error: ' . $e->getMessage());

    if ($isApi) {
        AuthMiddleware::jsonResponse(['ok' => false, 'msg' => $msg], $status);
    }

    PageController::render('error', [
        'title'   => 'Server Error',
        'status'  => $status,
        'message' => $msg,
    ], $status);
}

try {
    db();
    seedIfEmpty();
    dispatchRequest();
} /*catch (Throwable $e) {
    handleAppException($e);
}*/
catch (Throwable $e) {
    echo '<pre>';
    echo $e->getMessage();
    echo '</pre>';
    exit;
}
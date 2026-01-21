<?php

function route($method, $path, $handler)
{
    $reqMethod = $_SERVER['REQUEST_METHOD'];
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // Remove base path (case-insensitive)
    if (stripos($uri, BASE_PATH) === 0) {
        $uri = substr($uri, strlen(BASE_PATH));
    }

    if ($uri === '') $uri = '/';
    $uri = rtrim($uri, '/') ?: '/';

    // Check for exact match
    if ($reqMethod === $method && $uri === $path) {
        dispatch($handler);
    }

    // Check for regex match if path contains regex characters
    if ($reqMethod === $method && strpos($path, '(') !== false) {
        $pattern = "#^" . $path . "$#";
        if (preg_match($pattern, $uri, $matches)) {
            array_shift($matches); // Remove full match
            dispatch($handler, $matches);
        }
    }
}

function dispatch($handler, $params = [])
{
    [$controllerPath, $action] = explode('@', $handler);
    $parts = preg_split('/[\\\\\/]/', $controllerPath);
    $controllerClassName = end($parts);
    require_once __DIR__ . "/../app/Controllers/$controllerPath.php";
    $container = new Container();
    $instance = $container->resolve($controllerClassName);
    call_user_func_array([$instance, $action], $params);
    exit;
}

/* ROUTES */
route('GET',  '/',         'AuthController@loginForm');
route('POST', '/login',    'AuthController@login');
route('GET',  '/logout',   'AuthController@logout');
route('GET',  '/dashboard', 'DashboardController@index');
route('GET',  '/dashboard/analytics', 'DashboardController@projectAnalytics');
route('GET', '/notifications/read', 'NotificationController@read');
route('GET',  '/forgot-password', 'AuthController@forgotForm');
route('POST', '/forgot-password', 'AuthController@sendResetLink');
route('GET',  '/change-password', 'AuthController@changePasswordForm');
route('POST', '/update-password', 'AuthController@updatePassword');

route('GET',  '/reset-password', 'AuthController@resetForm');
route('POST', '/reset-password', 'AuthController@resetPassword');
route('GET',  '/employees/create', 'EmployeeController@create');
route('POST', '/employees/store',  'EmployeeController@store');
route('POST', '/employees/statusupdate', 'EmployeeController@statusUpdate');
route('GET',  '/employees', 'EmployeeController@index');
route('GET', '/employees/view/{id}', 'EmployeeController@view');
route('GET', '/api/employees', 'EmployeeController@apiEmployees');
route('GET', '/projects', 'Sales/EstimateController@index');
route('GET', '/api/estimates', 'Sales/EstimateAjaxController@apiEstimates');
route('POST', '/api/project/save', 'Sales/ProjectController@saveProject');
route('POST', '/api/estimate/save', 'Sales/EstimateAjaxController@saveEstimate');
route('POST', '/api/project/timeline/save', 'Sales/ProjectController@saveTimeline');
route('POST', '/api/project/receipt/save', 'Sales/ProjectController@saveReceipt');
route('POST', '/api/project/document/save', 'Sales/ProjectController@saveDocument');
route('POST', '/api/project/update-status', 'Sales/ProjectController@updateStatus');
route('GET',  '/api/project/get-booking-info', 'Sales/ProjectController@getBookingInfo');
route('POST', '/api/project/confirm-booking', 'Sales/ProjectController@confirmBooking');

// Client Public Booking Flow
route('GET', '/client/booking/([a-f0-9]+)', 'Sales/ProjectController@showClientBookingForm');
route('GET', '/client/proposal/([a-f0-9]+)', 'Sales/ProjectController@viewProposalPDF');
route('POST', '/client/confirm-booking', 'Sales/ProjectController@handleClientSubmission');

route('GET', '/api/project/get', 'Sales/ProjectController@apiGetProject');
route('GET', '/projects/view/([a-f0-9]+)', 'Sales/ProjectController@viewProject');
route('POST', '/estimates/update-timeline-date', 'Sales/ProjectController@updateTimelineDate');
route('POST', '/projects/documents/upload', 'Sales/ProjectController@saveDocument');
route('POST', '/projects/documents/delete', 'Sales/ProjectController@deleteDocument');
route('GET', '/projects/booking-form/([a-f0-9]+)', 'Sales/ProjectController@downloadBookingForm');
route('POST', '/api/project/raise-request', 'Sales/RequestController@saveRaiseRequest');
route('POST', '/api/project/update-request', 'Sales/RequestController@updateRequest');
route('GET',  '/projects/requests', 'Sales/RequestController@requests');
route('POST', '/api/project/update-request-status', 'Sales/RequestController@updateRequestStatus');
route('POST', '/api/project/generate-timeline', 'Sales/ProjectController@generateTimeline');
route('POST', '/api/project/save-timeline-steps', 'Sales/ProjectController@apiSaveProjectTimeline');
route('POST', '/api/project/mark-estimate-current', 'Sales/ProjectController@markEstimateAsCurrent');
route('GET',  '/sales/designer-availability', 'Sales/EstimateController@designerAvailability');

route('GET',  '/estimates/add', 'Sales/EstimateController@create');
route('GET',  '/estimates/view/([a-f0-9]+)', 'Sales/EstimateController@view');
route('GET',  '/estimates/download/([a-f0-9]+)', 'Sales/EstimateController@download');
route('GET',  '/estimates/edit/([a-f0-9]+)', 'Sales/EstimateController@edit');
route('GET',  '/estimates/contract/([a-f0-9]+)', 'Sales/EstimateController@contract');
route('GET',  '/estimates/interim/([a-f0-9]+)', 'Sales/EstimateController@interim');
route('POST', '/estimates/autosave', 'Sales/EstimateAjaxController@autoSave');
route('GET', '/estimates/branches', 'Sales/EstimateAjaxController@getBranches');
route('POST', '/estimates/get-group-id', 'Sales/EstimateAjaxController@fetchGroupId');
route('POST', '/estimates/save-product', 'Sales/EstimateAjaxController@saveEstimateProduct');
route('GET', '/estimates/items/all', 'Sales/EstimateAjaxController@getAllEstimateItems');
route('GET', '/estimates/floors', 'Sales/EstimateAjaxController@getFloorNames');
route('GET', '/estimates/products/search', 'Sales/ProductController@apiSearch');
route('POST', '/estimates/update-discount', 'Sales/EstimateAjaxController@updateDiscount');
route('POST', '/estimates/update-complimentaries', 'Sales/EstimateAjaxController@updateComplimentaries');

// QC Workflow Routes
route('GET',  '/sales/qc', 'Sales/QCController@dashboard');
route('GET',  '/api/qc/pending-estimates', 'Sales/QCController@getPendingEstimates');
route('POST', '/api/estimate/send-to-qc', 'Sales/EstimateController@sendToQC');
route('POST', '/api/qc/assign', 'Sales/QCController@assignQC');
route('POST', '/api/qc/reassign', 'Sales/QCController@reassignQC');
route('POST', '/api/qc/approve', 'Sales/QCController@approveEstimate');
route('POST', '/api/qc/reject', 'Sales/QCController@rejectEstimate');
route('GET',  '/api/qc/activity-log', 'Sales/QCController@viewActivityLog');



route('GET',  '/sales/products', 'Sales/ProductController@index');
route('GET',  '/sales/products/create', 'Sales/ProductController@create');
route('POST', '/sales/products/store',  'Sales/ProductController@store');
route('GET',  '/sales/products/edit', 'Sales/ProductController@edit');
route('POST', '/sales/products/update', 'Sales/ProductController@update');
route('POST', '/sales/products/delete', 'Sales/ProductController@delete');
route('GET',  '/api/products/search', 'Sales/ProductController@apiSearch');

route('GET',  '/superadmin/assign-permissions', 'SuperAdminPermissionController@index');
route('POST', '/superadmin/assign-permissions', 'SuperAdminPermissionController@store');

route('GET',  '/superadmin/manage-permissions', 'SuperAdminManagePermissionController@index');
route('POST', '/superadmin/manage-permissions/page', 'SuperAdminManagePermissionController@pageAction');
route('POST', '/superadmin/manage-permissions/sub',  'SuperAdminManagePermissionController@subAction');


http_response_code(404);
echo "404 - Page Not Found";

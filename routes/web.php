<?php

function route($method, $path, $handler)
{
    $reqMethod = $_SERVER['REQUEST_METHOD'];
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // Remove base path (case-insensitive)
    if (stripos($uri, BASE_PATH) === 0) {
        $uri = substr($uri, strlen(BASE_PATH));
    }

    if ($uri === '')
        $uri = '/';
    $uri = rtrim($uri, '/') ?: '/';
    
    // Only log match pokušaji for raise-request to avoid log spam
    if (strpos($uri, 'raise-request') !== false) {
        error_log("[Router] TRY MATCH: Method=$reqMethod, URI=$uri, PATH=$path");
    }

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
    
    try {
        $instance = $container->resolve($controllerClassName);
        call_user_func_array([$instance, $action], $params);
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

/* ROUTES */
route('GET', '/', 'Auth/AuthController@loginForm');
route('GET', '/login', 'Auth/AuthController@loginForm');
route('POST', '/login', 'Auth/AuthController@login');
route('GET', '/client/login', 'Auth/AuthController@clientLoginForm');
route('POST', '/client/login', 'Auth/AuthController@clientLogin');
route('GET', '/logout', 'Auth/AuthController@logout');
route('GET', '/dashboard', 'Shared/DashboardController@index');
route('GET', '/guide', 'Shared/HelpController@index');
route('GET', '/dashboard/analytics', 'Shared/DashboardController@projectAnalytics');
route('GET', '/notifications/read', 'Shared/NotificationController@read');
route('GET', '/notifications/mark-all-read', 'Shared/NotificationController@markAllRead');
route('POST', '/api/push/subscribe', 'Shared/PushSubscriptionController@subscribe');
route('POST', '/api/push/unsubscribe', 'Shared/PushSubscriptionController@unsubscribe');
route('GET', '/api/search/smart', 'Shared/SearchController@smartSearch');

route('GET', '/forgot-password', 'Auth/AuthController@forgotForm');
route('POST', '/forgot-password', 'Auth/AuthController@sendResetLink');
route('GET', '/change-password', 'Auth/AuthController@changePasswordForm');
route('POST', '/update-password', 'Auth/AuthController@updatePassword');

route('GET', '/reset-password', 'Auth/AuthController@resetForm');
route('POST', '/reset-password', 'Auth/AuthController@resetPassword');
route('GET', '/employees/create', 'HR/EmployeeController@create');
route('POST', '/employees/store', 'HR/EmployeeController@store');
route('POST', '/employees/statusupdate', 'HR/EmployeeController@statusUpdate');
route('GET', '/employees', 'HR/EmployeeController@index');
route('GET', '/employees/view/{id}', 'HR/EmployeeController@view');
route('GET', '/api/employees', 'HR/EmployeeController@apiEmployees');
route('GET', '/projects', 'Sales/EstimateController@index');
route('GET', '/api/estimates', 'Sales/EstimateAjaxController@apiEstimates');
route('GET', '/api/project/export', 'Sales/ProjectController@exportToExcel');
route('POST', '/api/project/save', 'Sales/ProjectController@saveProject');
route('POST', '/api/estimate/save', 'Sales/EstimateAjaxController@saveEstimate');
route('POST', '/api/project/timeline/save', 'Sales/ProjectController@saveTimeline');
route('POST', '/api/project/receipt/save', 'Sales/ProjectController@saveReceipt');
route('POST', '/api/project/document/save', 'Sales/ProjectController@saveDocument');
route('POST', '/api/project/update-status', 'Sales/ProjectController@updateStatus');
route('GET', '/api/project/get-booking-info', 'Sales/ProjectController@getBookingInfo');
route('POST', '/api/project/confirm-booking', 'Sales/ProjectController@confirmBooking');

// Client Public Booking Flow
route('GET', '/client/booking/([a-f0-9]+)', 'Sales/ProjectController@showClientBookingForm');
route('GET', '/client/proposal/([a-f0-9]+)', 'Sales/ProjectController@viewProposalPDF');
route('POST', '/client/confirm-booking', 'Sales/ProjectController@handleClientSubmission');
route('GET', '/client/dashboard', 'Client/DashboardController@index');

route('GET', '/api/project/get', 'Sales/ProjectController@apiGetProject');
route('GET', '/projects/view/([a-f0-9]+)', 'Sales/ProjectController@viewProject');
route('POST', '/projects/view/([a-f0-9]+)', 'Sales/ProjectController@viewProject');
route('POST', '/estimates/update-timeline-date', 'Sales/ProjectController@updateTimelineDate');
route('POST', '/api/project/timeline/reset', 'Sales/ProjectController@resetTimeline');
route('POST', '/projects/documents/upload', 'Sales/ProjectController@saveDocument');
route('POST', '/projects/documents/delete', 'Sales/ProjectController@deleteDocument');
route('GET', '/projects/booking-form/([a-f0-9]+)', 'Sales/ProjectController@downloadBookingForm');
route('POST', '/api/project/raise-request', 'Sales/RequestController@saveRaiseRequest');
route('POST', '/api/project/update-request', 'Sales/RequestController@updateRequest');
route('GET', '/projects/requests', 'Sales/RequestController@requests');
route('POST', '/api/project/update-request-status', 'Sales/RequestController@updateRequestStatus');
route('POST', '/api/project/delete-request', 'Sales/RequestController@deleteRequest');
route('POST', '/api/project/generate-timeline', 'Sales/ProjectController@generateTimeline');
route('GET', '/api/project/get-complimentaries-detailed', 'Sales/RequestController@getProjectComplimentariesDetailed');
route('GET', '/api/project/tab/([a-f0-9]+)/([a-z\-]+)', 'Sales/ProjectController@renderTab');
route('POST', '/api/project/save-timeline-steps', 'Sales/ProjectController@apiSaveProjectTimeline');


// MOM & Comments Routes
route('POST', '/api/project/timeline/mom/add', 'Sales/ProjectController@addMOM');
route('GET', '/api/project/timeline/moms', 'Sales/ProjectController@getMOMs');
route('POST', '/api/project/timeline/comment/add', 'Sales/ProjectController@addComment');
route('GET', '/api/project/timeline/comments', 'Sales/ProjectController@getComments');
route('POST', '/api/project/mark-estimate-current', 'Sales/ProjectController@markEstimateAsCurrent');
route('POST', '/api/project/rename-estimate', 'Sales/ProjectController@renameEstimate');
// route('GET', '/sales/designer-availability', 'Sales/EstimateController@designerAvailability');



route('GET', '/estimates/add', 'Sales/EstimateController@create');
route('POST', '/estimates/save', 'Sales/EstimateController@save');
route('POST', '/estimates/duplicate-option', 'Sales/EstimateController@duplicateOption');
route('GET', '/estimates/view/([a-f0-9]+)', 'Sales/EstimateController@view');
route('GET', '/estimates/download/([a-f0-9]+)', 'Sales/EstimateController@download');
route('GET', '/estimates/edit/([a-f0-9]+)', 'Sales/EstimateController@edit');
route('GET', '/estimates/contract/([a-f0-9]+)', 'Sales/EstimateController@contract');
route('GET', '/estimates/interim/([a-f0-9]+)', 'Sales/EstimateController@interim');
route('GET', '/estimates/compare', 'Sales/EstimateController@compare');
route('POST', '/estimates/autosave', 'Sales/EstimateAjaxController@autoSave');
route('GET', '/estimates/branches', 'Sales/EstimateAjaxController@getBranches');
route('POST', '/estimates/get-group-id', 'Sales/EstimateAjaxController@fetchGroupId');
route('POST', '/estimates/save-product', 'Sales/EstimateAjaxController@saveEstimateProduct');
route('GET', '/estimates/items/all', 'Sales/EstimateAjaxController@getAllEstimateItems');
route('GET', '/estimates/floors', 'Sales/EstimateAjaxController@getFloorNames');
route('GET', '/estimates/products/search', 'Sales/ProductController@apiSearch');
route('POST', '/estimates/update-discount', 'Sales/EstimateAjaxController@updateDiscount');
route( 'POST', '/estimates/update-complimentaries', 'Sales/EstimateAjaxController@updateComplimentaries' );
route( 'POST', '/estimates/toggle-lock', 'Sales/EstimateAjaxController@toggleEstimateLock' );
route( 'POST', '/estimates/toggle-complimentary-lock', 'Sales/EstimateAjaxController@toggleComplimentaryLock' );
route('GET', '/api/estimates/activity-log', 'Sales/EstimateController@getActivityLog');
route('GET', '/api/estimates/search', 'Sales/EstimateController@apiSearch');
route('POST', '/api/estimates/import', 'Sales/EstimateController@apiImport');

route('POST', '/api/estimate/toggle-hold', 'Sales/EstimateAjaxController@toggleHold');
route('POST', '/api/project/send-to-qc', 'Sales/QCController@sendToQC');
route('POST', '/api/project/qc-assign', 'Sales/QCController@assignQC');
route('POST', '/api/project/qc-submit-head', 'Sales/QCController@submitToHead');
route('POST', '/api/project/qc-verify', 'Sales/QCController@verifyProject');
route('POST', '/api/project/qc-send-back', 'Sales/QCController@sendBackToDesigner');



route('GET', '/sales/products', 'Sales/ProductController@index');
route('GET', '/sales/products/create', 'Sales/ProductController@create');
route('POST', '/sales/products/store', 'Sales/ProductController@store');
route('GET', '/sales/products/edit', 'Sales/ProductController@edit');
route('POST', '/sales/products/update', 'Sales/ProductController@update');
route('POST', '/sales/products/delete', 'Sales/ProductController@delete');
route('GET', '/api/products/search', 'Sales/ProductController@apiSearch');
route('POST', '/api/products/bulk-add', 'Sales/ProductController@apiBulkAdd');
route('POST', '/api/products/bulk-edit', 'Sales/ProductController@apiBulkEdit');
route('GET', '/api/products/list', 'Sales/ProductController@apiGetProducts');
route('GET', '/api/products/groups', 'Sales/ProductController@apiGetGroups');
route('POST', '/api/products/api-store', 'Sales/ProductController@apiStore');
route('POST', '/api/products/approve', 'Sales/ProductController@approveRequest');
route('POST', '/api/products/reject', 'Sales/ProductController@rejectRequest');
route('GET', '/api/products/pending-requests', 'Sales/ProductController@apiPendingRequests');
route('GET', '/api/products/request-history', 'Sales/ProductController@apiRequestHistory');
route('POST', '/api/products/group/save', 'Sales/ProductController@saveGroupType');
route('POST', '/api/products/group/delete', 'Sales/ProductController@deleteGroupType');
route('POST', '/api/products/group/duplicate', 'Sales/ProductController@duplicateGroup');
route('POST', '/api/products/bulk-status', 'Sales/ProductController@bulkStatusUpdate');
route('GET', '/api/products/activity-log', 'Sales/ProductController@apiGetActivityLog');

route('GET', '/superadmin/assign-permissions', 'Admin/SuperAdminPermissionController@index');
route('POST', '/superadmin/assign-permissions', 'Admin/SuperAdminPermissionController@store');

route('GET', '/superadmin/manage-permissions', 'Admin/SuperAdminManagePermissionController@index');
route('POST', '/superadmin/manage-permissions/page', 'Admin/SuperAdminManagePermissionController@pageAction');
route('POST', '/superadmin/manage-permissions/sub', 'Admin/SuperAdminManagePermissionController@subAction');


route('GET', '/complimentaries', 'Admin/ComplimentaryController@index');
route('GET', '/complimentaries/edit', 'Admin/ComplimentaryController@edit');
route('POST', '/complimentaries/update', 'Admin/ComplimentaryController@update');
route('POST', '/complimentaries/status', 'Admin/ComplimentaryController@toggleStatus');

route('GET', '/hr/holidays', 'HR/HolidayController@index');
route('POST', '/hr/holidays/store', 'HR/HolidayController@store');
route('POST', '/hr/holidays/delete', 'HR/HolidayController@delete');
route('GET', '/api/holidays', 'HR/HolidayController@apiGetHolidays');

route('GET', '/admin/settings', 'Admin/SettingsController@index');
route('POST', '/admin/settings/update', 'Admin/SettingsController@update');

http_response_code(404);
echo "404 - Page Not Found";

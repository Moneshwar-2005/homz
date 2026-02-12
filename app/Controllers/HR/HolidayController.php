<?php

class HolidayController
{
    private HolidayRepository $repo;

    public function __construct()
    {
        $this->repo = new HolidayRepository();
    }

    public function index()
    {
        AuthMiddleware::check();
        // Assuming HR or Admin permission needed.
        // if (!PermissionMiddleware::hasRole('Admin') && !PermissionMiddleware::hasRole('HR')) ...

        $year = $_GET['year'] ?? date('Y');
        $holidays = $this->repo->getAllHolidays($year);

        view('hr.holidays.index', [
            'holidays' => $holidays,
            'selectedYear' => $year,
            'title' => 'Manage Holidays'
        ]);
    }

    public function store()
    {
        AuthMiddleware::check();
        $date = $_POST['date'] ?? null;
        $description = $_POST['description'] ?? null;

        if ($date && $description) {
            $this->repo->addHoliday($date, $description);
        }
        redirect('/hr/holidays?year=' . date('Y', strtotime($date)));
    }

    public function delete()
    {
        AuthMiddleware::check();
        $id = $_POST['id'] ?? null;
        if ($id) {
            $this->repo->deleteHoliday($id);
        }
        redirect('/hr/holidays');
    }

    public function apiGetHolidays()
    {
        // Public or Authenticated API for timeline to fetch holidays
        // Returns array of 'YYYY-MM-DD' strings
        $year = $_GET['year'] ?? date('Y');
        // Maybe fetch this year and next year to be safe?
        $holidays = $this->repo->getAllHolidays(); // Fetch all for simplicity or optimize later

        $dates = array_column($holidays, 'holiday_date');
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'holidays' => $dates]);
        exit;
    }
}

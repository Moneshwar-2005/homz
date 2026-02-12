<?php

class HolidayRepository extends BaseRepository
{
    public function getAllHolidays($year = null)
    {
        $sql = "SELECT * FROM company_holidays";
        $params = [];
        if ($year) {
            $sql .= " WHERE year = ?";
            $params[] = $year;
        }
        $sql .= " ORDER BY holiday_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addHoliday($date, $description)
    {
        return $this->insert('company_holidays', [
            'holiday_date' => $date,
            'year' => date('Y', strtotime($date)),
            'description' => $description
        ]);
    }

    public function deleteHoliday($id)
    {
        return $this->delete('company_holidays', $id);
    }
}

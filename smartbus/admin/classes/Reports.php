<?php

class Reports {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function generateReport($type, $start_date, $end_date) {
        switch ($type) {
            case 'financial':
                return $this->getFinancialReport($start_date, $end_date);
            case 'bookings':
                return $this->getBookingsReport($start_date, $end_date);
            case 'routes':
                return $this->getRoutesReport($start_date, $end_date);
            case 'buses':
                return $this->getBusesReport($start_date, $end_date);
            case 'users':
                return $this->getUsersReport($start_date, $end_date);
            default:
                return $this->getFinancialReport($start_date, $end_date);
        }
    }

    public function getSummary($start_date, $end_date) {
        $sql = "
            SELECT 
                COUNT(*) as total_bookings,
                COALESCE(SUM(total_amount), 0) as total_revenue,
                COALESCE(SUM(passenger_count), 0) as total_passengers,
                COALESCE(AVG(total_amount), 0) as avg_ticket_price,
                COALESCE((SUM(passenger_count) / (SELECT SUM(capacity) FROM buses * DATEDIFF(?, ?))) * 100, 0) as occupancy_rate
            FROM bookings 
            WHERE booking_date BETWEEN ? AND ? 
            AND status = 'confirmed'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$end_date, $start_date, $start_date, $end_date]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getFinancialReport($start_date, $end_date) {
        // Implement financial report logic
        return [
            'daily_data' => $this->getDailyData($start_date, $end_date),
            'top_routes' => $this->getTopRoutes($start_date, $end_date),
            'recent_activity' => $this->getRecentActivity(),
            'chart_data' => $this->getChartData($start_date, $end_date)
        ];
    }

    private function getDailyData($start_date, $end_date) {
        $sql = "
            SELECT 
                DATE(booking_date) as date,
                COUNT(*) as bookings,
                COALESCE(SUM(total_amount), 0) as revenue,
                COALESCE(SUM(passenger_count), 0) as passengers,
                COALESCE(AVG(total_amount), 0) as avg_ticket_price,
                (COUNT(*) / (SELECT COUNT(*) FROM trips WHERE trip_date = DATE(bookings.booking_date))) * 100 as occupancy_rate
            FROM bookings 
            WHERE booking_date BETWEEN ? AND ? 
            AND status = 'confirmed'
            GROUP BY DATE(booking_date)
            ORDER BY date DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add other report methods here...
}

?>
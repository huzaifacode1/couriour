<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class ReportLog extends Model {
    public int $id;
    public string $report_type;
    public int $generated_by;
    public int $branch_id;
    public string $generated_at;
    public string $file_path;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Log report generation
     * @param string $report_type
     * @param int $generated_by User ID who generated
     * @param int $branch_id
     * @param string $file_path
     * @return bool
     */
    public function logReportGeneration(string $report_type, int $generated_by, int $branch_id, string $file_path): bool {
        $sql = 'INSERT INTO report_logs (report_type, generated_by, branch_id, generated_at, file_path) VALUES (:report_type, :generated_by, :branch_id, NOW(), :file_path)';
        $this->executeQuery($sql, [
            'report_type' => $report_type,
            'generated_by' => $generated_by,
            'branch_id' => $branch_id,
            'file_path' => $file_path
        ]);
        return true;
    }

    /**
     * Get reports by branch ID
     * @param int $branch_id
     * @return array
     */
    public function getReportsByBranch(int $branch_id): array {
        $sql = 'SELECT * FROM report_logs WHERE branch_id = :branch_id ORDER BY generated_at DESC';
        $stmt = $this->executeQuery($sql, ['branch_id' => $branch_id]);
        return $stmt->fetchAll();
    }

    /**
     * Get reports by user ID
     * @param int $user_id
     * @return array
     */
    public function getReportsByUser(int $user_id): array {
        $sql = 'SELECT * FROM report_logs WHERE generated_by = :user_id ORDER BY generated_at DESC';
        $stmt = $this->executeQuery($sql, ['user_id' => $user_id]);
        return $stmt->fetchAll();
    }

    /**
     * Get all reports (admin access)
     * @return array
     */
    public function getAllReports(): array {
        $sql = 'SELECT * FROM report_logs ORDER BY generated_at DESC';
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
}

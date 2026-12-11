<?php
namespace App\Http\Controllers;

// The API communication log, for admins (view_logs). App\Http\Middleware\CommunicationLog writes one
// JSON line per API request to storage/logs/communication-YYYY-MM-DD.log (kept 14 days, config/logging.php).
// The lines hold no bodies, tokens or payment data, so they can be shown as they are.
class LogController extends Controller{
    const MAX_LIMIT = 500;
    const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    // GET /api/v1/logs.json?date=2026-12-11&status=4xx&method=POST&limit=100
    // The newest requests first. date: a day that has a log (default the newest), status: 2xx, 4xx,
    // 5xx or a code like 404, method: GET, POST…, limit: 1 to 500 (default 100).
    public function index(){
        $this->requirePermission('view_logs');
        $query = request()->query();
        $dates = $this->dates();

        $date = $query['date'] ?? ($dates[0] ?? date('Y-m-d'));
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->invalid('date', 'Use a date like 2026-12-11.');
        }
        $status = $query['status'] ?? '';
        if (!is_string($status) || ($status !== '' && !preg_match('/^([1-5]xx|[1-5]\d\d)$/', $status))) {
            $this->invalid('status', 'Use 2xx, 4xx, 5xx or a status code like 404.');
        }
        $method = is_string($query['method'] ?? '') ? strtoupper($query['method'] ?? '') : null;
        if ($method === null || ($method !== '' && !in_array($method, self::METHODS, true))) {
            $this->invalid('method', 'Use GET, POST, PUT, PATCH or DELETE.');
        }
        $limit = filter_var($query['limit'] ?? 100, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_LIMIT]]);
        if ($limit === false) {
            $this->invalid('limit', 'Use a number from 1 to ' . self::MAX_LIMIT . '.');
        }

        $all = $this->entries($date);
        $summary = ['total' => count($all), '2xx' => 0, '3xx' => 0, '4xx' => 0, '5xx' => 0];
        foreach ($all as $entry) {
            $class = intdiv($entry['status'], 100) . 'xx';
            if (isset($summary[$class])) $summary[$class]++;
        }
        $matching = array_values(array_filter($all, function ($entry) use ($status, $method) {
            if ($method !== '' && $entry['method'] !== $method) return false;
            if ($status === '') return true;
            return str_ends_with($status, 'xx')
                ? intdiv($entry['status'], 100) === (int) $status[0]
                : $entry['status'] === (int) $status;
        }));

        $this->respond([
            'data' => array_slice(array_reverse($matching), 0, $limit),
            'meta' => ['date' => $date, 'dates' => $dates, 'matching' => count($matching), 'limit' => $limit, 'summary' => $summary],
        ]);
    }

    // the days that have a log, newest first
    private function dates(){
        $dates = [];
        foreach (glob(storage_path('logs/communication-*.log')) ?: [] as $file) {
            if (preg_match('/communication-(\d{4}-\d{2}-\d{2})\.log$/', $file, $m)) $dates[] = $m[1];
        }
        rsort($dates);
        return $dates;
    }

    // one day's requests, oldest first; lines that are not a request are skipped
    private function entries($date){
        $file = storage_path("logs/communication-$date.log");
        if (!is_file($file)) return [];
        $entries = [];
        foreach (new \SplFileObject($file) as $line) {
            $row = json_decode((string) $line, true);
            if (!is_array($row) || ($row['message'] ?? '') !== 'api_request' || !is_array($row['context'] ?? null)) continue;
            $context = $row['context'];
            $entries[] = [
                'time' => $row['datetime'] ?? null,
                'request_id' => $context['request_id'] ?? null,
                'method' => $context['method'] ?? '',
                'route' => $context['route'] ?? '',
                'status' => (int) ($context['status'] ?? 0),
                'duration_ms' => (float) ($context['duration_ms'] ?? 0),
                'actor_id' => isset($context['actor_id']) ? (int) $context['actor_id'] : null,
            ];
        }
        return $entries;
    }
}

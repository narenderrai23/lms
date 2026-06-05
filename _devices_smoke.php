echo 'session_rows=' . \Illuminate\Support\Facades\DB::table('sessions')->count() . PHP_EOL;
try {
    $v = view('student::portal.devices.index', ['sessions' => collect(), 'sessionDriver' => 'database'])->render();
    echo 'VIEW_RENDER_OK len=' . strlen($v) . PHP_EOL;
} catch (\Throwable $e) {
    echo 'VIEW_ERR: ' . $e->getMessage() . PHP_EOL;
}

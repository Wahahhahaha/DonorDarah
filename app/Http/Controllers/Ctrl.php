<?php

namespace App\Http\Controllers;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use session;

use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithProperties;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Illuminate\Support\Collection;

use Elibyy\TCPDF\Facades\TCPDF;
use App\Exports\UserTransactionExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;


class Ctrl extends Controller
{
    private function checkConnection(){
        $connected = @fsockopen("www.google.com", 80, $errno, $errstr, 2);
        if ($connected) {
            fclose($connected);
            return true;
        }
        return false;
    }

    private function prepareCaptcha($formName) {
        if ($this->checkConnection()) {
            config(['captcha_mode.mode' => 'online']);
        } else {
            config(['captcha_mode.mode' => 'offline']);
        }

        $a = null;
        $b = null;

        if (config('captcha_mode.mode') === 'offline') {
            // Force Math captcha for simplicity as Image requires external libs
            $a = random_int(1, 9);
            $b = random_int(1, 9);
            session()->put("captcha_answer_{$formName}", $a + $b);
            session()->put("captcha_type_{$formName}", 'math');
        }
        
        return [$a, $b];
    }

    private function validateCaptcha(Request $request, $formName) {
        if ($this->checkConnection()) {
             $recaptcha_response = $request->input('g-recaptcha-response');
             if (empty($recaptcha_response)) return false;
             
             $secret = config('services.recaptcha.secret_key');
             try {
                $verify = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secret}&response={$recaptcha_response}");
                $captcha_success = json_decode($verify);
                return $captcha_success->success ?? false;
             } catch (\Exception $e) {
                 return false;
             }
        } else {
             $answer = session("captcha_answer_{$formName}");
             return $request->input('captcha') == $answer;
        }
    }

    public function notfound(){
        return response()->view('all.404', [], 404);
    }

    protected function logActivity($action, $tableName, $recordId = null, $payload = null, $latitude = null, $longitude = null)
    {
        $userid = session('userid');
        $ipAddress = request()->ip();

        DB::table('activity_logs')->insert([
            'userid' => $userid,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'action' => $action,
            'ip_address' => $ipAddress,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }

    private function resolveReportPeriod(Request $request)
    {
        $type = $request->input('type', 'daily');
        if (!in_array($type, ['daily', 'monthly', 'yearly'])) {
            $type = 'daily';
        }

        $now = Carbon::now();

        if ($type === 'monthly') {
            $monthInput = $request->input('month');
            if ($monthInput) {
                try {
                    $base = Carbon::parse($monthInput . '-01');
                } catch (\Exception $e) {
                    $base = $now->copy()->startOfMonth();
                }
            } else {
                $base = $now->copy()->startOfMonth();
            }

            $start = $base->copy()->startOfMonth();
            $end = $base->copy()->endOfMonth();
            $label = $base->format('F Y');

            $dateValue = $base->toDateString();
            $monthValue = $base->format('Y-m');
            $yearValue = $base->year;
        } elseif ($type === 'yearly') {
            $yearInput = (int) $request->input('year', $now->year);
            if ($yearInput <= 0) {
                $yearInput = $now->year;
            }

            $base = Carbon::create($yearInput, 1, 1);
            $start = $base->copy()->startOfYear();
            $end = $base->copy()->endOfYear();
            $label = $base->format('Y');

            $dateValue = $now->toDateString();
            $monthValue = $now->format('Y-m');
            $yearValue = $yearInput;
        } else {
            $dateInput = $request->input('date');
            if ($dateInput) {
                try {
                    $base = Carbon::parse($dateInput);
                } catch (\Exception $e) {
                    $base = $now->copy();
                }
            } else {
                $base = $now->copy();
            }

            $start = $base->copy()->startOfDay();
            $end = $base->copy()->endOfDay();
            $label = $base->format('d M Y');

            $dateValue = $base->toDateString();
            $monthValue = $base->format('Y-m');
            $yearValue = $base->year;
        }

        return [
            'type' => $type,
            'start' => $start,
            'end' => $end,
            'label' => $label,
            'date' => $dateValue,
            'month' => $monthValue,
            'year' => $yearValue,
        ];
    }

    private function resolveReportRange(Request $request): array
    {
        $type = $request->input('type', 'daily');
        if (!in_array($type, ['daily', 'monthly', 'yearly'])) {
            $type = 'daily';
        }

        $now = Carbon::now();

        if ($type === 'monthly') {
            $monthFromInput = $request->input('month_from');
            $monthToInput = $request->input('month_to');

            if ($monthFromInput) {
                try {
                    $fromBase = Carbon::parse($monthFromInput . '-01');
                } catch (\Exception $e) {
                    $fromBase = $now->copy()->startOfMonth();
                }
            } else {
                $fromBase = $now->copy()->startOfMonth();
            }

            if ($monthToInput) {
                try {
                    $toBase = Carbon::parse($monthToInput . '-01');
                } catch (\Exception $e) {
                    $toBase = $fromBase->copy();
                }
            } else {
                $toBase = $fromBase->copy();
            }

            if ($toBase->lessThan($fromBase)) {
                $tmp = $fromBase;
                $fromBase = $toBase;
                $toBase = $tmp;
            }

            $start = $fromBase->copy()->startOfMonth();
            $end = $toBase->copy()->endOfMonth();

            if ($fromBase->isSameMonth($toBase)) {
                $label = $fromBase->format('F Y');
            } else {
                $label = $fromBase->format('F Y') . ' - ' . $toBase->format('F Y');
            }

            $dateFrom = $start->toDateString();
            $dateTo = $end->toDateString();
            $monthFrom = $fromBase->format('Y-m');
            $monthTo = $toBase->format('Y-m');
            $yearFrom = $fromBase->year;
            $yearTo = $toBase->year;
        } elseif ($type === 'yearly') {
            $yearFromInput = (int) $request->input('year_from', $now->year);
            $yearToInput = (int) $request->input('year_to', $yearFromInput);

            if ($yearFromInput <= 0) {
                $yearFromInput = $now->year;
            }
            if ($yearToInput <= 0) {
                $yearToInput = $yearFromInput;
            }

            if ($yearToInput < $yearFromInput) {
                $tmp = $yearFromInput;
                $yearFromInput = $yearToInput;
                $yearToInput = $tmp;
            }

            $fromBase = Carbon::create($yearFromInput, 1, 1);
            $toBase = Carbon::create($yearToInput, 1, 1);

            $start = $fromBase->copy()->startOfYear();
            $end = $toBase->copy()->endOfYear();

            if ($yearFromInput === $yearToInput) {
                $label = $fromBase->format('Y');
            } else {
                $label = $fromBase->format('Y') . ' - ' . $toBase->format('Y');
            }

            $dateFrom = $start->toDateString();
            $dateTo = $end->toDateString();
            $monthFrom = $fromBase->format('Y-m');
            $monthTo = $toBase->format('Y-m');
            $yearFrom = $yearFromInput;
            $yearTo = $yearToInput;
        } else {
            $dateFromInput = $request->input('date_from');
            $dateToInput = $request->input('date_to');

            if (!$dateFromInput && !$dateToInput) {
                // Default daily: from 20th of current month until today
                $today = $now->copy()->startOfDay();

                $fromBase = $today->copy()->startOfMonth()->addDays(19)->startOfDay(); // 20th
                if ($fromBase->greaterThan($today)) {
                    $fromBase = $today->copy()->startOfMonth()->startOfDay();
                }

                $toBase = $today->copy()->endOfDay();
            } else {
                if ($dateFromInput) {
                    try {
                        $fromBase = Carbon::parse($dateFromInput);
                    } catch (\Exception $e) {
                        $fromBase = $now->copy();
                    }
                } else {
                    $fromBase = $now->copy();
                }

                if ($dateToInput) {
                    try {
                        $toBase = Carbon::parse($dateToInput);
                    } catch (\Exception $e) {
                        $toBase = $fromBase->copy();
                    }
                } else {
                    $toBase = $fromBase->copy();
                }

                // Jika user isi date_to di masa depan, batasi sampai hari ini
                $today = $now->copy()->endOfDay();
                if ($toBase->greaterThan($today)) {
                    $toBase = $today;
                }
            }

            if ($toBase->lessThan($fromBase)) {
                $tmp = $fromBase;
                $fromBase = $toBase;
                $toBase = $tmp;
            }

            $start = $fromBase->copy()->startOfDay();
            $end = $toBase->copy()->endOfDay();

            if ($fromBase->isSameDay($toBase)) {
                $label = $fromBase->format('d M Y');
            } else {
                $label = $fromBase->format('d M Y') . ' - ' . $toBase->format('d M Y');
            }

            $dateFrom = $fromBase->toDateString();
            $dateTo = $toBase->toDateString();
            $monthFrom = $fromBase->format('Y-m');
            $monthTo = $toBase->format('Y-m');
            $yearFrom = $fromBase->year;
            $yearTo = $toBase->year;
        }

        return [
            'type' => $type,
            'start' => $start,
            'end' => $end,
            'label' => $label,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'month_from' => $monthFrom,
            'month_to' => $monthTo,
            'year_from' => $yearFrom,
            'year_to' => $yearTo,
        ];
    }

    private function buildReportPeriods(string $type, Carbon $start, Carbon $end): array
    {
        $periods = [];

        if ($type === 'monthly') {
            $current = $start->copy()->startOfMonth();
            $last = $end->copy()->startOfMonth();

            while ($current->lessThanOrEqualTo($last)) {
                $label = $current->format('F Y');

                $periods[] = [
                    'start' => $current->copy()->startOfMonth(),
                    'end' => $current->copy()->endOfMonth(),
                    'label' => $label,
                    'query' => [
                        'type' => 'monthly',
                        'month' => $current->format('Y-m'),
                    ],
                ];

                $current->addMonthNoOverflow();
            }
        } elseif ($type === 'yearly') {
            $current = $start->copy()->startOfYear();
            $last = $end->copy()->startOfYear();

            while ($current->lessThanOrEqualTo($last)) {
                $label = $current->format('Y');

                $periods[] = [
                    'start' => $current->copy()->startOfYear(),
                    'end' => $current->copy()->endOfYear(),
                    'label' => $label,
                    'query' => [
                        'type' => 'yearly',
                        'year' => $current->year,
                    ],
                ];

                $current->addYear();
            }
        } else {
            $current = $start->copy()->startOfDay();
            $last = $end->copy()->startOfDay();

            while ($current->lessThanOrEqualTo($last)) {
                $label = $current->format('d M Y');

                $periods[] = [
                    'start' => $current->copy()->startOfDay(),
                    'end' => $current->copy()->endOfDay(),
                    'label' => $label,
                    'query' => [
                        'type' => 'daily',
                        'date' => $current->toDateString(),
                    ],
                ];

                $current->addDay();
            }
        }

        return $periods;
    }

    private function calculateFinancialTotals(Carbon $start, Carbon $end)
    {
        $income = 0;
        if (Schema::hasTable('sponsorship_donations')) {
            $income = DB::table('sponsorship_donations')
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }

        $perEventExpense = 0;
        if (Schema::hasTable('expense') && Schema::hasColumn('expense', 'cost')) {
            $perEventExpense = DB::table('expense')->sum('cost');
        }

        $eventCount = 0;
        if (Schema::hasTable('event')) {
            $eventQuery = DB::table('event');

            if (Schema::hasColumn('event', 'created_at') && Schema::hasColumn('event', 'date')) {
                $eventQuery->whereBetween(
                    DB::raw("COALESCE(DATE(created_at), date)"),
                    [$start->toDateString(), $end->toDateString()]
                );
            } elseif (Schema::hasColumn('event', 'created_at')) {
                $eventQuery->whereBetween(
                    DB::raw('DATE(created_at)'),
                    [$start->toDateString(), $end->toDateString()]
                );
            } elseif (Schema::hasColumn('event', 'date')) {
                $eventQuery->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
            }

            $eventCount = $eventQuery->count();
        }

        $expense = $perEventExpense * $eventCount;
        $net = $income - $expense;

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => $net,
            'expense_per_event' => $perEventExpense,
            'expense_events' => $eventCount,
        ];
    }

    private function buildOutcomeEvents(Carbon $start, Carbon $end): array
    {
        if (!Schema::hasTable('event')) {
            return [];
        }

        $query = DB::table('event');

        if (Schema::hasColumn('event', 'created_at') && Schema::hasColumn('event', 'date')) {
            $query->whereBetween(
                DB::raw("COALESCE(DATE(created_at), date)"),
                [$start->toDateString(), $end->toDateString()]
            );
        } elseif (Schema::hasColumn('event', 'created_at')) {
            $query->whereBetween(
                DB::raw('DATE(created_at)'),
                [$start->toDateString(), $end->toDateString()]
            );
        } elseif (Schema::hasColumn('event', 'date')) {
            $query->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        }

        $events = $query
            ->orderBy(DB::raw("COALESCE(created_at, date)"), 'asc')
            ->get();

        $items = [];

        foreach ($events as $event) {
            $date = null;

            if (isset($event->created_at) && $event->created_at) {
                $date = Carbon::parse($event->created_at);
            } elseif (isset($event->date) && $event->date) {
                $date = Carbon::parse($event->date);
            }

            $items[] = [
                'date' => $date ? $date->format('d-m-Y') : null,
                'name' => isset($event->eventname) ? $event->eventname : null,
            ];
        }

        return $items;
    }

    private function countIncomeTransactions(Carbon $start, Carbon $end): int
    {
        if (!Schema::hasTable('sponsorship_donations')) {
            return 0;
        }

        return DB::table('sponsorship_donations')
            ->whereBetween('created_at', [$start, $end])
            ->count();
    }

    private function buildIncomeDetails(Carbon $start, Carbon $end): array
    {
        if (!Schema::hasTable('sponsorship_donations')) {
            return [];
        }

        $rows = DB::table('sponsorship_donations')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as total')
            )
            ->whereBetween('created_at', [$start, $end])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'), 'asc')
            ->get();

        $items = [];

        foreach ($rows as $row) {
            $date = Carbon::parse($row->date);

            $items[] = [
                'date' => $date->format('d-m-Y'),
                'description' => 'Sponsorship',
                'amount' => (float) $row->total,
            ];
        }

        return $items;
    }

    private function getTodayIncomeByHour(): array
    {
        $dayStart = Carbon::today();
        $dayEnd = Carbon::today()->endOfDay();

        $labels = [];
        $data = [];

        if (Schema::hasTable('sponsorship_donations')) {
            $raw = DB::table('sponsorship_donations')
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('SUM(amount) as total'))
                ->groupBy(DB::raw('HOUR(created_at)'))
                ->pluck('total', 'hour')
                ->toArray();

            for ($h = 0; $h < 24; $h++) {
                $labels[] = sprintf('%02d:00', $h);
                $data[] = isset($raw[$h]) ? (float) $raw[$h] : 0;
            }
        } else {
            for ($h = 0; $h < 24; $h++) {
                $labels[] = sprintf('%02d:00', $h);
                $data[] = 0;
            }
        }

        return [
            'labels' => $labels,
            'series' => $data,
        ];
    }

//========================================================================================================================
    
    public function regis(){
        list($a, $b) = $this->prepareCaptcha('register');
        $blood = DB::table('blood')->get();
        $system = DB::table('system')->first();
        echo view ('all.header');
        echo view('all.register', compact('a','b','blood','system'));
    }

    public function registact(Request $request){
        if (!$this->validateCaptcha($request, 'register')) {
            return redirect('/register')->with('error', 'Captcha verification failed!');
        }
        $token = Str::random(64);

        $apple = new Table();

        $hola=[
            'username'=>$request->input('u'),
            'password'=>Hash::make($request->input('p')),
            'levelid'=>2,
            'verified_at' =>null,
            'activation_token'=>$token
        ]; 
        $userid = $apple->regis('user',$hola);

        $halo = [
            'userid'      => $userid,
            'name'      => $request->input('n'),
            'email'       => $request->input('e'),
            'phonenumber' => $request->input('t'),
            'birthdate' => $request->input('d'),
            'bloodid' => $request->input('blood'),
            'gender' => $request->input('gender'),
        ];

        $apple->regis('human',$halo);

        Mail::send('email.activation', [
        'token' => $token,
        'email' => $request->input('e')
    ], function($message) use ($request){
        $message->to($request->input('e'));
        $message->subject('Account Activation');
    });

session(['register_email' => $request->input('e')]);
        return redirect('/activate-process');
    }

    public function activateaccount(){
        $system = DB::table('system')->first();
        echo view('all.header');
        echo view('all.loademaillink',compact('system'));
        echo view ('all.footer');
    }

    public function resend(Request $request){
        $email = $request->email;

        if (!$email) {
            return back()->with('error', 'Email not found');
        }

        $user = DB::table('user')
            ->join('human', 'human.userid', '=', 'user.userid')
            ->where('human.email', $email)
            ->select('user.*', 'human.email')
            ->first();

        if (!$user) {
            return back()->with('error', 'User not found');
        }

        if ($user->verified_at) {
            return back()->with('success', 'Account already activated');
        }

        $token = Str::random(60);

        DB::table('user')
            ->where('userid', $user->userid)
            ->update([
                'activation_token' => $token
            ]);

        Mail::send('email.activation', [
            'token' => $token,
            'email' => $email
        ], function($message) use ($email){
            $message->to($email);
            $message->subject('Account Activation');
        });

        return back()->with('success', 'Activation link sent!');
    }

    public function activate($token){
        $user = DB::table('user')
            ->where('activation_token', $token)
            ->first();

        if (!$user) {
            return redirect('/login')->with('error','Invalid Token');
        }

        DB::table('user')
            ->where('userid', $user->userid)
            ->update([
                'activation_token' => null,
                'verified_at' => now()
            ]);

        return redirect('/login')
            ->with('success','Account activated successfully, please login!');
    }


//========================================================================================================

    public function login(){
        $attempts = session('login_attempts', 0);
        $a = null;
        $b = null;

        if ($attempts >= 3) {
            list($a, $b) = $this->prepareCaptcha('login');
        }

        $system = DB::table('system')->first();

        echo view ('all.header');
        echo view('all.login', compact('a', 'b', 'attempts','system'));
        echo view('all.footer');
    }

    public function loginact(Request $request){
        $attempts = session('login_attempts', 0);

        if ($attempts >= 3) {
            if (!$this->validateCaptcha($request, 'login')) {
                return redirect('/login')->with('error', 'Captcha verification failed!');
            }
        }

        $user = $request->input('u');
        $pass = $request->input('p');

        $apple = new Table();

        $table1 = 'user';
        $table2 = 'employer';
        $table3 = 'human';

        $on  = ['user.userid', '=', 'employer.userid'];
        $on1  = ['user.userid', '=', 'human.userid'];
        $where = ['user.username' => $user];

        $data = $apple->login($table1, $table2, $table3, $where, $on, $on1);

        if ($data->verified_at === null) {
            return back()->with(
                'error',
                'Account has not verified, please check your email!'
            );
        }

        if ($data && Hash::check($pass, $data->password)) {
            session()->forget('login_attempts'); 

            $request->session()->put('userid', $data->userid ?? null);
            $request->session()->put('username', $data->username ?? null);
            $request->session()->put('name', $data->name ?? null);
            $request->session()->put('levelid', $data->levelid ?? null);
            $request->session()->put('roleid', $data->roleid ?? null);

            DB::table('user')
            ->where('userid', session('userid'))
            ->update(['last_seen' => now()]);

            $this->logActivity('login', 'auth', $data->userid ?? null, 'User logged in');

            return redirect('/home');

        } else {
            session()->put('login_attempts', $attempts + 1); // Increment attempts
            return redirect('/login')->with('error', 'Username or password wrong!');
        }
    }

    public function logout(Request $request){
        $userid = $request->session()->get('userid');

        $this->logActivity('logout', 'auth', $userid, 'User logged out');

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect ('/home');
    }

//============================================================================================================

    public function home(Request $request){
        $system = DB::table('system')->first();
        $levelId = session('levelid');
        $roleId = session('roleid');

        $roleName = null;
        if ($roleId) {
            $role = DB::table('role')->where('roleid', $roleId)->first();
            if ($role && $role->rolename) {
                $roleName = strtolower($role->rolename);
            }
        }

        $isSuperadminOrManager = in_array($roleName, ['superadmin', 'manager'], true);

        $dashboardFinance = null;
        $dailyChart = null;
        $totalDonations = null;
        $totalReceives = null;
        $activeEvents = null;

        if (Schema::hasTable('event_apply')) {
            $totalDonations = DB::table('event_apply')
                ->whereNotNull('verified')
                ->count();
        }

        if (Schema::hasTable('blood_request')) {
            $totalReceives = DB::table('blood_request')
                ->where('status', 'approved')
                ->count();
        }

        if (Schema::hasTable('event')) {
            $activeEvents = DB::table('event')
                ->leftJoin('place', 'place.placeid', '=', 'event.placeid')
                ->whereRaw("TIMESTAMP(event.date, event.time_end) >= NOW()")
                ->inRandomOrder()
                ->select(
                    'event.eventid',
                    'event.eventname',
                    'event.description',
                    'event.date',
                    'event.time_start',
                    'event.time_end',
                    'place.placename',
                    'place.city',
                    'place.province'
                )
                ->limit(10)
                ->get();
        }

        if ($isSuperadminOrManager) {
            $todayStart = Carbon::today();
            $todayEnd = Carbon::today()->endOfDay();

            $yesterdayStart = Carbon::yesterday()->startOfDay();
            $yesterdayEnd = Carbon::yesterday()->endOfDay();

            $now = Carbon::now();
            $thisMonthStart = $now->copy()->startOfMonth();
            $thisMonthEnd = $now->copy()->endOfMonth();

            $lastMonthBase = $now->copy()->subMonthNoOverflow();
            $lastMonthStart = $lastMonthBase->copy()->startOfMonth();
            $lastMonthEnd = $lastMonthBase->copy()->endOfMonth();

            $todayTotals = $this->calculateFinancialTotals($todayStart, $todayEnd);
            $yesterdayTotals = $this->calculateFinancialTotals($yesterdayStart, $yesterdayEnd);
            $thisMonthTotals = $this->calculateFinancialTotals($thisMonthStart, $thisMonthEnd);
            $lastMonthTotals = $this->calculateFinancialTotals($lastMonthStart, $lastMonthEnd);

            $dashboardFinance = [
                'today' => [
                    'income' => $todayTotals['income'],
                    'expense' => $todayTotals['expense'],
                    'net' => $todayTotals['net'],
                    'transactions' => $this->countIncomeTransactions($todayStart, $todayEnd),
                ],
                'yesterday' => [
                    'income' => $yesterdayTotals['income'],
                    'expense' => $yesterdayTotals['expense'],
                    'net' => $yesterdayTotals['net'],
                    'transactions' => $this->countIncomeTransactions($yesterdayStart, $yesterdayEnd),
                ],
                'this_month' => [
                    'income' => $thisMonthTotals['income'],
                    'expense' => $thisMonthTotals['expense'],
                    'net' => $thisMonthTotals['net'],
                    'transactions' => $this->countIncomeTransactions($thisMonthStart, $thisMonthEnd),
                ],
                'last_month' => [
                    'income' => $lastMonthTotals['income'],
                    'expense' => $lastMonthTotals['expense'],
                    'net' => $lastMonthTotals['net'],
                    'transactions' => $this->countIncomeTransactions($lastMonthStart, $lastMonthEnd),
                ],
            ];

            $dailyChart = $this->getTodayIncomeByHour();
        }

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('all.home', compact('system', 'dashboardFinance', 'dailyChart', 'isSuperadminOrManager', 'totalDonations', 'totalReceives', 'activeEvents'));
        echo view('all.footer');
    }

    public function profile(Request $request){
        $system = DB::table('system')->first();
        $userid = $request->session()->get('userid');

        $data = DB::table('user')
            ->leftJoin('human', 'human.userid', '=', 'user.userid')
            ->leftJoin('employer', 'employer.userid', '=', 'user.userid')

            ->leftJoin('blood as bh', 'bh.bloodid', '=', 'human.bloodid')
            ->leftJoin('blood as be', 'be.bloodid', '=', 'employer.bloodid')

            ->select(
                'user.userid',
                'user.username',

                DB::raw('COALESCE(human.email, employer.email) as email'),
                DB::raw('COALESCE(human.phonenumber, employer.phonenumber) as phonenumber'),
                DB::raw('COALESCE(human.name, employer.name) as name'),
                DB::raw('COALESCE(human.gender, employer.gender) as gender'),
                DB::raw('COALESCE(human.birthdate, employer.birthdate) as birthdate'),
                DB::raw('COALESCE(human.picture, employer.picture) as picture'),

                DB::raw('COALESCE(bh.bloodid, be.bloodid) as bloodid'),
                DB::raw('COALESCE(bh.bloodtype, be.bloodtype) as bloodtype')
            )
            ->where('user.userid', $userid)
            ->first();
        $blood = DB::table('blood')->get();

        echo view ('all.header');
        echo view ('all.menu',compact('system'));  
        echo view('all.profile', compact('data','blood'));
        echo view('all.footer');
    }

    public function updateprofile(Request $request){
        $userid = session('userid');

        $oldPhoto = DB::table('human')
        ->where('userid', $userid)
        ->value('picture');

        if ($request->hasFile('picture')) {
            if (!empty($oldPhoto) && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
            $path = $request->file('picture')->store('profile', 'public');
        } else {
            $path = $oldPhoto;
        }

        $oldPhotos = DB::table('employer')
        ->where('userid', $userid)
        ->value('picture');

        if ($request->hasFile('picture')) {
            if (!empty($oldPhotos) && Storage::disk('public')->exists($oldPhotos)) {
                Storage::disk('public')->delete($oldPhotos);
            }
            $path = $request->file('picture')->store('profile', 'public');
        } else {
            $path = $oldPhotos;
        }

        DB::table('user')
        ->where('userid', $userid)
        ->update([
            'username' => $request->username
            ]);

        DB::table('human')
            ->where('userid', $userid)
            ->update([
                'picture' => $path,
                'name' => $request->name,
                'email' => $request->email,
                'phonenumber' => $request->phone,
            ]);

        DB::table('employer')
            ->where('userid', $userid)
            ->update([
                'picture' => $path,
                'name' => $request->name,
                'email' => $request->email,
                'phonenumber' => $request->phone,
            ]);

        return back()->with('success', 'Profile updated!');
    }

    public function changepw(Request $request){
        $userid = session('userid');
        $user = DB::table('user')->where('userid', $userid)->first();
        if (!Hash::check($request->cp, $user->password)) {
            return back()->with('error', 'Current password wrong');
        }

        DB::table('user')
            ->where('userid', $userid)
            ->update([
                'password' => Hash::make($request->np)
            ]);

        return back()->with('success', 'Password changed successfully');
    }


//============================================================================================

    public function setting(Request $request){
        $system = DB::table('system')->first();
        echo view ('all.header');
        echo view ('all.menu',compact('system'));
        echo view ('superadmin.setting',compact('system'));
        echo view ('all.footer');
    }


    public function websiteupdate(Request $request){
        $old = DB::table('system')
            ->where('systemid', $request->systemid)
            ->first();
        $request->validate([
            'name' => 'required',
            'address' => 'required',
            'manager' => 'required',
            'contact' => 'required',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'bank' => 'required',
        ]);

        if ($request->hasFile('logo')) {
            if ($old && $old->systemlogo) {
                Storage::delete('public/' . $old->systemlogo);
            }
            $fotoPath = $request->file('logo')->store('uploads', 'public');
        } else {
            $fotoPath = $old->systemlogo; // pakai logo lama
        }

        $data = [
            'systemname'     => $request->name,
            'systemlogo'     => $fotoPath,
            'systemaddress'  => $request->address,
            'systemmanager'        => $request->manager,
            'systemcontact'  => $request->contact,
            'systembank'  => $request->bank,
        ];

        DB::table('system')
            ->where('systemid', $request->systemid)
            ->update($data);
        return redirect('/setting')->with('success','Setting succesafully updated');
    }


//==========================================================================================

    public function events(){
        $system = DB::table('system')->first();
        $place = DB::table('place')->get();

        $userid = session('userid');

        $data = DB::table('event')
            ->leftJoin('place', 'place.placeid', '=', 'event.placeid')
            ->leftJoin('event_apply', function ($join) use ($userid) {
                $join->on('event_apply.eventid', '=', 'event.eventid')
                     ->where('event_apply.userid', '=', $userid);
            })
            ->whereRaw("TIMESTAMP(event.date, event.time_end) >= NOW()") 
            ->select(
                'event.*',
                'place.*',
                'event_apply.qr_token',
                'event_apply.eventapplyid'
            )
            ->orderBy('event.date', 'asc') 
            ->get();

        echo view ('all.header');
        echo view ('all.menu',compact('system'));
        echo view ('user.event',compact('data','place'));
        echo view ('all.footer');
    }

    public function saveevent(Request $request,$id = null){
        $apple = new Table();
        $request->validate([
            'name' => 'required',
            'description' => 'required',
            'place' => 'required',
            'date' => 'required',
            'times' => 'required',
            'timee' => 'required',
        ]);

        $data = [
            'eventname' => $request->name,
            'description' => $request->description,
            'placeid' => $request->place,
            'date' => $request->date,
            'time_start' => $request->times,
            'time_end' => $request->timee,
        ];

        if ($id) {
            $old = DB::table('event')
                ->where('eventid', $id)
                ->first();

            $updateData = $data;

            if (Schema::hasTable('event') && Schema::hasColumn('event', 'updated_at')) {
                $updateData['updated_at'] = now();
            }

            DB::table('event')
                ->where('eventid', $id)
                ->update($updateData);

            if ($old) {
                $payload = [
                    'before' => (array) $old,
                    'after' => $data,
                ];
                $this->logActivity('edit', 'event', $id, json_encode($payload));
            } else {
                $this->logActivity('edit', 'event', $id, null);
            }
        } else {
            $insertData = $data;

            if (Schema::hasTable('event')) {
                if (Schema::hasColumn('event', 'created_at')) {
                    $insertData['created_at'] = now();
                }
                if (Schema::hasColumn('event', 'updated_at')) {
                    $insertData['updated_at'] = now();
                }
            }

            $newId = DB::table('event')
                ->insertGetId($insertData);

            $message = 'Added new event "' . $data['eventname'] . '"';

            $this->logActivity('create', 'event', $newId, $message);
        }

        return redirect()->back();
    }

    public function deleteevent($id){
        $event = DB::table('event')
            ->where('eventid', $id)
            ->first();

        if ($event) {
            $this->logActivity('delete', 'event', $id, json_encode((array) $event));
        }

        DB::table('event')
               ->where('eventid',$id)
               ->delete();

        return back();
    }

//============================================================================================================

    public function exportEvent(){
        $events = DB::table('event')
            ->leftJoin('place', 'place.placeid', '=', 'event.placeid')
            ->select(
                'event.eventid',
                'event.eventname',
                'event.description',
                'event.placeid',
                'place.placename',
                'event.date',
                'event.time_start',
                'event.time_end'
            )
            ->orderBy('event.eventid')
            ->get();

        $rows = $events->map(function ($event) {
            return [
                $event->eventid,
                $event->eventname,
                $event->description,
                $event->placeid,
                $event->placename,
                $event->date,
                $event->time_start,
                $event->time_end,
            ];
        });

        $export = new class($rows) implements FromCollection, WithHeadings {
            private $rows;

            public function __construct($rows)
            {
                $this->rows = $rows;
            }

            public function collection()
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return [
                    'ID',
                    'Event Name',
                    'Description',
                    'Place ID',
                    'Place Name',
                    'Date',
                    'Time Start',
                    'Time End',
                ];
            }
        };

        return Excel::download($export, 'events.xlsx');
    }

    public function importEvent(Request $request){
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        $import = new class implements ToCollection {
            public Collection $rows;

            public function collection(Collection $rows)
            {
                $this->rows = $rows;
            }
        };

        Excel::import($import, $request->file('file'));

        $collection = $import->rows ?? collect();

        if (!$collection || $collection->count() <= 1) {
            return redirect()->back()->with('error', 'The uploaded file is empty or has no data.');
        }

        $rows = $collection->slice(1);

        foreach ($rows as $row) {
            $rawId       = trim($row[0] ?? '');
            $name        = trim($row[1] ?? '');
            $description = trim($row[2] ?? '');
            $rawPlaceId  = trim($row[3] ?? '');
            $placeName   = trim($row[4] ?? '');
            $date        = trim($row[5] ?? '');
            $timeStart   = trim($row[6] ?? '');
            $timeEnd     = trim($row[7] ?? '');

            if ($name === '' || $date === '' || $timeStart === '' || $timeEnd === '') {
                continue;
            }

            $placeid = null;
            if (is_numeric($rawPlaceId)) {
                $placeid = (int) $rawPlaceId;
            }

            if (!$placeid && $placeName !== '') {
                $place = DB::table('place')
                    ->whereRaw('LOWER(placename) = ?', [strtolower($placeName)])
                    ->first();
                if ($place) {
                    $placeid = $place->placeid;
                }
            }

            $eventid = is_numeric($rawId) ? (int) $rawId : null;

            $existing = null;
            if ($eventid) {
                $existing = DB::table('event')->where('eventid', $eventid)->first();
            }

            if (!$existing) {
                $query = DB::table('event')
                    ->whereRaw('LOWER(eventname) = ?', [strtolower($name)])
                    ->where('date', $date);

                if ($placeid) {
                    $query->where('placeid', $placeid);
                }

                $existing = $query->first();
            }

            $data = [
                'eventname'   => $name,
                'description' => $description,
                'placeid'     => $placeid,
                'date'        => $date,
                'time_start'  => $timeStart,
                'time_end'    => $timeEnd,
            ];

            DB::beginTransaction();

            try {
                if ($existing) {
                    DB::table('event')
                        ->where('eventid', $existing->eventid)
                        ->update($data);

                    $payload = [
                        'before' => (array) $existing,
                        'after'  => $data,
                    ];

                    $this->logActivity('edit', 'event', $existing->eventid, json_encode($payload));
                } else {
                    $newId = DB::table('event')->insertGetId($data);

                    $message = 'Imported event "' . $name . '"';

                    $this->logActivity('create', 'event', $newId, $message);
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
            }
        }

        return redirect()->back()->with('success', 'Event data imported successfully.');
    }

    public function apply($id,){
        $token = Str::uuid();
        $userid = session('userid');

        $exist = DB::table('event_apply')
        ->where('eventid', $id)
        ->where('userid', $userid)
        ->first();

        $user = DB::table('human')
        ->where('userid', $userid)
        ->first();

        $activeEvent = DB::table('event_apply')
        ->join('event', 'event.eventid', '=', 'event_apply.eventid')
        ->where('event_apply.userid', $userid)
        ->whereNull('event_apply.verified')
        ->whereRaw("CONCAT(event.date, ' ', event.time_end) > NOW()")
        ->first();

        if ($activeEvent) {
            return back()->with('error', 
                'You still have an active event registration');
        }

        $lastDonor = DB::table('event_apply')
            ->where('userid', $userid)
            ->whereNotNull('verified')
            ->orderBy('verified', 'desc')
            ->first();

        if ($lastDonor) {

            $waitWeeks = ($user->gender == 'male') ? 12 : 16;

            $nextAllowed = \Carbon\Carbon::parse($lastDonor->verified)
                ->addWeeks($waitWeeks);

            if (now()->lt($nextAllowed)) {
                return back()->with('error',
                    'You must wait until ' . $nextAllowed->format('d M Y'));
            }
        }

        if (!$exist) {
            DB::table('event_apply')->insert([
            'eventid' => $id,
            'userid' => $userid,
            'qr_token' => $token,
            'applydate' => now()
        ]);
            return redirect('/events');
        }

        return redirect('/events');
    }

    public function showQr($token){
        $system = DB::table('system')->first();
        $data = DB::table('event_apply')
            ->where('qr_token', $token)
            ->first();

        if (!$data) {
            abort(404);
        }

        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('eventqr', compact('token'));
        echo view('all.footer');
    }

    public function attendance($token){
        $data = DB::table('event_apply')
            ->where('qr_token', $token)
            ->first();

        if (!$data) {
            return "QR Code Invalid";
        }

        if ($data->verified !== null) {
            return "QR Code is Used";
        }

        DB::table('event_apply')
            ->where('qr_token', $token)
            ->update(['verified' => now()]);

        return "Check In";
    }

    public function cancelevent($id){

        $datas=DB::table('event_apply')
               ->where('eventapplyid',$id)
               ->delete();

        return back();
    }

//===================================================================================================
    public function scanPage(){
        $system= DB::table('system')->first();
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('staff.scanner');
        echo view('all.footer');
    }

public function verifyScan(Request $request){
    $token = $request->token;

    $eventData = DB::table('event_apply')
        ->leftJoin('event', 'event.eventid', '=', 'event_apply.eventid')
        ->leftJoin('human', 'human.userid', '=', 'event_apply.userid')
        ->leftJoin('employer', 'employer.userid', '=', 'event_apply.userid')
        ->where('event_apply.qr_token', $token)
        ->select(
            'event_apply.*',
            'event.placeid',
            DB::raw('COALESCE(human.bloodid, employer.bloodid) as bloodid')
        )
        ->first();

    if ($eventData) {
        if ($eventData->verified !== null) {
            return response()->json([
                'status' => 'warning',
                'message' => 'QR Code is Used'
            ]);
        }

        if (!$eventData->bloodid || !$eventData->placeid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Blood or place data missing'
            ]);
        }

        DB::transaction(function () use ($token, $eventData) {
            DB::table('event_apply')
                ->where('qr_token', $token)
                ->update([
                    'verified' => now()
                ]);

            $stock = DB::table('blood_stock')
                ->where('bloodid', $eventData->bloodid)
                ->where('placeid', $eventData->placeid)
                ->first();

            if ($stock) {
                DB::table('blood_stock')
                    ->where('stockid', $stock->stockid)
                    ->increment('quantity', 1);
            } else {
                DB::table('blood_stock')->insert([
                    'bloodid' => $eventData->bloodid,
                    'placeid' => $eventData->placeid,
                    'quantity' => 1
                ]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Check-in successful'
        ]);
    }

    $bloodRequest = DB::table('blood_request')
        ->where('qr_token', $token)
        ->first();

    if (!$bloodRequest) {
        return response()->json([
            'status' => 'error',
            'message' => 'QR Code Invalid'
        ]);
    }

    if ($bloodRequest->status !== 'approved') {
        return response()->json([
            'status' => 'error',
            'message' => 'Blood request is not approved'
        ]);
    }

    if ($bloodRequest->collected_at !== null) {
        return response()->json([
            'status' => 'warning',
            'message' => 'QR Code is Used'
        ]);
    }

    $result = DB::transaction(function () use ($bloodRequest) {
        $stock = DB::table('blood_stock')
            ->where('bloodid', $bloodRequest->bloodid)
            ->where('placeid', $bloodRequest->placeid)
            ->lockForUpdate()
            ->first();

        if (!$stock || $stock->quantity < $bloodRequest->quantity_pack) {
            return 'insufficient';
        }

        DB::table('blood_stock')
            ->where('stockid', $stock->stockid)
            ->decrement('quantity', $bloodRequest->quantity_pack);

        DB::table('blood_request')
            ->where('requestid', $bloodRequest->requestid)
            ->update([
                'collected_at' => now()
            ]);

        return 'ok';
    });

    if ($result === 'insufficient') {
        return response()->json([
            'status' => 'error',
            'message' => 'Not enough stock to fulfill this blood request'
        ]);
    }

    return response()->json([
        'status' => 'success',
        'message' => 'Blood request collected and stock updated'
    ]);
}

//============================================================================================

    public function userdata(){
        $system = DB::table('system')->first();

        $data = DB::table('user')
            ->leftJoin('human', 'human.userid', '=', 'user.userid')
            ->leftJoin('employer', 'employer.userid', '=', 'user.userid')

            ->leftJoin('blood as bh', 'bh.bloodid', '=', 'human.bloodid')
            ->leftJoin('blood as be', 'be.bloodid', '=', 'employer.bloodid')

            ->leftJoin('level', 'level.levelid', '=', 'user.levelid')
            ->leftJoin('role', 'role.roleid', '=', 'employer.roleid')

            ->select(
                'user.userid',
                'user.username',
                'user.last_seen',
                'level.levelname',
                'role.rolename',

                DB::raw('COALESCE(human.email, employer.email) as email'),
                DB::raw('COALESCE(human.phonenumber, employer.phonenumber) as phonenumber'),
                DB::raw('COALESCE(human.name, employer.name) as name'),
                DB::raw('COALESCE(human.gender, employer.gender) as gender'),
                DB::raw('COALESCE(human.birthdate, employer.birthdate) as birthdate'),
                DB::raw('COALESCE(human.picture, employer.picture) as picture'),

                DB::raw('COALESCE(bh.bloodid, be.bloodid) as bloodid'),
                DB::raw('COALESCE(bh.bloodtype, be.bloodtype) as bloodtype')
            )
            ->get();
        $blood = DB::table('blood')->get();
        $level = DB::table('level')->get();
        $role = DB::table('role')->get();

        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('admin.userdata',compact('data','blood','level','role'));
        echo view('all.footer');
    }

    
    public function saveuser(Request $request,$id = null){
        $apple = new Table();

        $rules = [
            'name' => 'required',
            'username' => 'required|unique:user,username',
            'email' => 'required|unique:human,email|unique:employer,email',
            'phonenumber' => 'required|unique:human,phonenumber|unique:employer,phonenumber',
            'blood' => 'required',
            'birthdate' => 'required',
            'gender' => 'required',
            'level' => 'required',
        ];

        if ($request->level == 2) {
            $rules['role'] = 'nullable';
        } else {
            $rules['role'] = 'required';
        }

        $request->validate($rules);

        DB::beginTransaction();

        try {
           $userid = DB::table('user')->insertGetId([
            'username' => $request->username,
            'password' => Hash::make($request->username), // default password
            'levelid' => $request->level,
        ]);

           if ($request->level == 2) {
            DB::table('human')->insert([
                'name' => $request->name,
                'email' => $request->email,
                'phonenumber' => $request->phonenumber,
                'bloodid' => $request->blood,
                'birthdate' => $request->birthdate,
                'gender' => $request->gender,
                'userid' => $userid,
            ]);
        } else {
            DB::table('employer')->insert([
                'name' => $request->name,
                'email' => $request->email,
                'phonenumber' => $request->phonenumber,
                'bloodid' => $request->blood,
                'birthdate' => $request->birthdate,
                'gender' => $request->gender,
                'roleid' => $request->role,
                'userid' => $userid,
            ]);
        }

        $this->logActivity('create', 'user', $userid, 'Added new user "' . $request->username . '"');

        DB::commit();

        return redirect()->back()->with('success', 'User successfully added');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function exportUserdata(){
        $data = DB::table('user')
            ->leftJoin('human', 'human.userid', '=', 'user.userid')
            ->leftJoin('employer', 'employer.userid', '=', 'user.userid')
            ->leftJoin('blood as bh', 'bh.bloodid', '=', 'human.bloodid')
            ->leftJoin('blood as be', 'be.bloodid', '=', 'employer.bloodid')
            ->leftJoin('level', 'level.levelid', '=', 'user.levelid')
            ->leftJoin('role', 'role.roleid', '=', 'employer.roleid')
            ->select(
                'user.userid',
                'user.username',
                'level.levelname',
                'role.rolename',
                DB::raw('COALESCE(human.email, employer.email) as email'),
                DB::raw('COALESCE(human.phonenumber, employer.phonenumber) as phonenumber'),
                DB::raw('COALESCE(human.name, employer.name) as name'),
                DB::raw('COALESCE(human.gender, employer.gender) as gender'),
                DB::raw('COALESCE(human.birthdate, employer.birthdate) as birthdate'),
                DB::raw('COALESCE(bh.bloodtype, be.bloodtype) as bloodtype')
            )
            ->orderBy('user.userid')
            ->get();

        $rows = $data->map(function ($row) {
            return [
                $row->userid,
                $row->name,
                $row->username,
                $row->email,
                $row->phonenumber,
                $row->bloodtype,
                $row->birthdate,
                $row->gender,
                $row->levelname,
                $row->rolename,
            ];
        });

        $export = new class($rows) implements FromCollection, WithHeadings {
            private $rows;

            public function __construct($rows)
            {
                $this->rows = $rows;
            }

            public function collection()
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return [
                    'ID',
                    'Name',
                    'Username',
                    'Email',
                    'Phone Number',
                    'Blood Type',
                    'Birth Date',
                    'Gender',
                    'Level',
                    'Role',
                ];
            }
        };

        return Excel::download($export, 'userdata.xlsx');
    }

    public function importUserdata(Request $request){
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        $import = new class implements ToCollection {
            public Collection $rows;

            public function collection(Collection $rows)
            {
                $this->rows = $rows;
            }
        };

        Excel::import($import, $request->file('file'));

        $collection = $import->rows ?? collect();

        if (!$collection || $collection->count() <= 1) {
            return redirect()->back()->with('error', 'The uploaded file is empty or has no data.');
        }

        $rows = $collection->slice(1);

        foreach ($rows as $row) {
            $rawId       = trim($row[0] ?? '');
            $name        = trim($row[1] ?? '');
            $username    = trim($row[2] ?? '');
            $email       = trim($row[3] ?? '');
            $phonenumber = trim($row[4] ?? '');
            $bloodType   = trim($row[5] ?? '');
            $birthdate   = trim($row[6] ?? '');
            $gender      = trim($row[7] ?? '');
            $levelName   = trim($row[8] ?? '');
            $roleName    = trim($row[9] ?? '');

            if ($username === '' || $email === '' || $phonenumber === '' || $name === '') {
                continue;
            }

            $userid = is_numeric($rawId) ? (int) $rawId : null;

            $existing = null;
            if ($userid) {
                $existing = DB::table('user')->where('userid', $userid)->first();
            }

            if (!$existing) {
                $existing = DB::table('user')->where('username', $username)->first();
            }

            $level = null;
            if ($levelName !== '') {
                $level = DB::table('level')
                    ->whereRaw('LOWER(levelname) = ?', [strtolower($levelName)])
                    ->first();
            }

            if (!$level) {
                if ($existing) {
                    $level = DB::table('level')->where('levelid', $existing->levelid)->first();
                } else {
                    $level = DB::table('level')->orderBy('levelid')->first();
                }
            }

            $blood = null;
            if ($bloodType !== '') {
                $blood = DB::table('blood')
                    ->whereRaw('LOWER(bloodtype) = ?', [strtolower($bloodType)])
                    ->first();
            }

            $bloodId = $blood ? $blood->bloodid : null;

            $roleId = null;
            if ($roleName !== '') {
                $role = DB::table('role')
                    ->whereRaw('LOWER(rolename) = ?', [strtolower($roleName)])
                    ->first();
                if ($role) {
                    $roleId = $role->roleid;
                }
            }

            DB::beginTransaction();

            try {
                if ($existing) {
                    $userid = $existing->userid;
                    $newLevelId = $level ? $level->levelid : $existing->levelid;

                    DB::table('user')
                        ->where('userid', $userid)
                        ->update([
                            'levelid' => $newLevelId,
                        ]);

                    $human = DB::table('human')->where('userid', $userid)->first();
                    $employer = DB::table('employer')->where('userid', $userid)->first();

                    if ((int)$newLevelId === 2) {
                        DB::table('employer')->where('userid', $userid)->delete();

                        $humanData = [
                            'name'        => $name,
                            'email'       => $email,
                            'phonenumber' => $phonenumber,
                            'bloodid'     => $bloodId,
                            'birthdate'   => $birthdate,
                            'gender'      => $gender,
                            'userid'      => $userid,
                        ];

                        if ($human) {
                            DB::table('human')->where('userid', $userid)->update($humanData);
                        } else {
                            DB::table('human')->insert($humanData);
                        }
                    } else {
                        DB::table('human')->where('userid', $userid)->delete();

                        $employerData = [
                            'name'        => $name,
                            'email'       => $email,
                            'phonenumber' => $phonenumber,
                            'bloodid'     => $bloodId,
                            'birthdate'   => $birthdate,
                            'gender'      => $gender,
                            'roleid'      => $roleId,
                            'userid'      => $userid,
                        ];

                        if ($employer) {
                            DB::table('employer')->where('userid', $userid)->update($employerData);
                        } else {
                            DB::table('employer')->insert($employerData);
                        }
                    }

                    $this->logActivity('edit', 'user', $userid, 'Imported and updated user "' . $username . '"');
                } else {
                    $newLevelId = $level ? $level->levelid : null;

                    $userid = DB::table('user')->insertGetId([
                        'username' => $username,
                        'password' => Hash::make($username),
                        'levelid'  => $newLevelId,
                    ]);

                    if ((int)$newLevelId === 2) {
                        DB::table('human')->insert([
                            'name'        => $name,
                            'email'       => $email,
                            'phonenumber' => $phonenumber,
                            'bloodid'     => $bloodId,
                            'birthdate'   => $birthdate,
                            'gender'      => $gender,
                            'userid'      => $userid,
                        ]);
                    } else {
                        DB::table('employer')->insert([
                            'name'        => $name,
                            'email'       => $email,
                            'phonenumber' => $phonenumber,
                            'bloodid'     => $bloodId,
                            'birthdate'   => $birthdate,
                            'gender'      => $gender,
                            'roleid'      => $roleId,
                            'userid'      => $userid,
                        ]);
                    }

                    $this->logActivity('create', 'user', $userid, 'Imported user "' . $username . '"');
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
            }
        }

        return redirect()->back()->with('success', 'User data imported successfully.');
    }

    public function deleteuser($id){
        $user = DB::table('user')
               ->where('userid',$id)
               ->first();

        $human = DB::table('human')
               ->where('userid',$id)
               ->first();

        $employer = DB::table('employer')
               ->where('userid',$id)
               ->first();

        if ($user) {
            $profile = $human ?: $employer;
            $profileTable = $human ? 'human' : ($employer ? 'employer' : null);

            $this->logActivity('delete', 'user', $id, json_encode([
                'user' => (array) $user,
                'profile' => $profile ? (array) $profile : null,
                'profile_table' => $profileTable,
            ]));
        }

        DB::table('user')
               ->where('userid',$id)
               ->delete();

        DB::table('human')
               ->where('userid',$id)
               ->delete();

        DB::table('employer')
               ->where('userid',$id)
               ->delete();


        return back();
    }


//============================================================================================

    public function managePlace(){
        $system = DB::table('system')->first();
        $places = DB::table('place')->orderBy('placename')->get();

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('admin.manage_place', compact('places'));
        echo view('all.footer');
    }

    public function saveplace(Request $request,$id = null){
        $apple = new Table();
        $request->validate([
            'name' => 'required',
            'city' => 'required',
            'province' => 'required',
        ]);

        $data = [
            'placename' => $request->name,
            'city' => $request->city,
            'province' => $request->province,
        ];

        if ($id) {
            $old = DB::table('place')
                ->where('placeid', $id)
                ->first();

            DB::table('place')
                ->where('placeid', $id)
                ->update($data);

            $message = null;
            if ($old) {
                if ($old->placename !== $data['placename']) {
                    $message = 'Changed place name from "' . $old->placename . '" to "' . $data['placename'] . '"';
                } else {
                    $message = 'Updated place "' . $data['placename'] . '"';
                }
            } else {
                $message = 'Updated place "' . $data['placename'] . '"';
            }

            $this->logActivity('edit', 'place', $id, $message);
        } else {
            $newId = DB::table('place')
                ->insertGetId($data);

            $message = 'Added new place "' . $data['placename'] . '"';

            $this->logActivity('create', 'place', $newId, $message);
        }

        return redirect()->back();
    }

    public function deleteplace($id){
        $place = DB::table('place')
               ->where('placeid',$id)
               ->first();

        if ($place) {
            $this->logActivity('delete', 'place', $id, json_encode((array) $place));
        }

        DB::table('place')
               ->where('placeid',$id)
               ->delete();

        return back();
    }

//=================================================================================================

    public function exportPlace(){
        $places = DB::table('place')
            ->orderBy('placeid')
            ->get();

        $rows = $places->map(function ($place) {
            return [
                $place->placeid,
                $place->placename,
                $place->city,
                $place->province,
            ];
        });

        $export = new class($rows) implements FromCollection, WithHeadings {
            private $rows;

            public function __construct($rows)
            {
                $this->rows = $rows;
            }

            public function collection()
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return [
                    'ID',
                    'Name',
                    'City',
                    'Province',
                ];
            }
        };

        return Excel::download($export, 'places.xlsx');
    }

    public function importPlace(Request $request){
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        $import = new class implements ToCollection {
            public Collection $rows;

            public function collection(Collection $rows)
            {
                $this->rows = $rows;
            }
        };

        Excel::import($import, $request->file('file'));

        $collection = $import->rows ?? collect();

        if (!$collection || $collection->count() <= 1) {
            return redirect()->back()->with('error', 'The uploaded file is empty or has no data.');
        }

        $rows = $collection->slice(1);

        foreach ($rows as $row) {
            $rawId     = trim($row[0] ?? '');
            $name      = trim($row[1] ?? '');
            $city      = trim($row[2] ?? '');
            $province  = trim($row[3] ?? '');

            if ($name === '') {
                continue;
            }

            $placeid = is_numeric($rawId) ? (int) $rawId : null;

            $existing = null;
            if ($placeid) {
                $existing = DB::table('place')->where('placeid', $placeid)->first();
            }

            if (!$existing) {
                $existing = DB::table('place')->whereRaw('LOWER(placename) = ?', [strtolower($name)])->first();
            }

            $data = [
                'placename' => $name,
                'city'      => $city,
                'province'  => $province,
            ];

            DB::beginTransaction();

            try {
                if ($existing) {
                    DB::table('place')
                        ->where('placeid', $existing->placeid)
                        ->update($data);

                    $this->logActivity('edit', 'place', $existing->placeid, 'Imported and updated place "' . $name . '"');
                } else {
                    $newId = DB::table('place')->insertGetId($data);

                    $this->logActivity('create', 'place', $newId, 'Imported place "' . $name . '"');
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
            }
        }

        return redirect()->back()->with('success', 'Place data imported successfully.');
    }

    public function manageRole(){
        $system = DB::table('system')->first();
        $roles = DB::table('role')->orderBy('rolename')->get();

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('admin.manage_role', compact('roles'));
        echo view('all.footer');
    }

    public function saverole(Request $request,$id = null){
        $apple = new Table();
        $request->validate([
            'name' => 'required',
        ]);

        $data = [
            'rolename' => $request->name,
        ];

        if ($id) {
            $old = DB::table('role')
                ->where('roleid', $id)
                ->first();

            DB::table('role')
                ->where('roleid', $id)
                ->update($data);

            $message = null;
            if ($old) {
                if ($old->rolename !== $data['rolename']) {
                    $message = 'Changed role name from "' . $old->rolename . '" to "' . $data['rolename'] . '"';
                } else {
                    $message = 'Updated role "' . $data['rolename'] . '"';
                }
            } else {
                $message = 'Updated role "' . $data['rolename'] . '"';
            }

            $this->logActivity('edit', 'role', $id, $message);
        } else {
            $newId = DB::table('role')
                ->insertGetId($data);

            $message = 'Added new role "' . $data['rolename'] . '"';

            $this->logActivity('create', 'role', $newId, $message);
        }

        return redirect()->back();
    }

    public function deleterole($id){
        $role = DB::table('role')
           ->where('roleid',$id)
           ->first();

        if ($role) {
            $this->logActivity('delete', 'role', $id, json_encode((array) $role));
        }

        DB::table('role')
           ->where('roleid',$id)
           ->delete();

        return back();
    }

    public function exportRole(){
        $roles = DB::table('role')
            ->orderBy('roleid')
            ->get();

        $rows = $roles->map(function ($role) {
            return [
                $role->roleid,
                $role->rolename,
            ];
        });

        $export = new class($rows) implements FromCollection, WithHeadings {
            private $rows;

            public function __construct($rows)
            {
                $this->rows = $rows;
            }

            public function collection()
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return [
                    'ID',
                    'Role Name',
                ];
            }
        };

        return Excel::download($export, 'roles.xlsx');
    }

    public function importRole(Request $request){
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        $import = new class implements ToCollection {
            public Collection $rows;

            public function collection(Collection $rows)
            {
                $this->rows = $rows;
            }
        };

        Excel::import($import, $request->file('file'));

        $collection = $import->rows ?? collect();

        if (!$collection || $collection->count() <= 1) {
            return redirect()->back()->with('error', 'The uploaded file is empty or has no data.');
        }

        $rows = $collection->slice(1);

        foreach ($rows as $row) {
            $rawId    = trim($row[0] ?? '');
            $name     = trim($row[1] ?? '');

            if ($name === '') {
                continue;
            }

            $roleid = is_numeric($rawId) ? (int) $rawId : null;

            $existing = null;
            if ($roleid) {
                $existing = DB::table('role')->where('roleid', $roleid)->first();
            }

            if (!$existing) {
                $existing = DB::table('role')->whereRaw('LOWER(rolename) = ?', [strtolower($name)])->first();
            }

            $data = [
                'rolename' => $name,
            ];

            DB::beginTransaction();

            try {
                if ($existing) {
                    DB::table('role')
                        ->where('roleid', $existing->roleid)
                        ->update($data);

                    $this->logActivity('edit', 'role', $existing->roleid, 'Imported and updated role "' . $name . '"');
                } else {
                    $newId = DB::table('role')->insertGetId($data);

                    $this->logActivity('create', 'role', $newId, 'Imported role "' . $name . '"');
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
            }
        }

        return redirect()->back()->with('success', 'Role data imported successfully.');
    }

//============================================================================================

    public function databasePage(){
        $system = DB::table('system')->first();

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('admin.database');
        echo view('all.footer');
    }

//=============================================================================================

    public function permissionPage(){
        $system = DB::table('system')->first();

        $roles = DB::table('role')
            ->orderBy('rolename')
            ->get();

        $userLevel = DB::table('level')
            ->whereRaw('LOWER(levelname) = ?', ['user'])
            ->first();

        $sidebarItems = [
            ['key' => 'events', 'label' => 'Events', 'route' => '/events'],
            ['key' => 'bloodstock', 'label' => 'Blood Stock', 'route' => '/bloodstock'],
            ['key' => 'scanner', 'label' => 'Scanner', 'route' => '/staff/scan'],
            ['key' => 'bloodverification', 'label' => 'Blood Verification', 'route' => '/staff/blood'],
            ['key' => 'history', 'label' => 'History', 'route' => '/history'],
            ['key' => 'sponsorship', 'label' => 'Sponsorship', 'route' => '/sponsorship'],
            ['key' => 'data', 'label' => 'Data Management', 'route' => '/manage/userdata'],
            ['key' => 'activity', 'label' => 'Activity Logs', 'route' => '/activity'],
            ['key' => 'reports', 'label' => 'Reports', 'route' => '/reports'],
            ['key' => 'trash', 'label' => 'Trash', 'route' => '/trash'],
            ['key' => 'permission', 'label' => 'Permission Table', 'route' => '/permission'],
            ['key' => 'database', 'label' => 'Database', 'route' => '/database'],
            ['key' => 'setting', 'label' => 'Setting', 'route' => '/setting'],
            ['key' => 'crud_event', 'label' => 'CRUD Events (add/edit/delete/import/export)', 'route' => '/events'],
            ['key' => 'crud_user', 'label' => 'CRUD User Data (add/edit/delete/import/export)', 'route' => '/manage/userdata'],
            ['key' => 'crud_role', 'label' => 'CRUD Role (add/edit/delete/import/export)', 'route' => '/manage/role'],
            ['key' => 'crud_place', 'label' => 'CRUD Place (add/edit/delete/import/export)', 'route' => '/manage/place'],
        ];

        $grants = [];

        if (Schema::hasTable('permission')) {
            $rows = DB::table('permission')->get();

            foreach ($rows as $row) {
                $grants[$row->subject_type][$row->subject_id][$row->menu_key] = true;
            }
        }

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('admin.permission', compact('roles', 'userLevel', 'sidebarItems', 'grants'));
        echo view('all.footer');
    }

    public function savePermission(Request $request){
        if (!Schema::hasTable('permission')) {
            Schema::create('permission', function ($table) {
                $table->id('permissionid');
                $table->string('subject_type', 20);
                $table->unsignedBigInteger('subject_id');
                $table->string('menu_key', 100);
                $table->unique(['subject_type', 'subject_id', 'menu_key'], 'permission_unique_subject_menu');
            });
        }

        $permissions = $request->input('permissions', []);

        DB::table('permission')->truncate();

        foreach ($permissions as $subjectType => $subjectPermissions) {
            foreach ($subjectPermissions as $subjectId => $menuKeys) {
                if (!is_array($menuKeys)) {
                    continue;
                }

                foreach ($menuKeys as $menuKey) {
                    if ($menuKey === null || $menuKey === '') {
                        continue;
                    }

                    DB::table('permission')->insert([
                        'subject_type' => $subjectType,
                        'subject_id' => (int) $subjectId,
                        'menu_key' => $menuKey,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Permissions updated successfully');
    }

    public function activityLogs(Request $request){
        $system = DB::table('system')->first();

        $viewerUserId = session('userid');
        $viewerRoleName = null;

        if ($viewerUserId) {
            $viewerRoleName = DB::table('employer')
                ->join('role', 'role.roleid', '=', 'employer.roleid')
                ->where('employer.userid', $viewerUserId)
                ->value('role.rolename');
            if ($viewerRoleName) {
                $viewerRoleName = strtolower(str_replace([' ', '-'], '', $viewerRoleName));
            }
        }

        $isViewerSuperadmin = $viewerRoleName === 'superadmin';

        $roleFilters = [
            'admin' => 'Admin',
            'superadmin' => 'Superadmin',
            'manager' => 'Manager',
            'staff' => 'Staff',
            'user' => 'User',
        ];

        if (!$isViewerSuperadmin) {
            unset($roleFilters['superadmin']);
        }

        $query = DB::table('activity_logs')
            ->leftJoin('user', 'user.userid', '=', 'activity_logs.userid')
            ->leftJoin('employer', 'employer.userid', '=', 'user.userid')
            ->leftJoin('role', 'role.roleid', '=', 'employer.roleid')
            ->leftJoin('level', 'level.levelid', '=', 'user.levelid')
            ->select(
                'activity_logs.*',
                'user.username',
                'user.levelid',
                'role.rolename',
                'level.levelname'
            );

        if (!$isViewerSuperadmin) {
            $query->where(function ($q) {
                $q->whereNull('role.rolename')
                    ->orWhereRaw("REPLACE(REPLACE(LOWER(role.rolename), ' ', ''), '-', '') <> 'superadmin'");
            });
        }

        if ($request->from) {
            $query->whereDate('activity_logs.created_at', '>=', $request->from);
        }

        if ($request->to) {
            $query->whereDate('activity_logs.created_at', '<=', $request->to);
        }

        if ($request->role) {
            $roleKey = strtolower($request->role);
            $normalizedRoleKey = str_replace([' ', '-'], '', $roleKey);

            if ($normalizedRoleKey === 'user') {
                $query->whereRaw('LOWER(level.levelname) = ?', ['user']);
            } else {
                $query->whereRaw(
                    "REPLACE(REPLACE(LOWER(role.rolename), ' ', ''), '-', '') = ?",
                    [$normalizedRoleKey]
                );
            }
        }

        $logs = $query->orderBy('activity_logs.created_at', 'desc')->get();

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('admin.activity', compact('logs', 'roleFilters'));
        echo view('all.footer');
    }

    public function trashPage(Request $request){
        $system = DB::table('system')->first();

        $viewerUserId = session('userid');
        $viewerRoleName = null;

        if ($viewerUserId) {
            $viewerRoleName = DB::table('employer')
                ->join('role', 'role.roleid', '=', 'employer.roleid')
                ->where('employer.userid', $viewerUserId)
                ->value('role.rolename');
            if ($viewerRoleName) {
                $viewerRoleName = strtolower(str_replace([' ', '-'], '', $viewerRoleName));
            }
        }

        $isViewerSuperadmin = $viewerRoleName === 'superadmin';

        $query = DB::table('activity_logs')
            ->leftJoin('user', 'user.userid', '=', 'activity_logs.userid')
            ->select('activity_logs.*', 'user.username')
            ->whereIn('activity_logs.action', ['delete', 'edit']);

        if (!$isViewerSuperadmin) {
            $query->whereNotExists(function ($sub) {
                $sub->from('employer')
                    ->join('role', 'role.roleid', '=', 'employer.roleid')
                    ->whereRaw('employer.userid = activity_logs.userid')
                    ->whereRaw("REPLACE(REPLACE(LOWER(role.rolename), ' ', ''), '-', '') = 'superadmin'");
            });
        }

        if ($request->action) {
            $query->where('activity_logs.action', $request->action);
        }

        if ($request->module) {
            $query->where('activity_logs.table_name', $request->module);
        }

        if ($request->from) {
            $query->whereDate('activity_logs.created_at', '>=', $request->from);
        }

        if ($request->to) {
            $query->whereDate('activity_logs.created_at', '<=', $request->to);
        }

        $items = $query->orderBy('activity_logs.created_at', 'desc')->get();

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('admin.trash', compact('items'));
        echo view('all.footer');
    }

    public function restoreFromTrash($id){
        $log = DB::table('activity_logs')->where('id', $id)->first();

        if (!$log || !in_array($log->action, ['delete', 'edit'])) {
            return redirect()->back()->with('error', 'Invalid trash item');
        }

        if ($log->action === 'delete') {
            if ($log->table_name === 'event' && $log->record_id) {
                $data = json_decode($log->payload, true);
                if ($data) {
                    DB::table('event')->insert($data);
                }
            }

            if ($log->table_name === 'user' && $log->record_id) {
                $data = json_decode($log->payload, true);
                if ($data && isset($data['user']) && isset($data['profile']) && isset($data['profile_table'])) {
                    DB::table('user')->insert($data['user']);
                    DB::table($data['profile_table'])->insert($data['profile']);
                }
            }

            if ($log->table_name === 'role' && $log->record_id) {
                $data = json_decode($log->payload, true);
                if ($data) {
                    DB::table('role')->insert($data);
                }
            }

            if ($log->table_name === 'place' && $log->record_id) {
                $data = json_decode($log->payload, true);
                if ($data) {
                    DB::table('place')->insert($data);
                }
            }

            $this->logActivity('restore', $log->table_name, $log->record_id, $log->payload);
        }

        if ($log->action === 'edit') {
            if ($log->table_name === 'event' && $log->record_id && $log->payload) {
                $payload = json_decode($log->payload, true);
                if ($payload && isset($payload['before']) && is_array($payload['before'])) {
                    DB::table('event')
                        ->where('eventid', $log->record_id)
                        ->update($payload['before']);

                    $this->logActivity(
                        'restore',
                        $log->table_name,
                        $log->record_id,
                        'Restored previous version of event'
                    );
                }
            }
        }

        DB::table('activity_logs')->where('id', $id)->delete();

        return redirect()->back()->with('success', 'Data has been restored');
    }

    public function deleteFromTrash($id){
        DB::table('activity_logs')->where('id', $id)->delete();

        return redirect()->back()->with('success', 'Item permanently deleted');
    }

    public function exportDatabase(){
        $tables = array_map('current', DB::select('SHOW TABLES'));

        $sql = "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $create = DB::select("SHOW CREATE TABLE `$table`")[0]->{"Create Table"};
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql .= $create . ";\n\n";

            $rows = DB::table($table)->get();
            if ($rows->count() === 0) {
                continue;
            }

            foreach ($rows as $row) {
                $columns = array_keys((array) $row);
                $values = array_map(function ($value) {
                    if (is_null($value)) {
                        return 'NULL';
                    }
                    return "'" . str_replace("'", "''", $value) . "'";
                }, array_values((array) $row));

                $sql .= "REPLACE INTO `$table` (`" . implode('`,`', $columns) . "`) VALUES (" . implode(',', $values) . ");\n";
            }

            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'backup_' . date('Ymd_His') . '.sql';

        return response($sql)
            ->header('Content-Type', 'application/sql')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    public function importDatabase(Request $request){
        $request->validate([
            'backup_file' => 'required|file'
        ]);

        $path = $request->file('backup_file')->getRealPath();
        $contents = file_get_contents($path);

        $statements = array_filter(array_map('trim', explode(";\n", $contents)));

        DB::beginTransaction();
        try {
            foreach ($statements as $statement) {
                if ($statement === '' || strpos($statement, '--') === 0 || strpos($statement, '/*') === 0) {
                    continue;
                }
                DB::unprepared($statement . ';');
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Database imported successfully');
    }

//===================================================================================================================

    public function systemresetpassword($id){
        $user = DB::table('user')->where('userid', $id)->first();

        DB::table('user')->where('userid', $id)->update([
            'password' => Hash::make($user->username)
        ]);

        return back();
    }

    public function forgetemail(){
        $system = DB::table('system')->first();
        echo view('all.header');
        echo view('all.forgetpasswordemail',compact('system'));
        echo view('all.footer');
    }

    public function sendemail(Request $request){
       $email = $request->email;

        if (!$email) {
            return back()->with('error', 'Email not found');
        }

        $user = DB::table('user')
            ->join('human', 'human.userid', '=', 'user.userid')
            ->where('human.email', $email)
            ->select('user.*', 'human.email')
            ->first();

        if (!$user) {
            return back()->with('error', 'User not found');
        }

        $token = Str::random(60);
        $expireMinutes = config('auth.passwords.users.expire', 60);

        DB::table('user')
            ->where('userid', $user->userid)
            ->update([
                'reset_password_token' => $token,
                'reset_password_expires_at' => now()->addMinutes($expireMinutes)
            ]);

        Mail::send('email.resetpass', [
            'token' => $token,
            'email' => $email
        ], function($message) use ($email){
            $message->to($email);
            $message->subject('Reset Password');
        });

        return back()->with('success', 'Reset Link Sent!');
    }

    public function resetlink($token){
        $user = DB::table('user')
        ->join('human', 'human.userid', '=', 'user.userid')
        ->where('user.reset_password_token', $token)
        ->select('user.*', 'human.email')
        ->first();

        if (!$user) {
            $user = DB::table('user')
            ->join('human', 'human.userid', '=', 'user.userid')
            ->where('user.activation_token', $token)
            ->select('user.*', 'human.email')
            ->first();
        }

        if (!$user) {
            return redirect('/login')->with('error','Invalid Token');
        }

        $expiresAt = $user->reset_password_expires_at ?? $user->token_expired ?? null;

        if ($expiresAt && now()->gt($expiresAt)) {
            return redirect('/login')->with('error','Token expired');
        }

        return redirect('/forgetpassword/reset?token='.$token.'&email='.$user->email);
    }

    public function forgetphonenumber(){
        $system = DB::table('system')->first();
        echo view('all.header');
        echo view('all.forgetpasswordphonenumber',compact('system'));
        echo view('all.footer');
    }

    public function sendphone(Request $request){
        $request->validate([
            'phonenumber' => 'required'
        ]);

        $phone = $request->phonenumber;

        $user = DB::table('user')
        ->leftJoin('human', 'human.userid', '=', 'user.userid')
        ->leftJoin('employer', 'employer.userid', '=', 'user.userid')
        ->where(function($q) use ($phone){
            $q->where('human.phonenumber', $phone)
            ->orWhere('employer.phonenumber', $phone);
        })
        ->select('user.*', 'human.phonenumber as human_phone', 'employer.phonenumber as employer_phone')
        ->first();

        if (!$user) {
            return back()->with('error', 'Phonenumber not found!');
        }

        $otp = rand(100000, 999999);

        DB::table('user')
            ->where('userid', $user->userid)
            ->update([
                'reset_password_token' => $otp,
                'reset_password_expires_at' => now()->addMinutes(10)
            ]);

        Http::withHeaders([
            'Authorization' => 'aaWdDjJ5Ex1Lontxx4sx'
        ])->post('https://api.fonnte.com/send', [
            'target' => $phone,
            'message' => "Your OTP: $otp\nDo not share it to anyone!"
        ]);

        return redirect('/forgetpassword/otp?phone='.$phone)
            ->with('success', 'OTP berhasil dikirim');
    }

    public function formOtp(Request $request){
        $system = DB::table('system')->first();
        $phone = $request->phone;
        echo view('all.header');
        echo view('all.otpenter',compact('system','phone'));
        echo view('all.footer');
    }

    public function verifyOtp(Request $request){
        $request->validate([
            'phonenumber' => 'required',
            'otp' => 'required'
        ]);

       $userQuery = DB::table('user')
        ->leftJoin('human', 'human.userid', '=', 'user.userid')
        ->leftJoin('employer', 'employer.userid', '=', 'user.userid')
        ->where(function($query) use ($request) {
            $query->where('human.phonenumber', $request->phonenumber)
                  ->orWhere('employer.phonenumber', $request->phonenumber);
        });

        $user = (clone $userQuery)
        ->where('user.reset_password_token', $request->otp)
        ->first();

        if (!$user) {
            $user = (clone $userQuery)
            ->where('user.activation_token', $request->otp)
            ->first();
        }

        if (!$user) {
            return back()->with('error', 'Incorrect OTP');
        }

        $expiresAt = $user->reset_password_expires_at ?? $user->token_expired ?? null;

        if ($expiresAt && now()->gt($expiresAt)) {
            return back()->with('error', 'OTP expired');
        }
        return redirect('/forgetpassword/reset?phone='.$request->phonenumber.'&otp='.$request->otp);
    }

    public function resetpw(Request $request){
        $system = DB::table('system')->first();

        $token = $request->token ?? $request->otp;

        echo view('all.header');
        echo view('all.resetpassword', compact('system'))
            ->with('token', $token)
            ->with('email', $request->email)
            ->with('phone', $request->phone);
        echo view('all.footer');
    }

    public function savepw(Request $request){
        $request->validate([
            'password' => 'required|confirmed'
        ]);

        $user = DB::table('user')
        ->where('reset_password_token', $request->token)
        ->first();

        if (!$user) {
            $user = DB::table('user')
            ->where('activation_token', $request->token)
            ->first();
        }

        if (!$user) {
            return back()->with('error', 'Token / OTP Invalid');
        }

        $expiresAt = $user->reset_password_expires_at ?? $user->token_expired ?? null;

        if ($expiresAt && now()->gt($expiresAt)) {
            return back()->with('error', 'Token expired');
        }

        DB::table('user')
            ->where('userid', $user->userid)
            ->update([
                'password' => Hash::make($request->password),
                'reset_password_token' => null,
                'reset_password_expires_at' => null,
                'activation_token' => null,
                'token_expired' => null
            ]);

        return redirect('/login')->with('success', 'Password successfully reset!');
    }

//============================================================================================================

    public function bloodstock(Request $request){
        $system = DB::table('system')->first();
        $places = DB::table('place')->get();

        $selectedPlaceId = $request->query('place');
        $selectedPlace = null;

        if ($selectedPlaceId) {
            $selectedPlace = $places->firstWhere('placeid', (int) $selectedPlaceId);
        }

        $bloods = DB::table('blood')
            ->leftJoin('blood_stock', function ($join) use ($selectedPlaceId) {
                $join->on('blood_stock.bloodid', '=', 'blood.bloodid');
                if ($selectedPlaceId) {
                    $join->where('blood_stock.placeid', '=', $selectedPlaceId);
                }
            })
            ->select(
                'blood.bloodid',
                'blood.bloodtype',
                DB::raw('COALESCE(SUM(blood_stock.quantity), 0) as total_quantity')
            )
            ->groupBy('blood.bloodid', 'blood.bloodtype')
            ->orderBy('blood.bloodtype')
            ->get();

        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('user.blood', [
            'places' => $places,
            'bloods' => $bloods,
            'selectedPlaceId' => $selectedPlaceId,
            'selectedPlace' => $selectedPlace
        ]);
        echo view('all.footer');
    }

//============================================================================================================

    public function bloodverify(){
        $system = DB::table('system')->first();
        $requests = DB::table('blood_request')
            ->join('user', 'user.userid', '=', 'blood_request.userid')
            ->leftJoin('human', 'human.userid', '=', 'user.userid')
            ->leftJoin('employer', 'employer.userid', '=', 'user.userid')
            ->join('blood', 'blood.bloodid', '=', 'blood_request.bloodid')
            ->join('place', 'place.placeid', '=', 'blood_request.placeid')
            ->select(
                'blood_request.*',
                'blood.bloodtype',
                'place.placename',
                'place.city',
                'place.province',
                DB::raw('COALESCE(human.name, employer.name) as name'),
                DB::raw('COALESCE(human.email, employer.email) as email'),
                DB::raw('COALESCE(human.phonenumber, employer.phonenumber) as phonenumber')
            )
            ->orderBy('blood_request.created_at', 'desc')
            ->paginate(10);
        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('staff.bloodverif', compact('requests'));
        echo view('all.footer');
    }

//============================================================================================================

    public function requestBlood(Request $request){
        $userid = session('userid');

        if (!$userid || $userid <= 1) {
            return redirect('/login')->with('error', 'Please login to request blood');
        }

        $hasPending = DB::table('blood_request')
            ->where('userid', $userid)
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return back()->with('error', 'You already have a pending blood request. Please wait for staff verification.');
        }

        $request->validate([
            'bloodid' => 'required|exists:blood,bloodid',
            'placeid' => 'required|exists:place,placeid',
            'quantity_pack' => 'required|integer|min:1|max:2',
            'medical_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'details' => 'required|string'
        ]);

        $available = DB::table('blood_stock')
            ->where('bloodid', $request->bloodid)
            ->where('placeid', $request->placeid)
            ->sum('quantity');

        $requestedPack = (int) $request->quantity_pack;

        if ($available <= 0) {
            return back()->with('error', 'No stock available for this blood type at the selected location.');
        }

        if ($requestedPack > $available) {
            return back()->with('error', 'Not enough stock. Only ' . $available . ' pack(s) available at this location.');
        }

        $path = null;

        if ($request->hasFile('medical_proof')) {
            $path = $request->file('medical_proof')->store('medical_proofs', 'public');
        }

        DB::table('blood_request')->insert([
            'userid' => $userid,
            'bloodid' => $request->bloodid,
            'placeid' => $request->placeid,
            'quantity_pack' => $requestedPack,
            'quantity_ml' => $requestedPack * 400,
            'medical_proof_path' => $path,
            'details' => $request->details,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return redirect('/history/receive')->with('success', 'Blood request submitted and awaiting verification');
    }

//============================================================================================================

    public function approveBloodRequest($id){
        $request = DB::table('blood_request')
            ->where('requestid', $id)
            ->where('status', 'pending')
            ->first();

        if (!$request) {
            return back()->with('error', 'Blood request not found or already processed.');
        }

        $token = Str::uuid();

        DB::table('blood_request')
            ->where('requestid', $id)
            ->update([
                'status' => 'approved',
                'qr_token' => $token,
                'collected_at' => null,
                'updated_at' => now()
            ]);

        return back()->with('success', 'Blood request approved. QR code generated for pickup.');
    }

    public function rejectBloodRequest(Request $request, $id){
        $request->validate([
            'reason' => 'required|string'
        ]);

        DB::table('blood_request')
            ->where('requestid', $id)
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'rejection_reason' => $request->reason,
                'updated_at' => now()
            ]);

        return back()->with('success', 'Blood request rejected');
    }

//============================================================================================================
    public function report(Request $request){
        $system = DB::table('system')->first();

        $range = $this->resolveReportRange($request);
        $periodItems = $this->buildReportPeriods($range['type'], $range['start'], $range['end']);

        $chartLabels = [];
        $chartIncome = [];
        $chartExpense = [];
        $periods = [];

        foreach ($periodItems as $item) {
            $totals = $this->calculateFinancialTotals($item['start'], $item['end']);

            $periods[] = [
                'label' => $item['label'],
                'query' => $item['query'],
                'income' => $totals['income'],
                'expense' => $totals['expense'],
                'net' => $totals['net'],
            ];
        }

        // Limit chart data for daily reports to last 6 days (5 days before today + today)
        $chartSource = $periods;
        if ($range['type'] === 'daily') {
            $chartSource = array_slice($periods, -6);
        }

        foreach ($chartSource as $row) {
            $chartLabels[] = $row['label'];
            $chartIncome[] = $row['income'];
            $chartExpense[] = $row['expense'];
        }

        // Show reports from newest to oldest in the table
        $periods = array_reverse($periods);

        $rangeTotals = $this->calculateFinancialTotals($range['start'], $range['end']);
        $rangeEvents = $this->buildOutcomeEvents($range['start'], $range['end']);

        $perEventAmount = $rangeTotals['expense_per_event'] ?? 0;

        $outcomeEvents = [];
        foreach ($rangeEvents as $eventItem) {
            $outcomeEvents[] = [
                'date' => $eventItem['date'],
                'amount' => $perEventAmount,
            ];
        }

        $report = array_merge(
            $range,
            $rangeTotals,
            [
                'chart_labels' => $chartLabels,
                'chart_income' => $chartIncome,
                'chart_expense' => $chartExpense,
                'periods' => $periods,
                'outcome_events' => $outcomeEvents,
                'outcome_total' => $rangeTotals['expense'] ?? 0,
            ]
        );

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('manager.report', [
            'report' => $report,
        ]);
        echo view('all.footer');
    }

    public function reportPrint(Request $request){
        $system = DB::table('system')->first();

        $period = $this->resolveReportPeriod($request);
        $totals = $this->calculateFinancialTotals($period['start'], $period['end']);

        $incomeDetails = $this->buildIncomeDetails($period['start'], $period['end']);
        $rangeEvents = $this->buildOutcomeEvents($period['start'], $period['end']);

        $perEventAmount = $totals['expense_per_event'] ?? 0;

        $outcomeDetails = [];
        foreach ($rangeEvents as $eventItem) {
            $outcomeDetails[] = [
                'date' => $eventItem['date'],
                'name' => $eventItem['name'],
                'amount' => $perEventAmount,
            ];
        }

        $report = array_merge($period, $totals, [
            'income_details' => $incomeDetails,
            'outcome_details' => $outcomeDetails,
        ]);

        echo view('manager.report_print', [
            'system' => $system,
            'report' => $report,
        ]);
    }

    public function reportPdf(Request $request){
        $system = DB::table('system')->first();

        $period = $this->resolveReportPeriod($request);
        $totals = $this->calculateFinancialTotals($period['start'], $period['end']);

        $incomeDetails = $this->buildIncomeDetails($period['start'], $period['end']);
        $rangeEvents = $this->buildOutcomeEvents($period['start'], $period['end']);

        $perEventAmount = $totals['expense_per_event'] ?? 0;

        $outcomeDetails = [];
        foreach ($rangeEvents as $eventItem) {
            $outcomeDetails[] = [
                'date' => $eventItem['date'],
                'name' => $eventItem['name'],
                'amount' => $perEventAmount,
            ];
        }

        $report = array_merge($period, $totals, [
            'income_details' => $incomeDetails,
            'outcome_details' => $outcomeDetails,
        ]);

        $pdf = new \TCPDF();
        $pdf->SetCreator(config('app.name'));
        $pdf->SetAuthor($system->systemname ?? '');
        $pdf->SetTitle('Financial Report');
        $pdf->SetMargins(15, 20, 15);
        $pdf->AddPage();

        $logoPath = null;
        if ($system && $system->systemlogo) {
            $path = public_path('storage/' . $system->systemlogo);
            if (file_exists($path)) {
                $logoPath = $path;
            }
        }

        $html = '<h2 style="text-align:center;">';
        if ($logoPath) {
            $html .= '<img src="' . $logoPath . '" style="height:60px;"><br>';
        }
        $html .= e($system->systemname ?? '') . '</h2>';

        $html .= '<h3 style="text-align:center;">Financial Report - ' . e($report['label']) . '</h3>';

        $html .= '<p><strong>Total Income:</strong> Rp' . number_format($report['income'], 0, ',', '.') . '<br>';
        $html .= '<strong>Total Expenses:</strong> Rp' . number_format($report['expense'], 0, ',', '.') . '<br>';
        $html .= '<strong>Net Balance:</strong> Rp' . number_format($report['net'], 0, ',', '.') . '</p>';

        $html .= '<h4>Income</h4>';
        $html .= '<table cellpadding="6" cellspacing="0" border="1" style="width:100%; border-collapse:collapse; margin-top:5px;">
            <thead>
                <tr>
                    <th width="30%">Date</th>
                    <th width="50%">Description</th>
                    <th width="20%">Amount (Rp)</th>
                </tr>
            </thead>
            <tbody>';

        if (!empty($report['income_details'])) {
            foreach ($report['income_details'] as $row) {
                $html .= '<tr>
                    <td>' . e($row['date']) . '</td>
                    <td>' . e($row['description']) . '</td>
                    <td align="right">Rp' . number_format($row['amount'], 0, ',', '.') . '</td>
                </tr>';
            }

            $html .= '<tr>
                <td colspan="2" align="right"><strong>Total Income</strong></td>
                <td align="right"><strong>Rp' . number_format($report['income'], 0, ',', '.') . '</strong></td>
            </tr>';
        } else {
            $html .= '<tr>
                <td colspan="3" align="center">No income data for selected period.</td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $html .= '<h4 style="margin-top:15px;">Outcome</h4>';
        $html .= '<table cellpadding="6" cellspacing="0" border="1" style="width:100%; border-collapse:collapse; margin-top:5px;">
            <thead>
                <tr>
                    <th width="30%">Date</th>
                    <th width="50%">Event</th>
                    <th width="20%">Outcome (Rp)</th>
                </tr>
            </thead>
            <tbody>';

        if (!empty($report['outcome_details'])) {
            foreach ($report['outcome_details'] as $row) {
                $html .= '<tr>
                    <td>' . e($row['date']) . '</td>
                    <td>' . e($row['name']) . '</td>
                    <td align="right">Rp' . number_format($row['amount'], 0, ',', '.') . '</td>
                </tr>';
            }

            $html .= '<tr>
                <td colspan="2" align="right"><strong>Total Outcome</strong></td>
                <td align="right"><strong>Rp' . number_format($report['expense'], 0, ',', '.') . '</strong></td>
            </tr>';
        } else {
            $html .= '<tr>
                <td colspan="3" align="center">No outcome data for selected period.</td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        $fileName = 'financial_report_' . $report['type'] . '_' . Carbon::now()->format('Ymd_His') . '.pdf';

        return response($pdf->Output($fileName, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function reportExcel(Request $request){
        $system = DB::table('system')->first();

        $period = $this->resolveReportPeriod($request);
        $totals = $this->calculateFinancialTotals($period['start'], $period['end']);

        $report = array_merge($period, $totals);

        $export = new class($report, $system) implements FromCollection, WithProperties, WithDrawings, WithStyles {
            private array $report;
            private $system;

            public function __construct(array $report, $system)
            {
                $this->report = $report;
                $this->system = $system;
            }

            public function collection()
            {
                $name = $this->system->systemname ?? '';

                $rows = [];

                // Row 1: reserved for logo
                $rows[] = ['', '', '', ''];

                // Row 2: website name (text in column B so it's inside merged B2:D2)
                $rows[] = ['', $name, '', ''];

                // Row 3: report title (text in column B so it's inside merged B3:D3)
                $rows[] = ['', 'Financial Report - ' . $this->report['label'], '', ''];

                // Row 4: spacer
                $rows[] = ['', '', '', ''];

                // Row 5: header
                $rows[] = ['Period', 'Income', 'Expenses', 'Net'];

                // Row 6: data
                $rows[] = [
                    $this->report['label'],
                    $this->report['income'],
                    $this->report['expense'],
                    $this->report['net'],
                ];

                return new Collection($rows);
            }

            public function properties(): array
            {
                $name = $this->system->systemname ?? '';

                return [
                    'title'          => 'Financial Report - ' . $this->report['label'],
                    'creator'        => $name,
                    'company'        => $name,
                    'description'    => 'Financial report exported from the website.',
                ];
            }

            public function drawings()
            {
                if (!$this->system || !$this->system->systemlogo) {
                    return [];
                }

                $path = public_path('storage/' . $this->system->systemlogo);
                if (!file_exists($path)) {
                    return [];
                }

                $drawing = new Drawing();
                $drawing->setName('Logo');
                $drawing->setDescription($this->system->systemname ?? 'Logo');
                $drawing->setPath($path);
                $drawing->setHeight(40);
                $drawing->setCoordinates('B1');
                return [$drawing];
            }

            public function styles(Worksheet $sheet)
            {
                // Merge B:D so logo in B1 appears centered above the text block in B2/B3
                $sheet->mergeCells('A1:D1');
                $sheet->mergeCells('A2:D2'); // website name
                $sheet->mergeCells('A3:D3'); // report title

                $sheet->getColumnDimension('A')->setWidth(20);
                $sheet->getColumnDimension('B')->setWidth(20);
                $sheet->getColumnDimension('C')->setWidth(20);
                $sheet->getColumnDimension('D')->setWidth(20);

                // Center text
                $sheet->getStyle('A2:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Text styling
                $sheet->setCellValue('A2', 'RedDrop');
                $sheet->setCellValue('A3', 'Financial Report - February 2026');

                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A3')->getFont()->setSize(11);

                // Row height
                $sheet->getRowDimension(1)->setRowHeight(45);
                $sheet->getRowDimension(2)->setRowHeight(25);
                $sheet->getRowDimension(3)->setRowHeight(22);

                // Header table
                $sheet->getStyle('A5:D5')->getFont()->setBold(true);
                $sheet->getStyle('A5:D5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Border
                $sheet->getStyle('A5:D6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                return [];
            }
        };

        $fileName = 'financial_report_' . $report['type'] . '_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return Excel::download($export, $fileName);
    }

//============================================================================================================

    public function receiveHistory(Request $request){
        $userid = session('userid');

        if (!$userid || $userid <= 1) {
            return redirect('/login')->with('error', 'Please login to see your history');
        }

        $system = DB::table('system')->first();

        $query = DB::table('blood_request')
            ->join('blood', 'blood.bloodid', '=', 'blood_request.bloodid')
            ->join('place', 'place.placeid', '=', 'blood_request.placeid')
            ->where('blood_request.userid', $userid);

        if ($request->filled('start_date')) {
            $query->whereDate('blood_request.created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('blood_request.created_at', '<=', $request->end_date);
        }

        $requests = $query
            ->orderBy('blood_request.created_at', 'desc')
            ->select(
                'blood_request.*',
                'blood.bloodtype',
                'place.placename',
                'place.city',
                'place.province'
            )
            ->paginate(10)
            ->appends($request->only('start_date', 'end_date'));

        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('user.receive_history', [
            'requests' => $requests,
            'startDate' => $request->start_date,
            'endDate' => $request->end_date
        ]);
        echo view('all.footer');
    }

//============================================================================================================

    public function donateHistory(Request $request){
        $userid = session('userid');

        if (!$userid || $userid <= 1) {
            return redirect('/login')->with('error', 'Please login to see your donate history');
        }

        $system = DB::table('system')->first();

        $query = DB::table('event_apply')
            ->join('event', 'event.eventid', '=', 'event_apply.eventid')
            ->join('place', 'place.placeid', '=', 'event.placeid')
            ->where('event_apply.userid', $userid)
            ->whereNotNull('event_apply.verified');

        if ($request->filled('start_date')) {
            $query->whereDate('event_apply.verified', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('event_apply.verified', '<=', $request->end_date);
        }

        $donations = $query
            ->orderBy('event_apply.verified', 'desc')
            ->select(
                'event_apply.*',
                'event.eventname',
                'event.date',
                'event.time_start',
                'event.time_end',
                'place.placename',
                'place.city',
                'place.province'
            )
            ->paginate(10)
            ->appends($request->only('start_date', 'end_date'));

        echo view('all.header');
        echo view('all.menu',compact('system'));
        echo view('user.donate_history', [
            'donations' => $donations,
            'startDate' => $request->start_date,
            'endDate' => $request->end_date
        ]);
        echo view('all.footer');
    }

    public function sponsorshipPage(Request $request){
        $system = DB::table('system')->first();
        $userid = session('userid');

        $query = DB::table('sponsorship_donations')
            ->leftJoin('user', 'user.userid', '=', 'sponsorship_donations.userid')
            ->select(
                'sponsorship_donations.*',
                'user.username'
            )
            ->orderBy('sponsorship_donations.created_at', 'desc');

        if ($userid && $userid > 1) {
            $query->where('sponsorship_donations.userid', $userid);
        } else {
            $query->whereRaw('1 = 0');
        }

        $donations = $query->paginate(10);

        echo view('all.header');
        echo view('all.menu', compact('system'));
        echo view('user.sponsorship', compact('system', 'donations'));
        echo view('all.footer');
    }

    public function sponsorshipDonate(Request $request){
        $userid = session('userid');

        if (!$userid || $userid <= 1) {
            return redirect('/login')->with('error', 'Please login to make a sponsorship donation');
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'proof' => 'required|image|mimes:png,jpg,jpeg|max:4096',
            'note' => 'nullable|string|max:1000',
        ]);

        $proofPath = null;

        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('sponsorship', 'public');
        }

        $id = DB::table('sponsorship_donations')->insertGetId([
            'userid' => $userid,
            'amount' => $request->amount,
            'proof_path' => $proofPath,
            'note' => $request->note,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (method_exists($this, 'logActivity')) {
            $description = 'Donated ' . $request->amount . ' amount';
            if ($request->note) {
                $description .= ' with note "' . $request->note . '"';
            }

            $this->logActivity(
                'insert',
                'sponsorship_donations',
                $id,
                $description
            );
        }

        return redirect('/sponsorship')->with('success', 'Thank you for your sponsorship donation');
    }

}

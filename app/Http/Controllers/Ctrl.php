<?php

namespace App\Http\Controllers;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use session;

use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

use Elibyy\TCPDF\Facades\TCPDF;
use App\Exports\UserTransactionExport;
use Illuminate\Support\Facades\DB;


class Ctrl extends Controller
{
    public function regis(){
        echo view ('header');
        echo view('register');
    }

    public function registact(Request $request){
        $apple = new Table();
        $hola=[
            'username'=>$request->input('u'),
            'password'=>Hash::make($request->input('p')),
            'levelid'=>2]; 
        $userid = $apple->regis('user',$hola);

        $halo = [
            'userid'      => $userid,
            'name'      => $request->input('u'),
            'email'       => $request->input('e'),
            'phonenumber' => $request->input('t')
        ];

        $apple->regis('human',$halo);
        return redirect('/login');
    }

    public function login(){
        echo view ('header');
        echo view('login');
    }

    public function loginact(Request $request){
        $user = $request->input('u');
        $pass = $request->input('p');

        $apple = new Table();

        $table1 = 'user';
        $table2 = 'employer';

        $on  = ['user.userid', '=', 'employer.userid'];
        $where = ['user.username' => $user];

        $data = $apple->login($table1, $table2, $where, $on);

        if ($data && Hash::check($pass, $data->password)) {

            $request->session()->put('userid', $data->userid ?? null);
            $request->session()->put('username', $data->username ?? null);
            $request->session()->put('email', $data->email ?? null);
            $request->session()->put('levelid', $data->levelid ?? null);
            $request->session()->put('roleid', $data->roleid ?? null);

        // if (!empty($data->roleid)) {
        //     $request->session()->put('roleid', $data->roleid);
        // } else {
        //     $request->session()->put('roleid', 3); 
        // }

        // if ($data->roleid == 2) {
        //     $request->session()->put('courierid', $data->employerid);
        // }

        return redirect('/home');

        } else {
            return redirect('/login')->with('error', 'Username or password wrong!');
        }
    }

    public function logout(Request $request){
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect ('/home');
    }

    public function home(Request $request){
        // $userid = $request->session()->get('userid');

        // $data = DB::table('user')
        //     ->leftJoin('human', 'user.userid', '=', 'human.userid')
        //     ->leftJoin('employer', 'user.userid', '=', 'employer.userid')
        //     ->select(
        //         'user.userid',
        //         'user.username',
        //         DB::raw('COALESCE(human.email, employer.email) as email'),
        //         DB::raw('COALESCE(human.phonenumber, employer.phonenumber) as phonenumber')
        //     )
        //     ->where('user.userid', $userid)
        //     ->first();
        echo view ('header');
        echo view ('menu');
        echo view ('home');
        echo view ('footer');
    }

    public function data(Request $request){
        echo view ('header');
        // echo view ('menu');
        echo view ('data');
        echo view ('footer');
    }

    public function profile(){
        echo view ('header');
        echo view ('menu');
        echo view ('profile');
        echo view ('footer');
    }

    public function events(){
        echo view ('header');
        echo view ('menu');
        echo view ('event');
        echo view ('footer');
    }

    public function messages(){
        echo view ('header');
        echo view ('menu');
        echo view ('messages');
        echo view ('footer');
    }
}
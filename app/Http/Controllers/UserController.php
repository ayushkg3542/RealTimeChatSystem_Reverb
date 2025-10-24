<?php

namespace App\Http\Controllers;

use App\Models\User;
use Auth;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $data = User::where('id','!=', Auth::user()->id)->withCount(['unreadMessages'])->get();
        // dd($data);
        return view('dashboard', compact('data'));
    }

    public function chat($userId){
        // $user = User::where('id', $userId)->first();
        return view('chat', compact('userId'));
    }
}

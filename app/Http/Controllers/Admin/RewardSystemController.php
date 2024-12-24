<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\Admin\RewardSystem;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class RewardSystemController extends Controller
{
    public function index(){
        $page_title = "Reward System";
        $settings = RewardSystem::first();
        return view('admin.sections.reward-system.index',compact(
            'page_title',
            'settings'
        ));
    }

    public function updateSystem(Request $request){
        $validator = Validator::make($request->all(), [
            'reward_rate'               => 'required|numeric',
            'redeem_rate'               => 'required|numeric',
            'min_limit'                 => 'required|numeric'
        ]);

        if($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validate();
        $settings = RewardSystem::first();

        if(!$settings){
            RewardSystem::create($validated);
        }else{
            $settings->fill($validated)->save();
        }
        return back()->with(['success' => [__("Reward System Has Been Updated.")]]);
    }
}
